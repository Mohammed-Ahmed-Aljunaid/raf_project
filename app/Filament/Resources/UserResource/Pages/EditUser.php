<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make()
                ->label('معاينة البطاقة'),
            Actions\DeleteAction::make()
                ->label('حذف الحساب'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterSave(): void
    {
        $user = $this->record;

        if ($user->status === \App\Enums\UserStatus::Suspended) {
            $user->tokens()->delete();
        }

        if ($user->hasRole('driver')) {
            \App\Models\DeliveryEmployee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'employee_number' => 'DRV-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                    'vehicle_type' => 'دراجة نارية',
                    'is_available' => true,
                    'is_active' => true,
                ]
            );
        }
    }
}
