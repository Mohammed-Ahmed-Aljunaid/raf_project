<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderSourceType;
use App\Enums\OrderStatus;
use App\Enums\PrescriptionStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Create an order from a prescription reader result.
 *
 * 🟩 من الوثيقة: القسم الرابع — خدمة "اقرأ لي وصفتي" (البند ١٨).
 * تحويل نتائج القراءة الذكية إلى طلب شراء متكامل مع حفظ نسب الثقة لكل حقل في عناصر الطلب.
 */
class CreateOrderFromReaderPrescriptionAction
{
    /**
     * Execute the action.
     */
    public function execute(string $filePath, ?User $user = null): Order
    {
        $user = $user ?? Auth::user();
        if (! $user) {
            throw ValidationException::withMessages([
                'user' => ['المستخدم غير مصرح به.'],
            ]);
        }

        // 1. استرجاع نتائج التحليل من الكاش
        $analysisResults = Cache::get($filePath);
        if (! $analysisResults) {
            throw ValidationException::withMessages([
                'file_path' => ['نتائج تحليل الوصفة غير متوفرة أو انتهت صلاحيتها.'],
            ]);
        }

        return DB::transaction(function () use ($user, $filePath, $analysisResults) {
            // 2. نقل ملف الوصفة من المجلد المؤقت إلى الدائم
            $newFilePath = str_replace('temporary/prescriptions/', 'prescriptions/', $filePath);
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->move($filePath, $newFilePath);
            } else {
                $newFilePath = $filePath;
            }

            // 3. إنشاء سجل الوصفة الطبية المؤكدة عبر علاقة العميل
            $prescription = $user->prescriptions()->create([
                'image_path' => $newFilePath,
                'analysis_results' => $analysisResults,
                'status' => PrescriptionStatus::Confirmed->value,
                'confirmed_at' => now(),
            ]);

            // 4. إنشاء الطلب الأساسي
            $order = $user->orders()->create([
                'prescription_id' => $prescription->id,
                'status' => OrderStatus::Pending->value,
                'order_number' => $this->generateOrderNumber(),
                'subtotal' => 0.00,
                'delivery_fee' => 0.00,
                'total_amount' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
            ]);

            // 5. ربط الوصفة بالطلب في جدول الربط المتعدد
            $order->prescriptions()->attach($prescription->id, [
                'estimated_medicines' => json_encode(['count' => count($analysisResults['medications'] ?? [])]),
            ]);

            // 6. إنشاء عناصر الطلب مع حفظ نسب الثقة المنفصلة (البند ١٠)
            $orderItems = [];
            foreach ($analysisResults['medications'] ?? [] as $medication) {
                $orderItems[] = new OrderItem([
                    'prescription_id' => $prescription->id,
                    'medicine_name' => $medication['name'],
                    'concentration' => $medication['concentration'] ?? null,
                    'pharmaceutical_form' => $medication['form'] ?? null,
                    'quantity' => $medication['quantity'] ?? 1,
                    'unit_price' => 0.00,
                    'total_price' => 0.00,
                    'source' => OrderSourceType::Prescription,
                    'metadata' => [
                        'confidence' => $medication['confidence'] ?? null,
                        'concentration_confidence' => $medication['concentration_confidence'] ?? null,
                        'form_confidence' => $medication['form_confidence'] ?? null,
                        'quantity_confidence' => $medication['quantity_confidence'] ?? null,
                        'dosage_instructions' => $medication['dosage_instructions'] ?? null,
                        'dosage_confidence' => $medication['dosage_confidence'] ?? null,
                    ],
                ]);
            }

            if (! empty($orderItems)) {
                $order->orderItems()->saveMany($orderItems);
            }

            // 7. حذف نتائج التحليل من الكاش بعد إتمام التحويل
            Cache::forget($filePath);

            return $order;
        });
    }

    /**
     * Generate a unique order number.
     */
    protected function generateOrderNumber(): string
    {
        return 'ORD-'.now()->timestamp.'-'.rand(1000, 9999);
    }
}
