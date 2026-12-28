<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessengerContact extends Model
{
    use SoftDeletes;

    // phone and customer_id are deliberately not fillable: only assignPhone() may change them.
    protected $fillable = ['facebook_account_name', 'conversation_id', 'contact_name', 'conversation_url', 'first_seen_at', 'last_seen_at', 'last_message_at', 'last_message_label'];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'last_message_at' => 'datetime', 'last_sent_at' => 'datetime', 'blocked_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // last_sent_attempt_id lets a retried mark-sent call (same attempt) land twice without double-counting.
    public function markSent(string $attemptId, ?string $message = null, ?string $messageKey = null): void
    {
        if ($this->last_sent_attempt_id === $attemptId) {
            return;
        }
        $this->forceFill(['sent_count' => $this->sent_count + 1, 'last_sent_at' => now(), 'last_sent_message' => $message, 'last_sent_message_key' => $messageKey, 'last_sent_attempt_id' => $attemptId, 'blocked_at' => null, 'blocked_reason' => null])->save();
    }

    public function markBlocked(string $reason): void
    {
        $this->forceFill(['blocked_at' => now(), 'blocked_reason' => $reason])->save();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null, 'blocked_reason' => null])->save();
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
