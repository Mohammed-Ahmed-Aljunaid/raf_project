# الدليل التعليمي والهندسي الشامل: دورة حياة طلب إدارة بيانات Cubit
## (Flutter Clean Architecture: Screen ⟷ Cubit ⟷ State ⟷ Repository ⟷ Model)

> **الهدف من هذا الدليل:** شرح هندسي تفصيلي مبسط وعميق يوضح ماهية كل مكون من مكونات إدارة الحالة (State Management) في تطبيق الموبايل، والوظيفة الدقيقة لكل ملف، وكيف تتدفق البيانات كالسلسلة المترابطة بين الشاشة، الـ Cubit، الـ State، الـ Repository، والـ Model وصولاً إلى خادم الـ API والعودة مجدداً.

---

## 1. ما هو الـ `Model` بالضبط؟ وما هو عمله وسره البرمجي؟

الـ **Model** (النموذج البرمجي - مثل [`pharmacy_order_model.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/data/models/pharmacy_order_model.dart)):
هو **"وعاء البيانات المحمي وبطاقة الهوية الصارمة"** لأي كائن داخل المنظومة (طلب، صيدلية، دواء، فاتورة).

### أ) لماذا لا نستخدم البيانات القادمة من السيرفر كـ JSON مباشرة؟
السيرفر (الباك إند) يُرجع البيانات عبر الإنترنت كنصوص أو خريطة نصوص عشوائية (`Map<String, dynamic>`) مثل:
```json
{
  "id": 105,
  "status": "under_review",
  "total_price": "14000.00",
  "medicines_count": 3
}
```
- **لو لم يكن لدينا Model:** ستضطر الشاشة لقراءة البيانات هكذا:
  ```dart
  Text(data['total_price']);
  ```
  - إذا أخطأ المبرمج بحرف واحد وكتب `data['totla_price']`، الكود سيعمل أثناء البرمجة ولن يعترض المترجم (Compiler)، ولكن بمجرد فتح الشاشة في هاتف العميل سينهار التطبيق فوراً بشاشة حمراء قبيحة (`Null check operator used on a null value`).
  - إذا كان السعر قادماً كنص `"14000.00"` وأردت جمعه مع قيمة التوصيل، سينهار التطبيق بخطأ تحويل نوع (`type 'String' is not a subtype of type 'num'`).

### ب) ما هي المهام الأربعة للـ Model داخل ملفه؟

#### 1. تعريف الحقول الصارمة والآمنة (Type Safety):
يحدد أنواع المتغيرات بدقة غير قابلة للخطأ:
```dart
class PharmacyOrderModel {
  final int id;
  final String status;
  final double totalPrice;
  final int medicinesCount;
  
  const PharmacyOrderModel({
    required this.id,
    required this.status,
    required this.totalPrice,
    required this.medicinesCount,
  });
}
```

#### 2. مصنع الاستقبال والتحويل الآمن من السيرفر (`factory fromJson`):
يقوم بتفكيك خريطة الـ JSON القادمة من السيرفر وتحويلها لكائن Model آمن، مع معالجة الأخطاء وحالات الـ `null` وتحويل الأرقام:
```dart
factory PharmacyOrderModel.fromJson(Map<String, dynamic> json) {
  return PharmacyOrderModel(
    id: json['id'] is int ? json['id'] : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
    status: json['status']?.toString() ?? 'pending',
    totalPrice: json['total_price'] != null 
        ? (double.tryParse(json['total_price'].toString()) ?? 0.0) 
        : 0.0,
    medicinesCount: json['medicines_count'] as int? ?? 0,
  );
}
```

#### 3. مصنع التجهيز للإرسال إلى السيرفر (`toJson`):
عندما يريد تطبيق الهاتف إرسال بيانات إلى السيرفر (مثل إنشاء طلب أو تقديم عرض سعر)، يقوم الـ Model بتجهيزها بالشكل الذي يتوقعه الـ Backend بالضبط:
```dart
Map<String, dynamic> toJson() {
  return {
    'id': id,
    'status': status,
    'total_price': totalPrice,
    'medicines_count': medicinesCount,
  };
}
```

#### 4. الخصائص الذكية المساعدة للواجهة (Domain Getters & Helpers):
بدلاً من كتابة كود ترجمة النصوص أو اختيار الألوان داخل كل شاشة، يتولى الـ Model ذلك بنفسه لضمان قاعدة (DRY - لا تكرر نفسك):
```dart
// ترجمة الحالة للعربية تلقائياً
String get statusArabic {
  switch (status) {
    case 'under_review': return 'قيد التدقيق الإداري';
    case 'approved': return 'معتمدة ومفعلة';
    case 'suspended': return 'موقوفة مؤقتاً';
    default: return status;
  }
}

// اختيار اللون المناسب للحالة
Color get statusColor {
  switch (status) {
    case 'approved': return AppColors.success;
    case 'under_review': return AppColors.warning;
    case 'suspended': return AppColors.danger;
    default: return Colors.grey;
  }
}

// فحص سريع للحالة
bool get isUnderReview => status == 'under_review';
bool get isApproved => status == 'approved';
```

---

## 2. المنظومة الخماسية لإدارة الحالة (The 5 Core Pillars)

لتوضيح كيف تعمل هذه العناصر معاً، إليك هذا التشبيه البسيط والواقعي:
> **تشبيه المطعم الراقي:**
> 1. **🖥️ الشاشة (`Screen`):** هي **الزبون الجالس على الطاولة**. ينظر في القائمة ويضغط على زر الطلب. لا يدخل المطبخ ولا يطبخ بنفسه.
> 2. **🧠 الـ `Cubit`:** هو **النادل الذكي (Waiter)**. يأخذ طلب الزبون ويديره بذكاء. يخبر الزبون "طلبك قيد التحضير"، ويذهب للمطبخ لجلب الطعام.
> 3. **📸 الـ `State`:** هي **فاتورة وحالة الطاولة في اللحظة الزمنية**. هل الطاولة تنتظر الطعام (`Loading`)؟ هل الأكل وصل على الطاولة (`Loaded`)؟ هل قال المطبخ أن الطبق غير متوفر (`Error`)؟
> 4. **📦 المستودع (`Repository`):** هو **مدير المطبخ والمخزن (Kitchen Manager)**. يتواصل مع الموردين الخارجيين لجلب المكونات ويفرزها وينسقها.
> 5. **🏷️ النموذج (`Model`):** هو **طبق الطعام الجاهز والمُنسق**. لا يحتوي على شوائب، منظم وجاهز للأكل مباشرة بواسطة الزبون.
> 6. **☁️ خادم الـ API (الباك إند):** هو **سوق الجملة والمورد الخارجي** الذي يحتوي على البيانات الأصلية وقاعدة البيانات.

---

## 3. مخطط تدفق البيانات والعمليات التفاعلية (Architecture Flowchart)

```mermaid
sequenceDiagram
    autonumber
    actor User as المستخدم (الصيدلي / العميل)
    participant Screen as 🖥️ الشاشة (Screen.dart)
    participant Cubit as 🧠 المنسق (Cubit.dart)
    participant State as 📸 الحالة (State.dart)
    participant Repo as 📦 المستودع (Repository.dart)
    participant Model as 🏷️ النموذج (Model.dart)
    participant API as ☁️ خادم الـ API (Laravel Backend)

    User->>Screen: 1. النقر على زر (مثلاً: إرسال عرض السعر)
    Screen->>Cubit: 2. استدعاء الدالة: cubit.submitPriceOffer(...)
    Cubit->>State: 3. إطلاق حالة قيد المعالجة: emit(ActionInProgress)
    State-->>Screen: 4. الشاشة تعيد بناء نفسها وتعرض مؤشر انتظار (Spinner)
    
    Cubit->>Repo: 5. طلب إرسال البيانات: repo.submitPriceOffer(...)
    Repo->>Model: 6. تجهيز البيانات كـ JSON عبر model.toJson()
    Repo->>API: 7. إرسال طلب HTTP POST عبر عميل الشبكة ApiClient
    
    API-->>Repo: 8. عودة الرد (HTTP 200 OK + JSON Payload)
    Repo->>Model: 9. تفكيك وتحويل الرد عبر Model.fromJson(rawJson)
    Repo-->>Cubit: 10. إرجاع النتيجة مؤكدة النوع ApiResponse<Model>
    
    alt العملية نجحت بنجاح
        Cubit->>State: 11. إطلاق حالة النجاح: emit(ActionSuccess)
        State-->>Screen: 12. الشاشة تغلق النافذة وتظهر إشعاراً أخضر (تم بنجاح)
    else حدث خطأ أو رفض من السيرفر
        Cubit->>State: 11. إطلاق حالة الخطأ: emit(ActionFailure)
        State-->>Screen: 12. الشاشة تعرض رسالة الخطأ للمستخدم باللون الأحمر
    end
```

---

## 4. مثال عملي متكامل خطوة بخطوة بالأسطر والدوال (Real-World Code Walkthrough)

سنأخذ مثالاً حقيقياً من تطبيق **رَف** لصيدلية تقوم بفتح لوحة التحكم وجلب استعلامات الروشتات وتقديم عرض سعر للعميل:

### الخطوة 1: انطلاق الحدث من الشاشة (`Screen`)
- **الملف:** [`lib/features/pharmacy/ui/submit_quote_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/submit_quote_screen.dart)
- الصيدلي يدخل سعر الدواء `14,000` ر.ي ثم يضغط زر **"إرسال عرض السعر"**.
- كود الشاشة في حدث `onPressed`:
  ```dart
  onPressed: () {
    // الشاشة لا تتصل بالإنترنت ولا تحسب الأسعار، هي فقط تخطر الـ Cubit
    context.read<PharmacyCubit>().submitPriceOffer(
      orderId: widget.orderId,
      items: _preparedItems,
      prepMinutes: _selectedMinutes,
      notes: _notesController.text,
    );
  }
  ```

---

### الخطوة 2: المعالجة وإطلاق الحالات في الـ `Cubit`
- **الملف:** [`lib/features/pharmacy/logic/pharmacy_cubit.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/logic/pharmacy_cubit.dart)
- الدالة المستدعاة: `submitPriceOffer(...)`:
  ```dart
  Future<bool> submitPriceOffer({
    required int orderId,
    required List<IncomingOrderItemModel> items,
    required int prepMinutes,
    String? notes,
  }) async {
    // 1. إشعار الواجهة ببدء العملية لعرض نافذة تحميل
    emit(const PharmacyActionInProgress('جارِ إرسال عرض الأسعار التنافسي للعميل...'));

    // 2. طلب التنفيذ من المستودع المسؤول عن الشبكة
    final response = await _repository.submitPriceOffer(
      orderId: orderId,
      items: items,
      prepMinutes: prepMinutes,
      notes: notes,
    );

    // 3. اتخاذ القرار بناءً على رد المستودع
    if (response.isSuccess) {
      await loadDashboardData(); // تحديث إحصائيات الصيدلية تلقائياً
      emit(PharmacyActionSuccess(response.message));
      return true;
    } else {
      emit(PharmacyActionFailure(response.firstErrorMessage));
      return false;
    }
  }
  ```

---

### الخطوة 3: التجهيز والتخاطب مع الشبكة في الـ `Repository`
- **الملف:** [`lib/features/pharmacy/data/repositories/pharmacy_repository.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/data/repositories/pharmacy_repository.dart)
- الدالة: `submitPriceOffer(...)`:
  ```dart
  Future<ApiResponse<bool>> submitPriceOffer({
    required int orderId,
    required List<IncomingOrderItemModel> items,
    required int prepMinutes,
    String? notes,
  }) async {
    try {
      // 1. تحويل نماذج الـ Model إلى مصفوفة JSON صالحة للإرسال
      final payload = {
        'order_id': orderId,
        'prep_minutes': prepMinutes,
        'notes': notes,
        'items': items.map((i) => i.toJson()).toList(), // استخدام Model.toJson()
      };

      // 2. إرسال الطلب عبر عميل الشبكة المركزي
      final response = await _apiClient.post(
        '/pharmacy/orders/$orderId/submit-offer',
        payload,
      );

      // 3. التحقق من كود الاستجابة
      if (response.isSuccess) {
        return ApiResponse.success(true, response.message);
      }
      return ApiResponse.error(message: response.firstErrorMessage);
    } catch (e) {
      return ApiResponse.error(message: 'تعذر إرسال العرض: ${e.toString()}');
    }
  }
  ```

---

### الخطوة 4: التفاعل مع الـ `State` في الشاشة وإعادة بناء الواجهة
- **الملف:** [`lib/features/pharmacy/ui/pharmacy_home_screen.dart`](file:///c:/Users/lenovo/raf_mobile/lib/features/pharmacy/ui/pharmacy_home_screen.dart)
- الشاشة تراقب التغيرات عبر `BlocConsumer`:
  ```dart
  BlocConsumer<PharmacyCubit, PharmacyState>(
    listener: (context, state) {
      // الاستماع للأحداث السريعة (رسائل وتنبيهات)
      if (state is PharmacyActionSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(state.message), backgroundColor: Colors.green),
        );
      } else if (state is PharmacyActionFailure) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(state.message), backgroundColor: Colors.red),
        );
      }
    },
    builder: (context, state) {
      // إعادة بناء عناصر الشاشة المرئية بناءً على الحالة الحالية
      if (state is PharmacyLoading) {
        return const Center(child: CircularProgressIndicator());
      }
      if (state is PharmacyDataLoaded) {
        return _buildMainDashboard(state);
      }
      return const SizedBox.shrink();
    },
  )
  ```

---

## 5. دليل التشخيص السريع للأخطاء (Troubleshooting & Debugging Matrix)

عند حدوث أي خلل في أي شاشة، يمكنك معرفة الملف المسبب للمشكلة فوراً عبر هذا الجدول:

| مظهر المشكلة في الهاتف | السبب البرمجي الدقيق | الملف والطبقة المسؤولة عن الإصلاح |
| :--- | :--- | :--- |
| الشاشة حمراء بخطأ `type 'String' is not a subtype of type 'num'` | السيرفر أرجع حقلاً كرقم أو كنص ولم يقم الـ Model بتحويله بأمان. | ملف الـ **`Model.dart`** (دالة `fromJson`). |
| الضغط على الزر لا يقوم بأي ردة فعل | لم يتم ربط الزر باستدعاء دالة الـ Cubit في حدث `onPressed`. | ملف الـ **`Screen.dart`** (زر الواجهة). |
| الشاشة تظل تدور في مؤشر التحميل (Infinite Loading) ولا تفتح | الـ Cubit استدعى الـ Repository لكنه نسي إطلاق حالة الخطأ أو حالة النجاح عبر `emit()`. | ملف الـ **`Cubit.dart`** (دالة `emit`). |
| ظهور خطأ `404 Not Found` أو `405 Method Not Allowed` | تم كتابة مسار الـ API بشكل خاطئ في المستودع أو تم استخدام `GET` بدلاً من `POST`. | ملف الـ **`Repository.dart`** أو مسارات الباك إند `routes/api.php`. |
| ظهور خطأ `403 Forbidden` (حساب الصيدلية غير معتمد أو الحساب موقوف) | السيرفر منع العملية عبر الميدلوير لأن حالة الحساب `under_review` أو `suspended`. | ملف الـ **`Middleware`** في السيرفر أو لوحة التحكم لتنشيط الحساب. |
| البيانات لا تظهر في البطاقات رغم وصولها من السيرفر بنجاح | الشاشة لم تستخدم الخصائص الموجودة في الـ Model أو لم يتم ربط الـ `BlocBuilder` بالحالة الصحيحة. | ملف الـ **`Screen.dart`** و ملف الـ **`State.dart`**. |

