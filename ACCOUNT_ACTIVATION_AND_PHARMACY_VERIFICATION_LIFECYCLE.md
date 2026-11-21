# الدليل الجراحي التفصيلي لدورة حياة كل طلب (Granular Request Lifecycle Documentation)
## مخصص لعمليات: تجميد وتنشيط الحسابات + اعتماد الصيدليات والمناقصات

> **الهدف التعليمي والتوثيقي:** يوضح هذا المستند مسار الطلب خطوة بخطوة بالملف، والدالة، ورقم السطر، والمعاملات المرسلة، والـ Middleware، وقاعدة البيانات، ولوحة تحكم المشرف، وحتى عودة الاستجابة وتحديث شاشة الهاتف.

---

```mermaid
flowchart TD
    subgraph MobileApp ["1. طبقة تطبيق الهاتف (Flutter Mobile)"]
        UI["الشاشة (Screen.dart)\nحدث المستخدم (onTap)"]
        Cubit["إدارة الحالة (Cubit.dart)\nإطلاق الحالات (States)"]
        Repo["المستودع (Repository.dart)\nتجهيز الحمولة (Payload)"]
        Client["عميل الشبكة (ApiClient.dart)\nإرسال الطلب (HTTP Request)"]
        UI --> Cubit --> Repo --> Client
    end

    subgraph BackendGateway ["2. بوابة الخادم والتحقق (Laravel Routing & Gateways)"]
        Route["ملف المسارات (routes/api.php)\nتوجيه الرابط"]
        SanctumMid["ميدلوير المصادقة (auth:sanctum)\nالتحقق من التوكن"]
        StatusMid["ميدلوير التنشيط (CheckUserStatus)\nفحص التجميد"]
        ApprovalMid["ميدلوير الاعتماد (EnsurePharmacyIsApproved)\nفحص ترخيص الصيدلية"]
        FormReq["طلب التحقق (FormRequest.php)\nقواعد الـ Validation"]
        Route --> SanctumMid --> StatusMid --> ApprovalMid --> FormReq
    end

    subgraph BackendCore ["3. منطق الأعمال وقاعدة البيانات (Controller, Action & DB)"]
        Ctrl["المتحكم (Controller.php)\nتوجيه العملية"]
        Action["منطق الأعمال (Action.php)\nتنفيذ المعاملة"]
        DB[(قاعدة البيانات MySQL\nتحديث الجداول والـ Enums)]
        FormReq --> Ctrl --> Action --> DB
    end

    subgraph Dashboard ["4. لوحة الإدارة (Filament Dashboard)"]
        FilamentRes["المورد الإداري (Resource.php)\nإجراءات الأدمن/المعتمد"]
        FilamentRes -.->|تجميد/اعتماد وحذف توكنات| DB
    end

    subgraph ResponseCycle ["5. دورة الاستجابة وعودة البيانات (Round-Trip)"]
        Resp["استجابة JSON (200 / 403)\nعبر ApiResponse.php"]
        DB --> Resp
        Resp --> Client
        Client --> Repo --> Cubit --> UI
    end

    Client --> Route
```

---

## 1. دورة حياة تجميد الحساب وطرد المستخدم الموقوف (Account Deactivation & Suspension Lifecycle)

توضح هذه الدورة ما يحدث عندما يقرر الأدمن تجميد حساب عميل، صيدلية، أو كابتن من لوحة التحكم، وكيف يُمنع فوراً من استخدام التطبيق.

### المرحلة الأولى: الإجراء في لوحة التحكم (Filament Dashboard)
1. **الملف المستهدف:** [`app/Filament/Resources/UserResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/UserResource.php)
   - **السطر:** `196 - 208`
   - **الدالة:** زر الإجراء `toggleSuspend` في جدول المستخدمين:
     ```php
     Tables\Actions\Action::make('toggleSuspend')
         ->action(function (User $record): void {
             $newStatus = $record->status === UserStatus::Suspended ? UserStatus::Active : UserStatus::Suspended;
             $record->update(['status' => $newStatus]);
             if ($newStatus === UserStatus::Suspended) {
                 $record->tokens()->delete(); // حذف التوكنات فوراً
             }
         })
     ```
2. **الملف الثانوي (تعديل الحساب من صفحة الفورم):** [`app/Filament/Resources/UserResource/Pages/EditUser.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/UserResource/Pages/EditUser.php)
   - **السطر:** `31 - 37`
   - **الدالة:** `afterSave()`:
     ```php
     if ($user->status === \App\Enums\UserStatus::Suspended) {
         $user->tokens()->delete();
     }
     ```
