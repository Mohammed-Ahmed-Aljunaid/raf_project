# الدليل الهندسي والتعليمي لدورة حياة اعتماد الصيدليات وتنشيط الحسابات
## (Account Activation, Suspension & Pharmacy Verification End-to-End Lifecycle)

> تم إنشاء هذا الملف كمرجع تعليمي وتوثيقي شامل يوضح بدقة كيفية تدفق البيانات ومنطق التحقق من الصلاحيات وحالات الحسابات بين الموبايل (Flutter)، السيرفر والـ API (Laravel)، وقاعدة البيانات (MySQL)، ولوحة التحكم الإدارية (Filament Dashboard).

---

## 1. نظرة عامة على المشكلة الهندسية والخلل السابق

### الخلل الأول: عدم تطبيق قيود التنشيط في مسارات الـ API (No Activation Enforcement)
- **سابقاً:** عند قيام الأدمن بإلغاء تنشيط مستخدم أو تجميد حسابه في لوحة تحكم Filament (`status = suspended` أو `is_active = false` لسائق التوصيل أو الصيدلية)، كان المستخدم أو الصيدلية يستمر في استخدام التطبيق بكفاءة طالما يملك رمز الدخول (Sanctum Token)!
- **السبب:** لم تكن مسارات الـ API المحمية (`routes/api.php`) تمر عبر Middleware يتحقق من الحالة الحالية للحساب (`status` / `is_active`) في قاعدة البيانات مع كل طلب، ولم تكن التوكنات تُحذف عند التجميد.

### الخلل الثاني: الاعتماد التلقائي الوهمي للصيدليات فور إدخال الـ OTP
- **سابقاً:** عند قيام صيدلية جديدة بالتسجيل وإدخال كود الـ OTP، كان يتم تسجيل دخولها مباشرة وتمكينها من رؤية طلبات المناقصات وتقديم عروض الأسعار ومحطة التغليف فوراً، وكانت الواجهة تعرض عبارة `مرخصة ✓` بشكل مضلل!
- **السبب:** لم يكن هناك فصل حقيقي بين:
  1. **التحقق من رقم الهاتف (Phone Verification عبر OTP):** وهو مجرد إثبات ملكية الرقم.
  2. **الاعتماد والترخيص المهني (Official Pharmacy Approval):** وهو إجراء إداري وقانوني بحت يقوم به **مسؤول اعتماد الصيدليات (Pharmacy Approver)** أو **الأدمن** من لوحة التحكم بعد فحص رخصة المنشأة وصلاحيتها.

---

## 2. المخطط الهندسي لدورة حياة العمليات (Architecture Diagrams)

### أ) دورة حياة تنشيط وتجميد الحسابات (Account Status Lifecycle)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as الأدمن / مسؤول النظام (Filament)
    participant DB as قاعدة البيانات (MySQL)
    actor Client as العميل / الصيدلية / السائق (Flutter)
    participant API as خادم الـ API والـ Middleware (Laravel)

    Admin->>DB: تجميد الحساب (Suspension / Deactivation)
    Note over Admin,DB: تحديث status = suspended وحذف التوكنات النشطة (Revoke Tokens)
    Client->>API: إرسال أي طلب (HTTP Request + Bearer Token)
    API->>DB: فحص المستخدم عبر CheckAccountStatus Middleware
    alt الحساب موقوف أو غير نشط
        API-->>Client: 403 Forbidden (الحساب موقوف، يرجى مراجعة الإدارة)
        Note over Client: طرد المستخدم فوراً وتوجيهه لشاشة تسجيل الدخول
    else الحساب نشط ومعتمد
        API->>API: تمرير الطلب للـ Controller وتنفيذ منطق الأعمال
        API-->>Client: 200 OK مع بيانات العملية
    end
```

---

### ب) دورة حياة تسجيل واعتماد الصيدليات (Pharmacy Onboarding & Verification Lifecycle)

```mermaid
sequenceDiagram
    autonumber
    actor Pharm as الصيدلية الجديدة (Flutter)
    participant API as خادم الـ API (Laravel)
    participant DB as قاعدة البيانات (MySQL)
    actor Approver as مسؤول الاعتماد / الأدمن (Filament)

    Pharm->>API: 1. تسجيل صيدلية جديدة (بيانات + رقم الرخصة وتاريخها)
    API->>DB: إنشاء سجل الصيدلية بحالة status = 'under_review'
    API-->>Pharm: 201 Created + إرسال كود OTP للهاتف
    Pharm->>API: 2. تأكيد رمز الـ OTP
    API->>DB: تحديث phone_verified_at = now() (تأكيد الهاتف فقط)
    API-->>Pharm: 200 OK (الحساب قيد المراجعة الإدارية)
    Note over Pharm: الموبايل يعرض شاشة: "حساب الصيدلية قيد المراجعة والتدقيق الإداري"
    
    alt محاولة الصيدلية تقديم عروض قبل الاعتماد
        Pharm->>API: طلب المناقصات أو تسعير طلب
        API-->>Pharm: 403 Forbidden (حساب الصيدلية قيد المراجعة ولم يتم اعتماده بعد)
    end

    Approver->>DB: 3. فحص الرخصة والموقع والضغط على "اعتماد وترخيص الصيدلية"
    Note over Approver,DB: تحديث status = 'approved' و approved_at = now()
    Pharm->>API: 4. الدخول للتطبيق / تحديث الشاشة
    API-->>Pharm: 200 OK (الصيدلية معتمدة بالكامل)
    Note over Pharm: فتح كافة محطات الصيدلية (المناقصات، التسعير، محطة التغليف)
