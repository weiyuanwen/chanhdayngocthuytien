<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What Banana One's Zalo CRM knows about a customer. customers.name is never changed from here. */
class ZaloContact extends Model
{
    protected $fillable = ['customer_id', 'zalo_name', 'avatar_url', 'zalo_account_name'];

    protected $casts = ['last_sent_at' => 'datetime', 'blocked_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    // A retried call (same attempt) lands twice without double-counting. A block set meanwhile (the customer asked not
    // to be messaged) is kept: only unblock() lifts it.
    public function markSent(string $attemptId, ?string $message, ?string $messageKey): void
    {
        if ($this->last_sent_attempt_id === $attemptId) {
            return;
        }
        $this->forceFill(['sent_count' => $this->sent_count + 1, 'last_sent_at' => now(), 'last_sent_message' => $message,
            'last_sent_message_key' => $messageKey, 'last_sent_attempt_id' => $attemptId])->save();
    }

    public function block(string $reason): void
    {
        $this->forceFill(['blocked_at' => now(), 'blocked_reason' => $reason])->save();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null, 'blocked_reason' => null])->save();
    }
}
