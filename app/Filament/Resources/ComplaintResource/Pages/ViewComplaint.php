<?php

declare(strict_types=1);

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Enums\ComplaintStatus;
use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Actions;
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
                ->form(ComplaintResource::getResolveDisputeFormSchema())
                ->action(function (array $data): void {
                    /** @var Complaint $complaint */
                    $complaint = $this->getRecord();
                    ComplaintResource::performResolveDispute($complaint, $data);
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
                    ComplaintResource::performCloseTicket($complaint);
                    $this->refreshFormData(['status']);
                }),

            Actions\EditAction::make()
                ->label('تعديل البيانات'),
        ];
    }
}
