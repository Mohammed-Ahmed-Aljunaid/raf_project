<?php

namespace App\Filament\Resources\DeliveryTaskResource\Pages;

use App\Filament\Resources\DeliveryTaskResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryTask extends CreateRecord
{
    protected static string $resource = DeliveryTaskResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['order_id'])) {
            $order = Order::query()->find($data['order_id']);

            if ($order) {
                if (empty($data['otp'])) {
                    $data['otp'] = $order->delivery_otp ?? str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                }

                if (empty($data['delivery_location']) && ! empty($order->delivery_address_snapshot)) {
                    $data['delivery_location'] = is_array($order->delivery_address_snapshot)
                        ? $order->delivery_address_snapshot
                        : json_decode((string) $order->delivery_address_snapshot, true);
                }
            }
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        // Automatically initialize task medicines and pickups
        app(\App\Services\TaskExecutionService::class)->initializeTaskMedicines($this->record->id);

        // Mark assigned driver as unavailable
        $this->record->deliveryEmployee?->update(['is_available' => false]);

        // Mark order as processing if it was confirmed
        if ($this->record->order && $this->record->order->status === \App\Enums\OrderStatus::Confirmed) {
            $this->record->order->update(['status' => \App\Enums\OrderStatus::Processing]);
        }
    }
}

