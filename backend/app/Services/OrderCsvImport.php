<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Carrier;
use App\Models\StaffMember;
use App\Models\Order;
use App\Models\Product;
use App\Support\DeliveryNames;
use App\Support\OrderStatuses;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Exception\OpenSpoutException;
use Rap2hpoutre\FastExcel\FastExcel;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class OrderCsvImport
{
    private const HEADERS = [
        'ghi chu', 'ten khach hang', 'tinh trang', 'ngay giao', 'loai giong', 'so luong',
        'dia chi', 'tinh', 'sdt', 'gia ban thung', 'thanh tien', 'tien coc',
        'nha xe', 'khach moi khach cu', 'nhan vien len don', 'ngay chot don', 'nguon',
    ];

    private const CURRENT_HEADERS = [
        'ghi chu', 'ten khach hang', 'tinh trang don hang', 'ngay giao hang', 'so luong',
        'dia chi', 'tinh', 'so dien thoai', 'khach moi khach cu', 'loai giong',
        'gia ban thung', 'thanh tien', 'tien coc', 'tien ve', 'nhan vien len don', 'ngay chot don', 'nguon',
    ];

    private const SIMPLIFIED_HEADERS = [
        'ghi chu', 'ten khach hang', 'tinh trang don hang', 'ngay giao hang', 'so luong',
        'dia chi', 'tinh', 'so dien thoai', 'khach moi khach cu', 'loai giong',
        'gia ban thung', 'thanh tien', 'nhan vien len don', 'ngay chot don', 'nguon',
    ];

    private const HEADERS_WITH_DEPOSIT = [
        'ghi chu', 'ten khach hang', 'tinh trang don hang', 'ngay giao hang', 'so luong',
        'dia chi', 'tinh', 'so dien thoai', 'khach moi khach cu', 'loai giong',
        'gia ban thung', 'thanh tien', 'tien coc', 'nhan vien len don', 'ngay chot don', 'nguon',
    ];

    private const HEADER_ALIASES = [
        'tinh trang don hang' => 'tinh trang',
        'tinh trang dh' => 'tinh trang',
        'ngay giao hang' => 'ngay giao',
        'so dien thoai' => 'sdt',
    ];

    public function __construct(private OrderAddresses $addresses) {}

    /**
     * Processes one chunk of data rows [offset, offset+limit) so a web request never
     * has to run the whole file and risk a gateway timeout. $limit = null processes
     * every remaining row in one go (used by the CLI command). Rows before the chunk
     * are replayed (without side effects) only to keep the duplicate-row occurrence
     * count identical to a non-chunked run. $timeBudget additionally stops the chunk
     * after that many seconds, whichever comes first — this is what keeps a chunk
     * safely under any hosting's request timeout regardless of per-row cost.
     * Returns counts plus 'next_offset' (int when more rows remain, null when done).
     */
    public function run(string|UploadedFile $file, int $offset = 0, ?int $limit = null, ?float $timeBudget = null): array
    {
        $path = $file instanceof UploadedFile ? $file->getPathname() : $file;
        if (! is_readable($path)) {
            throw new RuntimeException('Không đọc được tệp nhập.');
        }

        $reader = (new FastExcel)->withoutHeaders()->configureOptionsUsing(function ($options): void {
            $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        });

        try {
            return DB::transaction(function () use ($reader, $file, $offset, $limit, $timeBudget): array {
                $counts = ['total' => 0, 'created' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => [], 'next_offset' => null];
                $occurrences = [];
                $line = 0;
                $dataIndex = 0;
                $start = microtime(true);
                $headers = [];
                $statusLookup = OrderStatuses::importLookup();

                foreach ($reader->importLazy($file) as $cells) {
                    $line++;
                    $row = array_map(
                        fn ($cell): string => $cell instanceof \DateTimeInterface ? $cell->format('j/n/Y') : trim((string) $cell),
                        $cells,
                    );

                    if ($line === 1) {
                        $headers = array_map(fn (string $cell): string => OrderAddresses::normalize(ltrim($cell, "\xEF\xBB\xBF")), $row);
                        $canonical = self::canonicalHeaders($headers);
                        $supported = array_map(self::canonicalHeaders(...), [
                            self::HEADERS_WITH_DEPOSIT, self::SIMPLIFIED_HEADERS, self::CURRENT_HEADERS, self::HEADERS,
                        ]);
                        if (! in_array($canonical, $supported, true)) {
                            throw new RuntimeException($this->headerError($row, $canonical));
                        }

                        continue;
                    }

                    if (! array_filter($row, fn (string $value): bool => $value !== '')) {
                        continue;
                    }

                    if ($limit !== null && $dataIndex >= $offset + $limit) {
                        $counts['next_offset'] = $offset + $limit;
                        break;
                    }

                    $index = $dataIndex;
                    $dataIndex++;

                    if ($index < $offset) {
                        try {
                            [, , , $hash] = $this->parseRow($headers, $row, $line);
                            $occurrences[$hash] = ($occurrences[$hash] ?? 0) + 1;
                        } catch (RuntimeException) {
                            // Already reported in an earlier chunk; replaying only keeps the occurrence count in sync.
                        }

                        continue;
                    }

                    $counts['total']++;

                    try {
                        [$fieldsRow, $source, $received, $hash] = $this->parseRow($headers, $row, $line);
                        $occurrences[$hash] = ($occurrences[$hash] ?? 0) + 1;
                        $key = hash('sha256', $hash.':'.$occurrences[$hash]);
                        $created = DB::transaction(fn (): bool => $this->importRow($fieldsRow, $key, $source, $this->money($received), $statusLookup));
                        $counts[$created ? 'created' : 'skipped']++;
                    } catch (QueryException $exception) {
                        throw $exception;
                    } catch (RuntimeException $exception) {
                        $counts['failed']++;
                        if (count($counts['errors']) < 100) {
                            $counts['errors'][] = "Dòng {$line}: ".$exception->getMessage();
                        }
                    }

                    if ($timeBudget !== null && (microtime(true) - $start) >= $timeBudget) {
                        $counts['next_offset'] = $dataIndex;
                        break;
                    }
                }

                if ($line === 0) {
                    throw new RuntimeException('Tệp chưa có hàng tiêu đề theo mẫu.');
                }

                return $counts;
            }, 3);
        } catch (OpenSpoutException $exception) {
            throw new RuntimeException('Không đọc được bảng tính. Hãy kiểm tra tệp CSV hoặc Excel (.xlsx).', previous: $exception);
        }
    }

    /** @return array{0: array, 1: array, 2: string, 3: string} [$row, $source, $received, $hash] */
    private function parseRow(array $headers, array $row, int $line): array
    {
        if (count($row) !== count($headers)) {
            throw new RuntimeException('Có '.count($row).' cột, cần '.count($headers).' cột như hàng tiêu đề.');
        }
        if ($row[1] === '') {
            throw new RuntimeException('Thiếu tên khách hàng ở cột B.');
        }
        if (! mb_check_encoding(implode('', $row), 'UTF-8')) {
            throw new RuntimeException('Ký tự không hợp lệ. Hãy lưu tệp dưới dạng CSV UTF-8 rồi nhập lại.');
        }

        $source = array_combine($headers, $row);
        $received = $source['tien ve'] ?? '';
        if ($received !== '' && $this->money($received) === null) {
            throw new RuntimeException('Tiền về không hợp lệ.');
        }

        $fields = [];
        foreach ($source as $header => $value) {
            $fields[self::HEADER_ALIASES[$header] ?? $header] = $value;
        }
        $fieldsRow = array_map(fn (string $header): string => $fields[$header] ?? '', self::HEADERS);
        $hash = hash('sha256', json_encode($fieldsRow, JSON_THROW_ON_ERROR));

        return [$fieldsRow, $source, $received, $hash];
    }

    private static function canonicalHeaders(array $headers): array
    {
        return array_map(fn (string $header): string => self::HEADER_ALIASES[$header] ?? $header, $headers);
    }

    private function headerError(array $row, array $headers): string
    {
        $template = file_get_contents(resource_path('templates/mau-theo-doi-don-hang.csv'));
        $labels = str_getcsv(trim(ltrim($template, "\xEF\xBB\xBF")), escape: '');
        $errors = ['Hàng tiêu đề (dòng 1) chưa khớp mẫu 17 cột A–Q.'];

        if (count($headers) !== count(self::HEADERS)) {
            $errors[] = 'Tệp có '.count($headers).' cột; mẫu chuẩn có 17 cột.';
        }

        foreach (self::HEADERS as $index => $expected) {
            if (($headers[$index] ?? null) === $expected) {
                continue;
            }

            $column = chr(ord('A') + $index);
            $label = $labels[$index] ?? $expected;
            $actual = Str::limit(mb_scrub($row[$index] ?? '', 'UTF-8'), 80);
            $errors[] = $actual === ''
                ? "Cột {$column}: thiếu tiêu đề «{$label}»."
                : "Cột {$column}: đang là «{$actual}», cần «{$label}».";
        }

        if (($headers[0] ?? null) === 'stt') {
            $errors[] = 'Cột A: xóa các số thứ tự bên dưới trước khi đổi tiêu đề thành GHI CHÚ.';
        }

        $errors[] = 'Sửa tiêu đề hoặc tải tệp mẫu Excel, rồi nhập lại.';

        return implode(PHP_EOL, $errors);
    }

    private function importRow(array $row, string $key, array $source, ?int $received, array $statusLookup): bool
    {
        if (Order::withTrashed()->where('import_key', $key)->exists()) {
            return false;
        }

        [$note, $name, $status, $delivery, $variety, $quantity, $address, $province, $phone,
            $unitPrice, $total, $deposit, $carrier, $type, $employee, $closed, $channel] = $row;

        $status = $statusLookup[OrderAddresses::normalize($status)]
            ?? throw new RuntimeException('Tình trạng đơn chưa có trong Cài đặt → Đơn hàng.');
        $isDelivered = $status === 'completed';

        $type = match (OrderAddresses::normalize($type)) {
            'khach moi' => 'new',
            'khach cu' => 'returning',
            'dai ly' => 'dealer',
            'ctv', 'cong tac vien' => 'partner',
            default => null,
        };
        $channel = $this->channel($channel);
        $provinceCode = $this->addresses->matchProvince($province);
        $quantity = str_replace(',', '.', $quantity);
        if (! preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $quantity)) {
            $quantity = '0';
        }

        $price = $this->money($unitPrice);
        $subtotal = $this->money($total);
        if ($price === null || $subtotal === null) {
            if ($isDelivered) {
                throw new RuntimeException('Giá bán hoặc thành tiền không hợp lệ.');
            }

            $price ??= 0;
            $subtotal ??= 0;
        }

        if ($isDelivered && $delivery === '') {
            throw new RuntimeException('Ngày phải đúng định dạng ngày/tháng/năm.');
        }

        $product = Product::withTrashed()->where('slug', match (OrderAddresses::normalize($variety)) {
            'ntt one' => 'chanh-day-ntt-one',
            'ntt gold' => 'chanh-day-ntt-gold',
            'dai nong 1' => 'chanh-day-dai-nong-1',
            'summit' => 'chanh-day-summit',
            default => '',
        })->first();

        $customerData = [
            'customer_name' => $name, 'phone' => $phone, 'address' => $address,
            'customer_type' => $type, 'channel' => $channel,
            'province_code' => $provinceCode,
        ];
        $customerData = $this->addresses->normalizeForSave($customerData);
        $customer = OrderCustomer::link($customerData);
        $primary = Customer::normalizePhone(preg_split('/[\r\n\/;,]+/', $phone)[0]);
        ['carrier' => $carrierName, 'deliverer' => $delivererName] = DeliveryNames::split($this->label($carrier));
        $carrierId = $carrierName === null ? null : (
            Order::withTrashed()->where('carrier', $carrierName)->whereNotNull('carrier_id')->value('carrier_id')
            ?? Carrier::withTrashed()->firstOrCreate(['name' => $carrierName])->id
        );

        $employeeName = DeliveryNames::staff($this->label($employee));
        $staffId = $employeeName === null ? null : (
            Order::withTrashed()->where('salesperson', $employeeName)->whereNotNull('staff_member_id')->value('staff_member_id')
            ?? StaffMember::withTrashed()->firstOrCreate(['name' => $employeeName])->id
        );

        $order = Order::withTrashed()->firstOrCreate(['import_key' => $key], [
            ...$customerData,
            ...$customer,
            'phone' => strlen($primary) <= 30 ? $primary : '',
            'note' => $note ?: null,
            'status' => $status,
            'subtotal' => $subtotal,
            'payment_method' => 'cod',
            'delivery_date' => $isDelivered ? $this->date($delivery) : null,
            'closed_date' => $this->date($closed),
            'deposit' => $this->money($deposit),
            'received_amount' => $received,
            'deposit_note' => $deposit ?: null,
            'carrier' => $carrierName,
            'carrier_id' => $carrierId,
            'deliverer_id' => $delivererName === null ? null : StaffMember::withTrashed()->firstOrCreate(['name' => $delivererName])->id,
            'salesperson' => $employeeName,
            'staff_member_id' => $staffId,
            'import_values' => $source,
        ]);

        if ($order->wasRecentlyCreated) {
            $order->items()->create([
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? $variety,
                'unit_price' => $price,
                'quantity' => $quantity,
            ]);
        }

        return $order->wasRecentlyCreated;
    }

    private function channel(string $value): ?string
    {
        $value = OrderAddresses::normalize($value);

        return match ($value) {
            'fb', 'facebook' => 'facebook',
            'zalo' => 'zalo',
            'yt', 'youtube' => 'youtube',
            'web', 'website' => 'website',
            'hotline' => 'hotline',
            'truc tiep' => 'direct',
            'fb hotline', 'hotline fb', 'facebook hotline', 'hotline facebook' => 'multi',
            '' => null,
            default => 'other',
        };
    }

    private function label(string $value): ?string
    {
        $value = trim(preg_replace('/[\p{Z}\p{C}\s]+/u', ' ', $value));
        if ($value === '') {
            return null;
        }
        if (in_array(OrderAddresses::normalize($value), ['anh ngoc', 'a ngoc'], true)) {
            return 'Anh Ngọc';
        }

        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }

    private function money(string $value): ?int
    {
        if (preg_match('/^(\d{1,8})\s*k$/iu', $value, $match)) {
            return (int) $match[1] * 1000;
        }
        if (! preg_match('/^(?:\d{1,12}|\d{1,3}(?:\.\d{3}){1,3})\s*(?:đ|₫|vnd)?$/iu', $value)) {
            return null;
        }

        return (int) preg_replace('/\D/', '', $value);
    }

    private function date(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!j/n/Y', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (! $date || $errors && ($errors['error_count'] || $errors['warning_count'])) {
            throw new RuntimeException('Ngày phải đúng định dạng ngày/tháng/năm.');
        }

        return $date->format('Y-m-d');
    }
}
