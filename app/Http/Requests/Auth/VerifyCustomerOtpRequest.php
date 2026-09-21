<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

/**
 * التحقق من بيانات طلب التحقق من OTP للعملاء.
 */
class VerifyCustomerOtpRequest extends \App\Http\Requests\Auth\VerifyOtpRequest
{
    // إعادة استخدام نفس القواعد من VerifyOtpRequest العامة
    // يمكن تخصيصها لاحقًا إذا احتجنا قواعد مختلفة للعملاء
}