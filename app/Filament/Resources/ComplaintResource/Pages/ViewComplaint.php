<?php

declare(strict_types=1);

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Enums\ComplaintStatus;
use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewComplaint extends ViewRecord
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('resolveDisputeHeader')
                ->label('اتخاذ قرار فض النزاع')
                ->icon('heroicon-o-scale')
                ->color('success')
                ->visible(fn (): bool => in_array($this->getRecord()->status, [ComplaintStatus::Open, ComplaintStatus::InProgress], true))
                ->form([
                    Forms\Components\Radio::make('resolution')
                        ->label('قرار موظف الدعم والتحكيم')
                        ->options([
                            'full_refund' => 'اعتماد استرداد مالي كامل للمحفظة (ثبوت تلف أو خطأ الدواء)',
                            'partial_refund' => 'استرداد مالي جزئي لقيمة الصنف الناقص',
                            'resupply_order' => 'إصدار أمر إعادة تزويد وتوصيل صنف بديل (Resupply)',
                            'reject_unjustified' => 'رفض الشكوى لعدم ثبوت الخلل ومطابقة فحص السائق',
                            'insurance_adjustment' => 'تسوية وتسليم مطالبة التأمين الطبي',
                        ])
                        ->default('full_refund')
                        ->required(),

                    Forms\Components\TextInput::make('refund_amount')
                        ->label('مبلغ التعويض المسترد للعميل (بالريال اليمني)')
                        ->numeric()
                        ->prefix('ر.ي')
                        ->placeholder('0.00'),

                    Forms\Components\Textarea::make('resolution_notes')
                        ->label('مبررات القرار والرسالة التوضيحية للعميل')
                        ->placeholder('دوّن نتيجة التحقيق ومطابقة فحص السائق والقرار المتخذ...')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Complaint $complaint */
                    $complaint = $this->getRecord();

                    $complaint->update([
                        'status' => ComplaintStatus::Resolved,
                        'resolution' => $data['resolution'],
                        'refund_amount' => ! empty($data['refund_amount']) ? (float) $data['refund_amount'] : null,
                        'resolution_notes' => $data['resolution_notes'],
                        'resolved_by' => auth()->id(),
                        'resolved_at' => now(),
                    ]);

                    Notification::make()
                        ->title('تم فض النزاع واعتماد القرار بنجاح')
                        ->body('تم تسجيل قرار الدعم والتعويض وتحديث حالة التذكرة إلى تم الحل.')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status', 'resolution', 'refund_amount', 'resolution_notes']);
                }),

            Actions\Action::make('closeTicketHeader')
                ->label('إغلاق وأرشفة')
                ->icon('heroicon-o-lock-closed')
                ->color('gray')
                ->visible(fn (): bool => $this->getRecord()->status === ComplaintStatus::Resolved)
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var Complaint $complaint */
                    $complaint = $this->getRecord();
                    $complaint->update(['status' => ComplaintStatus::Closed]);

                    Notification::make()
                        ->title('تم إغلاق التذكرة بنجاح')
                        ->send();

                    $this->refreshFormData(['status']);
                }),

            Actions\EditAction::make()
                ->label('تعديل البيانات'),
        ];
    }
}
