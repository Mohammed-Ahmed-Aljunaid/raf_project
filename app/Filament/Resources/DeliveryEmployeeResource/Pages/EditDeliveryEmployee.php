<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryEmployeeResource\Pages;

use App\Filament\Resources\DeliveryEmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryEmployee extends EditRecord
{
    protected static string $resource = DeliveryEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterSave(): void
    {
        $employee = $this->record;

        if (! $employee->is_active && $employee->user) {
            $employee->user->tokens()->delete();
        }
    }
}

