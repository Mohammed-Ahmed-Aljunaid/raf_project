<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Filament\Resources\ComplaintResource\Pages;
use App\Models\Complaint;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ComplaintResource
 *
 * لوحة موظف الدعم والنزاعات: استقبال شكاوى العملاء والصيدليات،
 * فحص الأدلة والصور، اتخاذ قرارات التعويض والاسترداد المالي، وفض الخلافات.
 * مخصصة لدور موظف الدعم (Support) والمدير العام (Admin).
 */
class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = 'الشكاوى وفض النزاعات';

    protected static ?string $modelLabel = 'شكوى ونزاع';

    protected static ?string $pluralModelLabel = 'تذاكر الشكاوى والنزاعات';

    protected static ?string $navigationGroup = 'الدعم وخدمة العملاء والنزاعات';

    protected static ?int $navigationSort = 1;

    /**
     * العداد التنبيهي: عدد الشكاوى المفتوحة الجديدة التي تنتظر المراجعة.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Complaint::query()->where('status', ComplaintStatus::Open->value)->count();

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
                Forms\Components\Section::make('بيانات تذكرة النزاع')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('مقدم الشكوى')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('order_id')
                            ->label('الطلب المتنازع عليه')
                            ->relationship('order', 'order_number')
                            ->searchable(),

                        Forms\Components\Select::make('type')
                            ->label('نوع الشكوى')
                            ->options(collect(ComplaintType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()]))
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة الشكوى')
                            ->options(collect(ComplaintStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]))
                            ->required(),

                        Forms\Components\Textarea::make('description')
                            ->label('تفاصيل ووصف الشكوى')
                            ->columnSpanFull()
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('رقم التذكرة')
                    ->formatStateUsing(fn ($state) => 'TICKET-#'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->color('primary')
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('الشاكي')
                    ->searchable()
                    ->description(fn (Complaint $record): ?string => $record->user?->phone),

                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('الطلب المرتبط')
                    ->searchable()
                    ->placeholder('شكوى عامة')
                    ->copyable()
                    ->copyMessage('تم نسخ رقم الطلب')
                    ->weight(FontWeight::Bold),

                Tables\Columns\TextColumn::make('type')
                    ->label('نوع الشكوى')
                    ->badge()
                    ->formatStateUsing(fn (ComplaintType $state): string => $state->label())
                    ->description(fn (Complaint $record): string => Str::limit($record->description, 40))
                    ->color(fn (ComplaintType $state): string => match ($state) {
                        ComplaintType::WrongMedication, ComplaintType::ExpiredMedication => 'danger',
                        ComplaintType::DamagedPackage, ComplaintType::WrongQuantity => 'warning',
                        ComplaintType::PaymentIssue => 'info',
                        ComplaintType::InsuranceIssue => 'secondary',
                        ComplaintType::NotDelivered => 'danger',
                        ComplaintType::Other => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (ComplaintStatus $state): string => $state->label())
                    ->color(fn (ComplaintStatus $state): string => match ($state) {
                        ComplaintStatus::Open => 'danger',
                        ComplaintStatus::InProgress => 'warning',
                        ComplaintStatus::Resolved => 'success',
                        ComplaintStatus::Closed => 'gray',
                    }),

                Tables\Columns\TextColumn::make('refund_amount')
                    ->label('مبلغ التعويض')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : '-')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التقديم')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة التذكرة')
                    ->options(collect(ComplaintStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])),

                Tables\Filters\SelectFilter::make('type')
                    ->label('نوع الشكوى')
                    ->options(collect(ComplaintType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('التحقيق ومراجعة الأدلة')
                    ->icon('heroicon-o-eye'),

                // زر اتخاذ قرار فض النزاع (Dispute Resolution - البنود 62 إلى 67)
                Tables\Actions\Action::make('resolveDispute')
                    ->label('اتخاذ قرار فض النزاع')
                    ->icon('heroicon-o-scale')
                    ->color('success')
                    ->visible(fn (Complaint $record): bool => in_array($record->status, [ComplaintStatus::Open, ComplaintStatus::InProgress], true))
                    ->form(static::getResolveDisputeFormSchema())
                    ->action(fn (Complaint $record, array $data) => static::performResolveDispute($record, $data)),

                // زر إغلاق التذكرة
                Tables\Actions\Action::make('closeTicket')
                    ->label('إغلاق وأرشفة')
                    ->icon('heroicon-o-lock-closed')
                    ->color('gray')
                    ->visible(fn (Complaint $record): bool => $record->status === ComplaintStatus::Resolved)
                    ->requiresConfirmation()
                    ->action(fn (Complaint $record) => static::performCloseTicket($record)),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات تذكرة الشكوى والنزاع')
                    ->schema([
                        Infolists\Components\TextEntry::make('id')
                            ->label('رقم التذكرة')
                            ->formatStateUsing(fn ($state) => 'TICKET-#'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                            ->weight(FontWeight::Bold)
                            ->fontFamily('mono')
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('type')
                            ->label('نوع الشكوى')
                            ->badge()
                            ->formatStateUsing(fn (ComplaintType $state): string => $state->label()),

                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة الحالية')
                            ->badge()
                            ->formatStateUsing(fn (ComplaintStatus $state): string => $state->label())
                            ->color(fn (ComplaintStatus $state): string => match ($state) {
                                ComplaintStatus::Open => 'danger',
                                ComplaintStatus::InProgress => 'warning',
                                ComplaintStatus::Resolved => 'success',
                                ComplaintStatus::Closed => 'gray',
                            }),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('تاريخ وتوقيت التقديم')
                            ->dateTime('Y-m-d H:i:s'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('بيانات الشاكي والطلب المرتبط بالنزاع')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('اسم مقدم الشكوى')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('user.phone')
                            ->label('رقم الهاتف')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('order.order_number')
                            ->label('رقم الطلب المرتبط')
                            ->weight(FontWeight::Bold)
                            ->placeholder('شكوى عامة بدون طلب'),

                        Infolists\Components\TextEntry::make('order.total_amount')
                            ->label('إجمالي قيمة الطلب')
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : '-')
                            ->placeholder('-'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('تفاصيل المشكلة والأدلة المرفوعة (Dispute Evidence)')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')
                            ->label('وصف المشكلة كما وردت من العميل')
                            ->columnSpanFull(),

                        Infolists\Components\RepeatableEntry::make('evidence_files')
                            ->label('ملفات وصور الإثبات المرفقة')
                            ->getStateUsing(function (Complaint $record): array {
                                return collect($record->evidence_files ?? [])->map(function (mixed $item): array {
                                    if (is_array($item)) {
                                        $path = $item['path'] ?? null;

                                        return [
                                            'file_name' => $item['file_name'] ?? $item['name'] ?? ($path ? basename((string) $path) : 'ملف مرفق'),
                                            'file_url' => $path ? Storage::disk('public')->url((string) $path) : null,
                                        ];
                                    }

                                    $path = (string) $item;

                                    return [
                                        'file_name' => basename($path),
                                        'file_url' => Storage::disk('public')->url($path),
                                    ];
                                })->values()->all();
                            })
                            ->schema([
                                Infolists\Components\TextEntry::make('file_name')
                                    ->label('ملف الإثبات')
                                    ->icon('heroicon-o-paper-clip')
                                    ->url(function (Infolists\Components\TextEntry $component): ?string {
                                        $itemState = $component->getContainer()->getState();

                                        return is_array($itemState) ? ($itemState['file_url'] ?? null) : null;
                                    }, true)
                                    ->color(function (Infolists\Components\TextEntry $component): string {
                                        $itemState = $component->getContainer()->getState();

                                        return is_array($itemState) && ! empty($itemState['file_url']) ? 'primary' : 'gray';
                                    })
                                    ->placeholder('صورة العبوة أو الوصفة'),
                            ])
                            ->placeholder('لا توجد مرفقات إضافية')
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('قرار الدعم والتحكيم والتسوية المالية')
                    ->schema([
                        Infolists\Components\TextEntry::make('resolution')
                            ->label('القرار المعتمد')
                            ->badge()
                            ->color('success')
                            ->placeholder('بانتظار قرار موظف الدعم'),

                        Infolists\Components\TextEntry::make('refund_amount')
                            ->label('المبلغ المسترد للعميل')
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 2).' ر.ي' : 'لا يوجد استرداد مالي')
                            ->weight(FontWeight::Bold),

                        Infolists\Components\TextEntry::make('resolver.name')
                            ->label('أخصائي الدعم الذي اتخذ القرار')
                            ->placeholder('لم يتم الحل بعد'),

                        Infolists\Components\TextEntry::make('resolved_at')
                            ->label('تاريخ وتوقيت القرار')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('لم يتم الحل بعد'),

                        Infolists\Components\TextEntry::make('resolution_notes')
                            ->label('ملاحظات وتفاصيل القرار')
                            ->columnSpanFull()
                            ->placeholder('لا توجد ملاحظات تدوين'),
                    ])
                    ->columns(4),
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
            'index' => Pages\ListComplaints::route('/'),
            'create' => Pages\CreateComplaint::route('/create'),
            'view' => Pages\ViewComplaint::route('/{record}'),
            'edit' => Pages\EditComplaint::route('/{record}/edit'),
        ];
    }

    /**
     * نموذج اتخاذ قرار فض النزاع الموحد للجدول وصفحة التفاصيل.
     *
     * @return array<int, Forms\Components\Component>
     */
    public static function getResolveDisputeFormSchema(): array
    {
        return [
            Forms\Components\Radio::make('resolution')
                ->label('قرار موظف الدعم والتحكيم')
                ->options([
                    'full_refund' => 'اعتماد استرداد مالي كامل للمحفظة (ثبوت تلف أو خطأ الدواء)',
                    'partial_refund' => 'استرداد مالي جزئي لقيمة الصنف الناقص',
                    'resupply_order' => 'إصدار أمر إعادة تزويد وتوصيل صنف بديل (Resupply)',
                    'reject_unjustified' => 'رفض الشكوى لعدم ثبوت الخلل ومطابقة فحص السائق',
                ])
                ->default('full_refund')
                ->required(),

            Forms\Components\TextInput::make('refund_amount')
                ->label('مبلغ التعويض المسترد للعميل (بالريال اليمني)')
                ->numeric()
                ->minValue(0)
                ->prefix('ر.ي')
                ->placeholder('0.00'),

            Forms\Components\Textarea::make('resolution_notes')
                ->label('مبررات القرار والرسالة التوضيحية للعميل')
                ->placeholder('دوّن نتيجة التحقيق ومطابقة فحص السائق والقرار المتخذ...')
                ->required(),
        ];
    }

    public static function performResolveDispute(Complaint $record, array $data): void
    {
        app(\App\Actions\Support\ResolveComplaintDisputeAction::class)->execute(
            complaint: $record,
            staffUser: auth()->user(),
            resolution: $data['resolution'],
            refundAmount: ! empty($data['refund_amount']) ? (float) $data['refund_amount'] : null,
            notes: $data['resolution_notes'],
        );

        $record->refresh();

        Notification::make()
            ->title('تم فض النزاع واعتماد القرار بنجاح')
            ->body('تم تسجيل قرار الدعم والتعويض وتحديث حالة التذكرة إلى تم الحل.')
            ->success()
            ->send();
    }

    public static function performCloseTicket(Complaint $record): void
    {
        $fromStatus = $record->status instanceof ComplaintStatus ? $record->status->value : (string) $record->status;
        $record->update(['status' => ComplaintStatus::Closed]);

        if ($record->order_id) {
            OrderAudit::query()->create([
                'order_id' => $record->order_id,
                'user_id' => auth()->id(),
                'actor_role' => 'support',
                'action' => 'complaint_closed',
                'from_status' => $fromStatus,
                'to_status' => ComplaintStatus::Closed->value,
                'description' => "تم إغلاق وأرشفة تذكرة الشكوى رقم {$record->id}.",
                'changes' => [
                    'complaint_id' => $record->id,
                    'status' => ComplaintStatus::Closed->value,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        }

        Notification::make()
            ->title('تم إغلاق التذكرة بنجاح')
            ->send();
    }
}
