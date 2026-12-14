<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'https://chanhdayngocthuytien.vn';
        $rows = [
            [
                'ntt-one', 'Chanh dây NTT One', 2400000, 2250000, 102, 'Dòng chủ lực',
                'Sinh trưởng mạnh và lên giàn nhanh khi được chăm sóc phù hợp.',
                'Đặc điểm được giới thiệu gồm thân và chồi phát triển khỏe, trái cứng, vỏ dày và màu chín đẹp.',
                'Tốc độ lên giàn phụ thuộc vào đất, thời tiết, dinh dưỡng và nước tưới. Liên hệ kỹ thuật để chọn lịch xuống giống phù hợp.',
                'ntt-one-2',
            ],
            [
                'ntt-gold', 'Chanh dây NTT Gold', 2600000, 2600000, 102, 'Dòng cao cấp',
                'Dòng giống chú trọng kích thước và chất lượng quả.',
                'Cây sinh trưởng khỏe và leo giàn nhanh. Quả to, vỏ cứng, ruột dày và dịch màu vàng.',
                'Trao đổi với đội kỹ thuật về điều kiện vườn và thị trường tiêu thụ trước khi chọn giống.',
                'giong-chanh-day-ntt-gold',
            ],
            [
                'summit', 'Chanh dây SUMMIT', 2200000, 2200000, 102, 'Dòng bổ sung',
                'Giống có quả lớn, phù hợp để cân nhắc cho thị trường trái tươi và chế biến.',
                'Quả có dáng dài, vỏ cứng và phần ruột vàng. Cần xác nhận nguồn cây và đặc tính từng lô.',
                'Chọn đất thoát nước tốt, giữ ẩm vừa phải và tránh lấp đất kín cổ rễ khi xuống giống.',
                'giong-chanh-day-summit',
            ],
            [
                'dai-nong-1', 'Chanh dây Đài Nông 1', 2000000, 2000000, null, 'Dòng quen thuộc',
                'Dòng giống phổ biến, cây sinh trưởng khỏe và dễ chăm sóc.',
                'Cây phát triển thân lá nhanh. Nhà vườn có thể cân nhắc khi cần giống quen thuộc cho vùng đất thoát nước tốt.',
                'Xác nhận quy cách cây, số lượng và lịch giao với nhà vườn trước khi đặt.',
                'giong-chanh-day-dai-nong-1',
            ],
        ];

        DB::transaction(function () use ($rows, $source): void {
            foreach ($rows as $order => [$key, $name, $reference, $price, $perBox, $tag, $summary, $details, $notes, $path]) {
                $slug = 'chanh-day-'.$key;
                $product = Product::withTrashed()->firstOrNew(['slug' => $slug]);
                if (! $product->exists) {
                    $product->fill(['name' => $name, 'price' => $price, 'category' => 'seedlings', 'is_active' => true, 'sort_order' => $order]);
                }

                $image = match ($key) {
                    'ntt-one' => '/images/nursery/ntt-one.jpg',
                    'ntt-gold' => '/images/nursery/ntt-gold.jpg',
                    'summit' => '/images/nursery/summit.jpg',
                    'dai-nong-1' => '/images/nursery/dai-nong.jpg',
                };
                $product->fill([
                    'description' => $summary,
                    'details' => $details,
                    'growing_notes' => $notes,
                    'reference_price' => $reference,
                    'plants_per_box' => $product->plants_per_box ?? $perBox,
                    'source_url' => null,
                    'tag' => $tag,
                ]);

                if (! $product->cover_path) {
                    $product->fill(['image_url' => $source.$image, 'image_alt' => $name.' tại nhà vườn Ngọc Thủy Tiên']);
                }

                $metadata = [
                    'brand_name' => 'Ngọc Thuỷ Tiên',
                    'brand_url' => $source.'/gioi-thieu',
                    'category_url' => $source.'/cua-hang',
                ];
                if ($key === 'ntt-one') {
                    $content = json_decode(file_get_contents(database_path('data/ntt-one-editorial.json')), true, flags: JSON_THROW_ON_ERROR);
                    $metadata['editorial_intro'] = $content['intro'];
                    $metadata['details_html'] = $content['html'];
                }
                if ($key === 'dai-nong-1') {
                    $metadata['sku'] = 'NT-03';
                    $metadata['details_html'] = file_get_contents(database_path('data/dai-nong-1-details.html'));
                    $metadata['plants_per_box'] = 102;
                }

                foreach ($metadata as $field => $value) {
                    if ($product->{$field} === null) {
                        $product->{$field} = $value;
                    }
                }

                $product->save();
            }
        });
    }
}
