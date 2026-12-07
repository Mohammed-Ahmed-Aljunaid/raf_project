<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\DeliveryTaskStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\DeliveryTaskResource\Pages;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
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
use Illuminate\Support\Facades\DB;

/**
 * DeliveryTaskResource
 *
 * لوحة موزع السائقين: إسناد المهام، متابعة محطات الاستلام المتعددة،
 * مراقبة العهدة الميدانية، ومعالجة بلاغات مشاكل الاستلام وطوارئ السائقين.
 * مخصصة لدور موظف توزيع السائقين (Dispatcher) والمدير العام (Admin).
 */
class DeliveryTaskResource extends Resource
{
    protected static ?string $model = DeliveryTask::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'توزيع ومتابعة السائقين';

    protected static ?string $modelLabel = 'مهمة توصيل';

    protected static ?string $pluralModelLabel = 'مهام التوصيل والمحطات الميدانية';

    protected static ?string $navigationGroup = 'إدارة الحركة وتوزيع السائقين';

    protected static ?int $navigationSort = 1;

    /**
     * شارة العداد التنبيهي: عدد المهام التي سجل السائقون فيها مشاكل استلام (ProblemReported).
     */
    public static function getNavigationBadge(): ?string
    {
        $count = DeliveryTask::query()->where('status', DeliveryTaskStatus::ProblemReported->value)->count();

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
                Forms\Components\Section::make('بيانات مهمة التوصيل')
                    ->schema([
                        Forms\Components\Select::make('order_id')
                            ->label('الطلب المرتبط')
                            ->relationship('order', 'order_number')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit'),

                        Forms\Components\Select::make('delivery_employee_id')
                            ->label('السائق المكلف')
                            ->relationship('deliveryEmployee', 'name')
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة المهمة')
                            ->options(collect(DeliveryTaskStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]))
                            ->default(DeliveryTaskStatus::Assigned->value)
                            ->required(),

                        Forms\Components\TextInput::make('otp')
                            ->label('رمز التسليم للعميل (OTP)')
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('رقم المهمة')
                    ->formatStateUsing(fn ($state) => 'TASK-#'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->color('primary')
                    ->sortable(),

                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('تم نسخ رقم الطلب')
                    ->weight(FontWeight::Bold),

                Tables\Columns\TextColumn::make('deliveryEmployee.name')
                    ->label('السائق المكلف')
                    ->searchable()
                    ->description(fn (DeliveryTask $record): ?string => $record->deliveryEmployee?->phone),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة المهمة')
                    ->badge()
                    ->formatStateUsing(fn (DeliveryTaskStatus $state): string => $state->label())
                    ->color(fn (DeliveryTaskStatus $state): string => match ($state) {
                        DeliveryTaskStatus::Assigned => 'info',
                        DeliveryTaskStatus::PickupConfirmed => 'primary',
                        DeliveryTaskStatus::OutForDelivery => 'warning',
                        DeliveryTaskStatus::Delivered => 'success',
                        DeliveryTaskStatus::ProblemReported => 'danger',
                        DeliveryTaskStatus::Cancelled, DeliveryTaskStatus::Failed => 'gray',
                    }),

                Tables\Columns\TextColumn::make('pickups_count')
                    ->label('محطات الاستلام')
                    ->counts('pickups')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state): string => $state.' صيدلية'),

                Tables\Columns\TextColumn::make('order.delivery_address_snapshot.district')
                    ->label('منطقة التسليم')
                    ->badge()
                    ->color('secondary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('وقت الإسناد')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة المهمة')
                    ->options(collect(DeliveryTaskStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])),

