<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

/**
 * UserResource
 *
 * إدارة موظفي ومستخدمي المنصة، تعيين الأدوار والصلاحيات (RBAC)،
 * وتفعيل أو تجميد الحسابات.
 * محصورة حصرياً بمدير النظام (Admin).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'إدارة الموظفين والمستخدمين';

    protected static ?string $modelLabel = 'مستخدم / موظف';

    protected static ?string $pluralModelLabel = 'سجل الموظفين والمستخدمين';

    protected static ?string $navigationGroup = 'الإعدادات العامة والكتالوج المركزي';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = User::query()->where('status', UserStatus::Active)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية للمستخدم / الموظف')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('الاسم الكامل')
                            ->placeholder('مثال: أحمد عبد الله اليماني')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف (اليمني)')
                            ->placeholder('+9677xxxxxxxx')
                            ->tel()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني المهني')
                            ->placeholder('name@raf.local')
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('password')
                            ->label('كلمة المرور')
                            ->password()
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->placeholder('اتركها فارغة في حال عدم الرغبة بتغييرها'),

                        Forms\Components\Select::make('governorate')
                            ->label('المحافظة')
                            ->options(\App\Enums\YemenGovernorate::options())
                            ->default(\App\Enums\YemenGovernorate::Sanaa->value)
                            ->required(),

                        Forms\Components\TextInput::make('district')
                            ->label('المديرية / المنطقة')
                            ->default('المركز الرئيسي')
                            ->required()
                            ->maxLength(100),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الصلاحيات والأدوار وحالة الحساب')
                    ->schema([
                        Forms\Components\Select::make('roles')
                            ->label('الدور الوظيفي والصلاحيات (RBAC)')
                            ->relationship('roles', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => UserRole::tryFrom($record->name)?->label() ?? $record->name)
                            ->preload()
                            ->searchable()
                            ->required()
                            ->helperText('حدد الدور التشغيلي المسند لهذا الحساب في المنظومة.'),

                        Forms\Components\Select::make('status')
                            ->label('حالة الحساب')
                            ->options(collect(UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                            ->default(UserStatus::Active->value)
                            ->required()
                            ->helperText('الحسابات الموقوفة تُحجب تلقائياً عن تسجيل الدخول أو استخدام لوحة التحكم.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم الكامل')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-m-phone'),

                Tables\Columns\TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable()
                    ->icon('heroicon-m-envelope')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('الدور الوظيفي')
                    ->badge()
                    ->formatStateUsing(fn ($state) => UserRole::tryFrom($state)?->label() ?? $state)
                    ->color(fn ($state) => match ($state) {
                        UserRole::Admin->value => 'danger',
                        UserRole::Operations->value => 'warning',
                        UserRole::Dispatcher->value => 'info',
                        UserRole::Support->value => 'secondary',
                        UserRole::PharmacyApprover->value => 'primary',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة الحساب')
                    ->badge()
                    ->formatStateUsing(fn (UserStatus $state): string => $state->label())
                    ->color(fn (UserStatus $state): string => match ($state) {
                        UserStatus::Active => 'success',
                        UserStatus::Suspended => 'danger',
                        UserStatus::Pending => 'warning',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->date('Y-m-d')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('الدور الوظيفي')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => UserRole::tryFrom($record->name)?->label() ?? $record->name),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الحساب')
                    ->options(collect(UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('بطاقة المستخدم'),

                Tables\Actions\EditAction::make()
                    ->label('تعديل الحساب'),

                Tables\Actions\Action::make('toggleSuspend')
                    ->label(fn (User $record): string => $record->status === UserStatus::Suspended ? 'إلغاء التجميد والتفعيل' : 'تجميد الحساب')
                    ->icon(fn (User $record): string => $record->status === UserStatus::Suspended ? 'heroicon-o-check-circle' : 'heroicon-o-no-symbol')
                    ->color(fn (User $record): string => $record->status === UserStatus::Suspended ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $newStatus = $record->status === UserStatus::Suspended ? UserStatus::Active : UserStatus::Suspended;
                        $record->update([
                            'status' => $newStatus,
                        ]);

                        if ($newStatus === UserStatus::Suspended) {
                            $record->tokens()->delete();
                        }

                        static::syncDriverProfile($record);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // تم تعطيل الحذف الجماعي لحماية السجلات التدقيقية والارتباطات التشغيلية والمالية
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بطاقة المستخدم والموظف')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('الاسم الكامل')
                            ->weight(FontWeight::Bold)
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('phone')
                            ->label('رقم الهاتف'),

                        Infolists\Components\TextEntry::make('email')
                            ->label('البريد الإلكتروني')
                            ->placeholder('غير محدد'),

                        Infolists\Components\TextEntry::make('roles.name')
                            ->label('الدور الوظيفي')
                            ->badge()
                            ->formatStateUsing(fn ($state) => UserRole::tryFrom($state)?->label() ?? $state),

                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة الحالية')
                            ->badge(),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('تاريخ الانضمام')
                            ->dateTime('Y-m-d H:i'),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * مزامنة ملف السائق التشغيلي بأمان دون تصفير نوع المركبة أو حالة الجاهزية الميدانية.
     */
    public static function syncDriverProfile(User $user): void
    {
        $existing = \App\Models\DeliveryEmployee::query()
            ->where('user_id', $user->id)
            ->first();

        if (! $user->hasRole(UserRole::Driver->value)) {
            $existing?->update([
                'is_active' => false,
                'is_available' => false,
            ]);

            return;
        }

        $isActive = $user->status === UserStatus::Active;

        if ($existing) {
            $payload = [
                'name' => $user->name,
                'phone' => $user->phone,
                'is_active' => $isActive,
            ];

            if (! $isActive) {
                $payload['is_available'] = false;
            }

            $existing->update($payload);

            return;
        }

        \App\Models\DeliveryEmployee::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'employee_number' => 'DRV-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'vehicle_type' => 'دراجة نارية',
            'is_available' => $isActive,
            'is_active' => $isActive,
        ]);
    }
}
