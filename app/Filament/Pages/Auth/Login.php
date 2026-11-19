<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;

/**
 * صفحة تسجيل الدخول المخصصة للوحة تحكم إدارة وعمليات منصة رَف.
 *
 * تتيح لمدراء النظام وموظفي العمليات والدعم تسجيل الدخول بالبريد الإلكتروني
 * أو رقم الهاتف أو المعرف المعتمد، مع دعم كامل للبيئات المحلية.
 */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('البريد الإلكتروني أو رقم الهاتف')
            ->placeholder('mohammed.ahmed.aljunaid@raf أو +9677xxxxxxxx')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        $input = trim((string) $data['email']);

        // البحث الذكي عن المستخدم بالبريد أو رقم الهاتف
        $user = User::query()
            ->where('email', $input)
            ->orWhere('phone', $input)
            ->orWhere('phone', '+967' . ltrim($input, '0+967'))
            ->orWhere('email', $input . '.ye')
            ->orWhere('email', rtrim($input, '.ye'))
            ->first();

        return [
            'email' => $user?->email ?? $input,
            'password' => $data['password'],
        ];
    }
}
