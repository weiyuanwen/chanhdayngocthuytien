<?php

namespace App\Support;

final class ZaloMessageFormatter
{
    public static function format(string $event, array $record): string
    {
        if ($event === 'website.order.created') {
            $items = collect($record['items'] ?? [])->map(fn ($i) => sprintf(
                '• %s × %s — %s/thùng', $i['product_name'], self::number($i['quantity']), self::money($i['unit_price'])
            ))->implode("\n");
            $status = $record['status_label'] ?? 'Chưa xác định';
            $location = filled($record['province'] ?? null) ? "📍 Tỉnh: {$record['province']}\n" : '';

            return "🛒 ĐƠN HÀNG MỚI #{$record['id']}\n👤 {$record['customer_name']} • {$record['phone']}\n"
                ."{$location}🌱 Giống:\n".($items !== '' ? $items : 'Chưa có chi tiết')
                ."\n💰 Tạm tính: ".self::money($record['subtotal'] ?? 0)."\n📌 Trạng thái: {$status}";
        }
        if ($event === 'website.newsletter.created') {
            return "📩 ĐĂNG KÝ NHẬN TIN MỚI #{$record['id']}\n📞 SĐT: {$record['phone']}\n🌐 Nguồn: Website";
        }
        $message = trim((string) ($record['message'] ?? '')) ?: 'Chưa cung cấp nội dung';
        $province = ($record['province'] ?? null) ?: 'Chưa cung cấp';

        return "💬 YÊU CẦU TƯ VẤN MỚI #{$record['id']}\n👤 {$record['customer_name']} • {$record['phone']}\n"
            ."📍 Khu vực: {$province}\n📝 Nội dung: {$message}";
    }

    private static function number($value): string
    {
        $formatted = number_format((float) ($value ?? 0), 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    private static function money($value): string
    {
        return self::number($value).' ₫';
    }
}
