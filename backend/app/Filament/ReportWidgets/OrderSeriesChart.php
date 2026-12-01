<?php

namespace App\Filament\ReportWidgets;

use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Locked;

class OrderSeriesChart extends ChartWidget
{
    private const SERIES_PALETTE = [
        '#479789', '#7B83BA', '#DA9C76', '#A8658E', '#6B9CBD', '#CAAD60',
        '#788C69', '#C87C77', '#776EAA', '#659C9E', '#AB8868', '#788592',
    ];

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    #[Locked]
    public string $kind = 'bar';

    #[Locked]
    public string $title = '';

    #[Locked]
    public string $unit = '';

    #[Locked]
    public array $series = [];

    protected function getType(): string
    {
        return match ($this->kind) {
            'line' => 'line',
            'pie' => 'pie',
            default => 'bar',
        };
    }

    public function getHeading(): string
    {
        return $this->title;
    }

    protected function getData(): array
    {
        if ($this->series === []) {
            return [];
        }

        $line = $this->getType() === 'line';
        $pie = $this->getType() === 'pie';
        $categoryColors = [];
        if (! $line) {
            foreach (array_values($this->series) as $index => $row) {
                $categoryColors[] = $row['color'] ?? self::SERIES_PALETTE[$index % count(self::SERIES_PALETTE)];
            }
        }

        return [
            'labels' => array_column($this->series, 'label'),
            'datasets' => [[
                'label' => $this->unit,
                'data' => array_column($this->series, 'amount'),
                'borderColor' => $line ? '#1871A6' : ($pie ? 'rgba(255, 255, 255, 0.85)' : $categoryColors),
                'backgroundColor' => $line ? 'rgba(24, 113, 166, 0.12)' : $categoryColors,
                'fill' => $line,
                'tension' => 0.25,
                'pointRadius' => count($this->series) < 45 ? 3 : 0,
                'borderWidth' => $pie || $line ? 2 : 0,
                'borderRadius' => $this->getType() === 'bar' ? 6 : 0,
                'maxBarThickness' => 62,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        if ($this->getType() === 'pie') {
            return [
                'locale' => 'vi-VN',
                'plugins' => ['legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'pointStyle' => 'circle', 'padding' => 15],
                ]],
            ];
        }

        return [
            'locale' => 'vi-VN',
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['ticks' => ['maxTicksLimit' => 8]],
                'y' => [
                    'beginAtZero' => true,
                    'title' => ['display' => true, 'text' => $this->unit],
                ],
            ],
        ];
    }
}