```

---

## 3. تفاصيل الطبقات الهندسية والملفات المنفذة (Implementation Blueprint)

### أولاً: خادم الـ API والـ Middleware (Laravel Backend)

1. **الـ Middleware الموحد لحالة الحسابات [`CheckUserStatus.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/CheckUserStatus.php):**
   - يفحص تلقائياً نوع الكيان المتصل عبر Sanctum:
     - **المستخدم (`User`):** إن كان موقوفاً (`status === Suspended`) يُحظر بـ `403 Forbidden`.
     - **سائق التوصيل (`DeliveryEmployee`):** إن كان مرتبطاً بحساب سائق غير نشط (`is_active === false`) يُحظر بـ `403 Forbidden`.
     - **الصيدلية (`Pharmacy`):** إن كانت موقوفة أو مرفوضة (`status === Suspended || Rejected`) تُحظر بـ `403 Forbidden`.

2. **الـ Middleware المخصص لاعتماد الصيدليات [`EnsurePharmacyIsApproved.php`](file:///c:/Users/lenovo/raf_project/app/Http/Middleware/EnsurePharmacyIsApproved.php):**
   - يُطبق على المسارات التشغيلية للصيدلية (استقبال المناقصات، تسعير الأدوية، تقديم العروض، محطة التغليف، وتفعيل استقبال الطلبات).
   - يمنع أي صيدلية بحالة `under_review` من المنافسة أو إرسال عروض أسعار للعملاء قبل الترخيص الإداري.

3. **منطق تسجيل الدخول الموحد [`LoginAction.php`](file:///c:/Users/lenovo/raf_project/app/Actions/Auth/LoginAction.php):**
   - فحص حالات الإيقاف وتوضيح السبب الدقيق للمستخدم بدون أي رسائل غامضة.
   - منع السائقين غير النشطين أو الحسابات المعطلة من تسجيل الدخول.

4. **لوحة تحكم المشرفين (Filament Resources):**
   - [`UserResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/UserResource.php): عند تجميد المستخدم يتم حذف كافة التوكنات `tokens()->delete()`.
   - [`PharmacyResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/PharmacyResource.php): زر الاعتماد `approve` ينقل الحالة إلى `approved` ويسجل تاريخ ووقت الاعتماد. وزر الإيقاف `suspend` يلغي التنشيط ويحذف التوكنات فوراً.
   - [`DeliveryEmployeeResource.php`](file:///c:/Users/lenovo/raf_project/app/Filament/Resources/DeliveryEmployeeResource.php): عند إيقاف السائق يتم حذف توكنات المستخدم التابع له.

---

### ثانياً: تطبيق الهاتف (Flutter Mobile UI)

1. **النموذج ومحددات الحالة (`PharmacyModel`):**
   - التعرف على حالات الصيدلية الأربعة: `under_review`، `approved`، `rejected`، `suspended`.
2. **الواجهة الرئيسية للصيدلية (`PharmacyHomeScreen`):**
   - عند كون الحالة `under_review`:
     - استبدال عبارة `مرخصة ✓` بشارة واضحة: `قيد المراجعة والتدقيق ⏳`.
     - عرض بطاقة تنبيهية رسمية أعلى الشاشة توضح للصيدلي: *"طلب ترخيص صيدليتك قيد المراجعة والتدقيق من قبل إدارة المنصة. سيتم تفعيل المناقصات واستقبال الطلبات فور اعتماد الرخصة من الإدارة."*
     - إيقاف فتح شاشات تقديم العروض وتسعير الروشتات حتى الاعتماد الإداري.
3. **معالجة انتهاء الجلسة أو الإيقاف (`403 Forbidden`):**
   - عند استقبال استجابة `403` تفيد بتجميد الحساب، يقوم التطبيق بتسجيل الخروج وعرض إشعار صريح ومباشر للمستخدم.
