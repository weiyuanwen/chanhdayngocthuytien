<?php

namespace App\Console\Commands;

use App\Support\EditorialReviewFingerprint as Fingerprint;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class ApplyEditorialReview extends Command
{
    protected $signature = 'seo:apply-editorial-review {--apply : Write the reviewed article changes and redirects}';

    protected $description = 'Check or apply the December editorial review without overwriting changed articles';

    public function handle(): int
    {
        $patch = json_decode(file_get_contents(database_path('data/editorial-review-20261223.json')), true, 512, JSON_THROW_ON_ERROR);
        $apply = (bool) $this->option('apply');

        try {
            $result = DB::transaction(function () use ($patch, $apply) {
                $pending = [];
                $conflicts = [];
                foreach ($patch['articles'] as $entry) {
                    $row = DB::table('articles')->where('slug', $entry['slug'])->whereNull('deleted_at')->lockForUpdate()->first();
                    if (! $row) {
                        $conflicts[] = $entry['slug'].' (missing)';
                        continue;
                    }
                    $hash = Fingerprint::hash((array) $row);
                    if (hash_equals($entry['after'], $hash)) {
                        continue;
                    }
                    if (! hash_equals($entry['before'], $hash)) {
                        $fields = [];
                        foreach (Fingerprint::fieldHashes((array) $row) as $field => $fieldHash) {
                            if (isset($entry['before_fields'][$field]) && ! hash_equals($entry['before_fields'][$field], $fieldHash)) {
                                $fields[] = $field;
                            }
                        }
                        $conflicts[] = $entry['slug'].' (changed'.($fields ? ': '.implode(', ', $fields) : '').')';
                        continue;
                    }
                    if (array_diff(array_keys($entry['changes']), Fingerprint::WRITABLE)
                        || ! hash_equals($entry['after'], Fingerprint::hash(array_replace((array) $row, $entry['changes'])))) {
                        throw new RuntimeException('Invalid patch for '.$entry['slug']);
                    }
                    $pending[] = [$row->id, $entry['changes']];
                }

                $redirects = [];
                foreach ($patch['redirects'] as $redirect) {
                    $existing = DB::table('content_redirects')->where('source_path', $redirect['source'])->lockForUpdate()->first();
                    if ($existing && $existing->destination_path !== $redirect['destination']) {
                        $conflicts[] = $redirect['source'].' (redirect changed)';
                    } elseif (! $existing) {
                        $redirects[] = $redirect;
                    }
                }
                if ($conflicts) {
                    throw new RuntimeException("No changes applied. Resolve these conflicts first:\n".implode("\n", $conflicts));
                }

                if ($apply) {
                    foreach ($pending as [$id, $changes]) {
                        if (array_diff(array_keys($changes), Fingerprint::WRITABLE)) {
                            throw new RuntimeException('Unexpected article field in patch.');
                        }
                        DB::table('articles')->where('id', $id)->update($changes + ['updated_at' => now()]);
                    }
                    foreach ($redirects as $redirect) {
                        DB::table('content_redirects')->insert([
                            'source_path' => $redirect['source'],
                            'destination_path' => $redirect['destination'],
                            'reason' => $redirect['reason'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                return [count($pending), count($redirects)];
            });

            $this->info(($apply ? 'Applied' : 'Dry run') . ": {$result[0]} articles, {$result[1]} redirects.");

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
