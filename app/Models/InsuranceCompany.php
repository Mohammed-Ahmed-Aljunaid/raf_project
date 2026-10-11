<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * InsuranceCompany
 *
 * نموذج شركة التأمين الطبي المعتمدة في اليمن.
 */
class InsuranceCompany extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * الشبكات والخطط التأمينية التابعة لهذه الشركة.
     */
    public function networks(): HasMany
    {
        return $this->hasMany(InsuranceNetwork::class, 'insurance_company_id');
    }
}
