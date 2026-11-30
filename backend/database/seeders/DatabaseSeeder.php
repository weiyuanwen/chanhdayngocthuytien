<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Chanh dây NTT One', 'slug' => 'chanh-day-ntt-one', 'category' => 'seedlings', 'description' => 'Giống chanh dây NTT One từ nhà vườn Ngọc Thủy Tiên.', 'price' => 2250000, 'compare_price' => 2700000, 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/giong-chanh-day-NTT-ONE-300x300.jpg', 'tag' => 'Được nhà vườn tin chọn'],
            ['name' => 'Chanh dây NTT Gold', 'slug' => 'chanh-day-ntt-gold', 'category' => 'seedlings', 'description' => 'Giống chanh dây NTT Gold.', 'price' => 2600000, 'compare_price' => 3000000, 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-ntt-gold-ngoc-thuy-tien-300x300.jpg', 'tag' => 'Giống vàng'],
            ['name' => 'Chanh dây Đài Nông 1', 'slug' => 'chanh-day-dai-nong-1', 'category' => 'seedlings', 'description' => 'Giống chanh dây Đài Nông 1.', 'price' => 2000000, 'compare_price' => 2300000, 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-dai-nong-1-ngoc-thuy-tien-300x300.jpg', 'tag' => 'Sinh trưởng khỏe'],
            ['name' => 'Chanh dây SUMMIT', 'slug' => 'chanh-day-summit', 'category' => 'seedlings', 'description' => 'Giống chanh dây SUMMIT.', 'price' => 2200000, 'compare_price' => 2400000, 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-summit-ngoc-thuy-tien-300x300.jpg', 'tag' => 'Chất lượng cao'],
        ] as $index => $product) {
            Product::withTrashed()->firstOrCreate(['slug' => $product['slug']], [...$product, 'is_active' => true, 'sort_order' => $index]);
        }

        foreach ([
            ['title' => 'Vai trò của Canxi, Bo và Magie đối với cây chanh dây', 'slug' => 'vai-tro-canxi-bo-magie', 'category' => 'Dinh dưỡng', 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/11/vai-tro-cua-canxi-bo-va-magie.jpg-2-300x167.png', 'source_url' => 'https://chanhdayngocthuytien.vn/vai-tro-cua-canxi-bo-va-magie-2/', 'published_at' => '2026-11-23 08:00:00'],
            ['title' => 'Kỹ thuật quản lý nước tưới trong sản xuất chanh dây hiệu quả', 'slug' => 'ky-thuat-quan-ly-nuoc-tuoi', 'category' => 'Kỹ thuật', 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/11/ky-thuat-quan-ly-nuoc-tuoi-chanh-day.jpg-3-300x167.png', 'source_url' => 'https://chanhdayngocthuytien.vn/ky-thuat-quan-ly-nuoc-tuoi/', 'published_at' => '2026-11-22 08:00:00'],
            ['title' => '5 sai lầm khi nhổ cỏ gốc chanh dây khiến bộ rễ bị tổn thương', 'slug' => 'sai-lam-nho-co-goc-chanh-day', 'category' => 'Chăm sóc', 'image_url' => 'https://chanhdayngocthuytien.vn/wp-content/uploads/2026/11/nho-co-300x200.png', 'source_url' => 'https://chanhdayngocthuytien.vn/sai-lam-khi-nho-co-goc-chanh-day/', 'published_at' => '2026-11-21 08:00:00'],
        ] as $article) {
            Article::withTrashed()->firstOrCreate(['slug' => $article['slug']], [...$article, 'excerpt' => 'Bài viết tham khảo từ website chính thức Ngọc Thủy Tiên.', 'is_published' => true]);
        }
    }
}
