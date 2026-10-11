<?php

declare(strict_types=1);

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Enums\ComplaintStatus;
use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListComplaints extends ListRecords
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('تسجيل شكوى جديدة'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    /**
     * تبويبات التصفية الفورية لموظف الدعم والنزاعات.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $openCount = Complaint::query()->where('status', ComplaintStatus::Open->value)->count();
        $inProgressCount = Complaint::query()->where('status', ComplaintStatus::InProgress->value)->count();

        return [
            'open' => Tab::make('الشكاوى المفتوحة والجديدة')
                ->badge($openCount > 0 ? (string) $openCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ComplaintStatus::Open->value)),

            'in_progress' => Tab::make('قيد المراجعة والتحقيق')
                ->badge($inProgressCount > 0 ? (string) $inProgressCount : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ComplaintStatus::InProgress->value)),

            'resolved' => Tab::make('تم الحل والتعويض')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ComplaintStatus::Resolved->value)),

            'closed' => Tab::make('المغلقة')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ComplaintStatus::Closed->value)),

            'all' => Tab::make('كافة الشكاوى'),
        ];
    }
}
