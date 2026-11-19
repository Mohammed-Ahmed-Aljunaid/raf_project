<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // تفعيل الهاتف تلقائياً لأي مستخدم أو موظف يتم إنشاؤه عبر لوحة التحكم
        $data['phone_verified_at'] = now();
        $data['status'] = \App\Enums\UserStatus::Active->value;

        return $data;
    }

    protected function afterCreate(): void
    {
        $user = $this->record;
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
