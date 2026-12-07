<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryTaskResource\Pages;

use App\Enums\DeliveryTaskStatus;
use App\Filament\Resources\DeliveryTaskResource;
use App\Models\DeliveryTask;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDeliveryTask extends ViewRecord
{
    protected static string $resource = DeliveryTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('reassignDriverHeader')
                ->label('إعادة إسناد لسائق آخر')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->visible(fn (): bool => ! in_array($this->getRecord()->status, [DeliveryTaskStatus::Delivered, DeliveryTaskStatus::Cancelled], true))
                ->form(fn (): array => DeliveryTaskResource::getReassignDriverFormSchema($this->getRecord()))
                ->action(function (array $data): void {
                    /** @var DeliveryTask $task */
                    $task = $this->getRecord();
                    DeliveryTaskResource::performReassignDriver($task, $data);
                    $this->refreshFormData(['delivery_employee_id']);
                }),

            Actions\Action::make('resolveProblemHeader')
                ->label('معالجة بلاغ الاستلام')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => $this->getRecord()->status === DeliveryTaskStatus::ProblemReported)
                ->form(DeliveryTaskResource::getResolveProblemFormSchema())
                ->action(function (array $data): void {
                    /** @var DeliveryTask $task */
                    $task = $this->getRecord();
                    DeliveryTaskResource::performResolveProblem($task, $data);
                    $this->refreshFormData(['status', 'pickup_completed_at', 'out_for_delivery_at']);
                }),

            Actions\EditAction::make()
                ->label('تعديل البيانات'),
        ];
    }
}
