<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Complaint model.
 */
class Complaint extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'description',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'status' => 'string', // We'll use string for now, but we can create an enum if needed.
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @return array<string, string>
     */
    protected $dates = [
        'deleted_at',
    ];

    /**
     * Get the user that owns the complaint.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order associated with the complaint.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the complaint type label for display.
     */
    public function typeLabel(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value) => match ($value) {
                'wrong_medication' => __('Wrong Medication'),
                'damaged_package' => __('Damaged Package'),
                'wrong_quantity' => __('Wrong Quantity'),
                'expired_medication' => __('Expired Medication'),
                'payment_issue' => __('Payment Issue'),
                'insurance_issue' => __('Insurance Issue'),
                'not_delivered' => __('Not Delivered'),
                'other' => __('Other'),
                default => $value,
            },
        );
    }
}
