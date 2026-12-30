<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Rules\PhoneNumber;
use App\Services\OrderAddresses;
use App\Services\OrderCustomer;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

final class QuickOrderAction
{
    public static function make(): Action
    {
        [$province, $district, $ward] = OrderForm::addressFields(salesAreaOnly: true);

        return Action::make('quickOrder')
            ->label('Tạo đơn hàng nhanh')
            ->icon(Heroicon::OutlinedBolt)
            ->color('success')
            ->visible(fn (): bool => OrderResource::canCreate())
            ->modalHeading('Tạo đơn hàng nhanh')
            ->modalDescription('Giá lấy theo danh mục sản phẩm. Giá chốt khác, nhà xe và tiền cọc có thể bổ sung sau khi mở lại đơn.')
            ->modalSubmitActionLabel('Tạo đơn')
            ->modalWidth(Width::TwoExtraLarge)
            ->extraModalWindowAttributes(['class' => 'ntt-quick-order'])
            ->schema([Grid::make(['default' => 2])->schema([
                TextInput::make('customer_name')->label('Tên khách hàng')->required()->maxLength(255)->autofocus(),
                TextInput::make('phone')->label('Số điện thoại')->tel()->maxLength(30)->rule(new PhoneNumber)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Customer::normalizePhone($state) : null)
                    ->hintIcon(Heroicon::OutlinedInformationCircle, 'Để trống số điện thoại nếu đây là khách vãng lai.'),
                Select::make('product_id')->label('Giống')->required()->native(false)->columnSpanFull()
                    ->options(fn (): array => Product::query()->where('is_active', true)->orderBy('name')->get()
                        ->mapWithKeys(fn (Product $product): array => [
                            $product->id => OrderForm::shortProductName($product->name).' – '.number_format((int) $product->price, 0, ',', '.').' ₫/thùng',
                        ])->all()),
                // The date and time need more room than the box count on a phone.
                Grid::make(['default' => 5, 'md' => 2])->columnSpanFull()->schema([
                    TextInput::make('quantity')->label(new HtmlString('<span class="ntt-hide-on-mobile">Số lượng (thùng)</span><span class="ntt-only-mobile">Số thùng</span>'))->validationAttribute('số lượng')->numeric()->default(1)->minValue(0.01)->maxValue(999999)->step(0.01)->required()
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    DateTimePicker::make('ordered_at')->label('Ngày lên đơn')->seconds(false)->default(fn () => now())
                        ->maxDate(fn () => now()->endOfDay())->required()
                        ->columnSpan(['default' => 3, 'md' => 1]),
                ]),
                Grid::make(['default' => 2, 'md' => 3])->columnSpanFull()->schema([
                    $province, $district, $ward->columnSpan(['default' => 2, 'md' => 1]),
                ]),
                Textarea::make('address')->label('Địa chỉ cụ thể')->rows(2)->required()->columnSpanFull(),
            ])])
            ->action(function (array $data): void {
                $order = self::create($data);

                Notification::make()->success()->title('Đã tạo đơn #'.$order->id.' cho '.$order->customer_name)
                    ->actions([Action::make('edit')->label('Mở đơn để bổ sung')->url(OrderResource::getUrl('edit', ['record' => $order]))])
                    ->send();
            });
    }

    private static function create(array $data): Order
    {
        $product = Product::query()->where('is_active', true)->findOrFail($data['product_id']);
        $price = (int) $product->price;
        $orderedAt = Carbon::parse($data['ordered_at']);
        $order = app(OrderAddresses::class)->normalizeForSave([
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'],
            'province_code' => $data['province_code'] ?? null,
            'district_code' => $data['district_code'] ?? null,
            'ward_code' => $data['ward_code'] ?? null,
        ]);

        return DB::transaction(function () use ($order, $data, $orderedAt, $product, $price): Order {
            $record = new Order(array_replace($order, OrderCustomer::link($order), [
                'status' => 'pending_confirmation',
                'payment_method' => 'cash',
                'subtotal' => (int) round($price * (float) $data['quantity']),
                'closed_date' => $orderedAt->toDateString(),
            ]));
            // The order list and dashboard go by created_at, so it carries the order time that was entered.
            $record->created_at = $orderedAt;
            $record->save();
            $record->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name,
                'unit_price' => $price, 'quantity' => $data['quantity'],
            ]);

            return $record;
        });
    }
}
