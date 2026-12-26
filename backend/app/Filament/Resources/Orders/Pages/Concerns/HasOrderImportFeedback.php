<?php

namespace App\Filament\Resources\Orders\Pages\Concerns;

use App\Filament\Resources\Orders\OrderResource;
use App\Services\HistoricalCustomerOrderImport;
use App\Services\OrderCsvImport;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Locked;
use RuntimeException;

trait HasOrderImportFeedback
{
    /**
     * A chunk stops after whichever limit is hit first: this many seconds of work
     * (the real safety net — keeps each request well under any hosting's timeout
     * no matter how slow a given row is) or this many rows (a sane upper bound).
     */
    private const IMPORT_TIME_BUDGET_SECONDS = 8.0;

    private const IMPORT_ROW_CAP = 1000;

    #[Locked]
    public ?string $orderImportError = null;

    #[Locked]
    public ?array $orderImportResult = null;

    #[Locked]
    public ?string $orderImportPath = null;

    #[Locked]
    public ?string $orderImportFormat = null;

    #[Locked]
    public int $orderImportOffset = 0;

    #[Locked]
    public bool $orderImportRunning = false;

    public function runOrderImportChunk(): void
    {
        abort_unless(OrderResource::canCreate(), 403);
        if (! $this->orderImportRunning || $this->orderImportPath === null) {
            return;
        }

        try {
            $result = $this->orderImportFormat === 'old'
                ? app(HistoricalCustomerOrderImport::class)->run($this->orderImportPath, offset: $this->orderImportOffset, limit: self::IMPORT_ROW_CAP, timeBudget: self::IMPORT_TIME_BUDGET_SECONDS)
                : app(OrderCsvImport::class)->run($this->orderImportPath, offset: $this->orderImportOffset, limit: self::IMPORT_ROW_CAP, timeBudget: self::IMPORT_TIME_BUDGET_SECONDS);
        } catch (QueryException $exception) {
            report($exception);
            $this->orderImportError = 'Không lưu được dữ liệu. Lần nhập đã được hủy.';
            $this->finishOrderImport();

            return;
        } catch (RuntimeException $exception) {
            $this->orderImportError = $exception->getMessage();
            $this->finishOrderImport();

            return;
        }

        $nextOffset = $result['next_offset'];
        unset($result['next_offset']);

        $this->orderImportResult = $this->orderImportResult === null ? $result : [
            'total' => $this->orderImportResult['total'] + $result['total'],
            'created' => $this->orderImportResult['created'] + $result['created'],
            'failed' => $this->orderImportResult['failed'] + $result['failed'],
            'skipped' => $this->orderImportResult['skipped'] + $result['skipped'],
            'errors' => array_slice([...$this->orderImportResult['errors'], ...$result['errors']], 0, 100),
        ];

        if ($nextOffset === null) {
            $this->finishOrderImport();

            return;
        }

        $this->orderImportOffset = $nextOffset;
    }

    private function finishOrderImport(): void
    {
        if ($this->orderImportPath !== null) {
            @unlink($this->orderImportPath);
        }
        $this->orderImportRunning = false;
        $this->orderImportPath = null;
    }
}
