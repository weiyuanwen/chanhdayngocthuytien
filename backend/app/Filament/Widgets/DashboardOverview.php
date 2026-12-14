<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Consultations\ConsultationResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ConsultationRequest;
use App\Models\Customer;
use App\Models\Order;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class DashboardOverview extends Widget
{
    use WithPagination;

    protected static ?int $sort = -2;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.dashboard-overview';

    public string $phone = '';

    #[Locked]
    public string $searchedPhone = '';

    public static function canView(): bool
    {
        return OrderResource::canViewAny() || ConsultationResource::canViewAny();
    }

    public function searchPhone(): void
    {
        abort_unless(OrderResource::canViewAny(), 403);
        $this->resetValidation();
        $this->searchedPhone = '';
        $phone = Customer::normalizePhone($this->phone);
        if (strlen($this->phone) > 40 || ! preg_match('/^\d{9,15}$/D', $phone)) {
            $this->addError('phone', 'Nhập số điện thoại đầy đủ, ví dụ 0987 358 181.');

            return;
        }

        $this->searchedPhone = $phone;
        $this->resetPage('orderHistoryPage');
    }

    protected function getViewData(): array
    {
        $canSeeOrders = OrderResource::canViewAny();
        $canSeeConsultations = ConsultationResource::canViewAny();
        $customer = $orders = $summary = null;
        $month = now(config('app.timezone'))->startOfMonth();

        if ($canSeeOrders) {
            $start = $month->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();
            $summary = Order::query()->delivered()->where(function ($query) use ($start, $end): void {
                $query->whereBetween('delivery_date', [$start, $end])
                    ->orWhere(fn ($query) => $query->whereNull('delivery_date')
                        ->whereBetween('created_at', ["{$start} 00:00:00", "{$end} 23:59:59"]));
            })->selectRaw('COUNT(*) AS delivered_count, COALESCE(SUM(subtotal), 0) AS delivered_total, COALESCE(SUM(deposit), 0) AS deposits')->first();

            if ($this->searchedPhone !== '') {
                $phone = $this->searchedPhone;
                $customer = Customer::query()->where('phone', $phone)->first();
                $variants = [$phone];
                if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
                    $variants = [...$variants, '+84'.substr($phone, 1), '84'.substr($phone, 1), '0084'.substr($phone, 1)];
                }
                $orders = Order::query()->where(function ($query) use ($customer, $variants): void {
                    $query->whereIn('phone', $variants);
                    if ($customer) {
                        $query->orWhere('customer_id', $customer->id);
                    }
                })->latest('created_at')->latest('id')->paginate(10, pageName: 'orderHistoryPage');
            }
        }

        return [
            'canSeeOrders' => $canSeeOrders,
            'canSeeConsultations' => $canSeeConsultations,
            'customer' => $customer,
            'customerUrl' => $customer && CustomerResource::canEdit($customer) ? CustomerResource::getUrl('edit', ['record' => $customer]) : null,
            'orders' => $orders,
            'summary' => $summary,
            'websiteOrders' => $canSeeOrders
                ? Order::query()->where('channel', 'website')->with('items')->latest('created_at')->latest('id')->limit(5)->get()
                : collect(),
            'month' => $month->format('m/Y'),
            'consultations' => $canSeeConsultations ? ConsultationRequest::query()->latest('created_at')->latest('id')->limit(5)->get() : collect(),
        ];
    }
}
