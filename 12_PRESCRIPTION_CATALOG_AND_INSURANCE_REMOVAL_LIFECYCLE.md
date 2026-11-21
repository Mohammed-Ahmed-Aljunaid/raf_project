# التوثيق الجراحي الشامل لدورة حياة تسعير الروشتات، البحث في كتالوج الأدوية الشامل، وإلغاء منظومة التأمين (Granular Line-by-Line Request Lifecycle)

> **توثيق تعليمي وهندسي فائق الدقة (Line-by-Line / Function-by-Function)** تنفيذاً للمبدأ السادس الصارم من مبادئ المشروع، لشرح وتتبع دورة حياة طلب تسعير الروشتات الطبية، استعراض وبحث كتالوج الأدوية اللحظي، الإدراج المتعدد والإدخال اليدوي للأدوية، وإلغاء ظهور خدمات التأمين من كافة واجهات وتدفقات التطبيق.

---

## 1. واجهة الهاتف المحمول (Flutter Mobile UI Layer)

### أ. إلغاء ظهور منظومة وخدمات التأمين (Insurance Feature Elimination):
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart)
  - **الأسطر 150-185:** حذف بطاقة الإحصائيات "مطالبات التأمين المعلقة" والإبقاء الصارم على الإحصائيات التشغيلية الصافية (طلبات اليوم، الطلبات المكتملة، مبيعات اليوم).
  - **الأسطر 220-270:** حذف بطاقة خدمة "التأمين المعتمد" من شبكة خدمات الصيدلية `_buildServicesGrid`.
  - **الأسطر 330-380:** حذف دالة النافذة السفلية `_showInsuranceSheet()` ودالة بناء شركات التأمين `_buildInsuranceCompanyTile()`.
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/home/ui/customer_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/home/ui/customer_home_screen.dart)
  - **الأسطر 12 & 320-335:** حذف استيراد `customer_insurance_screen.dart` وإزالة بطاقة خدمة "بطاقة التأمين الطبي" من الشاشة الرئيسية للعميل.
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/profile/ui/customer_profile_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/profile/ui/customer_profile_screen.dart)
  - **الأسطر 14 & 180-195:** حذف خيار "بطاقتي التأمينية" من قائمة خيارات الملف الشخصي للعميل.
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/submit_quote_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/submit_quote_screen.dart)
  - **الأسطر 190-210:** حذف شريط تنبيه الروشتة التأمينية `widget.request.isInsurance`.

---

### ب. شاشة تسعير الروشتة وإدراج الأدوية (Prescription Pricing & Catalog Selection):
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/submit_quote_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/submit_quote_screen.dart)
  1. **الزر والحدث المنطلق (onTap / onPressed):**
     - في `_buildEmptyItemsPrescriptionGuidance` (السطر 518) وفي ترويسة قائمة الأدوية (السطر 261):
       - الزر: `OutlinedButton.icon` أو `ElevatedButton.icon` بعنوان `"فتح كتالوج الأدوية لاختيار الأصناف"`.
       - الحدث: استدعاء دالة `_showCatalogSearchBottomSheet()`.
  2. **بناء النافذة السفلية التفاعلية (`_CatalogMedicinePickerSheet`):**
     - السطر 533: استدعاء `showModalBottomSheet` مع `isScrollControlled: true` و `useSafeArea: true`.
     - السطر 931-1180: مكوّن `_CatalogMedicinePickerSheet`:
       - **الارتفاع الثابت والشكل:** `height: MediaQuery.of(context).size.height * 0.88` مع حواف علوية دائرية 20dp.
       - **الترويسة:** استبدال العنوان المقيد القديم `(113 دواء معتمد)` بالعنوان الشامل: `"كتالوج وبحث الأدوية الشامل"` مع زر إغلاق مباشر.
       - **حقل البحث الفوري:** `TextField` مع Debounce بمقدار 300 مللي ثانية وأيقونة بحث ومسح ومؤشر تحميل مصغر.
       - **زر الإدخال اليدوي للأدوية النادرة أو غير المدرجة:** السطر 1080: `InkWell` بعنوان `"+ لم تجد الدواء؟ أضف دواء يدوي غير مدرج بالكتالوج"`.
         - عند النقر: استدعاء `_showAddCustomMedicineDialog()` لفتح نافذة حوارية تتضمن حقول (اسم الدواء، التركيز والشكل، السعر المقترح، الكمية المطلوبة).
         - عند التأكيد: استدعاء `widget.onCustomMedicineAdded(customMed)` التي تُدرج الدواء فوراً ضمن قائمة التسعير عبر `_addSingleMedicineItem`.
       - **قائمة نتائج البحث والتصفح:** `ListView.separated` تعرض كافة الأصناف المحلية والمستوردة مع التركيز والسعر الاسترشادي والشكل الدوائي.
         - النقر على أي دواء يضيفه لمعجم المحددة `_selectedMedicines[medId] = med` أو يزيله، مع تظليل الصنف وتفعيل شارة التحديد الخضراء.
       - **شريط الإجراءات السفلي المثبت (Sticky Pinned Bottom Bar):**
         - السطر 1185: حاوية ثابتة خارج الـ ListView محاطة بـ `SafeArea(top: false)` وShadow أنيق.
         - يظهر فيه عداد الأصناف: `"المحدد: 3"`.
         - زر الإدراج الرئيسي: `ElevatedButton.icon` بنص `"إدراج الأدوية المحددة (3) ✓"`.
         - حل المشكلة الجذرية: لم يعد الزر مدفوناً أو مقطوعاً أسفل الشاشة أو خلف لوحة المفاتيح، بل هو مثبت دائماً في أسفل الشاشة.
         - عند الضغط: يتم إغلاق النافذة `Navigator.pop(context)` واستدعاء `widget.onMedicinesSelected(list)` لتقوم الدالة `_addMultipleMedicineItems(medicines)` بإدراج الأصناف دفعة واحدة في مصفوفة `_items` وتحديث الشاشة عبر `setState()`.

