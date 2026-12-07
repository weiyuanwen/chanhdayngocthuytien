<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;
use Normalizer;

class ArticleSeo
{
    public static function analyze(string $title, string $slug, string $description, string $body, array $blocks, string $keyphrase, string $imageUrl): array
    {
        $title = trim($title);
        $slug = trim($slug);
        $description = trim($description);
        $keyphrase = self::normalize($keyphrase);
        $body = self::textFromBlocks($blocks) ?: $body;
        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$body.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $intro = (string) $xpath->evaluate('string((//body/p[normalize-space(.)])[1])');
        $hasHeading = $xpath->evaluate('boolean(//body//*[self::h2 or self::h3][normalize-space(.)])');
        $hasInternalLink = false;
        foreach ($xpath->query('//body//a[@href][normalize-space(.)]') as $link) {
            $href = SiteDomain::normalize(trim($link->getAttribute('href')));
            $parts = parse_url($href);
            $host = strtolower($parts['host'] ?? '');
            $path = $parts['path'] ?? '';
            $isLocal = ($host === '' && str_starts_with($href, '/') && ! str_starts_with($href, '//'))
                || (in_array($host, ['chanhdayngocthuytien.vn', 'www.chanhdayngocthuytien.vn'], true)
                    && in_array($parts['scheme'] ?? '', ['http', 'https'], true));

            if ($isLocal && $path !== '' && rtrim($path, '/') !== '/bai-viet/'.$slug) {
                $hasInternalLink = true;
                break;
            }
        }

        $checks = [
            [$title !== '' && mb_strlen($title) <= 60, 15, 'Tiêu đề gọn, dễ đọc', 'Viết tiêu đề tìm kiếm rõ chủ đề, khoảng 60 ký tự.'],
            [$description !== '' && mb_strlen($description) <= 155, 15, 'Mô tả nằm trong 155 ký tự', 'Viết mô tả tìm kiếm hoặc tóm tắt trong khoảng 155 ký tự.'],
            [preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) === 1, 10, 'Đường dẫn dễ đọc', 'Dùng chữ thường không dấu, số và dấu gạch ngang cho đường dẫn.'],
            [filled(self::normalize((string) $xpath->evaluate('string(//body)'))), 20, 'Có nội dung bài viết', 'Viết phần nội dung chính cho bài.'],
            [$hasHeading, 5, 'Có đề mục H2 hoặc H3', 'Thêm đề mục H2 hoặc H3 khi bài có nhiều phần.'],
            [$hasInternalLink, 10, 'Có liên kết nội bộ', 'Thêm liên kết đến một bài viết hoặc trang liên quan trên website.'],
            [filled($imageUrl), 5, 'Đã điền ảnh đại diện', 'Chọn ảnh đại diện phù hợp với chủ đề bài.'],
            [$keyphrase !== '', 5, 'Đã chọn cụm từ khóa chính', 'Nhập cụm từ khóa chính để kiểm tra vị trí xuất hiện.'],
        ];

        if ($keyphrase !== '') {
            $pattern = '/(?<![\p{L}\p{N}\p{M}])'.preg_quote($keyphrase, '/').'(?![\p{L}\p{N}\p{M}])/u';
            $checks[] = [preg_match($pattern, self::normalize($title)) === 1, 5, 'Có cụm từ khóa trong tiêu đề', 'Dùng cụm từ khóa trong tiêu đề nếu tự nhiên.'];
            $checks[] = [preg_match($pattern, self::normalize($intro)) === 1, 5, 'Có cụm từ khóa trong đoạn mở đầu', 'Dùng cụm từ khóa trong đoạn mở đầu nếu tự nhiên.'];
            $checks[] = [preg_match($pattern, self::normalize($description)) === 1, 5, 'Có cụm từ khóa trong mô tả', 'Dùng cụm từ khóa trong mô tả tìm kiếm nếu tự nhiên.'];
        }

        $score = 0;
        $feedback = [];
        foreach ($checks as [$passed, $points, $success, $suggestion]) {
            $score += $passed ? $points : 0;
            $feedback[] = ['passed' => $passed, 'message' => $passed ? $success : $suggestion];
        }

        return [
            'score' => $score,
            'feedback' => $feedback,
        ];
    }

    private static function normalize(string $value): string
    {
        // Normalize accents stored in decomposed form while preserving Vietnamese spelling.
        $value = Normalizer::normalize($value) ?: $value;

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private static function textFromBlocks(array $blocks): string
    {
        $text = [];
        foreach ($blocks as $block) {
            $data = $block['data'] ?? [];
            $text[] = match ($block['type'] ?? null) {
                'text' => Str::markdown((string) ($data['text'] ?? ''), [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                ]),
                'rich_text' => RichContentRenderer::make($data['html'] ?? null)->toHtml(),
                default => '',
            };
        }

        return trim(implode("\n", $text));
    }
}
