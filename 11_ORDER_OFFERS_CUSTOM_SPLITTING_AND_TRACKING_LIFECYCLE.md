# التوثيق الجراحي التفصيلي: دورة حياة اختيار وتجزئة عروض الصيدليات والتتبع الحي الميداني
## (Granular Line-by-Line Request Lifecycle: Custom Splitting & Live Tracking)

> **المرجع والامتثال:** تم إعداد هذا التوثيق التزاماً بالمبدأ السادس من [AGENTS.md](file:///c:/Users/lenovo/raf_project/AGENTS.md) وميثاق الحوكمة الطبية واللوجستية `raf_sra.md`.

---

## 1. واجهة الهاتف وتجربة المستخدم (Flutter UI Layer)

### أ. شاشة عروض الأسعار والتجزئة الحرة (`order_offers_screen.dart`):
* **الملف:** [order_offers_screen.dart](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/order_offers_screen.dart)
* **الحذف الجراحي لعناصر التشتت:**
  - تم حذف كروت الاستراتيجيات الثلاث المعقدة التي اشتكى منها العميل («أقل تكلفة»، «صيدلية واحدة مجمعة»، «تجزئة ذكية موفرة») والتي كانت تسبب تراكم أكواد غير مفيدة وازدحاماً بصرياً.
* **شريط التبديل المزدوج (Segmented Mode Switcher):**
  - **النمط الأول: «صيدلية واحدة مجمعة»:** يعرض بطاقات الصيدليات التي تقدم عروضاً متكاملة مع راديو اختيار، تفاصيل كل دواء وسعره، ووقت التوصيل التقديري.
  - **النمط الثاني: «تجزئة الأدوية صنفاً بصنف»:**
    - الدالة المسؤولة: `_buildMedicineGroups(offers)` (الأسطر 90–129).
    - تقوم بتجميع الأدوية المطلوبة في الطلب، وتحت كل صنف دوائي تعرض الصيدليات التي وفرت هذا الصنف تحديداً مع سعر الوحدة وإجمالي الكمية وشارة «الأوفر 🏷️».
    - يتم تخزين الاختيار في الخريطة `_selectedItemForMedicine[medicineKey] = offerItemId`.
    - الحساب الحي الفوري: يحسب إجمالي الأدوية، عدد نقاط الاستلام الفعلي، رسوم التوصيل وفق المعادلة الرسمية (1,000 ر.ي للمحطة الأولى + 500 ر.ي لكل محطة إضافية)، والإجمالي الشامل.
* **الحدث المنطلق عند التأكيد (`onPressed`):**
  - في النمط المجزأ: تستدعى دالة `_confirmCustomSplitting(orderId, groups)` (الأسطر 169–199).
  - تقوم ببناء مصفوفة الأصناف:
    ```dart
    selections: [
      {'pharmacy_offer_item_id': choice.offerItemId, 'quantity': choice.quantity},
      ...
    ]
    ```
  - تستدعي دالة الكيوبت:
    `context.read<OrderCubit>().selectOffers(orderId: orderId, selections: itemSelections)`.

---

### ب. شاشة التتبع الميداني الحي ورمز الـ OTP (`order_tracking_screen.dart`):
* **الملف:** [order_tracking_screen.dart](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/order_tracking_screen.dart)
* **إصلاح مربعات رمز الـ OTP (LayoutBuilder):**
  - (الأسطر 170–210): تم استبدال الهوامش الثابتة بحساب رياضي دقيق يعتمد على `constraints.maxWidth`، حيث يتم احتساب المسافة البينية ديناميكياً وعرض الصندوق مقيداً بـ `clamp(28.0, 44.0)` مما يمنع حدوث أي Overflow نهائياً على جميع شاشات الهواتف.
* **قائمة تدقيق وفحص الأدوية قبل إعطاء الكود:**
  - الدالة: `_buildOrderMedicinesBreakdownCard(tracking)` (الأسطر 525–655).
  - تم رفع البطاقة لتكون ملاصقة لبطاقة الكود وبيانات الكابتن، مزودة بآلية تدقيق تفاعلية (`_verifiedItemIds`).
  - ينقر العميل على كل دواء لمطابقته وفحصه في الطرد المستلم، وعند اكتمال الفحص تظهر شارة خضراء تأكيدية: «تم التحقق من جميع الأدوية بنجاح! يمكنك الآن تسليم كود الـ OTP لكابتن التوصيل بأمان».
* **خريطة المسار الحي (`LiveOrderRouteMapWidget.dart`):**
  - [live_order_route_map_widget.dart](file:///c:/Users/lenovo/raf_mobile/lib/shared/widgets/live_order_route_map_widget.dart)
  - ترسم خط سير متصل (Polyline) يربط: `الكابتن 🛵 ➔ محطات الصيدليات 🏥 ➔ موقع العميل 🏠`.
  - زر مباشر لفتح كامل المسار التوجيهي المتعدد في تطبيق خرائط Google الرسمي.

---

## 2. طبقة التوجيه والتحقق في الباك إند (Routing & Validation Layer)

### أ. مسار اعتماد وتجزئة العروض:
* **ملف المسارات:** [routes/api.php](file:///c:/Users/lenovo/raf_project/routes/api.php#L142)
  - المسار: `POST /api/v1/customer/orders/{orderId}/select-offers`
  - الـ Middlewares: `['auth:sanctum', 'check.status']`
* **ملف التحقق (FormRequest):**
  - [SelectPharmacyOffersRequest.php](file:///c:/Users/lenovo/raf_project/app/Http/Requests/Customer/SelectPharmacyOffersRequest.php)
  - دالة `prepareForValidation`: تفكك كل صنف في مصفوفة `selections` وتتحقق من صحة `pharmacy_offer_item_id` وتوفر الكميات.

### ب. مسار تتبع الطلب الحي:
* **ملف المسارات:** [routes/api.php](file:///c:/Users/lenovo/raf_project/routes/api.php#L143)
  - المسار: `GET /api/v1/customer/orders/{orderId}/tracking`
  - الـ Controller: [CustomerOrderTrackingController.php](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/Customer/CustomerOrderTrackingController.php)

---

## 3. طبقة منطق الأعمال والبيانات (Action, Controller & Database Layer)

### أ. تنفيذ التجزئة وحجز الأدوية (`AcceptPharmacyOfferAction.php`):
* **الملف:** [AcceptPharmacyOfferAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Customer/AcceptPharmacyOfferAction.php)
* **الدالة:** `execute(Order $order, User $customer, array $selections): Order` (الأسطر 40–156).
* **خطوات دورة حياة البيانات داخل الـ Transaction:**
  1. التحقق من ملكية الطلب وحالته (`Pending` أو `Processing`).
  2. الدوران على عناصر مصفوفة `selections`:
     - استخراج كل `PharmacyOfferItem` والصيدلية التابعة له.
     - ربط الصيدلية في مصفوفة المحطات المتميزة: `$distinctPharmacyIds[$pharmacyId] = true`.
     - إنشاء سجل `OrderItem` مخصص ومسند لتلك الصيدلية (`pharmacy_id => $pharmacyId`) مع الحالة `reserved`.
     - تحديث العرض الأصلي إلى `accepted_partially` أو `accepted`.
  3. حساب رسوم التوصيل وفق عدد محطات الاستلام:
     `$feeBreakdown = $this->deliveryFeeCalculator->calculateFee(count($distinctPharmacyIds));`
  4. توليد كود المصافحة السري (6 أرقام):
     `$deliveryOtp = (string) mt_rand(100000, 999999);`
  5. تحديث الطلب: تغيير الحالة إلى `Confirmed`، تجميد العنوان، وتخزين المبالغ وعدد المحطات وكود التسليم.

### ب. استرجاع بيانات التتبع الميداني (`CustomerOrderTrackingController.php`):
* **الملف:** [CustomerOrderTrackingController.php](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/Customer/CustomerOrderTrackingController.php)
* **معالجة نقطة الصيدليات المفقودة (Zero Pharmacies Fallback):**
  - في حال لم تكن مهمة التوصيل قد أُسندت لسائق بعد (`$activeTask == null`)، يقوم المتحكم تلقائياً (الأسطر 124–154) باستخراج الصيدليات المسندة إليها أصناف الطلب من جدول `order_items` وتجميعها حسب `pharmacy_id`.
  - جلب إحداثيات كل صيدلية حقيقية وتزويدها في مصفوفة `pickup_stops`.
  - توليد رابط Google Maps Route الشامل الذي يحتوي على جميع نقاط المرور.

---

## 4. دورة العودة والاستجابة (Response & UI Round-Trip)

```mermaid
sequenceDiagram
    autonumber
    actor Customer as العميل (تطبيق الهاتف)
    participant UI as OrderOffersScreen (Flutter)
    participant Cubit as OrderCubit
    participant API as CustomerOrderOfferController
    participant Action as AcceptPharmacyOfferAction
    participant DB as قاعدة البيانات (MySQL)
    participant TrackUI as OrderTrackingScreen

    Customer->>UI: اختيار صيدلية لكل دواء (تجزئة حرة)
    UI->>UI: حساب الإجمالي ورسوم المحطات فورياً
    Customer->>UI: النقر على "تأكيد التجزئة المختارة وبدء التوصيل"
    UI->>Cubit: selectOffers(orderId, selections)
    Cubit->>API: POST /orders/{id}/select-offers
    API->>Action: execute($order, $customer, $selections)
    Action->>DB: DB::transaction (إنشاء OrderItems وتعيين الصيدليات وتوليد OTP)
    DB-->>Action: تحديث حالة الطلب إلى Confirmed
    Action-->>API: كائن الطلب المعتمد كاملاً
    API-->>Cubit: 200 OK (ApiResponse::success)
    Cubit-->>UI: OrderOfferAcceptedSuccess(order)
    UI->>TrackUI: الانتقال الفوري لشاشة التتبع الحي
    TrackUI->>DB: GET /orders/{id}/tracking
    DB-->>TrackUI: بيانات التتبع + محطات الصيدليات + كود الـ OTP
    TrackUI-->>Customer: عرض كود OTP المتناسق + الخريطة الحية + قائمة فحص الأدوية
```

---

## 5. جدول التعديلات الجراحية المنفذة بدقة

| الملف | السطور | الدالة / الكائن | التعديل المنفذ | الهدف والنتيجة |
|---|---|---|---|---|
| [order_offers_screen.dart](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/order_offers_screen.dart) | 1–550 | `_OrderOffersScreenState` | حذف كروت الاستراتيجيات الثلاث، إضافة Segmented Switcher، وبناء وضع التجزئة صنفاً بصنف مع حساب المحطات التلقائي | إتاحة التجزئة الحرة للمستخدم وحذف التراكم والازدحام البصري |
| [order_tracking_screen.dart](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/order_tracking_screen.dart) | 170–210 | `_buildTrackingContent` | إعادة صياغة `LayoutBuilder` لحساب عرض صناديق OTP والمسافات البينية بدقة | منع الـ Overflow والتداخل نهائياً في خانات الكود |
| [order_tracking_screen.dart](file:///c:/Users/lenovo/raf_mobile/lib/features/orders/ui/order_tracking_screen.dart) | 265–310, 525–655 | `_buildOrderMedicinesBreakdownCard` | رفع بطاقة الأدوية لأعلى الشاشة وتزويدها بنظام فحص تفاعلي (Checklist) | تمكين العميل من فحص ومطابقة الأدوية بدقة قبل تسليم الكود للكابتن |
| [CustomerOrderTrackingController.php](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/Customer/CustomerOrderTrackingController.php) | 124–154 | `show()` | إضافة آلية استخراج محطات الصيدليات من `order_items` عند عدم وجود مهمة توصيل مسندة بعد | حل مشكلة ظهور "الصيدليات (0)" ورسم مسار الخريطة دائماً |

---

## 6. التحقق والاختبار الصارم (Strict Verification)

* **التحليل البرمجي للواجهات (Flutter Analyze):**
  - تم تشغيل `flutter analyze` في `raf_mobile`:
  - **النتيجة:** `No issues found! 0 errors, 0 warnings` بنجاح 100%.
* **اختبارات الباك إند (PHP Artisan Test):**
  - تم تشغيل كافة اختبارات المنصة في `raf_project`:
  - **النتيجة:** `Tests: 124 passed (611 assertions)` بدون أي كسر أو تراجع.

