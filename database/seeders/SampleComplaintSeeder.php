<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleComplaintSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::query()->where('phone', '+967770001122')->first() ?? User::query()->first();
        $supportUser = User::query()->where('email', 'support@raf.local')->first();

        $orders = Order::query()->get();
        $order1 = $orders->first();
        $order2 = $orders->skip(1)->first() ?? $order1;
        $order3 = $orders->skip(2)->first() ?? $order1;

        if (! $customer) {
            return;
        }

        // 1. شكوى مفتوحة جديدة (بانتظار المراجعة والتحكيم)
        Complaint::query()->updateOrCreate(
            [
                'user_id' => $customer->id,
                'type' => ComplaintType::DamagedPackage,
                'status' => ComplaintStatus::Open,
            ],
            [
                'order_id' => $order1?->id,
                'description' => 'وصلتني علبة دواء السعال وبها كسر في الزجاجة وتسرب للشراب الطبي داخل الكيس، أرجو استرداد المبلغ أو إعادة إرسال عبوة سليمة فوراً.',
                'evidence_files' => [
                    ['file_name' => 'damaged_bottle_photo_1.jpg'],
                    ['file_name' => 'delivery_package_leak_2.jpg'],
                ],
            ]
        );

        // 2. شكوى قيد التحقيق والمراجعة
        if ($order2) {
            Complaint::query()->updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'type' => ComplaintType::WrongQuantity,
                    'status' => ComplaintStatus::InProgress,
                ],
                [
                    'order_id' => $order2->id,
                    'description' => 'طلبت 3 عبوات مسكن بنادول واستلمت عبوتين فقط من مندوب التوصيل، بينما تم تحصيل ثمن 3 عبوات.',
                    'evidence_files' => [
                        ['file_name' => 'received_items_photo.jpg'],
                    ],
                ]
            );
        }

        // 3. شكوى تم حلها وتعويض العميل مالياً
        if ($order3) {
            Complaint::query()->updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'type' => ComplaintType::PaymentIssue,
                    'status' => ComplaintStatus::Resolved,
                ],
                [
                    'order_id' => $order3->id,
                    'description' => 'تم احتساب فارق سعر غير مبرر بقيمة 1200 ريال إضافية عن العرض المعتمد.',
                    'resolution' => 'partial_refund',
                    'refund_amount' => 1200.00,
                    'resolution_notes' => 'تمت مراجعة الفاتورة وثبوت احتساب رسوم غير صحيحة، وتم قيد استرداد 1200 ريال يمني لمحفظة العميل فوراً وتسوية النزاع.',
                    'resolved_by' => $supportUser?->id,
                    'resolved_at' => now()->subHours(2),
                ]
            );
        }
    }
}
