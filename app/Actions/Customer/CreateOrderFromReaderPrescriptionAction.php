<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Order;
use App\Models\Prescription;
use App\Models\OrderItem;
use App\Enums\OrderSourceType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;

/**
 * Create an order from a prescription reader result.
 */
class CreateOrderFromReaderPrescriptionAction
{
    /**
     * Execute the action.
     *
     * @param  string  $filePath
     * @return \App\Models\Order
     */
    public function execute(string $filePath): Order
    {
        // Retrieve analysis results from cache
        $analysisResults = Cache::get($filePath);

        if (!$analysisResults) {
            throw new \Exception('Analysis results not found for the given file path.');
        }

        // Move the file from temporary/prescriptions to prescriptions folder
        $newFilePath = str_replace('temporary/prescriptions/', 'prescriptions/', $filePath);
        Storage::disk('public')->move($filePath, $newFilePath);

        // Create the prescription record
        $prescription = Prescription::create([
            'user_id' => Auth::id(),
            'image_path' => $newFilePath,
            'analysis_results' => $analysisResults, // We added the analysis_results column
            // We can set other fields if needed, but the prescription model might have more.
            // We'll leave it at that for now.
        ]);

        // Create order items from the analysis results
        $orderItems = [];
        foreach ($analysisResults['medications'] as $medication) {
            // We need to calculate the total price? We don't have price in the analysis.
            // We'll set unit_price and total_price to 0 for now, and they can be updated later when the user confirms the order with a pharmacy.
            // Alternatively, we can leave them null and handle in the UI? But the database expects decimal.
            // We'll set to 0.00.

            $orderItems[] = new OrderItem([
                'prescription_id' => $prescription->id,
                'medicine_name' => $medication['name'],
                'concentration' => $medication['concentration'] ?? null,
                'pharmaceutical_form' => $medication['form'] ?? null,
                'quantity' => $medication['quantity'] ?? 1,
                'unit_price' => 0.00, // Placeholder
                'total_price' => 0.00, // Placeholder
                'source' => OrderSourceType::Prescription, // Since it came from a prescription via reader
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

        // Create the order
        $order = Order::create([
            'customer_id' => Auth::id(),
            'prescription_id' => $prescription->id,
            'status' => \App\Enums\OrderStatus::Pending->value,
            'order_number' => $this->generateOrderNumber(),
            'subtotal' => 0.00, // Will be calculated later
            'delivery_fee' => 0.00, // Will be calculated later
            'total_amount' => 0.00, // Will be calculated later
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            // We'll set other fields as needed.
        ]);

        // Save the order items
        $order->orderItems()->saveMany($orderItems);

        // Clear the cache for the file path
        Cache::forget($filePath);

        return $order;
    }

    /**
     * Generate a unique order number.
     *
     * @return string
     */
    protected function generateOrderNumber(): string
    {
        // We'll generate a simple order number for now.
        // In a real scenario, we might want to use a sequence or a more complex method.
        return 'ORD-' . now()->timestamp . '-' . rand(1000, 9999);
    }
}