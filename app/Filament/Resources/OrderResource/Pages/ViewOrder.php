<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderAudit;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('handleRestockHeader')
                ->label('معالجة إعادة التوفير')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('warning')
                ->visible(fn (): bool => $this->getRecord()->status === OrderStatus::NeedsRestocking)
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

                    Forms\Components\Textarea::make('operational_notes')
                        ->label('ملاحظات وتفاصيل التوجيه')
                        ->placeholder('دوّن اسم الصيدلية البديلة، أو الصنف المستبعد، ورسالة العميل...')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Order $order */
                    $order = $this->getRecord();
                    $oldStatus = $order->status->value;

                    $order->update([
                        'status' => OrderStatus::Processing,
                        'internal_notes' => ($order->internal_notes ? $order->internal_notes."\n" : '').
                            '['.now()->toDateTimeString().'] معالجة عمليات ('.$data['restock_decision'].'): '.$data['operational_notes'],
                    ]);

                    OrderAudit::query()->create([
                        'order_id' => $order->id,
                        'user_id' => auth()->id(),
                        'action' => 'restock_handled',
                        'description' => 'تمت معالجة إعادة توفير الدواء الناقص بواسطة غرفة العمليات: '.$data['restock_decision'],
                        'changes' => [
                            'old_status' => $oldStatus,
                            'new_status' => OrderStatus::Processing->value,
                            'decision' => $data['restock_decision'],
                            'notes' => $data['operational_notes'],
                        ],
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                    ]);

                    Notification::make()
                        ->title('تمت معالجة إعادة التوفير بنجاح')
                        ->body('تم تحويل الطلب إلى مسار التجهيز والمتابعة وتوثيق الإجراء.')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status', 'internal_notes']);
                }),

            Actions\Action::make('cancelOrderHeader')
                ->label('إلغاء تشغيلي')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $this->getRecord()->canBeCancelled())
                ->requiresConfirmation()
                ->modalHeading('إلغاء الطلب من غرفة العمليات')
                ->modalDescription('هل أنت متأكد من إلغاء هذا الطلب؟ سيتم فك حجوزات الأدوية في الصيدليات وتسجيل سبب الإلغاء.')
                ->form([
                    Forms\Components\Textarea::make('cancelled_reason')
                        ->label('سبب الإلغاء التشغيلي')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Order $order */
                    $order = $this->getRecord();
                    $oldStatus = $order->status->value;

                    $order->update([
                        'status' => OrderStatus::Cancelled,
                        'cancelled_reason' => $data['cancelled_reason'],
                        'cancelled_by' => auth()->id(),
                    ]);

                    OrderAudit::query()->create([
                        'order_id' => $order->id,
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

                    $this->refreshFormData(['status', 'cancelled_reason']);
                }),

            Actions\EditAction::make()
                ->label('تعديل الملاحظات'),
        ];
    }
}
