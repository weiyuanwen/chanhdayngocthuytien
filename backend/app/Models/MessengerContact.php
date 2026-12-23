<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessengerContact extends Model
{
    use SoftDeletes;

    // phone and customer_id are deliberately not fillable: only assignPhone() may change them.
    protected $fillable = ['facebook_account_name', 'conversation_id', 'contact_name', 'conversation_url', 'first_seen_at', 'last_seen_at', 'last_message_at', 'last_message_label'];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'last_message_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignPhone(?string $phone): void
    {
        $phone = Customer::normalizePhone((string) $phone);
        $customer = null;

        if ($phone !== '') {
            // customers.phone is unique across soft-deleted rows, so a hidden customer is reused, not duplicated.
            $customer = Customer::withTrashed()->firstOrCreate(
                ['phone' => $phone],
                ['name' => $this->contact_name, 'acquisition_channel' => 'facebook'],
            );
            if ($customer->trashed()) {
                $customer->restore();
            }
        }

        $this->forceFill(['phone' => $phone ?: null, 'customer_id' => $customer?->id])->save();
    }
}
