<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;

/**
 * EditProfile
 *
 * صفحة الملف الشخصي المخصصة لمستخدمي لوحة التحكم (مدير، موظف عمليات، موزع، موظف دعم، موظف اعتماد).
 * تتيح تعديل الاسم، البريد، رقم الهاتف اليمني، وتغيير كلمة المرور بأمان.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPhoneFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getPhoneFormComponent(): Component
    {
        return TextInput::make('phone')
            ->label('رقم الهاتف (اليمني)')
            ->placeholder('+9677xxxxxxxx')
            ->tel()
            ->required()
            ->maxLength(20)
            ->unique(ignoreRecord: true);
    }
}
