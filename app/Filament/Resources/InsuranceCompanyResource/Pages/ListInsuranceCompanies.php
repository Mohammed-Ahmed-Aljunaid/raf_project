<?php

declare(strict_types=1);

namespace App\Filament\Resources\InsuranceCompanyResource\Pages;

use App\Filament\Resources\InsuranceCompanyResource;
use App\Models\InsuranceCompany;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListInsuranceCompanies extends ListRecords
{
    protected static string $resource = InsuranceCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إضافة شركة تأمين جديدة'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    /**
     * تبويبات التصفية السريعة لشركات التأمين.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $activeCount = InsuranceCompany::query()->where('is_active', true)->count();
        $inactiveCount = InsuranceCompany::query()->where('is_active', false)->count();

        return [
            'active' => Tab::make('الشركات المعتمدة والنشطة')
                ->badge($activeCount > 0 ? (string) $activeCount : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)),

            'inactive' => Tab::make('الشركات المعطلة')
                ->badge($inactiveCount > 0 ? (string) $inactiveCount : null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),

            'all' => Tab::make('كافة الشركات المسجلة'),
        ];
    }
}
