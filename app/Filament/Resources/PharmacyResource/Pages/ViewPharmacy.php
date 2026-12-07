<?php

declare(strict_types=1);

namespace App\Filament\Resources\PharmacyResource\Pages;

use App\Enums\PharmacyStatus;
use App\Filament\Resources\PharmacyResource;
use App\Models\Pharmacy;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ViewRecord;

class ViewPharmacy extends ViewRecord
{
    protected static string $resource = PharmacyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // زر الاعتماد الفوري من شاشة المعاينة
            Actions\Action::make('approve')
                ->label('اعتماد الصيدلية')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('اعتماد ترخيص الصيدلية')
                ->modalDescription('هل تأكدت من صحة وسريان الترخيص والوثائق المرفوعة؟')
                ->modalSubmitActionLabel('نعم، اعتمد الصيدلية')
                ->visible(fn (Pharmacy $record): bool => $record->status !== PharmacyStatus::Approved)
                ->action(function (Pharmacy $record): void {
                    PharmacyResource::performApprove($record);
                    $this->refreshFormData(['status', 'approved_at', 'rejection_reason']);
                }),

            // زر الرفض مع تدوين السبب
            Actions\Action::make('reject')
                ->label('رفض الترخيص')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('rejection_reason')
                        ->label('سبب الرفض (إلزامي لتصحيح الأوراق)')
                        ->required()
                        ->rows(3),
                ])
                ->modalHeading('رفض ترخيص الصيدلية')
                ->modalSubmitActionLabel('تأكيد الرفض')
                ->visible(fn (Pharmacy $record): bool => $record->status !== PharmacyStatus::Rejected)
                ->action(function (Pharmacy $record, array $data): void {
                    PharmacyResource::performReject($record, $data['rejection_reason']);
                    $this->refreshFormData(['status', 'rejection_reason', 'order_acceptance']);
                }),

            Actions\EditAction::make()->label('تعديل البيانات'),
        ];
    }
}