                Tables\Filters\SelectFilter::make('delivery_employee_id')
                    ->label('تصفية حسب السائق')
                    ->relationship('deliveryEmployee', 'name'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('تتبع المسار والمحطات')
                    ->icon('heroicon-o-eye'),

                // زر إعادة إسناد المهمة لسائق آخر (طوارئ السائقين - البند 47)
                Tables\Actions\Action::make('reassignDriver')
                    ->label('إعادة إسناد لسائق')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('warning')
                    ->visible(fn (DeliveryTask $record): bool => ! in_array($record->status, [DeliveryTaskStatus::Delivered, DeliveryTaskStatus::Cancelled], true))
                    ->form(fn (DeliveryTask $record): array => static::getReassignDriverFormSchema($record))
                    ->action(fn (DeliveryTask $record, array $data) => static::performReassignDriver($record, $data)),

                // زر معالجة بلاغ مشكلة الاستلام (البند 53 و 54)
                Tables\Actions\Action::make('resolveProblem')
                    ->label('معالجة بلاغ الاستلام')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (DeliveryTask $record): bool => $record->status === DeliveryTaskStatus::ProblemReported)
                    ->form(static::getResolveProblemFormSchema())
                    ->action(fn (DeliveryTask $record, array $data) => static::performResolveProblem($record, $data)),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات مهمة التوصيل والطلب المرتبط')
                    ->schema([
                        Infolists\Components\TextEntry::make('id')
                            ->label('رقم المهمة')
                            ->formatStateUsing(fn ($state) => 'TASK-#'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                            ->weight(FontWeight::Bold)
                            ->fontFamily('mono')
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('order.order_number')
                            ->label('رقم الطلب')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('status')
                            ->label('حالة المهمة')
                            ->badge()
                            ->formatStateUsing(fn (DeliveryTaskStatus $state): string => $state->label())
                            ->color(fn (DeliveryTaskStatus $state): string => match ($state) {
                                DeliveryTaskStatus::Assigned => 'info',
                                DeliveryTaskStatus::PickupConfirmed => 'primary',
                                DeliveryTaskStatus::OutForDelivery => 'warning',
                                DeliveryTaskStatus::Delivered => 'success',
                                DeliveryTaskStatus::ProblemReported => 'danger',
                                DeliveryTaskStatus::Cancelled, DeliveryTaskStatus::Failed => 'gray',
                            }),

                        Infolists\Components\TextEntry::make('otp')
                            ->label('رمز التسليم للعميل (Delivery OTP)')
                            ->badge()
                            ->color('warning')
                            ->fontFamily('mono'),

                        Infolists\Components\TextEntry::make('pickup_started_at')
                            ->label('وقت بدء الاستلام')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يبدأ بعد'),

                        Infolists\Components\TextEntry::make('pickup_completed_at')
                            ->label('وقت اكتمال الاستلام من الصيدليات')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يكتمل بعد'),

                        Infolists\Components\TextEntry::make('out_for_delivery_at')
                            ->label('وقت الانطلاق نحو العميل')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم ينطلق بعد'),

                        Infolists\Components\TextEntry::make('delivered_at')
                            ->label('وقت التسليم النهائي للعميل')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يُسلّم بعد'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('بيانات السائق المكلف والمركبة')
                    ->schema([
                        Infolists\Components\TextEntry::make('deliveryEmployee.name')
                            ->label('اسم السائق')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('deliveryEmployee.phone')
                            ->label('رقم هاتف السائق')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('deliveryEmployee.vehicle_type')
                            ->label('نوع المركبة')
                            ->badge(),

                        Infolists\Components\TextEntry::make('deliveryEmployee.vehicle_plate')
                            ->label('رقم اللوحة')
                            ->badge()
                            ->color('secondary'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('محطات الاستلام المتسلسلة من الصيدليات (Multi-Stop Pickups)')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('pickups')
                            ->label('محطات الاستلام مرتبة حسب المسار')
                            ->schema([
                                Infolists\Components\TextEntry::make('stop_sequence')
                                    ->label('تسلسل المحطة')
                                    ->badge()
                                    ->color('primary')
                                    ->formatStateUsing(fn ($state) => 'محطة رقم '.$state),

                                Infolists\Components\TextEntry::make('pharmacy.name')
                                    ->label('اسم الصيدلية')
                                    ->weight(FontWeight::Bold),

                                Infolists\Components\TextEntry::make('pharmacy.address')
                                    ->label('عنوان الصيدلية'),

                                Infolists\Components\TextEntry::make('handover_verification_code')
                                    ->label('رمز التسليم السري (QR/PIN)')
                                    ->badge()
                                    ->color('warning')
                                    ->fontFamily('mono'),

                                Infolists\Components\TextEntry::make('status')
                                    ->label('حالة الاستلام')
                                    ->badge(),

                                Infolists\Components\TextEntry::make('completed_at')
                                    ->label('تاريخ ووقت الاستلام')
                                    ->dateTime('H:i:s Y-m-d')
                                    ->placeholder('بانتظار السائق'),
                            ])
                            ->columns(6),
                    ]),

                Infolists\Components\Section::make('أدوية المهمة وسجل الفحص وبلاغات المشاكل (Inspection & Issues)')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('taskMedicines')
                            ->label('قائمة الأدوية الخاضعة للفحص الميداني')
                            ->schema([
                                Infolists\Components\TextEntry::make('orderItem.medicine_name')
                                    ->label('اسم الدواء')
                                    ->weight(FontWeight::Bold),

                                Infolists\Components\TextEntry::make('quantity_expected')
                                    ->label('الكمية المطلوبة'),

                                Infolists\Components\TextEntry::make('quantity_actual')
                                    ->label('الكمية المستلمة فعلياً')
                                    ->placeholder('لم تُفحص بعد'),

                                Infolists\Components\TextEntry::make('expiration_date')
                                    ->label('تاريخ الصلاحية الفعلي')
                                    ->date('Y-m')
                                    ->placeholder('لم يُسجل بعد'),

                                Infolists\Components\IconEntry::make('is_verified')
                                    ->label('تم الفحص بنجاح؟')
                                    ->boolean(),

                                Infolists\Components\TextEntry::make('problem_reason')
                                    ->label('سبب بلاغ المشكلة (إن وجد)')
                                    ->badge()
                                    ->color('danger')
                                    ->placeholder('لا توجد مشكلة'),

                                Infolists\Components\TextEntry::make('driver_notes')
                                    ->label('ملاحظة السائق')
                                    ->columnSpan(6)
                                    ->placeholder('لا توجد ملاحظات إضافية'),
                            ])
                            ->columns(6),
                    ]),

                Infolists\Components\Section::make('خريطة مسار المهمة الميدانية (السائق والصيدليات ومنزل العميل)')
                    ->schema([
                        Infolists\Components\ViewEntry::make('task_route_map')
                            ->hiddenLabel()
                            ->view('filament.resources.orders.order-route-map'),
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
            'index' => Pages\ListDeliveryTasks::route('/'),
            'create' => Pages\CreateDeliveryTask::route('/create'),
            'view' => Pages\ViewDeliveryTask::route('/{record}'),
            'edit' => Pages\EditDeliveryTask::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    public static function getReassignDriverFormSchema(?DeliveryTask $record = null): array
    {
        return [
            Forms\Components\Select::make('new_employee_id')
                ->label('اختر السائق البديل')
                ->options(fn () => DeliveryEmployee::query()
                    ->where('is_active', true)
                    ->when($record?->delivery_employee_id, fn ($q, $currentId) => $q->where('id', '!=', $currentId))
                    ->pluck('name', 'id')
                )
                ->searchable()
                ->required(),

            Forms\Components\Textarea::make('reassignment_reason')
                ->label('سبب إعادة التوجيه والإسناد')
                ->placeholder('دوّن سبب تغيير السائق (تعطل دراجة، تأخر، ظرف طارئ ميداني)...')
                ->required(),
        ];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    public static function getResolveProblemFormSchema(): array
    {
        return [
            Forms\Components\Radio::make('resolution_decision')
                ->label('قرار موزع السائقين')
                ->options([
                    'retry_pickup' => 'تم استبدال الصنف بالصيدلية - مواصلة السائق للاستلام',
                    'exclude_stop' => 'استبعاد هذه المحطة ومواصلة باقي الرحلة',
                    'out_for_delivery' => 'تم حل المشكلة وتوجيه السائق نحو العميل',
                ])
                ->default('retry_pickup')
                ->required(),

            Forms\Components\Textarea::make('resolution_notes')
                ->label('ملاحظات الحل والمتابعة الميدانية')
                ->required(),
        ];
    }

    public static function performReassignDriver(DeliveryTask $record, array $data): void
    {
        DB::transaction(function () use ($record, $data): void {
            $oldEmployee = $record->deliveryEmployee;
            $oldDriver = $oldEmployee?->name ?? 'غير محدد';
            $newEmployee = DeliveryEmployee::query()->findOrFail($data['new_employee_id']);

            if ($oldEmployee && $oldEmployee->id !== $newEmployee->id) {
                $oldEmployee->update(['is_available' => true]);
            }

            $newEmployee->update(['is_available' => false]);

            $record->update([
                'delivery_employee_id' => $newEmployee->id,
            ]);

            $orderStatus = $record->order?->status?->value;
            if ($record->order_id) {
                OrderAudit::query()->create([
                    'order_id' => $record->order_id,
                    'user_id' => auth()->id(),
                    'actor_role' => 'dispatcher',
                    'action' => 'driver_reassigned',
                    'from_status' => $orderStatus,
                    'to_status' => $orderStatus,
                    'description' => "تمت إعادة إسناد المهمة من السائق ({$oldDriver}) إلى السائق ({$newEmployee->name}). السبب: {$data['reassignment_reason']}",
                    'changes' => [
                        'old_driver' => $oldDriver,
                        'old_employee_id' => $oldEmployee?->id,
                        'new_driver' => $newEmployee->name,
                        'new_employee_id' => $newEmployee->id,
                        'reason' => $data['reassignment_reason'],
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            }

            Notification::make()
                ->title('تمت إعادة إسناد المهمة بنجاح')
                ->body("تم تحويل المهمة من ({$oldDriver}) إلى السائق ({$newEmployee->name}). السبب: {$data['reassignment_reason']}")
                ->success()
                ->send();
        });
    }

    public static function performResolveProblem(DeliveryTask $record, array $data): void
    {
        DB::transaction(function () use ($record, $data): void {
            $newStatus = match ($data['resolution_decision']) {
                'retry_pickup' => DeliveryTaskStatus::Assigned,
                'exclude_stop' => DeliveryTaskStatus::PickupConfirmed,
                'out_for_delivery' => DeliveryTaskStatus::OutForDelivery,
            };

            $taskUpdates = ['status' => $newStatus];
            if ($newStatus === DeliveryTaskStatus::PickupConfirmed) {
                $taskUpdates['pickup_completed_at'] = $record->pickup_completed_at ?? now();
            } elseif ($newStatus === DeliveryTaskStatus::OutForDelivery) {
                $taskUpdates['pickup_completed_at'] = $record->pickup_completed_at ?? now();
                $taskUpdates['out_for_delivery_at'] = $record->out_for_delivery_at ?? now();
            }

            $oldTaskStatus = $record->status instanceof DeliveryTaskStatus ? $record->status->value : (string) $record->status;
            $record->update($taskUpdates);

            $order = $record->order;
            $fromOrderStatus = $order?->status instanceof OrderStatus ? $order->status->value : ($order?->status ? (string) $order->status : null);
            $targetOrderStatus = $newStatus === DeliveryTaskStatus::OutForDelivery
                ? OrderStatus::OutForDelivery
                : OrderStatus::Processing;

            if ($order) {
                $orderUpdates = ['status' => $targetOrderStatus];
                if ($targetOrderStatus === OrderStatus::OutForDelivery && ! $order->picked_up_at) {
                    $orderUpdates['picked_up_at'] = now();
                }
                $order->update($orderUpdates);

                OrderAudit::query()->create([
                    'order_id' => $order->id,
                    'user_id' => auth()->id(),
                    'actor_role' => 'dispatcher',
                    'action' => 'delivery_problem_resolved',
                    'from_status' => $fromOrderStatus,
                    'to_status' => $targetOrderStatus->value,
                    'description' => 'تمت معالجة بلاغ استلام المهمة بقرار: '.$data['resolution_decision'],
                    'changes' => [
                        'decision' => $data['resolution_decision'],
                        'notes' => $data['resolution_notes'],
                        'old_task_status' => $oldTaskStatus,
                        'new_task_status' => $newStatus->value,
                        'new_order_status' => $targetOrderStatus->value,
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            }

            Notification::make()
                ->title('تمت معالجة بلاغ الاستلام بنجاح')
                ->body('تم تحديث حالة المهمة والطلب وتوجيه السائق ميدانياً.')
                ->success()
                ->send();
        });
    }
}
