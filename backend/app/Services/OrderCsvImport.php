<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Carrier;
use App\Models\StaffMember;
use App\Models\Order;
use App\Models\Product;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderCsvImport
{
    private const HEADERS = [
        'ghi chu', 'ten khach hang', 'tinh trang', 'ngay giao', 'loai giong', 'so luong',
        'dia chi', 'tinh', 'sdt', 'gia ban thung', 'thanh tien', 'tien coc',
        'nha xe', 'khach moi khach cu', 'nhan vien len don', 'ngay chot don', 'nguon',
    ];

    public function __construct(private OrderAddresses $addresses) {}

    public function run(string $path): array
    {
        if (! is_readable($path) || ! ($file = fopen($path, 'rb'))) {
            throw new RuntimeException('Không đọc được tệp CSV.');
        }

        try {
            $header = fgetcsv($file, escape: '');
            if (! $header || array_map(OrderAddresses::normalize(...), array_map(
                fn ($cell) => ltrim((string) $cell, "\xEF\xBB\xBF"),
                $header
            )) !== self::HEADERS) {
                throw new RuntimeException('Tệp cần đúng 17 cột theo mẫu bảng theo dõi đơn hàng.');
            }

            return DB::transaction(function () use ($file): array {
                $counts = ['created' => 0, 'skipped' => 0];
                $occurrences = [];
                $line = 1;
                while (($row = fgetcsv($file, escape: '')) !== false) {
                    $line++;
                    $row = array_map(fn ($value) => trim((string) $value), $row);
                    if (! array_filter($row, fn ($value) => $value !== '')) {
                        continue;
                    }
                    if (count($row) !== 17 || $row[1] === '' || ! mb_check_encoding(implode('', $row), 'UTF-8')) {
                        throw new RuntimeException("Dòng {$line} thiếu thông tin hoặc sai định dạng UTF-8.");
                    }

                    $hash = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
                    $occurrences[$hash] = ($occurrences[$hash] ?? 0) + 1;
                    $key = hash('sha256', $hash.':'.$occurrences[$hash]);

                    try {
                        $created = $this->importRow($row, $key);
                    } catch (QueryException $exception) {
                        throw $exception;
                    } catch (RuntimeException $exception) {
                        throw new RuntimeException("Dòng {$line}: ".$exception->getMessage(), previous: $exception);
                    }
                    $counts[$created ? 'created' : 'skipped']++;
                }

                return $counts;
            }, 3);
        } finally {
            fclose($file);
        }
    }

    private function importRow(array $row, string $key): bool
    {
        if (Order::withTrashed()->where('import_key', $key)->exists()) {
            return false;
        }

        [$note, $name, $status, $delivery, $variety, $quantity, $address, $province, $phone,
            $unitPrice, $total, $deposit, $carrier, $type, $employee, $closed, $channel] = $row;

        $status = match (OrderAddresses::normalize($status)) {
            'da giao' => 'completed',
            'chua giao' => 'confirmed',
            'huy hang', 'da huy' => 'cancelled',
            'hoan hang' => 'returned',
            '' => 'pending_confirmation',
            default => throw new RuntimeException('Tình trạng đơn không nằm trong mẫu.'),
        };

        $type = match (OrderAddresses::normalize($type)) {
            'khach moi' => 'new',
            'khach cu' => 'returning',
            'dai ly' => 'dealer',
            'ctv', 'cong tac vien' => 'partner',
            default => null,
        };
        $channel = $this->channel($channel);
        $provinceCode = $this->addresses->matchProvince($province);
        $districtCode = $this->addresses->matchDistrict($provinceCode, $address);
        $quantity = str_replace(',', '.', $quantity);
        if (! preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $quantity)) {
            throw new RuntimeException('Số lượng không hợp lệ.');
        }

        $price = $this->money($unitPrice);
        $subtotal = $this->money($total);
        if ($price === null || $subtotal === null) {
            throw new RuntimeException('Giá bán hoặc thành tiền không hợp lệ.');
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
            'province_code' => $provinceCode, 'district_code' => $districtCode,
        ];
        $location = $this->addresses->splitStructuredAddress($address);
        if ($location && (! $provinceCode || $location['province_code'] === $provinceCode)) {
            $customerData = array_replace($customerData, $location);
        }
        $customer = OrderCustomer::link($customerData);
        $primary = Customer::normalizePhone(preg_split('/[\r\n\/;,]+/', $phone)[0]);
        $carrierName = $this->label($carrier);
        $carrierId = $carrierName === null ? null : (
            Order::withTrashed()->where('carrier', $carrierName)->whereNotNull('carrier_id')->value('carrier_id')
            ?? Carrier::withTrashed()->firstOrCreate(['name' => $carrierName])->id
        );

        $employeeName = $this->label($employee);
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
            'delivery_date' => $this->date($delivery),
            'closed_date' => $this->date($closed),
            'deposit' => $this->money($deposit),
            'deposit_note' => $deposit ?: null,
            'carrier' => $carrierName,
            'carrier_id' => $carrierId,
            'salesperson' => $employeeName,
            'staff_member_id' => $staffId,
            'import_values' => array_combine(self::HEADERS, $row),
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
