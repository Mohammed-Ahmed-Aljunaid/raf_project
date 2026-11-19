<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryEmployeeResource\Pages;

use App\Filament\Resources\DeliveryEmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryEmployee extends CreateRecord
{
    protected static string $resource = DeliveryEmployeeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

