<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ComplaintStatus;
use App\Enums\DeliveryTaskStatus;
use App\Enums\OrderStatus;
use App\Enums\PharmacyStatus;
use App\Models\Complaint;
use App\Models\DeliveryTask;
use App\Models\Order;
use App\Models\Pharmacy;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * StatsOverviewWidget
 *
 * لوحة المؤشرات الرقمية الحية لغرفة القيادة المركزية.
 * ترصد التدفق التشغيلي اللحظي، وحالات الطوارئ، ونقص المخزون، والنزاعات المعلقة.
 */
class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    /**
     * تحديث تلقائي للمؤشرات كل 15 ثانية لمراقبة حية للعمليات.
     */
    protected static ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        // 1. الطلبات النشطة قيد التجهيز والتوصيل
        $activeOrdersCount = Order::query()
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Confirmed->value,
                OrderStatus::Processing->value,
                OrderStatus::OutForDelivery->value,
            ])
            ->count();

        // 2. طلبات حرجة تواجه نقص مخزون وتتطلب تدخلاً عاجلاً (Needs Restocking)
        $needsRestockingCount = Order::query()
            ->where('status', OrderStatus::NeedsRestocking->value)
            ->count();

        // 3. تراخيص الصيدليات المعلقة بانتظار الاعتماد (Under Review)
        $pendingPharmaciesCount = Pharmacy::query()
            ->where('status', PharmacyStatus::UnderReview->value)
            ->count();

        // 4. بلاغات مشاكل فحص الأدوية الميدانية بالسائقين (Pickup Problems)
        $pickupProblemsCount = DeliveryTask::query()
            ->where('status', DeliveryTaskStatus::ProblemReported->value)
            ->count();

        // 5. تذاكر النزاع والشكاوى المفتوحة وقيد التحقيق
        $openComplaintsCount = Complaint::query()
            ->whereIn('status', [
                ComplaintStatus::Open->value,
                ComplaintStatus::InProgress->value,
            ])
            ->count();

        // 6. إجمالي مبيعات الطلبات المسلمة بنجاح
        $completedSalesTotal = Order::query()
            ->whereIn('status', [
                OrderStatus::Delivered->value,
                OrderStatus::Completed->value,
            ])
            ->sum('total_amount');

        return [
            Stat::make('الطلبات الجارية والنشطة', (string) $activeOrdersCount)
                ->description('طلبات قيد التجهيز والتوصيل اللحظي')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary')
                ->chart([3, 5, 7, 4, 6, 8, $activeOrdersCount]),

            Stat::make('طلبات تحتاج إعادة توفير', (string) $needsRestockingCount)
                ->description($needsRestockingCount > 0 ? 'تتطلب تدخلاً فورياً من موظف العمليات' : 'لا يوجد عجز بالمخزون حالياً')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($needsRestockingCount > 0 ? 'danger' : 'success'),

            Stat::make('صيدليات بانتظار الاعتماد', (string) $pendingPharmaciesCount)
                ->description($pendingPharmaciesCount > 0 ? 'تراخيص جديدة تتطلب فحص موظف الاعتماد' : 'تم اعتماد كافة الصيدليات')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color($pendingPharmaciesCount > 0 ? 'warning' : 'success'),

            Stat::make('مشاكل استلام بالميدان', (string) $pickupProblemsCount)
                ->description($pickupProblemsCount > 0 ? 'بلاغات تعثر فحص أدوية من السائقين' : 'حركة التوصيل تسير بانسيابية')
                ->descriptionIcon('heroicon-m-truck')
                ->color($pickupProblemsCount > 0 ? 'danger' : 'success'),

            Stat::make('شكاوى ونزاعات مفتوحة', (string) $openComplaintsCount)
                ->description($openComplaintsCount > 0 ? 'تذاكر بانتظار التحقيق والتعويض المالي' : 'لا توجد نزاعات معلقة')
                ->descriptionIcon('heroicon-m-scale')
                ->color($openComplaintsCount > 0 ? 'danger' : 'success'),

            Stat::make('إجمالي المبيعات المكتملة', number_format((float) $completedSalesTotal, 2).' ر.ي')
                ->description('قيمة الطلبات المستلمة بنجاح')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->chart([1000, 2500, 4200, 6800, (int) $completedSalesTotal]),
        ];
    }
}
