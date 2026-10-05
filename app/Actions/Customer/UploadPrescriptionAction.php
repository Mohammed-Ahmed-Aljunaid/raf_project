<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\PrescriptionStatus;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        // Ensure we have an authenticated user
        $user = $user ?? Auth::user();
        if (! $user) {
            throw ValidationException::withMessages([
                'user' => ['غير مصرح به.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            $imagePath = null;
            if (! empty($data['image']) && $data['image'] instanceof UploadedFile) {
                $imagePath = $data['image']->store('prescriptions', 'public');
            } elseif (! empty($data['image_path']) && is_string($data['image_path'])) {
                $imagePath = $data['image_path'];
            }

            $estimatedCount = isset($data['estimated_medicine_count']) ? (int) $data['estimated_medicine_count'] : null;
            $isNotSure = ! empty($data['customer_count_not_sure']);

            // Determine the expected medicines JSON if provided
            $expectedMedicines = null;
            if ($estimatedCount !== null) {
                $expectedMedicines = [
                    'count' => $estimatedCount,
                    'is_not_sure' => $isNotSure,
                ];
            }

            // Create the prescription record
            return Prescription::create([
                'user_id' => $user->id,
                'image_path' => $imagePath,
                'estimated_medicine_count' => $estimatedCount,
                'customer_count_not_sure' => $isNotSure,
                'patient_name' => $data['patient_name'] ?? null,
                'phone_number' => $data['phone_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => PrescriptionStatus::Uploaded->value,
                'expected_medicines' => $expectedMedicines,
                'detected_medicines' => null, // Will be filled after processing
                'analyzed_at' => null,
                'reviewed_at' => null,
                'confirmed_at' => null,
            ]);
        });
    }
}
