<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Pusher\ApiErrorException;
use RuntimeException;
use Throwable;

final class PusherFailure
{
    public static function description(Throwable $error): string
    {
        if ($error instanceof DecryptException) {
            return 'Không giải mã được khóa đã lưu. Kiểm tra APP_KEY của máy chủ và nhập lại App Secret nếu cần.';
        }
        if ($error instanceof ApiErrorException) {
            return match ($error->getCode()) {
                0 => 'Máy chủ không kết nối được Pusher. Kiểm tra DNS, HTTPS và kết nối ra ngoài.',
                401 => 'Pusher từ chối xác thực (401). Kiểm tra App ID, Key, Secret và Cluster có cùng ứng dụng.',
                403 => 'Pusher từ chối (403). Kiểm tra trạng thái ứng dụng và hạn mức.',
                400 => 'Pusher từ chối yêu cầu (400). Kiểm tra cấu hình ứng dụng và Cluster.',
                default => 'Pusher trả lỗi HTTP '.$error->getCode().'. Kiểm tra trạng thái dịch vụ và cấu hình.',
            };
        }
        if ($error instanceof RuntimeException && $error->getMessage() === 'Chưa lưu đủ thông tin Pusher.') {
            return 'Chưa lưu đủ App ID, Key, Secret và Cluster. Hãy lưu cấu hình trước khi gửi thử.';
        }

        return 'Backend không gửi được sự kiện. Kiểm tra cấu hình và nhật ký máy chủ.';
    }

    public static function safeContext(Throwable $error): array
    {
        return [
            'exception_type' => $error::class,
            'http_status' => $error instanceof ApiErrorException ? $error->getCode() : null,
        ];
    }
}
