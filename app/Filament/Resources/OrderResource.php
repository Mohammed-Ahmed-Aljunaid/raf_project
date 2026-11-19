<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\OrderAudit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * OrderResource
 *
 * غرفة العمليات ومراقبة الطلبات الحية وإعادة توجيه النواقص التشغيلية.
 * مخصصة لدور موظف العمليات (Operations) والمدير العام (Admin).
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationLabel = 'غرفة العمليات ومتابعة الطلبات';

    protected static ?string $modelLabel = 'طلب دواء';

    protected static ?string $pluralModelLabel = 'الطلبات ومسارات العمليات الحية';

    protected static ?string $navigationGroup = 'إدارة العمليات والطلبات';

    protected static ?int $navigationSort = 1;

    /**
     * العداد التنبيهي: عدد الطلبات التي تحتاج لإعادة توفير فوري (Needs Restocking).
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()->where('status', OrderStatus::NeedsRestocking->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية للطلب')
                    ->schema([
                        Forms\Components\TextInput::make('order_number')
                            ->label('رقم الطلب')
                            ->disabled(),

                        Forms\Components\Select::make('status')
                            ->label('حالة الطلب')
                            ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]))
                            ->required(),

                        Forms\Components\Select::make('payment_status')
                            ->label('حالة الدفع')
                            ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]))
                            ->required(),

                        Forms\Components\TextInput::make('delivery_otp')
                            ->label('رمز التسليم السري (OTP)')
                            ->disabled(),

                        Forms\Components\Textarea::make('internal_notes')
                            ->label('ملاحظات غرفة العمليات الداخلية')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('تم نسخ رقم الطلب')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('العميل')
                    ->searchable()
                    ->description(fn (Order $record): ?string => $record->customer?->phone),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة الطلب')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => match ($state) {
                        OrderStatus::Pending => 'warning',
                        OrderStatus::Confirmed => 'info',
                        OrderStatus::Processing => 'primary',
                        OrderStatus::OutForDelivery => 'secondary',
                        OrderStatus::Delivered, OrderStatus::Completed => 'success',
                        OrderStatus::NeedsRestocking => 'danger',
                        OrderStatus::Cancelled, OrderStatus::Failed => 'gray',
                    }),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('الدفع')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid => 'success',
                        PaymentStatus::Pending => 'warning',
                        PaymentStatus::PartiallyPaid => 'info',
                        PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'secondary',
                        PaymentStatus::Failed => 'danger',
                    }),

                Tables\Columns\TextColumn::make('total_pickup_points')
                    ->label('محطات الاستلام')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?int $state): string => ($state ?? 1).' صيدلية'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('الإجمالي')
                    ->money('YER')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي')
                    ->weight(FontWeight::Bold)
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ ووقت الإنشاء')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الطلب')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('حالة الدفع')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('تفاصيل ومسار الطلب')
                    ->icon('heroicon-o-eye'),

                // زر معالجة إعادة التوفير الفوري (Needs Restocking)
                Tables\Actions\Action::make('handleRestock')
                    ->label('معالجة إعادة التوفير')
                    ->icon('heroicon-o-arrow-path-rounded-square')
                    ->color('warning')
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::NeedsRestocking)
                    ->form([
                        Forms\Components\Radio::make('restock_decision')
                            ->label('الإجراء التشغيلي المتخذ')
                            ->options([
                                'reassign_alternative_pharmacy' => 'إعادة توجيه الصنف الناقص لصيدلية بديلة متاحة',
                                'exclude_item_and_continue' => 'استبعاد الصنف الناقص واستكمال توصيل باقي أدوية الطلب',
                                'propose_alternative_to_customer' => 'إرسال مقترح الدواء البديل للعميل مع مهلة للموافقة',
                            ])
                            ->default('reassign_alternative_pharmacy')
                            ->required(),

                        Forms\Components\Select::make('alternative_pharmacy_id')
                            ->label('الصيدلية البديلة المختارة')
                            ->options(fn () => \App\Models\Pharmacy::query()->where('status', \App\Enums\PharmacyStatus::Approved)->pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn (\Filament\Forms\Get $get): bool => $get('restock_decision') === 'reassign_alternative_pharmacy'),

                        Forms\Components\Textarea::make('operational_notes')
                            ->label('ملاحظات وتفاصيل التوجيه')
                            ->placeholder('دوّن اسم الصيدلية البديلة، أو الصنف المستبعد، ورسالة العميل...')
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(\App\Actions\Operations\ReFulfillOrderItemAction::class)->execute(
                            order: $record,
                            operationsStaff: auth()->user(),
                            decision: $data['restock_decision'],
                            notes: $data['operational_notes'],
                            alternativePharmacyId: ! empty($data['alternative_pharmacy_id']) ? (int) $data['alternative_pharmacy_id'] : null,
                        );

                        Notification::make()
                            ->title('تمت معالجة إعادة التوفير بنجاح')
                            ->body('تم تحويل الطلب إلى مسار التجهيز والمتابعة وتوثيق الإجراء.')
                            ->success()
                            ->send();
                    }),

                // زر الإلغاء التشغيلي
                Tables\Actions\Action::make('cancelOrder')
                    ->label('إلغاء تشغيلي')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => $record->canBeCancelled())
                    ->requiresConfirmation()
                    ->modalHeading('إلغاء الطلب من غرفة العمليات')
                    ->modalDescription('هل أنت متأكد من إلغاء هذا الطلب؟ سيتم فك حجوزات الأدوية في الصيدليات وتسجيل سبب الإلغاء.')
                    ->form([
                        Forms\Components\Textarea::make('cancelled_reason')
                            ->label('سبب الإلغاء التشغيلي')
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $oldStatus = $record->status->value;

                        $record->update([
                            'status' => OrderStatus::Cancelled,
                            'cancelled_reason' => $data['cancelled_reason'],
                            'cancelled_by' => auth()->id(),
                        ]);

                        // توثيق الإلغاء في سجل التدقيق
                        OrderAudit::query()->create([
                            'order_id' => $record->id,
                            'user_id' => auth()->id(),
                            'action' => 'cancelled_by_operations',
                            'description' => 'تم إلغاء الطلب من قبل موظف العمليات: '.$data['cancelled_reason'],
                            'changes' => [
                                'old_status' => $oldStatus,
                                'new_status' => OrderStatus::Cancelled->value,
                                'reason' => $data['cancelled_reason'],
                            ],
                            'ip_address' => request()->ip(),
                            'user_agent' => request()->userAgent(),
                        ]);

                        Notification::make()
                            ->title('تم إلغاء الطلب تشغيلياً')
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات ومسار الطلب')
                    ->schema([
                        Infolists\Components\TextEntry::make('order_number')
                            ->label('رقم الطلب')
                            ->weight(FontWeight::Bold)
                            ->fontFamily('mono')
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('status')
                            ->label('حالة الطلب')
                            ->badge()
                            ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                            ->color(fn (OrderStatus $state): string => match ($state) {
                                OrderStatus::Pending => 'warning',
                                OrderStatus::Confirmed => 'info',
                                OrderStatus::Processing => 'primary',
                                OrderStatus::OutForDelivery => 'secondary',
                                OrderStatus::Delivered, OrderStatus::Completed => 'success',
                                OrderStatus::NeedsRestocking => 'danger',
                                OrderStatus::Cancelled, OrderStatus::Failed => 'gray',
                            }),

                        Infolists\Components\TextEntry::make('payment_status')
                            ->label('حالة الدفع')
                            ->badge()
                            ->formatStateUsing(fn (PaymentStatus $state): string => $state->label()),

                        Infolists\Components\TextEntry::make('delivery_otp')
                            ->label('رمز التسليم للعميل (Delivery OTP)')
                            ->badge()
                            ->color('warning')
                            ->fontFamily('mono'),

                        Infolists\Components\TextEntry::make('total_amount')
                            ->label('إجمالي الفاتورة')
                            ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('delivery_fee')
                            ->label('رسوم التوصيل')
                            ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي'),

                        Infolists\Components\TextEntry::make('total_pickup_points')
                            ->label('عدد محطات الاستلام (صيدليات مختلفة)')
                            ->badge()
                            ->color('info')
                            ->formatStateUsing(fn (?int $state): string => ($state ?? 1).' صيدلية'),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('وقت إنشاء الطلب')
                            ->dateTime('Y-m-d H:i:s'),

                        Infolists\Components\TextEntry::make('confirmed_at')
                            ->label('وقت تأكيد الحجز')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يتم التأكيد بعد'),

                        Infolists\Components\TextEntry::make('delivered_at')
                            ->label('وقت التسليم للعميل')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يُسلّم بعد'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('عنوان التوصيل المعتمد')
                    ->schema([
                        Infolists\Components\TextEntry::make('customer.name')
                            ->label('اسم العميل'),

                        Infolists\Components\TextEntry::make('customer.phone')
                            ->label('رقم هاتف العميل')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('delivery_address_snapshot.governorate')
                            ->label('المحافظة')
                            ->badge(),

                        Infolists\Components\TextEntry::make('delivery_address_snapshot.district')
                            ->label('المديرية')
                            ->badge(),

                        Infolists\Components\TextEntry::make('delivery_address_snapshot.description')
                            ->label('العنوان التفصيلي')
                            ->columnSpan(2),

                        Infolists\Components\Actions::make([
                            Infolists\Components\Actions\Action::make('openCustomerMap')
                                ->label('فتح موقع العميل على خرائط Google')
                                ->icon('heroicon-o-map-pin')
                                ->color('primary')
                                ->url(fn (Order $record): ?string => ($record->delivery_address_snapshot && isset($record->delivery_address_snapshot['latitude'], $record->delivery_address_snapshot['longitude']))
                                    ? "https://www.google.com/maps?q={$record->delivery_address_snapshot['latitude']},{$record->delivery_address_snapshot['longitude']}"
                                    : null)
                                ->openUrlInNewTab()
                                ->visible(fn (Order $record): bool => ! empty($record->delivery_address_snapshot['latitude'])),
                        ]),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('خريطة مسار التوصيل الميداني (السائق والصيدليات والعميل)')
                    ->schema([
                        Infolists\Components\ViewEntry::make('route_map')
                            ->hiddenLabel()
                            ->view('filament.resources.orders.order-route-map'),
                    ]),

                Infolists\Components\Section::make('الوصفات الطبية المرفقة (Prescriptions)')
                    ->visible(fn (Order $record): bool => $record->all_prescriptions->isNotEmpty())
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('all_prescriptions')
                            ->label('الوصفات المرفقة بالطلب')
                            ->schema([
                                Infolists\Components\ImageEntry::make('image_url')
                                    ->label('صورة الوصفة الطبية')
                                    ->height(180)
                                    ->url(fn ($record) => $record?->image_url)
                                    ->openUrlInNewTab(),

                                Infolists\Components\TextEntry::make('estimated_medicine_count')
                                    ->label('العدد التقديري')
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => $state ? $state.' أدوية' : 'غير محدد'),

                                Infolists\Components\IconEntry::make('customer_count_not_sure')
                                    ->label('غير متأكد من العدد؟')
                                    ->boolean(),

                                Infolists\Components\TextEntry::make('patient_name')
                                    ->label('اسم المريض')
                                    ->placeholder('غير محدد'),

                                Infolists\Components\TextEntry::make('notes')
                                    ->label('ملاحظات العميل')
                                    ->placeholder('لا توجد ملاحظات')
                                    ->columnSpan(2),
                            ])
                            ->columns(6),
                    ]),

                Infolists\Components\Section::make('الأدوية المطلوبة والصيدليات الموردة (Order Splitting)')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('orderItems')
                            ->label('عناصر الطلب')
                            ->schema([
                                Infolists\Components\TextEntry::make('medicine_name')
                                    ->label('اسم الدواء')
                                    ->weight(FontWeight::Bold),

                                Infolists\Components\TextEntry::make('pharmacy.name')
                                    ->label('الصيدلية الموفرة')
                                    ->badge()
                                    ->color('info')
                                    ->placeholder('غير محدد'),

                                Infolists\Components\TextEntry::make('quantity')
                                    ->label('الكمية')
                                    ->badge(),

                                Infolists\Components\TextEntry::make('unit_price')
                                    ->label('سعر الوحدة')
                                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي'),

                                Infolists\Components\TextEntry::make('total_price')
                                    ->label('الإجمالي')
                                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي')
                                    ->weight(FontWeight::Bold),

                                Infolists\Components\IconEntry::make('is_alternative')
                                    ->label('دواء بديل؟')
                                    ->boolean(),
                            ])
                            ->columns(6),
                    ]),

                Infolists\Components\Section::make('سجل التدقيق والمتابعة التاريخية للطلب (Audit Trail)')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('audits')
                            ->label('الأحداث والعمليات المسجلة')
                            ->schema([
                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('الوقت')
                                    ->dateTime('Y-m-d H:i:s'),

                                Infolists\Components\TextEntry::make('action')
                                    ->label('الإجراء')
                                    ->badge(),

                                Infolists\Components\TextEntry::make('user.name')
                                    ->label('الموظف / الطرف المسؤول')
                                    ->placeholder('النظام التلقائي'),

                                Infolists\Components\TextEntry::make('description')
                                    ->label('التفاصيل')
                                    ->columnSpan(3),
                            ])
                            ->columns(6),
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
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
