<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'phone', 'email', 'address', 'customer_type', 'province_code', 'district_code', 'ward_code', 'acquisition_channel'];

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            if (blank($customer->phone) || $customer->getRawOriginal('customer_type') === Order::WALK_IN) {
                $customer->customer_type = Order::WALK_IN;
            }
        });
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return preg_replace('/^(?:0084|84)(?=\d{9}$)/', '0', $digits);
    }

    public function favorites()
    {
        return $this->belongsToMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function calls()
    {
        return $this->hasMany(CustomerCall::class);
    }

    public function messengerContacts()
    {
        return $this->hasMany(MessengerContact::class);
    }
}
