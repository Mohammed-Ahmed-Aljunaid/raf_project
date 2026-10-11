<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DosageForm;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'active_ingredient',
        'concentration',
        'dosage_form',
        'requires_prescription',
        'max_price',
        'manufacturer',
        'package_size',
        'description',
        'image_url',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'requires_prescription' => 'boolean',
        'max_price' => 'decimal:2',
        'dosage_form' => DosageForm::class,
    ];

    /**
     * Get the display name for the medicine.
     */
    public function displayName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->name,
        );
    }

    /**
     * Get the full medicine description.
     */
    public function fullDescription(): Attribute
    {
        return Attribute::make(
            get: function () {
                $parts = [$this->name];

                if ($this->concentration) {
                    $parts[] = $this->concentration;
                }

                if ($this->dosage_form) {
                    $parts[] = $this->dosage_form instanceof DosageForm ? $this->dosage_form->label() : (string) $this->dosage_form;
                }

                return implode(' - ', $parts);
            },
        );
    }
}
