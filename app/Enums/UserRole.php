<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * أدوار النظام.
 *
 * 🟩 من الوثيقة: بند (2) أنواع المستخدمين.
 * ملاحظة: هذا Enum يُستخدم في:
 * - RBAC (صلاحيات الوصول)
 * - عرض أسماء الأدوار في لوحة التحكم
 */
enum UserRole: string
{
    case Customer          = 'customer';           // العميل
    case Pharmacy          = 'pharmacy';           // الصيدلية
    case Driver            = 'driver';             // موظف التوصيل
    case PharmacyApprover  = 'pharmacy_approver';  // موظف اعتماد الصيدليات
    case Operations        = 'operations';         // موظف عمليات
    case Dispatcher        = 'dispatcher';         // مسؤول توزيع السائقين
    case Support           = 'support';            // موظف دعم
    case Admin             = 'admin';              // مدير النظام

    /**
     * تسمية عربية (مناسبة للعرض في Admin Web).
     * ملاحظة Clean Code: وضع label هنا عملي للـMVP، ويمكن لاحقًا نقلها لملفات ترجمة.
     */
    public function label(): string
    {
        return match ($this) {
            self::Customer          => 'عميل',
            self::Pharmacy          => 'صيدلية',
            self::Driver            => 'موظف توصيل',
            self::PharmacyApprover  => 'موظف اعتماد صيدليات',
            self::Operations        => 'موظف عمليات',
            self::Dispatcher        => 'موظف توزيع السائقين',
            self::Support           => 'موظف دعم',
            self::Admin             => 'مدير النظام',
        };
    }

    /**
     * هل هذا الدور يُعتبر من موظفي المنصة (له دخول للوحة التحكم)؟
     * يفيدنا في سياسات الوصول وفلترة المستخدمين.
     */
    public function isStaff(): bool
    {
        return in_array($this, [
            self::PharmacyApprover,
            self::Operations,
            self::Dispatcher,
            self::Support,
            self::Admin,
        ], true);
    }

    /**
     * كل القيم كنصوص (مفيد للـSeeder والـValidation).
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }
}
