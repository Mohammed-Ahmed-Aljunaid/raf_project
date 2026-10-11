<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryTaskResource\Pages;

use App\Enums\DeliveryTaskStatus;
use App\Filament\Resources\DeliveryTaskResource;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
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
                ->form([
                    Forms\Components\Select::make('new_employee_id')
                        ->label('اختر السائق البديل')
                        ->options(DeliveryEmployee::query()->where('is_active', true)->pluck('name', 'id'))
                        ->searchable()
                        ->required(),

                    Forms\Components\Textarea::make('reassignment_reason')
                        ->label('سبب إعادة التوجيه والإسناد')
                        ->placeholder('دوّن سبب تغيير السائق (تعطل دراجة، تأخر، ظرف طارئ ميداني)...')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var DeliveryTask $task */
                    $task = $this->getRecord();
                    $oldDriver = $task->deliveryEmployee?->name ?? 'غير محدد';
                    $newEmployee = DeliveryEmployee::query()->findOrFail($data['new_employee_id']);

                    $task->update([
                        'delivery_employee_id' => $newEmployee->id,
                    ]);

                    Notification::make()
                        ->title('تمت إعادة إسناد المهمة بنجاح')
                        ->body("تم تحويل المهمة من ({$oldDriver}) إلى السائق ({$newEmployee->name}).")
                        ->success()
                        ->send();

                    $this->refreshFormData(['delivery_employee_id']);
                }),

            Actions\Action::make('resolveProblemHeader')
                ->label('معالجة بلاغ الاستلام')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => $this->getRecord()->status === DeliveryTaskStatus::ProblemReported)
                ->form([
                    Forms\Components\Radio::make('resolution_decision')
                        ->label('قرار موزع السائقين')
                        ->options([
                            'retry_pickup' => 'تم استبدال الصنف بالصيدلية - مواصلة السائق للاستلام',
                            'exclude_stop' => 'استبعاد هذه المحطة ومواصلة باقي الرحلة',
                            'out_for_delivery' => 'تم حل المشكلة وتوجيه السائق نحو العميل',
                        ])
                        ->default('retry_pickup')
                        ->required(),

                    Forms\Components\Textarea::make('resolution_notes')
                        ->label('ملاحظات الحل والمتابعة الميدانية')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var DeliveryTask $task */
                    $task = $this->getRecord();

                    $newStatus = match ($data['resolution_decision']) {
                        'retry_pickup' => DeliveryTaskStatus::Assigned,
                        'exclude_stop' => DeliveryTaskStatus::PickupConfirmed,
                        'out_for_delivery' => DeliveryTaskStatus::OutForDelivery,
                    };

                    $task->update([
                        'status' => $newStatus,
                    ]);

                    Notification::make()
                        ->title('تمت معالجة بلاغ الاستلام بنجاح')
                        ->body('تم تحديث حالة المهمة وتوجيه السائق ميدانياً.')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status']);
                }),

            Actions\EditAction::make()
                ->label('تعديل البيانات'),
        ];
    }
}
