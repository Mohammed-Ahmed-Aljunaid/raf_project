<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * UrgentAlertsWidget
 *
 * جدول العمليات الحرجة التي تتطلب تدخلاً فورياً (نقص مخزون وتوزيع أدوية).
 */
class UrgentAlertsWidget extends BaseWidget
{
    protected static ?string $heading = 'الطلبات الحرجة التي تتطلب تدخلاً فورياً (نقص مخزون Restocking)';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->where('status', OrderStatus::NeedsRestocking->value)
                    ->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->weight('bold')
                    ->color('danger'),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('اسم العميل')
                    ->placeholder('عميل غير مسجل')
                    ->icon('heroicon-m-user'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة التشغيلية')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color('danger'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('إجمالي القيمة')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.ي')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('intervene')
                    ->label('معالجة النقص فوراً')
                    ->icon('heroicon-m-wrench-screwdriver')
                    ->color('warning')
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('لا توجد طلبات متعثرة حالياً')
            ->emptyStateDescription('جميع الطلبات تسير بانسيابية تامة ولا يوجد أي نقص مخزون يتطلب تدخلاً.')
            ->emptyStateIcon('heroicon-o-check-badge');
    }
}
