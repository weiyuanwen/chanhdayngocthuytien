<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;

/** The bearer token shared by the Banana One endpoints. */
trait AuthorizesExtension
{
    private function authorizeExtension(Request $request): void
    {
        $token = config('services.messenger.sync_token');
        abort_unless(is_string($token) && $token !== '', 503);
        abort_unless(hash_equals($token, $request->bearerToken() ?? ''), 401);
    }
}
