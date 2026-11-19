<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\DosageForm;
use App\Filament\Resources\MedicineResource\Pages;
use App\Models\Medicine;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;

/**
 * MedicineResource
 *
 * إدارة الكتالوج المركزي الموحد للأدوية، وضبط اشتراطات الوصفات الطبية،
 * وتحديد السقوف السعرية الإرشادية لوزارة الصحة.
 * مخصصة حصرياً لدور مدير النظام (Admin).
 */
class MedicineResource extends Resource
{
    protected static ?string $model = Medicine::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $navigationLabel = 'الكتالوج المركزي للأدوية';

    protected static ?string $modelLabel = 'دواء مصرح';

    protected static ?string $pluralModelLabel = 'كتالوج الأدوية والتسعير الرسمي';

    protected static ?string $navigationGroup = 'الإعدادات العامة والكتالوج المركزي';

    protected static ?int $navigationSort = 1;

    /**
     * العداد التنبيهي: إجمالي عدد الأدوية النشطة المعتمدة في الكتالوج.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Medicine::query()->where('is_active', true)->count();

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
                Forms\Components\Section::make('البيانات الأساسية للدواء')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('الاسم التجاري للدواء')
                            ->placeholder('مثال: Panadol Extra, Augmentin')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('active_ingredient')
                            ->label('المادة الفعالة / الاسم العلمي')
                            ->placeholder('مثال: Paracetamol / Caffeine, Amoxicillin')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('concentration')
                            ->label('التركيز الدوائي')
                            ->placeholder('مثال: 500mg, 1g, 250mg/5ml')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\Select::make('dosage_form')
                            ->label('الشكل الدوائي')
                            ->options(collect(DosageForm::cases())->mapWithKeys(fn ($form) => [$form->value => $form->label()]))
                            ->searchable()
                            ->required(),

                        Forms\Components\TextInput::make('manufacturer')
                            ->label('الشركة المصنعة / المستوردة')
                            ->placeholder('مثال: GSK, شفا فارما, سبأ فارما')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('package_size')
                            ->label('حجم وشكل العبوة')
                            ->placeholder('مثال: شريط 10 أقراص, زجاجة 100 مل')
                            ->maxLength(100),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الرقابة الدوائية والتسعير الرسمي لوزارة الصحة')
                    ->schema([
                        Forms\Components\Toggle::make('requires_prescription')
                            ->label('يتطلب وصفة طبية إجبارية (Rx Required)')
                            ->helperText('عند تفعيل هذا الخيار، لن يسمح النظام للعميل بطلب هذا الدواء بدون إرفاق وصفة طبية معتمدة.')
                            ->default(false),

                        Forms\Components\Toggle::make('is_active')
                            ->label('الدواء متاح ونشط في المنصة')
                            ->default(true),

                        Forms\Components\TextInput::make('max_price')
                            ->label('السقف السعري الإرشادي الرسمي (بالريال اليمني)')
                            ->numeric()
                            ->prefix('ر.ي')
                            ->placeholder('0.00')
                            ->helperText('الحد الأعلى المسموح للصيدليات بتقديم عروض أسعار عليه لمنع المغالاة.'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('الصورة والوصف والتحذيرات')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('image')
                            ->collection('medicine_images')
                            ->label('صورة العبوة الرسمية')
                            ->image()
                            ->conversion('preview')
                            ->fetchFileInformation(false)
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('1:1')
                            ->helperText('صورة واضحة وموثوقة للعبوة الرسمية المطابقة للاسم التجاري والشكل الدوائي.'),

                        Forms\Components\Textarea::make('description')
                            ->label('الوصف الدوائي والتحذيرات الصيدلانية')
                            ->placeholder('دواعي الاستعمال، موانع الاستخدام، تحذيرات الحوامل والمرضعات...')
                            ->rows(4),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->collection('medicine_images')
                    ->conversion('thumb')
                    ->label('الصورة')
                    ->circular()
                    ->defaultImageUrl(fn (Medicine $record) => $record->image_url),

                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم التجاري')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('active_ingredient')
                    ->label('المادة الفعالة')
                    ->searchable()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('concentration')
                    ->label('التركيز')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('dosage_form')
                    ->label('الشكل الدوائي')
                    ->badge()
                    ->formatStateUsing(fn (DosageForm $state): string => $state->label())
                    ->color('secondary'),

                Tables\Columns\IconColumn::make('requires_prescription')
                    ->label('بوصفة؟ (Rx)')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('max_price')
                    ->label('السعر الرسمي')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : '-')
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('نشط؟'),
            ])
            ->defaultSort('name', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('dosage_form')
                    ->label('الشكل الدوائي')
                    ->options(collect(DosageForm::cases())->mapWithKeys(fn ($form) => [$form->value => $form->label()])),

                Tables\Filters\TernaryFilter::make('requires_prescription')
                    ->label('شرط الوصفة الطبية')
                    ->trueLabel('أدوية خاضعة لرقابة الوصفة (Rx)')
                    ->falseLabel('أدوية لا تتطلب وصفة (OTC)'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('حالة الإتاحة')
                    ->trueLabel('الأدوية المتاحة فقط')
                    ->falseLabel('الأدوية المعطلة مؤقتاً'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('بطاقة الدواء'),

                Tables\Actions\EditAction::make()
                    ->label('تعديل البيانات'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بطاقة الدواء الرسمية بالكتالوج')
                    ->schema([
                        SpatieMediaLibraryImageEntry::make('image')
                            ->collection('medicine_images')
                            ->conversion('preview')
                            ->label('صورة العبوة')
                            ->circular()
                            ->defaultImageUrl(fn (Medicine $record) => $record->image_url),

                        Infolists\Components\TextEntry::make('name')
                            ->label('الاسم التجاري')
                            ->weight(FontWeight::Bold)
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('active_ingredient')
                            ->label('المادة الفعالة / الاسم العلمي')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('concentration')
                            ->label('التركيز الدوائي')
                            ->badge()
                            ->color('info'),

                        Infolists\Components\TextEntry::make('dosage_form')
                            ->label('الشكل الدوائي')
                            ->badge()
                            ->formatStateUsing(fn (DosageForm $state): string => $state->label()),

                        Infolists\Components\TextEntry::make('manufacturer')
                            ->label('الشركة المصنعة')
                            ->placeholder('غير محدد'),

                        Infolists\Components\TextEntry::make('package_size')
                            ->label('حجم العبوة')
                            ->placeholder('غير محدد'),

                        Infolists\Components\IconEntry::make('requires_prescription')
                            ->label('يتطلب وصفة طبية إجبارية (Rx)')
                            ->boolean()
                            ->trueColor('danger')
                            ->falseColor('success'),

                        Infolists\Components\TextEntry::make('max_price')
                            ->label('السعر الإرشادي الأقصى')
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : 'غير مسعر')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\IconEntry::make('is_active')
                            ->label('متاح في المنصة')
                            ->boolean(),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('الوصف والتحذيرات الصيدلانية')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')
                            ->label('تفاصيل الاستخدام وموانع الاستعمال')
                            ->columnSpanFull()
                            ->placeholder('لا يوجد وصف إضافي مسجل لهذا الدواء.'),
                    ]),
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
            'index' => Pages\ListMedicines::route('/'),
            'create' => Pages\CreateMedicine::route('/create'),
            'view' => Pages\ViewMedicine::route('/{record}'),
            'edit' => Pages\EditMedicine::route('/{record}/edit'),
        ];
    }
}
