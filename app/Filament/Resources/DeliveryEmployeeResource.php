<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\DeliveryEmployeeResource\Pages;
use App\Models\DeliveryEmployee;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * DeliveryEmployeeResource
 *
 * إدارة أسطول السائقين والكباتن، تعيين المركبات ولوحات المرور،
 * متابعة الجاهزية اللحظية للاستلام وتوزيع المهام الميدانية.
 */
class DeliveryEmployeeResource extends Resource
{
    protected static ?string $model = DeliveryEmployee::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'أسطول السائقين والكباتن';

    protected static ?string $modelLabel = 'سائق / كابتن';

    protected static ?string $pluralModelLabel = 'أسطول السائقين والكباتن';

    protected static ?string $navigationGroup = 'إدارة الحركة وتوزيع السائقين';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = DeliveryEmployee::query()->where('is_available', true)->where('is_active', true)->count();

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
                Forms\Components\Section::make('البيانات الشخصية وحساب المنظومة')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم السائق الكامل')
                            ->placeholder('مثال: حمدي الدباش')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف للتواصل المباشر')
                            ->placeholder('+9677xxxxxxxx')
                            ->tel()
                            ->required()
                            ->maxLength(30),

                        Forms\Components\Select::make('user_id')
                            ->label('حساب المستخدم المرتبط (تسجيل الدخول في التطبيق)')
                            ->options(fn (?DeliveryEmployee $record) => User::query()
                                ->whereHas('roles', fn ($query) => $query->where('name', UserRole::Driver->value))
                                ->when($record?->user_id, fn ($query, $userId) => $query->orWhere('id', $userId))
                                ->latest()
                                ->get()
                                ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} ({$user->phone})"])
                            )
                            ->searchable()
                            ->preload()
                            ->unique(ignoreRecord: true)
                            ->nullable()
                            ->helperText('يُسمح فقط بربط حسابات المستخدمين الذين يحملون دور "سائق" ليتمكن من استلام المهام وتتبع الـ GPS.'),

                        Forms\Components\TextInput::make('employee_number')
                            ->label('الرقم الوظيفي / كود السائق')
                            ->default(fn () => 'DRV-' . rand(1000, 9999))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('بيانات المركبة ورخصة القيادة')
                    ->schema([
                        Forms\Components\Select::make('vehicle_type')
                            ->label('نوع وسيلة التوصيل')
                            ->options([
                                'دراجة نارية' => 'دراجة نارية (سريعة في الزحام)',
                                'سيارة' => 'سيارة صالون / خصوصي',
                                'شاحنة تبريد صغيرة' => 'فان / شاحنة تبريد أدوية معتمدة',
                                'باص صغير' => 'باص نقل خفيف',
                            ])
                            ->default('دراجة نارية')
                            ->required(),

                        Forms\Components\TextInput::make('vehicle_plate')
                            ->label('رقم اللوحة المرورية')
                            ->placeholder('مثال: 12458/1 خصوصي')
                            ->maxLength(50),

                        Forms\Components\TextInput::make('license_number')
                            ->label('رقم رخصة القيادة')
                            ->placeholder('مثال: LIC-967-xxxxx')
                            ->maxLength(100),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('حالة الجاهزية والنشاط')
                    ->schema([
                        Forms\Components\Toggle::make('is_available')
                            ->label('جاهز ومتاح لاستلام المهام فوراً')
                            ->default(true)
                            ->helperText('إذا كانت غير مفعلة، فلن يتم إسناد أي طلبات جديدة لهذا السائق.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('السائق نشط ومعتمد في الأسطول')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label('الكود')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('اسم السائق')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold),

                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable()
                    ->icon('heroicon-m-phone')
                    ->copyable(),

                Tables\Columns\TextColumn::make('vehicle_type')
                    ->label('وسيلة التوصيل')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('vehicle_plate')
                    ->label('رقم اللوحة')
                    ->placeholder('-'),

                Tables\Columns\ToggleColumn::make('is_available')
                    ->label('متاح للمهام'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('حسب الجاهزية للمهام'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('حسب حالة التنشيط'),

                Tables\Filters\SelectFilter::make('vehicle_type')
                    ->label('نوع المركبة')
                    ->options([
                        'دراجة نارية' => 'دراجة نارية',
                        'سيارة' => 'سيارة',
                        'شاحنة تبريد صغيرة' => 'شاحنة تبريد صغيرة',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryEmployees::route('/'),
            'create' => Pages\CreateDeliveryEmployee::route('/create'),
            'edit' => Pages\EditDeliveryEmployee::route('/{record}/edit'),
        ];
    }
}

