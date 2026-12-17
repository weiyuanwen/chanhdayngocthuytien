<?php

namespace App\Support;

final class ConsultationDeletion
{
    private const SESSION_KEY = 'consultation_delete_unlock';

    public static function unlock(string $code): bool
    {
        $hash = config('consultations.delete_unlock_hash');
        if (! AdminPermission::allows(auth()->user(), 'consultations') || ! is_string($hash)
            || ! hash_equals($hash, hash('sha256', $code))) {
            return false;
        }

        session()->put(self::SESSION_KEY, [
            'user_id' => (string) auth()->id(),
            'expires_at' => now()->addMinutes(config('consultations.delete_unlock_minutes', 15))->timestamp,
        ]);

        return true;
    }

    public static function allowed(): bool
    {
        $unlock = session(self::SESSION_KEY);
        return auth()->check() && AdminPermission::allows(auth()->user(), 'consultations')
            && is_array($unlock) && ($unlock['user_id'] ?? null) === (string) auth()->id()
            && ($unlock['expires_at'] ?? 0) > now()->timestamp;
    }

    public static function lock(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
