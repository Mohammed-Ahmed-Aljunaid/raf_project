<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\InsuranceCompanyResource\Pages;
use App\Filament\Resources\InsuranceCompanyResource\RelationManagers;
use App\Models\InsuranceCompany;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * InsuranceCompanyResource
 *
 * إدارة شركات التأمين الطبي المعتمدة في اليمن وشبكاتها وخطط التغطية.
 * محصورة حصرياً بمدير النظام (Admin).
 */
class InsuranceCompanyResource extends Resource
{
    protected static ?string $model = InsuranceCompany::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'شركات وشبكات التأمين';

    protected static ?string $modelLabel = 'شركة تأمين';

    protected static ?string $pluralModelLabel = 'شركات التأمين والشبكات الطبية';

    protected static ?string $navigationGroup = 'الإعدادات العامة والكتالوج المركزي';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = InsuranceCompany::query()->where('is_active', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات شركة التأمين الطبي')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم شركة التأمين')
                            ->placeholder('مثال: شركة أمان للتأمين، الشركة المتحدة للتأمين')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('code')
                            ->label('رمز / كود الشركة التعريفي')
                            ->placeholder('مثال: AMAN, UIC, SABA')
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('phone')
                            ->label('هاتف خدمة العملاء / قسم المطالبات')
                            ->tel()
                            ->placeholder('+9671xxxxxx أو 77xxxxxxx')
                            ->maxLength(50),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني للربط والمطالبات')
                            ->email()
                            ->placeholder('claims@insurance-company.ye')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('address')
                            ->label('عنوان المقر الرئيسي')
                            ->placeholder('مثال: صنعاء - شارع الزبيري')
                            ->maxLength(255),

                        Forms\Components\Toggle::make('is_active')
                            ->label('الشركة نشطة ومعتمدة في المنصة')
                            ->default(true),

                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات واتفاقية الربط')
                            ->placeholder('تفاصيل شروط التعاقد، قنوات التواصل السريعة...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم شركة التأمين')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('code')
                    ->label('الرمز')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('هاتف التواصل')
                    ->icon('heroicon-m-phone')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('networks_count')
                    ->counts('networks')
                    ->label('الخطط التأمينية')
                    ->badge()
                    ->color('success'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('نشطة؟'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->date('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('حالة التعاقد')
                    ->trueLabel('الشركات المعتمدة فقط')
                    ->falseLabel('الشركات المعطلة'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('بطاقة الشركة'),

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
                Infolists\Components\Section::make('بطاقة شركة التأمين المعتمدة')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('اسم شركة التأمين')
                            ->weight(FontWeight::Bold)
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('code')
                            ->label('رمز الشركة التعريفي')
                            ->badge()
                            ->color('info'),

                        Infolists\Components\TextEntry::make('phone')
                            ->label('هاتف التواصل')
                            ->placeholder('غير محدد'),

                        Infolists\Components\TextEntry::make('email')
                            ->label('البريد الإلكتروني للمطالبات')
                            ->placeholder('غير محدد'),

                        Infolists\Components\TextEntry::make('address')
                            ->label('المقر الرئيسي')
                            ->placeholder('غير محدد'),

                        Infolists\Components\IconEntry::make('is_active')
                            ->label('معتمدة ونشطة في المنصة')
                            ->boolean(),

                        Infolists\Components\TextEntry::make('notes')
                            ->label('ملاحظات واتفاقية الربط')
                            ->placeholder('لا توجد ملاحظات إضافية')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\NetworksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsuranceCompanies::route('/'),
            'create' => Pages\CreateInsuranceCompany::route('/create'),
            'view' => Pages\ViewInsuranceCompany::route('/{record}'),
            'edit' => Pages\EditInsuranceCompany::route('/{record}/edit'),
        ];
    }
}
