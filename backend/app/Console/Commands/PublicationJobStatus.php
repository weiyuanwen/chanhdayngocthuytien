<?php

namespace App\Console\Commands;

use App\Models\StorefrontPublicationJob;
use App\Support\PublicationService;
use Illuminate\Console\Command;

class PublicationJobStatus extends Command
{
    protected $signature = 'content:publication-job {id? : Publication job number} {--list-approved : List only approved jobs} {--mark-built= : SHA-256 after the local build passed}';

    protected $description = 'Read an approved publication or attest a completed local build. Never deploys.';

    public function handle(): int
    {
        if ($this->option('list-approved')) {
            $items = StorefrontPublicationJob::query()->where('status', 'approved')->orderBy('id')->pluck('id')->all();
            $this->line(json_encode(['approved_ids' => $items], JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }
        $id = $this->argument('id');
        if (! $id || ! ctype_digit((string) $id)) {
            return self::FAILURE;
        }
        $job = StorefrontPublicationJob::find($id);
        if (! $job) {
            return self::FAILURE;
        }
        if ($hash = $this->option('mark-built')) {
            try {
                PublicationService::markBuilt($job, (string) $hash);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
            $this->info('Local build marked successful; deployment still requires review.');

            return self::SUCCESS;
        }
        if ($job->status !== 'approved') {
            return self::FAILURE;
        }
        $this->line(json_encode([
            'id' => $job->id, 'status' => $job->status,
            'candidate_path' => $job->candidate_path,
            'candidate_sha256' => $job->candidate_sha256,
            'previous_sha256' => $job->previous_sha256,
            'allow_removals' => (bool) $job->allow_removals,
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
