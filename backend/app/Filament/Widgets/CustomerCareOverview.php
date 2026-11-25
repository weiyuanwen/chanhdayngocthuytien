<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\ConsultationRequest;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CustomerCareOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $orders = Order::whereIn('status', ['pending_confirmation','confirmed','preparing','shipping'])
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total','status');
        return [
            Stat::make('Đơn chờ xác nhận', (int) ($orders['pending_confirmation'] ?? 0))
                ->description('Cần liên hệ khách hàng')->color('warning')->url(route('filament.admin.resources.orders.index')),
            Stat::make('Đơn đang xử lý', (int) (($orders['confirmed'] ?? 0)+($orders['preparing'] ?? 0)+($orders['shipping'] ?? 0)))
                ->description('Đã xác nhận, chuẩn bị hoặc đang giao')->url(route('filament.admin.resources.orders.index')),
            Stat::make('Yêu cầu tư vấn mới', ConsultationRequest::where('status','new')->count())
                ->description('Chưa xử lý')->color('warning'),
            Stat::make('Sản phẩm đang hoạt động', Product::where('is_active',true)->count())
                ->description('Danh mục trực tuyến'),
        ];
    }
}
