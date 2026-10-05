<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * DeliveryTaskPickup model representing an individual pharmacy pickup stop in a delivery task.
 */
class DeliveryTaskPickup extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'delivery_task_id',
        'pharmacy_id',
        'stop_sequence',
        'status',
        'handover_verification_code',
        'arrived_at',
        'completed_at',
        'problem_notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stop_sequence' => 'integer',
            'arrived_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the delivery task that this pickup belongs to.
     */
    public function deliveryTask(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class);
    }

    /**
     * Get the pharmacy where pickup takes place.
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'pharmacy_id');
    }
}
