<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryTaskResource\Pages;

use App\Enums\DeliveryTaskStatus;
use App\Filament\Resources\DeliveryTaskResource;
use App\Models\DeliveryTask;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListDeliveryTasks extends ListRecords
{
    protected static string $resource = DeliveryTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إسناد مهمة جديدة'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    /**
     * تبويبات التصفية الفورية لموزع السائقين.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $problemCount = DeliveryTask::query()->where('status', DeliveryTaskStatus::ProblemReported->value)->count();
        $inTransitCount = DeliveryTask::query()
            ->whereIn('status', [
                DeliveryTaskStatus::Assigned->value,
                DeliveryTaskStatus::PickupConfirmed->value,
                DeliveryTaskStatus::OutForDelivery->value,
            ])
            ->count();

        return [
            'problems' => Tab::make('بلاغات مشاكل الاستلام')
                ->badge($problemCount > 0 ? (string) $problemCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', DeliveryTaskStatus::ProblemReported->value)),

            'in_transit' => Tab::make('المهام الجارية ميدانياً')
                ->badge($inTransitCount > 0 ? (string) $inTransitCount : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    DeliveryTaskStatus::Assigned->value,
                    DeliveryTaskStatus::PickupConfirmed->value,
                    DeliveryTaskStatus::OutForDelivery->value,
                ])),

            'delivered' => Tab::make('تم التسليم بنجاح')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', DeliveryTaskStatus::Delivered->value)),

            'failed_cancelled' => Tab::make('المتعثرة والملغاة')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    DeliveryTaskStatus::Cancelled->value,
                    DeliveryTaskStatus::Failed->value,
                ])),

            'all' => Tab::make('كافة المهام'),
        ];
    }
}
