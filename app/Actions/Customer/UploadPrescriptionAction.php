<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\PrescriptionStatus;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * رفع وصفة طبية جديدة.
 */
class UploadPrescriptionAction
{
    /**
     * Execute the action.
     *
     * @param  array<string, mixed>  $data  Validated data from the request
     */
    public function execute(array $data, ?User $user = null): Prescription
    {
        // 1. استخراج المستخدم المعتمد
        $user = $user ?? Auth::user();
        if (! $user) {
            throw ValidationException::withMessages([
                'user' => ['المستخدم غير مصرح به.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            // 2. تخزين ملف الصورة الفعلي إن وُجد
            $imagePath = null;
            if (! empty($data['image']) && $data['image'] instanceof UploadedFile) {
                $imagePath = $data['image']->store('prescriptions', 'public');
            } elseif (! empty($data['image_path']) && is_string($data['image_path'])) {
                $imagePath = $data['image_path'];
            }

            // 3. توحيد قراءة العدد المتوقع للأدوية وحالة "لست متأكداً" (وفق البند ٨ من الوثيقة)
            $estimatedCount = isset($data['estimated_medicine_count'])
                ? (int) $data['estimated_medicine_count']
                : (isset($data['expected_medicines_count']) ? (int) $data['expected_medicines_count'] : null);

            $isNotSure = ! empty($data['customer_count_not_sure']) || ! empty($data['is_not_sure']);

            $expectedMedicines = null;
            if ($estimatedCount !== null || $isNotSure) {
                $expectedMedicines = [
                    'count' => $estimatedCount,
                    'is_not_sure' => $isNotSure,
                ];
            }

            // 4. إنشاء سجل الوصفة عبر علاقة المستخدم مباشرة
            $prescription = $user->prescriptions()->create([
                'image_path' => $imagePath,
                'estimated_medicine_count' => $estimatedCount,
                'customer_count_not_sure' => $isNotSure,
                'patient_name' => $data['patient_name'] ?? null,
                'phone_number' => $data['phone_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => PrescriptionStatus::Uploaded->value,
                'expected_medicines' => $expectedMedicines,
                'detected_medicines' => null,
                'analyzed_at' => null,
                'reviewed_at' => null,
                'confirmed_at' => null,
            ]);

            // 5. ربط الصورة بمجموعة الوسائط Spatie MediaLibrary
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                $prescription->addMediaFromDisk($imagePath, 'public')
                    ->preservingOriginal()
                    ->toMediaCollection('prescription_images');
            }

            return $prescription;
        });
    }
}
