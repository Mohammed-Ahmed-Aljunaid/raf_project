<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إنشاء طلب يدوي'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    /**
     * تبويبات التصفية الفورية لغرفة العمليات.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $needsRestockingCount = Order::query()->where('status', OrderStatus::NeedsRestocking->value)->count();
        $activeOrdersCount = Order::query()
            ->whereIn('status', [
                OrderStatus::Confirmed->value,
                OrderStatus::Processing->value,
                OrderStatus::OutForDelivery->value,
            ])
            ->count();

        return [
            'needs_restocking' => Tab::make('يحتاج إعادة توفير')
                ->badge($needsRestockingCount > 0 ? (string) $needsRestockingCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::NeedsRestocking->value)),

            'active_live' => Tab::make('الطلبات الجارية الحية')
                ->badge($activeOrdersCount > 0 ? (string) $activeOrdersCount : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Confirmed->value,
                    OrderStatus::Processing->value,
                    OrderStatus::OutForDelivery->value,
                ])),

            'pending' => Tab::make('في الانتظار')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Pending->value)),

            'delivered' => Tab::make('تم التسليم والمكتملة')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Delivered->value,
                    OrderStatus::Completed->value,
                ])),

            'cancelled_failed' => Tab::make('الملغية والمتعثرة')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Cancelled->value,
                    OrderStatus::Failed->value,
                ])),

            'all' => Tab::make('كافة الطلبات'),
        ];
    }
}
