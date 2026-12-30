<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Order;
use App\Models\Product;
use App\Models\StaffMember;
use App\Support\DeliveryNames;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * One-off import of "File tổng hợp khách hàng 2024–2026.xlsx": historical customers
 * and orders with columns STT, Ngày tháng năm, Tên khách, Địa chỉ, Số điện thoại,
 * Số lượng, Loại giống, Tên xe vận chuyển. No status/price columns, so every order
 * is recorded as completed with subtotal 0. Quantity mixes Thùng (T) and Cây (C);
 * per the business, 100 Cây = 1 Thùng, so everything is converted to Thùng.
 */
class HistoricalCustomerOrderImport
{
    private const HEADERS = ['stt', 'ngay thang nam', 'ten khach', 'dia chi', 'so dien thoai', 'so luong', 'loai giong', 'ten xe van chuyen'];

    public function __construct(private OrderAddresses $addresses) {}

    /**
     * Processes one chunk of data rows [offset, offset+limit) so a web request never
     * has to run the whole file (thousands of rows) and risk a gateway timeout.
     * $limit = null processes every remaining row in one go (used by the CLI command).
     * $timeBudget additionally stops the chunk after that many seconds, whichever
     * comes first — this is what keeps a chunk safely under any hosting's request
     * timeout regardless of how slow a given row (address/customer lookups) is.
     * Returns counts plus 'next_offset' (int when more rows remain, null when done).
     */
    public function run(string|UploadedFile $file, bool $pretend = false, int $offset = 0, ?int $limit = null, ?float $timeBudget = null): array
    {
        $path = $file instanceof UploadedFile ? $file->getPathname() : $file;
        if (! is_readable($path)) {
            throw new RuntimeException('Không đọc được tệp nhập.');
        }

        $reader = (new FastExcel)->withoutHeaders();
        $run = function () use ($reader, $path, $offset, $limit, $timeBudget): array {
            $counts = ['total' => 0, 'created' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => [], 'next_offset' => null];
            $line = 0;
            $dataIndex = 0;
            $start = microtime(true);

            foreach ($reader->importLazy($path) as $cells) {
                $line++;
                $row = array_map(
                    fn ($cell): string => $cell instanceof \DateTimeInterface ? $cell->format('j/n/Y') : trim((string) $cell),
                    $cells,
                );

                if ($line === 1) {
                    $headers = array_map(fn (string $cell): string => OrderAddresses::normalize($cell), $row);
                    if ($headers !== self::HEADERS) {
                        throw new RuntimeException('Hàng tiêu đề không khớp mẫu: STT, Ngày tháng năm, Tên khách, Địa chỉ, Số điện thoại, Số lượng, Loại giống, Tên xe vận chuyển.');
                    }

                    continue;
                }

                [, $date, $name, $address, $phone, $quantity, $variety, $carrier] = array_pad($row, 8, '');
                if ($name === '' && $address === '' && $phone === '' && $quantity === '' && $variety === '' && $carrier === '') {
                    continue;
                }

                if ($limit !== null && $dataIndex >= $offset + $limit) {
                    $counts['next_offset'] = $offset + $limit;
                    break;
                }

                $index = $dataIndex;
                $dataIndex++;
                if ($index < $offset) {
                    continue;
                }

                $counts['total']++;

                try {
                    if ($name === '') {
                        throw new RuntimeException('Thiếu tên khách hàng.');
                    }

                    $created = $this->importRow($line, $date, $name, $address, $phone, $quantity, $variety, $carrier);
                    $counts[$created ? 'created' : 'skipped']++;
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
                throw new RuntimeException('Tệp trống.');
            }

            return $counts;
        };

        DB::beginTransaction();
        try {
            $counts = $run();
            $pretend ? DB::rollBack() : DB::commit();

            return $counts;
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }
    }

    private function importRow(int $line, string $date, string $name, string $address, string $phone, string $quantity, string $variety, string $carrier): bool
    {
        $key = hash('sha256', 'historical-customer-order-2024-2026:'.$line);
        if (Order::withTrashed()->where('import_key', $key)->exists()) {
            return false;
        }

        $deliveryDate = $this->date($date);
        $quantityInBoxes = $this->parseQuantity($quantity);
        $product = $this->matchProduct($variety);
        ['carrier' => $carrierName, 'deliverer' => $delivererName] = DeliveryNames::split($this->label($carrier));
        $carrierId = $carrierName === null ? null : (
            Order::withTrashed()->where('carrier', $carrierName)->whereNotNull('carrier_id')->value('carrier_id')
            ?? Carrier::withTrashed()->firstOrCreate(['name' => $carrierName])->id
        );

        $customerData = $this->addresses->normalizeForSave([
            'customer_name' => $name,
            'phone' => $phone,
            'address' => $address,
            'province_code' => null,
        ]);
        $customer = OrderCustomer::link($customerData);
        $primaryPhone = \App\Models\Customer::normalizePhone(preg_split('/[\r\n\/;,]+/', $phone)[0]);

        $order = Order::withTrashed()->firstOrCreate(['import_key' => $key], [
            ...$customerData,
            ...$customer,
            'phone' => strlen($primaryPhone) <= 30 ? $primaryPhone : '',
            'status' => 'completed',
            'subtotal' => 0,
            'payment_method' => 'cod',
            'delivery_date' => $deliveryDate,
            'carrier' => $carrierName,
            'carrier_id' => $carrierId,
            'deliverer_id' => $delivererName === null ? null : StaffMember::withTrashed()->firstOrCreate(['name' => $delivererName])->id,
            'import_values' => [
                'ngay thang nam' => $date, 'ten khach' => $name, 'dia chi' => $address,
                'so dien thoai' => $phone, 'so luong' => $quantity, 'loai giong' => $variety,
                'ten xe van chuyen' => $carrier,
            ],
        ]);

        if ($order->wasRecentlyCreated && ($quantityInBoxes !== null || $variety !== '')) {
            $order->items()->create([
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? ($variety !== '' ? $variety : 'Không rõ giống'),
                'unit_price' => 0,
                'quantity' => $quantityInBoxes ?? 0,
            ]);
        }

        return $order->wasRecentlyCreated;
    }

    /** Converts "1 T" / "150 C" / "50 C, 1 T" into a Thùng total (100 Cây = 1 Thùng). */
    private function parseQuantity(string $value): ?float
    {
        if (! preg_match_all('/(\d+(?:\.\d+)?)\s*([TCtc])/u', $value, $matches, PREG_SET_ORDER)) {
            return null;
        }

        $total = 0.0;
        foreach ($matches as [, $number, $unit]) {
            $total += strtolower($unit) === 'c' ? ((float) $number) / 100 : (float) $number;
        }

        return round($total, 2);
    }

    private function matchProduct(string $variety): ?Product
    {
        $normalized = OrderAddresses::normalize($variety);
        $slug = match (true) {
            $normalized === '' => null,
            str_contains($normalized, 'dn') => 'chanh-day-dai-nong-1',
            str_contains($normalized, 'sum') => 'chanh-day-summit',
            str_contains($normalized, 'gold') => 'chanh-day-ntt-gold',
            str_contains($normalized, 'nt') => 'chanh-day-ntt-one',
            default => null,
        };

        return $slug === null ? null : Product::withTrashed()->where('slug', $slug)->first();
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

    private function date(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!j/n/Y', $value);

        return $date === false ? null : $date->format('Y-m-d');
    }
}
