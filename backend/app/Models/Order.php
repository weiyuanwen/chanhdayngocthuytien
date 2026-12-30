<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id', 'customer_name', 'phone', 'email', 'address', 'note', 'status', 'subtotal', 'payment_method',
        'confirmed_at', 'request_id', 'request_hash', 'delivery_date', 'closed_date', 'province_code', 'district_code',
        'ward_code', 'carrier', 'carrier_id', 'salesperson', 'staff_member_id', 'deliverer_id', 'channel', 'customer_type', 'deposit',
        'received_amount', 'shipping_fee', 'deposit_note', 'submitted_via_order_api', 'import_key', 'import_values',
    ];

    public const STATUSES = [
        'pending_confirmation' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị',
        'shipping' => 'Đang giao', 'completed' => 'Đã giao', 'cancelled' => 'Đã hủy', 'returned' => 'Hoàn hàng',
    ];

    public const CHANNELS = [
        'facebook' => 'Facebook', 'zalo' => 'Zalo', 'youtube' => 'YouTube', 'website' => 'Website',
        'hotline' => 'Hotline', 'direct' => 'Trực tiếp', 'multi' => 'Nhiều nguồn', 'other' => 'Khác',
    ];

    public const WALK_IN = 'walk_in';

    public const CUSTOMER_TYPES = [
        self::WALK_IN => 'Khách vãng lai',
        'new' => 'Khách mới', 'returning' => 'Khách cũ', 'dealer' => 'Đại lý', 'partner' => 'Cộng tác viên',
    ];

    protected function casts(): array
    {
        return [
            'submitted_via_order_api' => 'boolean',
            'subtotal' => 'integer', 'confirmed_at' => 'datetime', 'delivery_date' => 'date',
            'closed_date' => 'date', 'deposit' => 'integer', 'received_amount' => 'integer', 'shipping_fee' => 'integer', 'import_values' => 'array',
        ];
    }

    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusEvents()
    {
        return $this->hasMany(OrderStatusEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function shippingCarrier()
    {
        return $this->belongsTo(Carrier::class, 'carrier_id')->withTrashed();
    }

    public function staffMember()
    {
        return $this->belongsTo(StaffMember::class)->withTrashed();
    }

    public function deliverer()
    {
        return $this->belongsTo(StaffMember::class, 'deliverer_id')->withTrashed();
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order): void {
            $order->phone ??= '';
            if (blank($order->phone) || $order->getRawOriginal('customer_type') === self::WALK_IN) {
                $order->customer_type = self::WALK_IN;
                $order->customer_id = null;
            }


            if ($order->isDirty('staff_member_id')) {
                $order->salesperson = $order->staff_member_id ? $order->staffMember()->value('name') : null;
            }
            if ($order->isDirty('carrier_id')) {
                $order->carrier = $order->carrier_id ? $order->shippingCarrier()->value('name') : null;
            }
        });
    }
}
