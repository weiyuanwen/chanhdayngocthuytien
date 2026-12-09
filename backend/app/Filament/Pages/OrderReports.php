<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Carrier;
use App\Models\Product;
use App\Models\StaffMember;
use App\Models\OrderItem;
use App\Services\OrderAddresses;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class OrderReports extends Page
{
    protected static ?string $slug = 'thong-ke-don-hang';

    public static function canAccess(): bool
    {
        return \App\Support\AdminPermission::allows(auth()->user(), 'orders');
    }

    protected static ?string $navigationLabel = 'Thống kê đơn hàng';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChartPie;

    protected static ?string $title = 'Thống kê đơn hàng';

    protected static string | \UnitEnum | null $navigationGroup = 'Chăm sóc khách hàng';

    protected string $view = 'filament.pages.order-reports';

    private const CHANNEL_COLORS = [
        'facebook' => '#4E79C9',
        'zalo' => '#43A1CF',
        'youtube' => '#D66467',
        'website' => '#479789',
        'hotline' => '#C18B53',
        'direct' => '#8474B1',
        'multi' => '#A8658E',
        'other' => '#788592',
        '' => '#9CA3AF',
    ];

    public string $from;

    public ?string $filterFrom = null;

    public ?string $filterUntil = null;

    public string $until;

    public function mount(): void
    {
        $latest = Order::max('delivery_date');
        $month = $latest ? Carbon::parse($latest) : now();
        $this->from = $month->copy()->startOfMonth()->toDateString();
        $this->until = $month->copy()->endOfMonth()->toDateString();
        $this->filterFrom = $this->from;
        $this->filterUntil = $this->until;
    }

    public function selectPeriod(string $period): void
    {
        $preset = $this->periodPresets()[$period] ?? null;

        if ($preset) {
            [$this->filterFrom, $this->filterUntil] = $preset['range'];
            $this->applyPeriod();
        }
    }

    public function applyPeriod(): void
    {
        $this->validate([
            'filterFrom' => ['required', 'date_format:Y-m-d'],
            'filterUntil' => ['required', 'date_format:Y-m-d', 'after_or_equal:filterFrom'],
        ], [
            'filterFrom.*' => 'Vui lòng chọn ngày bắt đầu hợp lệ.',
            'filterUntil.*' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
        ]);

        $this->from = $this->filterFrom;
        $this->until = $this->filterUntil;
    }

    private function periodPresets(): array
    {
        $today = now('Asia/Ho_Chi_Minh');
        $previous = $today->copy()->subMonthNoOverflow();

        return [
            'today' => ['label' => 'Hôm nay', 'range' => [$today->toDateString(), $today->toDateString()]],
            'yesterday' => ['label' => 'Hôm qua', 'range' => [$today->copy()->subDay()->toDateString(), $today->copy()->subDay()->toDateString()]],
            'current-month' => ['label' => 'Tháng này', 'range' => [
                $today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString(),
            ]],
            'previous-month' => ['label' => 'Tháng trước', 'range' => [
                $previous->copy()->startOfMonth()->toDateString(), $previous->copy()->endOfMonth()->toDateString(),
            ]],
            'last-30-days' => ['label' => '30 ngày gần đây', 'range' => [
                $today->copy()->subDays(29)->toDateString(), $today->toDateString(),
            ]],
        ];
    }

    protected function getViewData(): array
    {
        $dates = validator(['from' => $this->from, 'until' => $this->until], [
            'from' => ['required', 'date_format:Y-m-d'],
            'until' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        if ($dates->fails() || Carbon::parse($this->from)->diffInYears(Carbon::parse($this->until)) > 10) {
            return ['invalidPeriod' => true, 'metrics' => [], 'charts' => [], 'presets' => $this->periodPresets()];
        }

        $delivered = Order::query()->whereBetween('delivery_date', [$this->from, $this->until])->delivered();
        $items = OrderItem::query()->whereIn('order_id', (clone $delivered)->select('id'));
        $metrics = [
            'Số đơn đã giao' => (clone $delivered)->count(),
            'Tổng thành tiền đã giao' => (clone $delivered)->sum('subtotal'),
            'Tiền cọc ghi nhận' => (clone $delivered)->sum('deposit'),
        ];

        $chart = function ($query, string $field, string $aggregate, array $labels = [], array $colors = []): array {
            return (clone $query)->select($field)->selectRaw("{$aggregate} as amount")->groupBy($field)
                ->orderByDesc('amount')->limit(12)->get()->map(function ($row) use ($field, $labels, $colors): array {
                    $value = $row->getRawOriginal($field);

                    return [
                        'label' => $labels[$value] ?? ($value ?: 'Chưa rõ'),
                        'amount' => (float) $row->amount,
                        'color' => $colors[$value ?? ''] ?? null,
                    ];
                })->all();
        };

        $productNames = Product::withTrashed()->pluck('name', 'id');
        $varieties = $items->select('product_id', 'product_name')->selectRaw('SUM(quantity) as amount')
            ->groupBy('product_id', 'product_name')->get()
            ->groupBy(fn ($row) => $row->product_id ? "id:{$row->product_id}" : $row->product_name)
            ->map(fn ($rows) => [
                'label' => $productNames[$rows->first()->product_id] ?? $rows->first()->product_name,
                'amount' => (float) $rows->sum('amount'),
            ]);
        $catalogVarieties = Product::query()->where('category', 'seedlings')->where('is_active', true)
            ->pluck('name', 'id')->mapWithKeys(fn (string $name, int $id) => [
                "id:{$id}" => ['label' => $name, 'amount' => 0.0],
            ]);
        $varieties = $varieties->union($catalogVarieties)->sortByDesc('amount')->values()->all();

        $carrierNames = Carrier::query()->pluck('name', 'id')->all();
        $carrierOrders = (clone $delivered)->whereIn('carrier_id', array_keys($carrierNames));
        $charts = [
            'Đơn đã giao theo nguồn' => [$chart($delivered, 'channel', 'COUNT(*)', Order::CHANNELS, self::CHANNEL_COLORS), 'đơn'],
            'Thành tiền theo nguồn' => [$chart($delivered, 'channel', 'SUM(subtotal)', Order::CHANNELS, self::CHANNEL_COLORS), '₫'],
            'Đơn đã giao theo nhà xe' => [$chart($carrierOrders, 'carrier_id', 'COUNT(*)', $carrierNames), 'đơn'],
            'Đơn đã giao theo tỉnh' => [$chart($delivered, 'province_code', 'COUNT(*)', OrderAddresses::options('province')), 'đơn'],
            'Đơn đã giao theo nhóm khách' => [$chart($delivered, 'customer_type', 'COUNT(*)', Order::CUSTOMER_TYPES), 'đơn'],
            'Đơn đã giao theo nhân viên' => [$chart($delivered, 'staff_member_id', 'COUNT(*)', StaffMember::withTrashed()->pluck('name', 'id')->all()), 'đơn'],
        ];

        $dailyTotals = (clone $delivered)->toBase()
            ->selectRaw('delivery_date as report_date, SUM(subtotal) as amount')
            ->groupByRaw('delivery_date')
            ->orderBy('report_date')->pluck('amount', 'report_date');

        $start = Carbon::parse($this->from);
        $end = Carbon::parse($this->until);
        $monthly = $start->diffInDays($end) > 92;
        $totals = $monthly
            ? $dailyTotals->groupBy(fn ($amount, $date) => substr($date, 0, 7))->map(fn ($group) => $group->sum())
            : $dailyTotals;
        $date = $monthly ? $start->copy()->startOfMonth() : $start->copy();
        $line = [];
        if ($dailyTotals->isNotEmpty()) {
            // Missing dates must appear at zero rather than being joined across gaps.
            while ($date->lte($end)) {
                $line[] = [
                    'label' => $date->format($monthly ? 'm/Y' : 'd/m/Y'),
                    'amount' => (float) ($totals[$date->format($monthly ? 'Y-m' : 'Y-m-d')] ?? 0),
                ];
                $monthly ? $date->addMonth() : $date->addDay();
            }
        }

        return [
            'invalidPeriod' => false,
            'presets' => $this->periodPresets(),
            'metrics' => $metrics,
            'charts' => $charts,
            'varieties' => $varieties,
            'line' => $line,
            'monthly' => $monthly,
        ];
    }
}