3. **التأثير في قاعدة البيانات (MySQL):**
   - جدول `users`: يتم تحديث حقل `status` إلى `'suspended'`.
   - جدول `personal_access_tokens`: يتم حذف جميع السجلات المرتبطة بـ `tokenable_id = $user->id`، مما يُبطل أي جلسة مفتوحة في الهاتف.

---

### المرحلة الثانية: محاولة الموبايل إرسال أي طلب (Flutter Mobile Layer)
1. **الشاشة المنطلق منها الحدث:** [`lib/features/orders/ui/customer_orders_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/customer_orders_screen.dart)
   - يقوم المستخدم بسحب الشاشة للتحديث أو فتح قائمة الطلبات.
2. **طبقة إدارة الحالة:** [`lib/features/orders/logic/customer_orders_cubit.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/logic/customer_orders_cubit.dart)
   - الدالة: `loadCustomerOrders()` تستدعي المستودع.
3. **طبقة المستودع:** [`lib/features/orders/data/repositories/customer_orders_repository.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/data/repositories/customer_orders_repository.dart)
   - الدالة: `getOrders()` تستدعي عميل الشبكة:
     ```dart
     final response = await _apiClient.get('/customer/orders');
     ```
4. **عميل الشبكة:** [`lib/core/network/api_client.dart`](file:///c:/Users/lenovo/raf_mobile/lib/core/network/api_client.dart)
   - يرسل طلب `GET /api/v1/customer/orders` مرفقاً به الـ Header: `Authorization: Bearer <token>`.

---

### المرحلة الثالثة: الاستقبال والفحص في السيرفر (Backend Gateway & Middleware)
1. **ملف المسارات:** [`routes/api.php`](file:///c:/Users/lenovo/raf_project/routes/api.php)
   - **السطر:** `96`
   - المسار محمي بمصفوفتين من الميدلوير:
     ```php
     Route::middleware(['auth:sanctum', 'check.status'])->prefix('customer')->group(...)
     ```
2. **الميدلوير الأول (`auth:sanctum`):**
   - يفحص وجود وصلاحية التوكن. إذا كان التوكن محذوفاً (بسبب خطوة الأدمن السابقة)، يرجع فوراً `401 Unauthorized`.
3. **الميدلوير الثاني المخصص [`app/Http/Middleware/CheckUserStatus.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/CheckUserStatus.php):**
   - **السطر:** `23 - 48`
   - **الدالة:** `handle(Request $request, Closure $next)`
   - **المنطق المنفذ:**
     ```php
     $actor = $request->user();
     if ($actor instanceof User && $actor->isSuspended()) {
         return ApiResponse::error(
             'تم تجميد هذا الحساب من قبل إدارة المنصة. يرجى التواصل مع الدعم.',
             [],
             403
         );
     }
     ```
   - يتم إيقاف تنفيذ الطلب فوراً ومنعه من الوصول للـ Controller أو قاعدة البيانات!

---

