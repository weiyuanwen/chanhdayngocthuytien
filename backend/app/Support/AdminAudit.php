<?php

namespace App\Support;

use App\Models\AdminAuditEntry;
use App\Models\ArticleCategoryAssignment;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

final class AdminAudit
{
    public static function register(): void
    {
        foreach (['created', 'updated', 'deleted', 'restored'] as $action) {
            Event::listen("eloquent.{$action}: App\\Models\\*", function (string $event, array $payload) use ($action): void {
                $record = $payload[0];
                $actor = auth()->user();
                if (! $record instanceof Model || $record instanceof AdminAuditEntry || ! $actor instanceof User) {
                    return;
                }

                $before = [];
                $after = [];
                if ($action === 'updated') {
                    $after = array_diff_key($record->getChanges(), array_flip(['updated_at', 'remember_token']));
                    if ($after === [] || array_keys($after) === ['deleted_at']) {
                        return;
                    }
                    $before = array_intersect_key($record->getRawOriginal(), $after);
                } elseif ($action === 'created') {
                    $after = $record->getAttributes();
                } else {
                    $before = $record->getRawOriginal();
                    if ($action === 'restored') {
                        $after = $record->getAttributes();
                    }
                }

                self::write($actor, $action, $record, $before, $after);
            });
        }

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                self::write($event->user, 'login');
            }
        });
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                self::write($event->user, 'logout');
            }
        });
    }

    public static function write(User $actor, string $action, ?Model $record = null, array $before = [], array $after = []): void
    {
        AdminAuditEntry::create([
            'actor_id' => $actor->getKey(),
            'actor_name' => $actor->name,
            'action' => $action,
            'subject_type' => $record ? class_basename($record) : null,
            'subject_key' => $record instanceof ArticleCategoryAssignment
                ? (string) $record->article_id
                : $record?->getKey(),
            'before' => self::redact($before),
            'after' => self::redact($after),
        ]);
    }

    private static function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (preg_match('/password|token|secret|credential|pagespeed_key|api_key|private_key|access_key/i', (string) $key)) {
                $values[$key] = '[Đã ẩn]';
            } elseif (is_array($value)) {
                $values[$key] = self::redact($value);
            } elseif (is_string($value) && in_array(substr(ltrim($value), 0, 1), ['{', '['], true)) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    $values[$key] = self::redact($decoded);
                }
            }
        }

        return $values;
    }
}
