<?php

namespace App\Filament\Resources\PharmacyResource\Pages;

use App\Filament\Resources\PharmacyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPharmacy extends EditRecord
{
    protected static string $resource = PharmacyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $pharmacy = $this->record;

        if (in_array($pharmacy->status, [\App\Enums\PharmacyStatus::Suspended, \App\Enums\PharmacyStatus::Rejected])) {
            $pharmacy->tokens()->delete();
        }
    }
}
