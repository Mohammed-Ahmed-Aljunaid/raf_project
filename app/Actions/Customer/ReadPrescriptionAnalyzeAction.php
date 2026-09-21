<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use Illuminate\Support\Facades\Storage;

/**
 * Analyze a prescription for the reader service.
 */
class ReadPrescriptionAnalyzeAction
{
    /**
     * Execute the action.
     *
     * @param  string  $filePath
     * @return array   The analysis results.
     */
    public function execute(string $filePath): array
    {
        // We'll simulate analysis by returning a dummy result.
        // In a real scenario, we would call an AI/OCR service to analyze the image.

        // Check if the file exists
        if (!Storage::disk('public')->exists($filePath)) {
            throw new \Exception('File not found.');
        }

        // Dummy analysis result
        return [
            'medications' => [
                [
                    'name' => 'Panadol',
                    'confidence' => 0.95,
                    'concentration' => '500 mg',
                    'concentration_confidence' => 0.9,
                    'form' => 'Tablet',
                    'form_confidence' => 0.85,
                    'quantity' => 10,
                    'quantity_confidence' => 0.8,
                    'dosage_instructions' => 'Take one tablet every 6 hours as needed.',
                    'dosage_confidence' => 0.75,
                ],
                [
                    'name' => 'Augmentin',
                    'confidence' => 0.8,
                    'concentration' => '625 mg',
                    'concentration_confidence' => 0.85,
                    'form' => 'Tablet',
                    'form_confidence' => 0.8,
                    'quantity' => 5,
                    'quantity_confidence' => 0.7,
                    'dosage_instructions' => 'Take one tablet every 12 hours for 7 days.',
                    'dosage_confidence' => 0.7,
                ],
            ],
            'note' => 'This is a dummy analysis result for demonstration purposes.',
        ];
    }
}