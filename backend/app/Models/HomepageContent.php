<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageContent extends Model
{
    protected $table = 'homepage_content';

    protected $fillable = ['draft', 'published', 'published_at'];

    protected $casts = ['draft' => 'array', 'published' => 'array', 'published_at' => 'datetime'];

    public const DEFAULTS = [
        'hero_title' => 'Giống tốt.',
        'hero_subtitle' => 'Vững mùa vụ.',
        'hero_description' => 'Chọn cây giống chanh dây phù hợp với đất, khí hậu và mục tiêu của vườn bạn. Từ vườn ươm Ngọc Thủy Tiên đến ngày xuống giống.',
        'hero_button' => 'Khám phá cây giống',
        'journey_title' => 'Từ vườn ươm.',
        'journey_description' => 'Tham khảo nguồn giống và điều kiện canh tác trước khi đặt cây.',
        'contact_title' => 'Vườn mình đang cần',
        'contact_subtitle' => 'giống nào nhỉ?',
        'contact_phone' => '0987358181',
        'contact_address' => 'Thôn Hăngring, Xã Chư Sê, Tỉnh Gia Lai',
        'contact_email' => 'ngocthuytiengialai@gmail.com',
        'zalo_url' => 'https://zalo.me/0987358181',
        'messenger_url' => 'https://m.me/chanhdayngocthuytien',
        'tiktok_url' => 'https://www.tiktok.com/@mr_ngocchanhday',
        'facebook_url' => 'https://www.facebook.com/chanhdayngocthuytien/',
        'row_spacing' => '3',
        'plant_spacing' => '3',
        'support_title' => 'Đồng hành cả sau khi xuống giống.',
        'support_description' => 'Trao đổi điều kiện đất, nguồn nước và cách chăm sóc với đội ngũ kỹ thuật.',
        'shipping_description' => 'Kiểm tra cây khi nhận và thông báo hư hại trong vòng 24 giờ theo điều kiện công bố.',
        'policy_url' => 'https://chanhdayngocthuytien.vn/chinh-sach-doi-tra-hang/',
        'videos' => [
            ['id' => 'iKYG2vasDdE', 'title' => 'Vườn chanh dây sai trĩu quả nhờ áp dụng 3 bước làm hoa đỉnh cao của các chuyên gia Đài Loan', 'visible' => true],
            ['id' => 'fkDlVBM36lQ', 'title' => 'Bí quyết trồng chanh dây đạt năng suất cao: Đất, nước và khí hậu quyết định 90%!', 'visible' => true],
            ['id' => 'emDGl8COKws', 'title' => '5 lưu ý quan trọng giúp chanh dây vượt qua mùa mưa không bị vàng lá', 'visible' => true],
            ['id' => '7qzlY5lnhho', 'title' => '90% người mới trồng chanh dây đều mắc sai lầm này', 'visible' => true],
        ],
    ];

    public static function videoGroups(array $content): array
    {
        if (array_key_exists('video_groups', $content)) {
            return array_values($content['video_groups'] ?? []);
        }

        $groups = [
            'beginner' => ['key' => 'nguoi-moi', 'title' => 'Cách trồng cho người mới', 'visible' => true, 'videos' => []],
            'advanced' => ['key' => 'nang-suat-cao', 'title' => 'Kỹ Thuật Trồng Chanh Dây Năng Xuất Cao', 'visible' => true, 'videos' => []],
        ];

        foreach ($content['videos'] ?? self::DEFAULTS['videos'] as $video) {
            $key = ($video['id'] ?? null) === '7qzlY5lnhho' ? 'beginner' : 'advanced';
            $groups[$key]['videos'][] = $video;
        }

        return array_values($groups);
    }

    public static function staticPages(array $content): array
    {
        return array_values(array_filter(
            $content['static_pages'] ?? config('static_pages.initial', []),
            fn (array $page): bool => (bool) ($page['visible'] ?? false),
        ));
    }

    public static function publicContent(): array
    {
        $content = array_replace(self::DEFAULTS, config('navigation'), static::find(1)?->published ?? []);
        $content['contact_phone'] = '0987358181';
        unset($content['technical_phone']);
        $groups = static::videoGroups($content);
        $content['static_pages'] = array_map(
            fn (array $page): array => ['slug' => $page['slug'], 'title' => $page['title']],
            static::staticPages($content),
        );
        $content['video_categories'] = [];
        $content['videos'] = [];
        foreach ($groups as $group) {
            if (! ($group['visible'] ?? false)) {
                continue;
            }

            $videos = array_values(array_filter($group['videos'] ?? [], fn ($video) => $video['visible'] ?? false));
            $content['video_categories'][] = ['key' => $group['key'], 'title' => $group['title'], 'videos' => $videos];
            array_push($content['videos'], ...$videos);
        }
        unset($content['video_groups']);
        $content['hero_image_url'] = empty($content['hero_image']) ? null : asset('storage/'.$content['hero_image']);
        unset($content['hero_image'], $content['hero_media_source']);

        return $content;
    }
}
