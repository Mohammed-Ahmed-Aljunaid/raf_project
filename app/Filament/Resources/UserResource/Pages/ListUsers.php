<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إضافة موظف / مستخدم جديد'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'staff';
    }

    /**
     * تبويبات التصفية السريعة بين موظفي المنصة والعملاء والسائقين.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $staffRoles = [
            UserRole::Admin->value,
            UserRole::Operations->value,
            UserRole::Dispatcher->value,
            UserRole::Support->value,
            UserRole::PharmacyApprover->value,
        ];

        $staffCount = User::query()->whereHas('roles', fn (Builder $q) => $q->whereIn('name', $staffRoles))->count();
        $suspendedCount = User::query()->where('status', UserStatus::Suspended)->count();

        return [
            'staff' => Tab::make('طاقم موظفي المنصة (Staff)')
                ->badge($staffCount > 0 ? (string) $staffCount : null)
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->whereIn('name', $staffRoles))),

            'customers' => Tab::make('العملاء (Customers)')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->where('name', UserRole::Customer->value))),

            'drivers' => Tab::make('السائقون (Drivers)')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->where('name', UserRole::Driver->value))),

            'suspended' => Tab::make('الحسابات الموقوفة')
                ->badge($suspendedCount > 0 ? (string) $suspendedCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', UserStatus::Suspended)),

            'all' => Tab::make('كافة الحسابات'),
        ];
    }
}
