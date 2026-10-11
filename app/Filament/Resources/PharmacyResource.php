<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\PharmacyStatus;
use App\Filament\Resources\PharmacyResource\Pages;
use App\Models\Pharmacy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * PharmacyResource
 *
 * شاشة مراجعة واعتماد تراخيص الصيدليات لموظف اعتماد الصيدليات (PharmacyApprover)
 * والمدير العام (Super Admin) - الشاشات 32 و 33 و 34 و 35 من دليل شاشات النظام.
 */
class PharmacyResource extends Resource
{
    protected static ?string $model = Pharmacy::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'اعتماد وتراخيص الصيدليات';

    protected static ?string $modelLabel = 'صيدلية';

    protected static ?string $pluralModelLabel = 'اعتماد الصيدليات والتراخيص';

    protected static ?string $navigationGroup = 'إدارة الصيدليات والشركاء';

    protected static ?int $navigationSort = 1;

    /**
     * إظهار شارة تنبيه بعدد الصيدليات التي بانتظار المراجعة والاعتماد.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Pharmacy::query()->where('status', PharmacyStatus::UnderReview->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('تفاصيل الصيدلية')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('بيانات المنشأة والتواصل')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('اسم الصيدلية الرسمي')
                                    ->required()
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('phone')
                                    ->label('رقم الهاتف المسجل')
                                    ->tel()
                                    ->required()
                                    ->maxLength(20),

                                Forms\Components\Select::make('governorate')
                                    ->label('المحافظة')
                                    ->options([
                                        'صنعاء' => 'صنعاء',
                                        'عدن' => 'عدن',
                                        'تعز' => 'تعز',
                                        'الحديدة' => 'الحديدة',
                                        'إب' => 'إب',
                                        'حضرموت' => 'حضرموت',
                                        'ذمار' => 'ذمار',
                                        'مأرب' => 'مأرب',
                                        'عمران' => 'عمران',
                                        'المحويت' => 'المحويت',
                                        'الضالع' => 'الضالع',
                                        'الجوف' => 'الجوف',
                                        'سقطرى' => 'سقطرى',
                                        'أبين' => 'أبين',
                                        'لحج' => 'لحج',
                                        'البيضاء' => 'البيضاء',
                                        'حجة' => 'حجة',
                                        'ريمة' => 'ريمة',
                                        'المهرة' => 'المهرة',
                                        'شبوة' => 'شبوة',

                                    ])
                                    ->required()
                                    ->searchable(),

                                Forms\Components\TextInput::make('district')
                                    ->label('المديرية')
                                    ->required()
                                    ->maxLength(100),

                                Forms\Components\Textarea::make('address')
                                    ->label('العنوان التفصيلي وأقرب معلم')
                                    ->required()
                                    ->rows(2)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('latitude')
                                    ->label('خط العرض (Latitude)')
                                    ->numeric()
                                    ->required(),

                                Forms\Components\TextInput::make('longitude')
                                    ->label('خط الطول (Longitude)')
                                    ->numeric()
                                    ->required(),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make('التراخيص والوثائق القانونية')
                            ->icon('heroicon-o-document-check')
                            ->schema([
                                Forms\Components\TextInput::make('license_number')
                                    ->label('رقم ترخيص مزاولة المهنة / المنشأة')
                                    ->required()
                                    ->maxLength(100),

                                Forms\Components\DatePicker::make('license_issued_at')
                                    ->label('تاريخ إصدار الترخيص')
                                    ->required(),

                                Forms\Components\DatePicker::make('license_expires_at')
                                    ->label('تاريخ انتهاء الترخيص')
                                    ->required(),

                                Forms\Components\FileUpload::make('license_file')
                                    ->label('ملف / صورة الترخيص والسجل التجاري')
                                    ->disk('public')
                                    ->directory('pharmacy_licenses')
                                    ->image()
                                    ->openable()
                                    ->downloadable()
                                    ->columnSpanFull(),
                            ])->columns(3),

                        Forms\Components\Tabs\Tab::make('قرار الاعتماد وحالة الصيدلية')
                            ->icon('heroicon-o-check-badge')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('حالة الصيدلية الحالية')
                                    ->options([
                                        PharmacyStatus::UnderReview->value => 'قيد المراجعة والتدقيق',
                                        PharmacyStatus::Approved->value => 'معتمدة ومفعلة',
                                        PharmacyStatus::Rejected->value => 'مرفوضة',
                                        PharmacyStatus::Suspended->value => 'موقوفة مؤقتاً',
                                    ])
                                    ->required(),

                                Forms\Components\Toggle::make('order_acceptance')
                                    ->label('مفتاح استقبال الطلبات الفورية')
                                    ->inline(false)
                                    ->default(false),

                                Forms\Components\Textarea::make('rejection_reason')
                                    ->label('سبب الرفض (في حال تم رفض الترخيص لتصحيح الأوراق)')
                                    ->rows(3)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('admin_notes')
                                    ->label('ملاحظات مراجع التراخيص الإدارية (داخلية)')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الصيدلية')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('تم نسخ رقم الهاتف'),

                Tables\Columns\TextColumn::make('governorate')
                    ->label('المحافظة')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('district')
                    ->label('المديرية')
                    ->sortable(),

                Tables\Columns\TextColumn::make('license_number')
                    ->label('رقم الترخيص')
                    ->searchable(),

                Tables\Columns\TextColumn::make('license_expires_at')
                    ->label('انتهاء الترخيص')
                    ->date('Y-m-d')
                    ->sortable()
                    ->color(fn (Pharmacy $record): string => $record->license_expires_at && $record->license_expires_at->isPast() ? 'danger' : 'gray'),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة الاعتماد')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => match ($state instanceof PharmacyStatus ? $state->value : $state) {
                        'approved' => 'معتمدة',
                        'under_review' => 'قيد المراجعة',
                        'rejected' => 'مرفوضة',
                        'suspended' => 'موقوفة',
                        default => (string) $state,
                    })
                    ->color(fn ($state): string => match ($state instanceof PharmacyStatus ? $state->value : $state) {
                        'approved' => 'success',
                        'under_review' => 'warning',
                        'rejected' => 'danger',
                        'suspended' => 'gray',
                        default => 'primary',
                    }),

                Tables\Columns\IconColumn::make('order_acceptance')
                    ->label('استقبال الطلبات')
                    ->boolean()
                    ->trueIcon('heroicon-o-bolt')
                    ->falseIcon('heroicon-o-bolt-slash')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التقديم')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الاعتماد')
                    ->options([
                        PharmacyStatus::UnderReview->value => 'قيد المراجعة',
                        PharmacyStatus::Approved->value => 'معتمدة',
                        PharmacyStatus::Rejected->value => 'مرفوضة',
                        PharmacyStatus::Suspended->value => 'موقوفة',
                    ]),

                Tables\Filters\SelectFilter::make('governorate')
                    ->label('المحافظة')
                    ->options([
                        'صنعاء' => 'صنعاء',
                        'عدن' => 'عدن',
                        'تعز' => 'تعز',
                        'الحديدة' => 'الحديدة',
                        'إب' => 'إب',
                        'حضرموت' => 'حضرموت',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('معاينة'),
                Tables\Actions\EditAction::make()->label('تعديل'),

                // زر الاعتماد الفوري (Approve)
                Tables\Actions\Action::make('approve')
                    ->label('اعتماد')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('اعتماد ترخيص الصيدلية')
                    ->modalDescription('هل تأكدت من صحة وسريان الترخيص والسجل التجاري؟ سيتم تفعيل حساب الصيدلية فوراً.')
                    ->modalSubmitActionLabel('نعم، اعتمد الصيدلية')
                    ->visible(fn (Pharmacy $record): bool => $record->status !== PharmacyStatus::Approved)
                    ->action(function (Pharmacy $record): void {
                        $record->update([
                            'status' => PharmacyStatus::Approved,
                            'approved_at' => now(),
                            'rejection_reason' => null,
                        ]);

                        Notification::make()
                            ->title('تم اعتماد الصيدلية بنجاح')
                            ->body("تم تفعيل حساب الصيدلية {$record->name} وأصبحت جاهزة لاستقبال الطلبات.")
                            ->success()
                            ->send();
                    }),

                // زر الرفض مع تدوين السبب (Reject)
                Tables\Actions\Action::make('reject')
                    ->label('رفض')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('سبب الرفض (إلزامي لتصحيح الأوراق)')
                            ->required()
                            ->rows(3)
                            ->placeholder('مثال: صورة الترخيص غير واضحة / الترخيص منتهي الصلاحية...'),
                    ])
                    ->modalHeading('رفض ترخيص الصيدلية')
                    ->modalSubmitActionLabel('تأكيد الرفض')
                    ->visible(fn (Pharmacy $record): bool => $record->status !== PharmacyStatus::Rejected)
                    ->action(function (Pharmacy $record, array $data): void {
                        $record->update([
                            'status' => PharmacyStatus::Rejected,
                            'rejection_reason' => $data['rejection_reason'],
                            'order_acceptance' => false,
                        ]);

                        Notification::make()
                            ->title('تم رفض ترخيص الصيدلية')
                            ->body("تم تسجيل رفض ترخيص {$record->name} مع تدوين سبب الرفض.")
                            ->danger()
                            ->send();
                    }),

                // زر الإيقاف المؤقت (Suspend)
                Tables\Actions\Action::make('suspend')
                    ->label('إيقاف')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->form([
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('سبب الإيقاف المؤقت')
                            ->required()
                            ->rows(2),
                    ])
                    ->modalHeading('إيقاف الصيدلية مؤقتاً')
                    ->modalSubmitActionLabel('تأكيد الإيقاف')
                    ->visible(fn (Pharmacy $record): bool => $record->status === PharmacyStatus::Approved)
                    ->action(function (Pharmacy $record, array $data): void {
                        $record->update([
                            'status' => PharmacyStatus::Suspended,
                            'admin_notes' => $data['admin_notes'],
                            'order_acceptance' => false,
                        ]);

                        Notification::make()
                            ->title('تم إيقاف الصيدلية مؤقتاً')
                            ->body("تم تعليق حساب {$record->name} وإيقاف استقبال الطلبات.")
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('معلومات المنشأة والمالك')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('اسم الصيدلية')
                            ->weight('bold'),

                        Infolists\Components\TextEntry::make('phone')
                            ->label('رقم الهاتف')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('governorate')
                            ->label('المحافظة'),

                        Infolists\Components\TextEntry::make('district')
                            ->label('المديرية'),

                        Infolists\Components\TextEntry::make('address')
                            ->label('العنوان التفصيلي')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('google_maps')
                            ->label('الموقع الجغرافي على الخريطة')
                            ->state(fn (Pharmacy $record): string => "عرض الإحداثيات ({$record->latitude}, {$record->longitude})")
                            ->url(fn (Pharmacy $record): string => "https://www.google.com/maps?q={$record->latitude},{$record->longitude}", true)
                            ->icon('heroicon-o-map-pin')
                            ->color('primary')
                            ->columnSpanFull(),
                    ])->columns(2),

                Infolists\Components\Section::make('ملف الترخيص والوثائق المرفوعة')
                    ->schema([
                        Infolists\Components\TextEntry::make('license_number')
                            ->label('رقم الترخيص الرسمي'),

                        Infolists\Components\TextEntry::make('license_issued_at')
                            ->label('تاريخ الإصدار')
                            ->date('Y-m-d'),

                        Infolists\Components\TextEntry::make('license_expires_at')
                            ->label('تاريخ الانتهاء')
                            ->date('Y-m-d')
                            ->color(fn (Pharmacy $record): string => $record->license_expires_at && $record->license_expires_at->isPast() ? 'danger' : 'success'),

                        Infolists\Components\ImageEntry::make('license_file')
                            ->label('صورة وثيقة الترخيص')
                            ->disk('public')
                            ->visibility('public')
                            ->columnSpanFull(),
                    ])->columns(3),

                Infolists\Components\Section::make('حالة الاعتماد وسجل المراجعة')
                    ->schema([
                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة الحالية')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => match ($state instanceof PharmacyStatus ? $state->value : $state) {
                                'approved' => 'معتمدة',
                                'under_review' => 'قيد المراجعة',
                                'rejected' => 'مرفوضة',
                                'suspended' => 'موقوفة',
                                default => (string) $state,
                            })
                            ->color(fn ($state): string => match ($state instanceof PharmacyStatus ? $state->value : $state) {
                                'approved' => 'success',
                                'under_review' => 'warning',
                                'rejected' => 'danger',
                                'suspended' => 'gray',
                                default => 'primary',
                            }),

                        Infolists\Components\TextEntry::make('approved_at')
                            ->label('تاريخ وتوقيت الاعتماد')
                            ->dateTime('Y-m-d H:i')
                            ->placeholder('لم تُعتمد بعد'),

                        Infolists\Components\TextEntry::make('rejection_reason')
                            ->label('سبب الرفض المدون')
                            ->placeholder('لا يوجد')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('admin_notes')
                            ->label('ملاحظات المراجع الإدارية')
                            ->placeholder('لا توجد ملاحظات')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // سنضيف هنا مديري العلاقات (Relation Managers) لاحقاً
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPharmacies::route('/'),
            'create' => Pages\CreatePharmacy::route('/create'),
            'view' => Pages\ViewPharmacy::route('/{record}'),
            'edit' => Pages\EditPharmacy::route('/{record}/edit'),
        ];
    }
}
