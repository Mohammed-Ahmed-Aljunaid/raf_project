<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * InsuranceNetwork
 *
 * نموذج شبكة أو خطة التأمين الطبي (Gold, Silver, VIP...).
 */
class InsuranceNetwork extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'insurance_company_id',
        'name',
        'coverage_percentage',
        'copay_percentage',
        'max_coverage_limit',
        'requires_prescription',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'coverage_percentage' => 'decimal:2',
            'copay_percentage' => 'decimal:2',
            'max_coverage_limit' => 'decimal:2',
            'requires_prescription' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * شركة التأمين الأم المالكة لهذه الخطة.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }
}
