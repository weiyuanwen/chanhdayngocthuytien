<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Normalizer;

class ArticleSeo
{
    private const DESCRIPTION_LIMIT = 155;

    // JavaScript's trim() and \s use this whitespace set.
    private const PREVIEW_WHITESPACE = '[\p{Zs}\x{0009}-\x{000D}\x{2028}\x{2029}\x{FEFF}]';

    public static function analyze(string $title, string $slug, string $excerpt, string $body, string $keyphrase, string $imageUrl): array
    {
        $slug = trim($slug);
        $whitespace = self::PREVIEW_WHITESPACE;
        $excerpt = preg_replace('/^'.$whitespace.'+|'.$whitespace.'+$/u', '', $excerpt) ?? $excerpt;
        $keyphrase = self::normalize($keyphrase);
        $previewTitle = filled($title) ? $title.' | Ngọc Thủy Tiên' : '';
        $description = self::description($excerpt, $title);
        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$body.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $intro = (string) $xpath->evaluate('string((//body/p[normalize-space(.)])[1])');
        $hasHeading = $xpath->evaluate('boolean(//body//*[self::h2 or self::h3][normalize-space(.)])');
        $hasInternalLink = false;
        foreach ($xpath->query('//body//a[@href][normalize-space(.)]') as $link) {
            $href = trim($link->getAttribute('href'));
            $parts = parse_url($href);
            $host = strtolower($parts['host'] ?? '');
            $path = $parts['path'] ?? '';
            $isLocal = ($host === '' && str_starts_with($href, '/') && ! str_starts_with($href, '//'))
                || (in_array($host, ['chanhdayngocthuytien.com', 'www.chanhdayngocthuytien.com'], true)
                    && in_array($parts['scheme'] ?? '', ['http', 'https'], true));

            if ($isLocal && $path !== '' && rtrim($path, '/') !== '/bai-viet/'.$slug) {
                $hasInternalLink = true;
                break;
            }
        }

        $checks = [
            [$previewTitle !== '' && self::previewLength($previewTitle) <= 60, 15, 'Tiêu đề gọn, dễ đọc', 'Viết tiêu đề rõ chủ đề và giữ bản xem trước trong khoảng 60 ký tự.'],
            [$excerpt !== '' && self::previewLength($excerpt) <= self::DESCRIPTION_LIMIT, 15, 'Tóm tắt nằm trong 155 ký tự', 'Viết tóm tắt riêng cho bài và giữ trong 155 ký tự để vừa bản xem trước.'],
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
            $checks[] = [$excerpt !== '' && preg_match($pattern, self::normalize($description)) === 1, 5, 'Có cụm từ khóa trong tóm tắt', 'Dùng cụm từ khóa trong phần tóm tắt xuất hiện ở bản xem trước.'];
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
            'title' => $previewTitle,
            'path' => $slug === '' ? '/bai-viet/' : '/bai-viet/'.$slug,
            'description' => $description,
        ];
    }

    private static function normalize(string $value): string
    {
        // Normalize accents stored in decomposed form while preserving Vietnamese spelling.
        $value = Normalizer::normalize($value) ?: $value;

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private static function description(string $excerpt, string $title): string
    {
        // Match the UTF-16 positions used by the storefront's description helper.
        $utf16 = mb_convert_encoding($excerpt, 'UTF-16LE', 'UTF-8');
        if (strlen($utf16) <= self::DESCRIPTION_LIMIT * 2) {
            return $excerpt === '' ? $title : $excerpt;
        }

        $prefix = mb_strcut($utf16, 0, self::DESCRIPTION_LIMIT * 2, 'UTF-16LE');
        $preview = mb_convert_encoding($prefix, 'UTF-8', 'UTF-16LE');
        if (strlen($prefix) < self::DESCRIPTION_LIMIT * 2) {
            // Next's HTML output replaces a surrogate split at the cutoff.
            $preview .= "\u{FFFD}";
        }
        preg_match_all('/[.!?](?='.self::PREVIEW_WHITESPACE.'|\z)/u', $preview, $matches, PREG_OFFSET_CAPTURE);
        $lastSentenceEnd = end($matches[0]);
        if ($lastSentenceEnd && self::previewLength(substr($preview, 0, $lastSentenceEnd[1])) >= 95) {
            return substr($preview, 0, $lastSentenceEnd[1] + 1);
        }

        $lastSpace = strrpos($preview, ' ');

        return ($lastSpace ? substr($preview, 0, $lastSpace) : $preview).'…';
    }

    private static function previewLength(string $value): int
    {
        return intdiv(strlen(mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')), 2);
    }
}
