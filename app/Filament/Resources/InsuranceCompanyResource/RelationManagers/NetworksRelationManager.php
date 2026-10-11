<?php

declare(strict_types=1);

namespace App\Filament\Resources\InsuranceCompanyResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * NetworksRelationManager
 *
 * إدارة الشبكات والخطط التأمينية التابعة للشركة (Gold, Silver, VIP...).
 */
class NetworksRelationManager extends RelationManager
{
    protected static string $relationship = 'networks';

    protected static ?string $title = 'الشبكات والخطط التأمينية المعتمدة';

    protected static ?string $modelLabel = 'خطة تأمينية';

    protected static ?string $pluralModelLabel = 'الشبكات والخطط التأمينية';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('اسم الشبكة / الخطة التأمينية')
                    ->placeholder('مثال: الشبكة الذهبية (Gold)، شبكة كبار الشخصيات (VIP)')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('coverage_percentage')
                    ->label('نسبة تغطية التأمين (%)')
                    ->numeric()
                    ->default(80.00)
                    ->suffix('%')
                    ->required()
                    ->helperText('النسبة المئوية التي تتحملها شركة التأمين من تكلفة الدواء المعتمد.'),

                Forms\Components\TextInput::make('copay_percentage')
                    ->label('نسبة تحمل العميل / المشترك (%)')
                    ->numeric()
                    ->default(20.00)
                    ->suffix('%')
                    ->required()
                    ->helperText('النسبة المئوية التي يدفعها العميل نقداً أو عبر المحفظة.'),

                Forms\Components\TextInput::make('max_coverage_limit')
                    ->label('سقف التغطية الأقصى للطلب الواحد (بالريال اليمني)')
                    ->numeric()
                    ->prefix('ر.ي')
                    ->placeholder('مثال: 50000.00 (اتركه فارغاً إن لم يوجد حد أقصى)'),

                Forms\Components\Toggle::make('requires_prescription')
                    ->label('تشترط وجود وصفة طبية معتمدة إجبارياً (Rx Required)')
                    ->helperText('لن يتم تطبيق التغطية التأمينية إذا لم يرفق العميل وصفة طبية.')
                    ->default(true),

                Forms\Components\Toggle::make('is_active')
                    ->label('الخطة نشطة ومتاحة للاستخدام')
                    ->default(true),

                Forms\Components\Textarea::make('notes')
                    ->label('شروط واستثناءات الخطة')
                    ->placeholder('الأدوية المستثناة، متطلبات الموافقة المسبقة...')
                    ->rows(3)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الخطة')
                    ->searchable()
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('coverage_percentage')
                    ->label('تغطية التأمين')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 1).' %')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('copay_percentage')
                    ->label('تحمل العميل')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 1).' %')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('max_coverage_limit')
                    ->label('سقف التغطية')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : 'بدون سقف')
                    ->sortable(),

                Tables\Columns\IconColumn::make('requires_prescription')
                    ->label('روشتة إجبارية؟')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('نشطة؟'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة خطة تأمينية جديدة'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('تعديل'),
                Tables\Actions\DeleteAction::make()
                    ->label('حذف'),
            ]);
    }
}
