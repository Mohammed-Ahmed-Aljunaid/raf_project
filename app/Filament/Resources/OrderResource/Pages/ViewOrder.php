<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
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
                ->form(OrderResource::getRestockFormSchema())
                ->action(function (array $data): void {
                    /** @var Order $order */
                    $order = $this->getRecord();
                    OrderResource::performRestock($order, $data);
                    $this->refreshFormData(['status', 'internal_notes', 'total_amount']);
                }),

            Actions\Action::make('cancelOrderHeader')
                ->label('إلغاء تشغيلي')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $this->getRecord()->canBeCancelled())
                ->requiresConfirmation()
                ->modalHeading('إلغاء الطلب من غرفة العمليات')
                ->modalDescription('هل أنت متأكد من إلغاء هذا الطلب؟ سيتم فك حجوزات الأدوية في الصيدليات وتحرير السائق واسترداد المحفظة وتوثيق سبب الإلغاء.')
                ->form(OrderResource::getCancelOrderFormSchema())
                ->action(function (array $data): void {
                    /** @var Order $order */
                    $order = $this->getRecord();
                    OrderResource::performCancelOrder($order, $data['cancelled_reason']);
                    $this->refreshFormData(['status', 'cancelled_reason']);
                }),

            Actions\EditAction::make()
                ->label('تعديل الملاحظات'),
        ];
    }
}
