<?php

declare(strict_types=1);

namespace App\Filament\Resources\PharmacyResource\Pages;

use App\Enums\PharmacyStatus;
use App\Filament\Resources\PharmacyResource;
use App\Models\Pharmacy;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPharmacies extends ListRecords
{
    protected static string $resource = PharmacyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('إضافة صيدلية يدوياً'),
        ];
    }

    /**
     * تبويبات التصفية السريعة لحالات الصيدليات لمراجع التراخيص.
     */
    public function getTabs(): array
    {
        return [
            'under_review' => Tab::make('بانتظار الاعتماد')
                ->icon('heroicon-m-clock')
                ->badge(Pharmacy::query()->where('status', PharmacyStatus::UnderReview->value)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PharmacyStatus::UnderReview->value)),

            'approved' => Tab::make('الصيدليات المعتمدة')
                ->icon('heroicon-m-check-circle')
                ->badge(Pharmacy::query()->where('status', PharmacyStatus::Approved->value)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PharmacyStatus::Approved->value)),

            'rejected' => Tab::make('المرفوضة')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PharmacyStatus::Rejected->value)),

            'suspended' => Tab::make('الموقوفة')
                ->icon('heroicon-m-pause-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PharmacyStatus::Suspended->value)),

            'all' => Tab::make('الكل'),
        ];
    }
}
