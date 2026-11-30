<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'phone', 'email', 'address', 'customer_type', 'province_code', 'district_code', 'ward_code', 'acquisition_channel'];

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
}