---

### ج. شاشة تصفح وبحث الأدوية للعميل (Customer Medicine Search & Badges):
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/medicines/ui/medicine_search_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/medicines/ui/medicine_search_screen.dart)
  - **الأسطر 370-380:** استدعاء الدالة المخصصة `_buildMedicineAvatar(medicine, 65)`.
  - **الأسطر 530-590:** دالة `_buildDosageFormGraphic`:
    - التخلص التام من الصور الثابتة والوهمية لروابط Unsplash المتكررة.
    - فحص الشكل الدوائي الفعلي للدواء وتوليد شارة بصرية سريرية فائقة الجمال:
      - **شراب / سوائل:** أيقونة `Icons.vaccines_rounded` بلون أزرق سماوي `0xFF0284C7` وخلفية `0xFFE0F2FE`.
      - **حقن / أمبولات:** أيقونة `Icons.healing_rounded` بلون قرمزي `0xFFDC2626` وخلفية `0xFFFEE2E2`.
      - **مراهم / كريمات:** أيقونة `Icons.clean_hands_rounded` بلون كهرماني `0xFFD97706` وخلفية `0xFFFEF3C7`.
      - **قطرات:** أيقونة `Icons.opacity_rounded` بلون نيلي `0xFF4F46E5` وخلفية `0xFFE0E7FF`.
      - **بخاخات / استنشاق:** أيقونة `Icons.air_rounded` بلون زمردي تيل `0xFF0D9488` وخلفية `0xFFCCFBF1`.
      - **أقراص وحبوب:** أيقونة كبسولة طبية رسمية بلون المنصة الأساسي `AppColors.primary`.
    - عرض اسم الشكل الصيدلاني بدقة أسفل الأيقونة، مع إتاحة عرض الصورة الأصلية الحقيقية فقط إذا كانت مرفوعة ومعتمدة للدواء.

---

## 2. طبقة مستودع البيانات واستدعاء الـ API في التطبيق (Data & Repository Layer)

- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/pharmacy/data/pharmacy_repository.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/data/pharmacy_repository.dart)
  - **الدالة:** `searchCatalogMedicines(String query)` (الأسطر 200-220):
    - الرابط المستهدف: `GET /api/v1/medicines/suggestions`
    - المعاملات المرسلة:
      - `query`: النص المكتوب (أو نص فارغ `""` عند فتح الكتالوج للتصفح التلقائي).
      - `limit`: `50` (تم رفع السقف من 15 إلى 50 لضمان استعراض أوسع لقائمة الأدوية).
      - `include_global`: `true` (لتمكين جلب الأدوية العالمية والمستوردة).
