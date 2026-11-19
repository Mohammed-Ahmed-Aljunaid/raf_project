<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryEmployeeResource\Pages;

use App\Filament\Resources\DeliveryEmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeliveryEmployees extends ListRecords
{
    protected static string $resource = DeliveryEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('إضافة كابتن / سائق جديد'),
        ];
    }
}

