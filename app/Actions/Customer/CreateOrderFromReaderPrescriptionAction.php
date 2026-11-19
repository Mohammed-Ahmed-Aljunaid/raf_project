<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderSourceType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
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
 * تحويل نتائج القراءة الذكية إلى طلب شراء متكامل مع حفظ نسب الثقة وتجميد عنوان التوصيل.
 */
class CreateOrderFromReaderPrescriptionAction
{
    /**
     * Execute the action with robust address snapshot handling.
     */
    public function execute(string $filePath, ?User $user = null, ?int $addressId = null): Order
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

        // 2. حل عنوان التوصيل وتجميده للطلب
        $address = null;
        if ($addressId) {
            $address = $user->customerAddresses()->find($addressId);
        }
        if (! $address) {
            $address = $user->customerAddresses()->where('is_default', true)->first()
                ?? $user->customerAddresses()->latest()->first();
        }

        return DB::transaction(function () use ($user, $filePath, $analysisResults, $address) {
            // 3. نقل ملف الوصفة من المجلد المؤقت إلى الدائم
            $newFilePath = str_replace('temporary/prescriptions/', 'prescriptions/', $filePath);
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->move($filePath, $newFilePath);
            } else {
                $newFilePath = $filePath;
            }

            // 4. إنشاء سجل الوصفة الطبية المؤكدة عبر علاقة العميل
            $prescription = $user->prescriptions()->create([
                'image_path' => $newFilePath,
                'analysis_results' => $analysisResults,
                'status' => PrescriptionStatus::Confirmed->value,
                'confirmed_at' => now(),
            ]);

            // ربط الصورة بـ Spatie MediaLibrary
            if ($newFilePath && Storage::disk('public')->exists($newFilePath)) {
                $prescription->addMediaFromDisk($newFilePath, 'public')
                    ->preservingOriginal()
                    ->toMediaCollection('prescription_images');
            }

            // 5. إنشاء الطلب الأساسي مع لقطة العنوان المعتمد
            $orderNumber = $this->generateOrderNumber();
            $order = $user->orders()->create([
                'prescription_id' => $prescription->id,
                'status' => OrderStatus::Pending->value,
                'payment_status' => PaymentStatus::Pending->value,
                'order_number' => $orderNumber,
                'subtotal' => 0.00,
                'delivery_fee' => 0.00,
                'base_delivery_fee' => 0.00,
                'extra_pickup_fees' => 0.00,
                'total_pickup_points' => 1,
                'total_amount' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                // تجميد العنوان الجغرافي لمنع ضياع الطلب
                'delivery_address_snapshot' => $address ? [
                    'label' => $address->label,
                    'governorate' => $address->governorate,
                    'district' => $address->district,
                    'description' => $address->description,
                    'landmark' => $address->landmark,
                    'notes' => $address->notes,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                    'is_default' => $address->is_default,
                ] : null,
                'address_label' => $address?->label,
                'address_governorate' => $address?->governorate,
                'address_district' => $address?->district,
                'address_description' => $address?->description,
                'address_landmark' => $address?->landmark,
                'address_notes' => $address?->notes,
                'address_latitude' => $address?->latitude,
                'address_longitude' => $address?->longitude,
                'address_is_default' => (bool) $address?->is_default,
            ]);

            // 6. ربط الوصفة بالطلب في جدول الربط المتعدد
            $order->prescriptions()->attach($prescription->id, [
                'estimated_medicines' => json_encode(['count' => count($analysisResults['medications'] ?? [])]),
            ]);

            // 7. إنشاء عناصر الطلب مع حفظ نسب الثقة المنفصلة (البند ١٠)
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

            // 8. حذف نتائج التحليل من الكاش بعد إتمام التحويل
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