- **الملف:** [`c:/Users/lenovo/raf_mobile/lib/features/medicines/data/models/medicine_model.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/medicines/data/models/medicine_model.dart)
  - **الدالة:** `sanitizeImageUrl(dynamic rawUrl)`:
    - فحص أي رابط وارد؛ في حال احتوائه على `images.unsplash.com` يتم تفريغه وإرجاع `null` لحماية واجهات العميل والصيدلي من الصور المزيفة.

---

## 3. طبقة التوجيه والتحقق في السيرفر (Backend Routing, Middleware & Validation)

- **الملف:** [`routes/api.php`](file:///c:/Users/lenovo/raf_project/routes/api.php)
  - **السطر 185:** مسار الاقتراحات والبحث التلقائي:
    ```php
    Route::get('/medicines/suggestions', [MedicineController::class, 'suggestions']);
    ```
  - **الـ Middlewares المطبقة:**
    - `api`: تهيئة الاستجابة بصيغة JSON.
    - `auth:sanctum`: التحقق من هوية المستخدم المسجل.
    - `check.account.active`: التحقق الصارم من حالة الحساب؛ الحسابات المعطلة أو المجمدة من لوحة التحكم تُحظر بكود `403 Account Suspended`.

---

## 4. طبقة التحكم ومنطق الأعمال والخدمات (Controller & Domain Services Layer)

- **الملف:** [`app/Http/Controllers/Api/V1/MedicineController.php`](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/MedicineController.php)
  - **الدالة:** `suggestions(Request $request)` (الأسطر 130-155):
    - استخراج المعاملات: `query` (افتراضياً `""`), `limit` (افتراضياً `25` وبحد أقصى `100`), و `include_global` (افتراضياً `true`).
    - استدعاء خدمة البحث: `$this->medicineSearchService->getSuggestions($query, $limit, $includeGlobal)`.
    - إرجاع استجابة JSON موحدة بكود `200 OK`.

- **الملف:** [`app/Services/MedicineSearchService.php`](file:///c:/Users/lenovo/raf_project/app/Services/MedicineSearchService.php)
  - **الدالة:** `getSuggestions(string $query, int $limit = 25, bool $includeGlobal = true): Collection` (الأسطر 100-195):
    - **حل مشكلة البحث الفارغ (Empty Query Catalog Browsing):**
      - سابقاً: كان الكود يتحقق `if (empty($cleanQuery)) return collect();` مما كان يجعل الصيدلي يرى قائمة فارغة عند فتح النافذة حتى يقوم بالكتابة.
      - حالياً: إذا كان `$cleanQuery` فارغاً، يقوم السيرفر مباشرة باستعلام قاعدة البيانات:
        ```php
        Medicine::query()->where('is_active', true)->orderBy('name', 'asc')->limit($limit)->get()
        ```
        مما يتيح للصيدلي تصفح كافة الأدوية المعتمدة فور فتح النافذة.
    - **توسيع نطاق البحث ليشمل 4 أبعاد:**
      - البحث بالاسم التجاري `name`
      - البحث بالمادة الفعالة `active_ingredient`
      - البحث بدواعي الاستعمال والوصف `description`
      - البحث بالشركة المصنعة `manufacturer`
    - **الإثراء العالمي التلقائي (OpenFDA & RxNorm):**
      - عند نقص النتائج المحلية عن الحد المطلوب، يتم استعلام الكتالوج العالمي لجلب الأدوية العالمية وإدراجها مع شارة `global_catalog`.

- **الملف:** [`app/Models/Medicine.php`](file:///c:/Users/lenovo/raf_project/app/Models/Medicine.php)
  - **الدالة:** `getImageUrlAttribute($value)` (الأسطر 90-105):
    - فلترة وإلغاء أي رابط قادم من Unsplash، وإرجاع `null` للأدوية التي لا تمتلك صوراً حقيقية مرفوعة على السيرفر، لمنع أي بيانات أو صور وهمية.

---

## 5. هيكل استجابة الـ API وتحديث حالة الواجهة (API Response & UI Round-Trip)

### هيكل استجابة JSON للأدوية المقترحة (`GET /api/v1/medicines/suggestions`):
```json
{
  "success": true,
  "message": "Medicine suggestions retrieved successfully",
  "data": [
    {
      "id": 142,
      "name": "Panadol Extra",
      "active_ingredient": "Paracetamol, Caffeine",
      "concentration": "500mg / 65mg",
      "dosage_form": "tablet",
      "dosage_form_label": "أقراص / حبوب",
      "manufacturer": "GlaxoSmithKline",
      "requires_prescription": false,
      "max_price": 1500.00,
      "image_url": null,
      "origin": "yemeni_catalog",
      "display": "Panadol Extra (500mg / 65mg) - أقراص / حبوب"
    }
  ]
}
```

### دورة التحديث في الواجهة (Round-Trip Flow):
1. الصيدلي يفتح نافذة الكتالوج -> يُرسل طلب `GET /api/v1/medicines/suggestions` بقيمة فارغة -> يعود أول 50 دواء معتمد في اليمن.
2. الصيدلي يكتب `panadol` -> بعد 300ms يُرسل الطلب -> تعود كافة أصناف البنادول المحلية والعالمية بتركيزاتها وأشكالها.
3. الصيدلي يحدد الأصناف (مثلاً 3 أصناف) -> يظهر في الشريط السفلي المثبت `المحدد: 3` وزر `إدراج الأدوية المحددة (3) ✓`.
4. الصيدلي يضغط على زر الإدراج -> يتم تحويل الأدوية إلى `IncomingOrderItemModel` وتضاف إلى قائمة `_items` في `submit_quote_screen.dart`.
5. تتحدث شاشة التسعير فوراً، وتظهر حقول السعر والتوافر والبدائل لكل صنف، ويتم حساب إجمالي عرض السعر بدقة فائقة.

---

## 6. التحقق والاختبارات الصارمة (Strict Verification)

| نطاق الفحص | الأداة | النتيجة |
|---|---|---|
| فحص كود تطبيق الفلاتر بالكامل | `flutter analyze` | **0 errors, 0 warnings (No issues found!)** |
| اختبارات البحث والاقتراحات العالمية | `php artisan test --filter=MedicineSearchAndSuggestionsTest` | **4 passed (15 assertions)** |
| اختبارات حظر الحسابات المجمدة وإعتماد الصيدليات | `php artisan test --filter=AccountActivationAndVerificationTest` | **5 passed (49 assertions)** |
| إجمالي اختبارات الباك إند | `php artisan test` | **9 passed, 64 assertions (100% نجاح)** |

---

## 7. جدول التعديلات الجراحية المنفذة (Surgical Changes Summary)

| الملف | الوظيفة / السطر | نوع التعديل الجراحي والهدف منه |
|---|---|---|
| `submit_quote_screen.dart` | `_CatalogMedicinePickerSheet` (سطر 931-1250) | إصلاح عطل اختفاء زر الإدراج، تثبيت الشريط السفلي (Sticky Bar)، دعم الإدخال اليدوي للأدوية النادرة، وإزالة التقييد بـ 113 دواء. |
| `submit_quote_screen.dart` | `_showCatalogSearchBottomSheet` (سطر 533) | تمرير دالة `onCustomMedicineAdded` لإدراج الأدوية المضافة يدوياً إلى قائمة التسعير. |
| `pharmacy_home_screen.dart` | أسطر 150-380 | حذف مطالبات التأمين، بطاقة خدمة التأمين المعتمد، ونافذة شركات التأمين كلياً. |
| `customer_home_screen.dart` | أسطر 12، 320-335 | حذف استيراد وشاشة وبطاقة خدمة التأمين الطبي من واجهة العميل. |
| `customer_profile_screen.dart` | أسطر 14، 180-195 | حذف خيار بطاقة التأمين من حساب العميل. |
| `medicine_search_screen.dart` | أسطر 370، 530-590 | استبدال الصور الثابتة والوهمية بشارات دوائية سريرية متخصصة للأشكال الدوائية. |
| `medicine_details_screen.dart` | أسطر 35، 310-370 | ترقية عرض الدواء واستخدام الشارات الدوائية الرسمية عند عدم وجود صور مرفوعة. |
| `MedicineController.php` | دالة `suggestions` (سطر 130) | رفع الحد الأقصى للاقتراحات لدعم استعراض الكتالوج الواسع. |
| `MedicineSearchService.php` | دالة `getSuggestions` (سطر 100) | دعم التصفح المباشر عند البحث الفارغ، وتوسيع نطاق البحث لـ 4 أبعاد. |
| `Medicine.php` | دالة `getImageUrlAttribute` (سطر 90) | منع روابط Unsplash المزيفة وإرجاع null لضمان الدقة والشفافية. |
| `DrugCatalogEnrichmentService.php` | دالة `getDosageFormImageUrl` | إلغاء حقن روابط الصور المزيفة. |
