<?php

declare(strict_types=1);

namespace App\Filament\Resources\InsuranceCompanyResource\Pages;

use App\Filament\Resources\InsuranceCompanyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInsuranceCompany extends CreateRecord
{
    protected static string $resource = InsuranceCompanyResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
