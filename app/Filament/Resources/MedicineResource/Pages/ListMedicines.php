<?php

declare(strict_types=1);

namespace App\Filament\Resources\MedicineResource\Pages;

use App\Filament\Resources\MedicineResource;
use App\Models\Medicine;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMedicines extends ListRecords
{
    protected static string $resource = MedicineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إضافة دواء جديد للكتالوج'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    /**
     * تبويبات التصفية السريعة للكتالوج المركزي.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $rxCount = Medicine::query()->where('requires_prescription', true)->count();
        $otcCount = Medicine::query()->where('requires_prescription', false)->count();

        return [
            'rx_required' => Tab::make('أدوية بوصفة طبية (Rx)')
                ->badge($rxCount > 0 ? (string) $rxCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('requires_prescription', true)),

            'otc_available' => Tab::make('أدوية بدون وصفة (OTC)')
                ->badge($otcCount > 0 ? (string) $otcCount : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('requires_prescription', false)),

            'inactive' => Tab::make('المعطلة مؤقتاً')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),

            'all' => Tab::make('كافة الأدوية'),
        ];
    }
}
