<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

/**
 * OrdersChartWidget
 *
 * رسم بياني تفاعلي يوضح وتيرة نمو الطلبات اليومية خلال آخر 7 أيام.
 */
class OrdersChartWidget extends ChartWidget
{
    protected static ?string $heading = 'مؤشر وتيرة الطلبات اليومية (آخر 7 أيام)';

    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);

            return [
                'date' => $date->format('Y-m-d'),
                'label' => $date->translatedFormat('l (d/m)'),
            ];
        });

        $counts = $days->map(function (array $day) {
            return Order::query()
                ->whereDate('created_at', $day['date'])
                ->count();
        });

        return [
            'datasets' => [
                [
                    'label' => 'عدد الطلبات المنشأة',
                    'data' => $counts->toArray(),
                    'fill' => 'start',
                    'borderColor' => '#0d9488', // Teal primary color matching panel
                    'backgroundColor' => 'rgba(13, 148, 136, 0.1)',
                    'tension' => 0.4,
                ],
            ],
            'labels' => $days->pluck('label')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
