<?php

namespace App\Support;

use App\Models\ContentRedirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RedirectManager
{
    public static function normalize(string $path): string
    {
        if (! preg_match('~^/[a-z0-9/-]+$~D', $path) || str_contains($path, '//') || str_contains($path, '..')) {
            throw ValidationException::withMessages(['slug' => 'Invalid redirect path']);
        }

        return rtrim($path, '/') ?: '/';
    }

    public static function record(string $from, string $to, ?int $userId = null): void
    {
        $from = self::normalize($from);
        $to = self::normalize($to);
        if ($from === $to) {
            return;
        }
        DB::transaction(function () use ($from, $to, $userId) {
            $existing = ContentRedirect::query()->where('source_path', $from)->lockForUpdate()->first();
            // A published URL cannot be recycled for a different destination.
            if ($existing && $existing->destination_path !== $to) {
                throw ValidationException::withMessages(['slug' => 'Redirect source is already assigned to another destination.']);
            }
            $seen = [$from => true];
            $cursor = $to;
            for ($i = 0; $i < 25; $i++) {
                if (isset($seen[$cursor])) {
                    throw ValidationException::withMessages(['slug' => 'Redirect cycle detected.']);
                }
                $seen[$cursor] = true;
                $next = ContentRedirect::query()->where('source_path', $cursor)->value('destination_path');
                if (! $next) {
                    break;
                }
                $cursor = $next;
            }
            if (count($seen) > 25) {
                throw ValidationException::withMessages(['slug' => 'Redirect chain too long.']);
            }
            if (! $existing) {
                ContentRedirect::query()->create([
                    'source_path' => $from, 'destination_path' => $to, 'reason' => 'slug_change', 'created_by' => $userId,
                ]);
            }
            // Collapse historical chains so old URLs take exactly one redirect.
            ContentRedirect::query()->where('destination_path', $from)->update(['destination_path' => $to]);
        });
    }
}
