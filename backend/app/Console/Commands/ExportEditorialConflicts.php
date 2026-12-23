<?php

namespace App\Console\Commands;

use App\Support\EditorialReviewFingerprint as Fingerprint;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ExportEditorialConflicts extends Command
{
    protected $signature = 'seo:export-editorial-conflicts';

    protected $description = 'Export only conflicting editorial records to a private file for review';

    public function handle(): int
    {
        $patch = json_decode(file_get_contents(database_path('data/editorial-review-20261223.json')), true, 512, JSON_THROW_ON_ERROR);
        $rows = DB::table('articles')->whereNull('deleted_at')
            ->whereIn('slug', array_column($patch['articles'], 'slug'))->get()->keyBy('slug');
        $articles = [];
        foreach ($patch['articles'] as $entry) {
            $row = $rows->get($entry['slug']);
            if (! $row) {
                $articles[] = ['slug' => $entry['slug'], 'missing' => true];
                continue;
            }
            $hash = Fingerprint::hash((array) $row);
            if (hash_equals($entry['before'], $hash) || hash_equals($entry['after'], $hash)) {
                continue;
            }
            $articles[] = [
                'slug' => $entry['slug'],
                'fields' => array_intersect_key((array) $row, array_flip(Fingerprint::FIELDS)),
            ];
        }

        $redirects = [];
        $existing = DB::table('content_redirects')->whereIn('source_path', array_column($patch['redirects'], 'source'))->get()->keyBy('source_path');
        foreach ($patch['redirects'] as $redirect) {
            $row = $existing->get($redirect['source']);
            if ($row && $row->destination_path !== $redirect['destination']) {
                $redirects[] = ['source' => $redirect['source'], 'destination' => $row->destination_path];
            }
        }

        if (! $articles && ! $redirects) {
            $this->info('No conflicts to export.');

            return self::SUCCESS;
        }

        $directory = storage_path('app/private');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Cannot create private export directory.');
        }
        $path = $directory.'/seo-editorial-conflicts-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
        $payload = json_encode(['version' => 1, 'articles' => $articles, 'redirects' => $redirects],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        $mask = umask(0077);
        try {
            $stream = fopen($path, 'x');
            if (! $stream) {
                throw new RuntimeException('Cannot create private export file.');
            }
            try {
                if (fwrite($stream, $payload) !== strlen($payload)) {
                    throw new RuntimeException('Incomplete export.');
                }
            } finally {
                fclose($stream);
            }
        } finally {
            umask($mask);
        }

        $this->info('Exported '.count($articles).' articles and '.count($redirects).' redirects to '.$path);
        $this->info('Database unchanged. Review the file before sharing it securely.');

        return self::SUCCESS;
    }
}
