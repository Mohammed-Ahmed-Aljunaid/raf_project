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

        UserResource::syncDriverProfile($user);
    }
}
