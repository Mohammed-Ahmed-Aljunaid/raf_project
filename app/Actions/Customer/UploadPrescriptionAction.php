<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Prescription;
use App\Models\User;
use App\Models\OrderAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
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
     * @return Prescription
     */
    public function execute(array $data): Prescription
    {
        // Ensure we have an authenticated user
        $user = Auth::user();
        if (! $user || ! $user->hasRole('customer')) {
            throw ValidationException::withMessages([
                'user' => ['غير مصرح به.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            // Determine the expected medicines JSON if provided
            $expectedMedicines = null;
            if (! empty($data['expected_medicines_count'])) {
                $expectedMedicines = [
                    'count' => (int) $data['expected_medicines_count'],
                    'is_not_sure' => ! empty($data['is_not_sure']) && filter_var($data['is_not_sure'], FILTER_VALIDATE_BOOLEAN),
                ];
            }

            // Create the prescription record
            $prescription = Prescription::create([
                'user_id' => $user->id,
                'patient_name' => $data['patient_name'] ?? null,
                'phone_number' => $data['phone_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => \App\Enums\PrescriptionStatus::Uploaded->value,
                'expected_medicines' => $expectedMedicines,
                'detected_medicines' => null, // Will be filled after processing
                'analyzed_at' => null,
                'reviewed_at' => null,
                'confirmed_at' => null,
            ]);

            // Note: The actual image processing (OCR, smart assistant) would happen elsewhere.
            // This action just creates the prescription record.

            // Log the action (using OrderAudit as per requirement, even though it's not an order)
            // We'll set order_id to null and describe the action.
            \App\Models\OrderAudit::create([
                'order_id' => null,
                'user_id' => $user->id,
                'action' => 'prescription_uploaded',
                'description' => "تم رفع وصفة طبية جديدة" . ($data['patient_name'] ? " للمريض: {$data['patient_name']}" : ''),
                'changes' => [
                    'before' => null,
                    'after' => $prescription->toArray(),
                ],
            ]);

            return $prescription;
        });
    }
}