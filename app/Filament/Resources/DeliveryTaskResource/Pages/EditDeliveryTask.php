<?php

namespace App\Filament\Resources\DeliveryTaskResource\Pages;

use App\Filament\Resources\DeliveryTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryTask extends EditRecord
{
    protected static string $resource = DeliveryTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
