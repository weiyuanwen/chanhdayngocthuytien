<?php

namespace App\Support;

use App\Models\StorefrontPublicationJob;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicationService
{
    public static function createCandidate(User $requester, string $inputFile): StorefrontPublicationJob
    {
        if (! AdminPermission::allows($requester, 'articles')) {
            throw ValidationException::withMessages(['snapshot' => 'Không có quyền đề xuất phát hành.']);
        }
        if (! preg_match('~^storefront-releases/uploads/[a-zA-Z0-9/_-]+\\.json$~D', $inputFile)
            || ! Storage::disk('local')->exists($inputFile)
            || Storage::disk('local')->size($inputFile) > 12 * 1024 * 1024) {
            throw ValidationException::withMessages(['snapshot' => 'Snapshot phải là tệp JSON hợp lệ, tối đa 12 MB.']);
        }
        $input = Storage::disk('local')->path($inputFile);
        $source = file_get_contents($input);
        try {
            $previous = json_decode($source, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw ValidationException::withMessages(['snapshot' => 'Snapshot JSON không hợp lệ.']);
        }
        if (! is_array($previous['records'] ?? null) || ! is_array($previous['categories'] ?? null)) {
            throw ValidationException::withMessages(['snapshot' => 'Snapshot thiếu danh sách nội dung hoặc danh mục.']);
        }
        $job = StorefrontPublicationJob::create([
            'request_id' => (string) Str::uuid(), 'requested_by' => $requester->id,
            'status' => 'processing', 'previous_sha256' => hash('sha256', $source),
        ]);
        $candidate = 'storefront-releases/candidate-admin-'.$job->id.'-'.$job->request_id.'.json';
        $path = Storage::disk('local')->path($candidate);
        try {
            $exit = Artisan::call('content:export-storefront', ['snapshot' => $input, 'output' => $path]);
            if ($exit !== 0 || ! is_file($path)) {
                throw new \RuntimeException('Không thể xuất candidate: '.Artisan::output());
            }
            $raw = file_get_contents($path);
            $next = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($next['records'] ?? null)) {
                throw new \RuntimeException('Candidate không hợp lệ.');
            }
            $before = collect($previous['records'])->keyBy(fn ($r) => ($r['kind'] ?? '').':'.($r['slug'] ?? ''));
            $after = collect($next['records'])->keyBy(fn ($r) => ($r['kind'] ?? '').':'.($r['slug'] ?? ''));
            $summary = [
                'added' => $after->keys()->diff($before->keys())->values()->all(),
                'removed' => $before->keys()->diff($after->keys())->values()->all(),
                'updated' => $after->keys()->intersect($before->keys())->filter(fn ($key) => json_encode($after[$key]) !== json_encode($before[$key]))->values()->all(),
                'media_count' => count($next['media'] ?? []),
                'redirect_count' => count($next['redirects'] ?? []),
            ];
            $job->update(['status' => 'review', 'candidate_path' => $candidate,
                'candidate_sha256' => hash('sha256', $raw),
                'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'completed_at' => now()]);
        } catch (\Throwable $error) {
            $job->update(['status' => 'failed', 'error_message' => mb_substr($error->getMessage(), 0, 1500), 'completed_at' => now()]);
        }

        return $job->refresh();
    }

    public static function approve(StorefrontPublicationJob $job, User $approver, string $sha, bool $allowRemovals = false): void
    {
        if (AdminPermission::role($approver) !== 'admin') {
            throw ValidationException::withMessages(['confirm_sha' => 'Chỉ quản trị viên được duyệt bản phát hành.']);
        }
        $job->refresh();
        if ($job->status !== 'review' || ! hash_equals((string) $job->candidate_sha256, $sha)) {
            throw ValidationException::withMessages(['confirm_sha' => 'SHA-256 không khớp bản cần duyệt.']);
        }
        if (! $job->candidate_path || ! Storage::disk('local')->exists($job->candidate_path)
           || hash_file('sha256', Storage::disk('local')->path($job->candidate_path)) !== $sha) {
            throw ValidationException::withMessages(['confirm_sha' => 'Candidate đã thay đổi hoặc không còn tồn tại.']);
        }
        $summary = json_decode((string) $job->summary, true);
        if (count($summary['removed'] ?? []) > 0 && ! $allowRemovals) {
            throw ValidationException::withMessages(['confirm_sha' => 'Có nội dung bị xóa; phải xác nhận cho phép gỡ nội dung.']);
        }
        $job->update(['status' => 'approved', 'approved_by' => $approver->id,
            'approved_at' => now(), 'allow_removals' => $allowRemovals]);
    }

    public static function markBuilt(StorefrontPublicationJob $job, string $sha): void
    {
        $job->refresh();
        if ($job->status !== 'approved' || ! hash_equals((string) $job->candidate_sha256, $sha)) {
            throw new \RuntimeException('Publication approval is no longer valid.');
        }
        $job->update(['status' => 'built', 'completed_at' => now()]);
    }
}