### المرحلة الرابعة: عودة الاستجابة وتحديث الواجهة (Response Round-Trip)
1. **كود الاستجابة المرسل من السيرفر:** `HTTP 403 Forbidden`
   - شكل حمولة الـ JSON المرجعة عبر [`ApiResponse.php`](file:///c:/Users/lenovo/raf_project/app/Support/ApiResponse.php):
     ```json
     {
       "success": false,
       "message": "تم تجميد هذا الحساب من قبل إدارة المنصة. يرجى التواصل مع الدعم.",
       "data": null,
       "errors": []
     }
     ```
2. **استقبال الاستجابة في الموبايل:**
   - يلتقط [`api_client.dart`](file:///c:/Users/lenovo/raf_mobile/lib/core/network/api_client.dart) كود `403`.
   - يقوم المستودع بإرجاع `ApiResponse.error(...)`.
   - يقوم الـ Cubit بإطلاق حالة الخطأ وعرض رسالة الإيقاف للمستخدم، مع توجيهه بأمان لشاشة تسجيل الدخول.

---

## 2. دورة حياة تسجيل الصيدلية، حجب المناقصات، والاعتماد الرسمي
## (Pharmacy Onboarding, Bidding Lock & Official Approval Lifecycle)

تشرح هذه الدورة بالتفصيل كيف تسجل الصيدلية، ولماذا يُمنع عنها استقبال أو تسعير الطلبات أثناء كونها `under_review`، وكيف يتدخل مسؤول الاعتماد لترخيصها فتفتح لها الواجهات تلقائياً.

---

### الخطوة 1: تسجيل الصيدلية من شاشة الهاتف (Registration)
1. **شاشة الهاتف:** [`lib/features/auth/ui/pharmacy_register_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/auth/ui/pharmacy_register_screen.dart)
   - يُدخل الصيدلي: اسم الصيدلية، الهاتف، كلمة المرور، المحافظة، المديرية، العنوان، ورقم وتاريخ انتهاء الرخصة.
   - الزر: عند الضغط على "تسجيل صيدلية جديدة" (`onTap`).
2. **الـ Cubit والـ Repository:**
   - الملف: `auth_repository.dart` -> يرسل الطلب إلى: `POST /api/v1/auth/pharmacy/register`.
3. **ملف المسار في السيرفر:** [`routes/api.php`](file:///c:/Users/lenovo/raf_project/routes/api.php) السطر `75`:
   ```php
   Route::post('/pharmacy/register', [PharmacyController::class, 'register']);
   ```
4. **المتحكم:** [`app/Http/Controllers/Api/V1/Auth/PharmacyController.php`](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/Auth/PharmacyController.php) السطر `33`:
   - يستدعي كلاس التحقق: `RegisterPharmacyRequest.php`.
   - يستدعي منطق التسجيل: [`RegisterPharmacyAction.php`](file:///c:/Users/lenovo/raf_project/app/Actions/Auth/RegisterPharmacyAction.php).
5. **منطق الأعمال وقاعدة البيانات:**
   - الملف: [`RegisterPharmacyAction.php`](file:///c:/Users/lenovo/raf_project/app/Actions/Auth/RegisterPharmacyAction.php) الأسطر `46 - 73`:
     ```php
     $pharmacy = Pharmacy::query()->create([
         'name' => $data['name'],
         'phone' => $data['phone'],
         'password' => $data['password'],
         'license_number' => $data['license_number'],
         'status' => PharmacyStatus::UnderReview, // حالة قيد المراجعة الإلزامية
         'phone_verified_at' => null,
         'otp_code_hash' => $otp['hash'],
     ]);
     ```
   - **النتيجة:** الصيدلية تُنشأ في جدول `pharmacies` بحالة `status = 'under_review'`.

---

### الخطوة 2: التحقق من الهاتف بالـ OTP (Phone Verification Only)
1. **شاشة إدخال الرمز:** [`lib/features/auth/ui/otp_verification_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/auth/ui/otp_verification_screen.dart)
   - الزر: "تأكيد الرمز" يرسل `POST /api/v1/auth/verify-otp`.
2. **المتحكم:** [`app/Http/Controllers/Api/V1/Auth/AuthController.php`](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/Auth/AuthController.php) السطر `98 - 119`:
   - يستدعي [`VerifyPharmacyOtpAction.php`](file:///c:/Users/lenovo/raf_project/app/Actions/Auth/VerifyPharmacyOtpAction.php) السطر `42`:
     ```php
     $pharmacy->update([
         'phone_verified_at' => now(), // توثيق ملكية رقم الهاتف فقط
         'otp_code_hash' => null,
     ]);
     ```
   - **نقطة جوهرية:** لا يتم تعديل `status` إطلاقاً! تبقى الحالة: `under_review` (قيد المراجعة والتدقيق).

---

### الخطوة 3: فتح الصيدلية لشاشتها الرئيسية (Mobile Home Screen & Review State)
1. **ملف الشاشة:** [`lib/features/pharmacy/ui/pharmacy_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart)
   - الدالة: `initState()` تستدعي `context.read<PharmacyCubit>().loadDashboardData()`.
2. **ملف الـ Cubit:** [`lib/features/pharmacy/logic/pharmacy_cubit.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/logic/pharmacy_cubit.dart)
   - **الأسطر `23 - 44`:**
     1. يستدعي بروفايل الصيدلية أولاً: `_repository.getPharmacyProfile()`.
     2. يستقبل الاستجابة ويجد `status: 'under_review'`.
     3. يكتشف أن الصيدلية غير معتمدة (`verificationStatus != 'approved'`)؛ فيقوم بتعيين القوائم فارغة تلقائياً بدون إطلاق طلبات المناقصات المحظورة، ويبعث حالة:
        ```dart
        PharmacyDataLoaded(
          verificationStatus: 'under_review',
          incomingRequests: [],
          confirmedOrders: [],
        )
        ```
3. **رسم الواجهة في شاشة الهاتف:**
   - **شريط الـ AppBar (السطر `480 - 492`):**
     - يفحص: `loadedState?.isUnderReview == true`.
     - يعرض الشارة البرتقالية: `• قيد المراجعة ⏳` (تم إلغاء الادعاء الوهمي `مرخصة ✓`).
   - **البانر الإرشادي في الواجهة الرئيسية (السطر `745 - 775`):**
     - يعرض بطاقة أنيقة ذات إطار ذهبي:
       > **«حساب الصيدلية قيد التدقيق الإداري ⏳»**
       > *تم استلام وثائق ورخصة الصيدلية بنجاح. يقوم فريق اعتماد التراخيص بمراجعتها، وسيتم تفعيل استقبال المناقصات وتقديم عروض الأسعار فور الاعتماد الرسمي.*
   - **التبويبات التشغيلية (الأسطر `695 - 730`):**
     - عند ضغط الصيدلي على "استعلامات الروشتات" أو "طلبات الأدوية" أو "تجهيز الطرود"، تستدعي الدالة `_buildUnderReviewPlaceholder(...)` التي توضح له بأيقونة ساعة رملية أن هذه المحطة ستفتح فور اعتماد الإدارة لترخيصه.

---

### الخطوة 4: حماية الخادم إذا حاولت الصيدلية طلب المناقصات (Backend Security Enforcement)
إذا حاولت الصيدلية (عبر أي أداة أو استدعاء مباشر) إرسال عرض سعر أو استعراض طلبات المناقصات:
1. **المسار المستهدف:** `POST /api/v1/pharmacy/orders/{id}/submit-offer` أو `GET /api/v1/pharmacy/orders/incoming`
2. **ملف المسارات:** [`routes/api.php`](file:///c:/Users/lenovo/raf_project/routes/api.php)
   - **السطر `192 - 204`:**
     ```php
     Route::middleware('pharmacy.approved')->group(function () {
         Route::get('/orders/incoming', [PharmacyOfferController::class, 'incomingRequests']);
         Route::post('/orders/{orderId}/submit-offer', [PharmacyOfferController::class, 'submitOffer']);
         ...
     });
     ```
3. **الميدلوير المخصص [`app/Http/Middleware/EnsurePharmacyIsApproved.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/EnsurePharmacyIsApproved.php):**
   - **السطر `21 - 35`:**
   - **الدالة:** `handle()`:
     ```php
     if ($pharmacy instanceof Pharmacy && $pharmacy->status !== PharmacyStatus::Approved) {
         return ApiResponse::error(
             'حساب الصيدلية قيد المراجعة والتدقيق الإداري. لا يمكنك استقبال الطلبات أو تقديم عروض الأسعار حتى يتم اعتماد وترخيص صيدليتك من قبل الإدارة.',
             ['verification_status' => $pharmacy->status->value],
             403
         );
     }
     ```
   - يتم حجب العملية فوراً ولا يمكن للصيدلي غير المرخص إرسال أي عرض تسعير للعملاء!

---

### الخطوة 5: الاعتماد الرسمي من لوحة التحكم (Filament Admin Approval)
1. **المسؤول المخول:** موظف اعتماد الصيدليات (`PharmacyApprover`) أو مدير النظام (`Admin`).
2. **شاشة المراجعة:** [`app/Filament/Resources/PharmacyResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/PharmacyResource.php)
   - يرى الصيدلية في قائمة الصيدليات مع شارة تحذيرية صفراء: `قيد المراجعة`.
   - يفتح المعاينة ويفحص رقم الرخصة، تاريخ الإصدار، وتاريخ الانتهاء، وصورة الشهادة المرفوعة.
3. **تنفيذ الاعتماد (السطر `250 - 271`):**
   - يضغط زر **"اعتماد" (Approve)** ويؤكد المودال الإداري.
   - كود التنفيذ في السطر `260`:
     ```php
     $record->update([
         'status' => PharmacyStatus::Approved,
         'approved_at' => now(),
         'rejection_reason' => null,
     ]);
     ```
   - **في قاعدة البيانات:** يتحول حقل `status` في جدول `pharmacies` إلى `'approved'` ويُسجل وقت الاعتماد في `approved_at`.

---

### الخطوة 6: التفعيل اللحظي المباشر في تطبيق الهاتف (Instant UI Activation)
1. عندما يقوم الصيدلي بسحب الشاشة للتحديث (Pull-to-Refresh) في [`pharmacy_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart) السطر `731`:
2. يستدعي الـ Cubit دالة `loadDashboardData()`:
   - تستدعي `getPharmacyProfile()` فتجد `status == 'approved'`.
   - يتجاوز شرط الحظر ويستدعي فوراً:
     - `getIncomingQuoteRequests()`: لجلب طلبات الروشتات والأدوية المجاورة.
     - `getConfirmedOrders()`: لجلب طرود التجهيز.
     - `getPharmacyStats()`: لحساب مبيعات اليوم والطلبات النشطة.
3. **تحديث الواجهة التلقائي:**
   - شريط الـ AppBar يتحول تلقائياً إلى: **`• مرخصة ✓`**.
   - يختفي بانر "قيد التدقيق" بالكامل.
   - تظهر كروت المناقصات والروشتات وأزرار "تسعير الأصناف وتقديم العرض التنافسي" بكامل فاعليتها الإنتاجية!

---

## 3. جدول التعديلات الجراحية المنفذة في هذا الإصلاح (Surgical Audit Log)

| الملف المستهدف | نوع الملف | الأسطر المعدلة | الدالة / الجزئية | ماذا تم وما هو الهدف التقني |
| :--- | :--- | :--- | :--- | :--- |
| [`CheckUserStatus.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/CheckUserStatus.php) | Middleware | `23 - 72` | `handle()` | فحص شامل لـ User, Driver, و Pharmacy وحظر أي حساب موقوف بـ 403. |
| [`EnsurePharmacyIsApproved.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/EnsurePharmacyIsApproved.php) | Middleware (جديد) | `1 - 42` | `handle()` | منع الصيدليات غير المعتمدة من دخول محطات المناقصات والتسعير. |
| [`routes/api.php`](file:///c:/Users/lenovo/raf_project/routes/api.php) | Routing | `96 - 238` | Route Groups | تطبيق `check.status` على كافة المسارات، و `pharmacy.approved` على مسارات الصيدلية التشغيلية. |
| [`bootstrap/app.php`](file:///c:/Users/lenovo/raf_project/bootstrap/app.php) | Config | `21 - 25` | `alias()` | تسجيل أسماء الميدلوير المستحدثة في لارافيل 11. |
| [`LoginAction.php`](file:///c:/Users/lenovo/raf_project/app/Actions/Auth/LoginAction.php) | Action | `70 - 105` | `execute()` | منع تسجيل دخول المستخدم الموقوف، الكابتن المعطل، أو الصيدلية المرفوضة. |
| [`UserResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/UserResource.php) | Filament Resource | `196 - 208` | `toggleSuspend` | حذف كافة التوكنات النشطة للمستخدم فور تجميد حسابه. |
| [`EditUser.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/UserResource/Pages/EditUser.php) | Filament Page | `31 - 36` | `afterSave()` | حذف التوكنات إذا تم تغيير حالة المستخدم إلى Suspended من شاشة التعديل. |
| [`PharmacyResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/PharmacyResource.php) | Filament Resource | `288 - 325` | `reject() / suspend()` | حذف توكنات الصيدلية فور إيقافها أو رفض ترخيصها. |
| [`EditPharmacy.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/PharmacyResource/Pages/EditPharmacy.php) | Filament Page | `18 - 25` | `afterSave()` | حذف التوكنات عند تعديل حالة الصيدلية إلى Suspended / Rejected. |
| [`EditDeliveryEmployee.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/DeliveryEmployeeResource/Pages/EditDeliveryEmployee.php) | Filament Page | `18 - 25` | `afterSave()` | حذف توكنات كابتن التوصيل عند إيقاف تنشيطه (`is_active = false`). |
| [`ApiResponse.php`](file:///c:/Users/lenovo/raf_project/app/Support/ApiResponse.php) | Support Helper | `47 - 53` | `notFound()` | إضافة دالة معيارية للاستجابات غير الموجودة 404 بدعم يونيكود عربي. |
| [`pharmacy_repository.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/data/repositories/pharmacy_repository.dart) | Flutter Repo | `14 - 33` | `getPharmacyProfile()` | جلب بروفايل الصيدلية للتحقق من حالة الاعتماد الحقيقية من السيرفر. |
| [`pharmacy_state.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/logic/pharmacy_state.dart) | Flutter State | `21 - 32` | `PharmacyDataLoaded` | إضافة حقل `verificationStatus` ودوال التحقق `isUnderReview` و `isApproved`. |
| [`pharmacy_cubit.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/logic/pharmacy_cubit.dart) | Flutter Cubit | `23 - 48` | `loadDashboardData()` | فحص حالة الاعتماد، وتفادي استدعاء مسارات المناقصات المحظورة للصيدليات غير المرخصة. |
| [`pharmacy_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart) | Flutter UI | `480 - 775` | AppBar & Dashboard | استبدال النص الوهمي بشارة `• قيد المراجعة ⏳` وعرض بانر رسمي وحجب المحطات لحين الاعتماد. |
