<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تدقيق الطلب.
 *
 * 🟩 من الوثيقة: القسم السادس عشر — المهلات والإشعارات (البند ٦٨ إلى ٧٥) والقسم السابع عشر — لوحة التحكم (البند ٧٦ إلى ٧٩).
 * يسجل تغييرات الحالة والأحداث الهامة للطلب لأغراض المراجعة والتتبع.
 */
class OrderAudit extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'actor_role',
        'action',
        'from_status',
        'to_status',
        'description',
        'changes',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'changes' => 'array',
    ];

    /**
     * Get the order that owns the audit log.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the user that performed the action (if any).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
