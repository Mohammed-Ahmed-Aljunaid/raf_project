# المرحلة 10: فحص دورة حياة الطلب وإجراءات الاستلام والمصافحة الإلكترونية بين الصيدلية والسائق
# (Stage 10: Order Lifecycle, Driver Inspection Wizard & Pickup Handshake Audit)

---

## 1. نظرة عامة ومطابقة المرجعيات (Executive Architectural Overview)

تُشكّل مرحلة استلام الأدوية ونقلها وتسليمها النقطة الحرجة الأكثر حساسية في منصة **"راف" (RAF)**، حيث تنتقل المسؤولية القانونية والصيدلانية والمالية للأدوية بين ثلاثة أطراف:
1. **الصيدلية المعتمدة (Dispensing Pharmacy)**: المسؤولة عن تحضير الدواء وتغليفه ومطابقة الوصفة.
2. **سائق التوصيل المعتمد (Delivery Captain)**: المسؤول عن المعاينة الظاهرية، سلامة النقل، الحفاظ على سلسلة التبريد، وسرعة التوصيل.
3. **العميل / المريض (Customer / Patient)**: المستلم النهائي الذي يتحقق من تطابق طلبه ويدفع المقابل أو يوثق التغطية التأمينية.

تحكم هذه المرحلة حزمة صارمة من قواعد الأعمال والمتطلبات الوظيفية في وثيقة **SRA**:
- **المصافحة الإلكترونية التبادلية (Mutual Electronic Handshake - FR-050 & Point 55)**: إلزامية إتمام الاستلام عند كاونتر الصيدلية عبر رمز سري PIN أو مسح QR Code مشفر بين هاتف الصيدلي وتطبيق السائق لتوثيق الحضور الفعلي ومنع التواطؤ.
- **معالج فحص الأدوية المتسلسل (Driver Inspection Wizard - FR-051 & Points 50-54)**: فحص السائق لكل صنف دواء على حدة (الاسم، التركيز، الشكل الدوائي، الكمية، تاريخ الصلاحية، ورقم التشغيلة Batch).
- **قاعدة رفض الأدوية المتقاربة الصلاحية (Near-Expiry Rejection - BR-013)**: رفض استلام أي دواء تقل صلاحيته المتبقية عن 6 أشهر (180 يوماً) إلا بموافقة صريحة وموثقة مسبقاً من العميل.
- **سلسلة التبريد وحفظ درجات الحرارة (Cold Chain Preservation - BR-014)**: نقل الأدوية الحساسة للحرارة (كاللقاحات والأنسولين) في حقيبة معزولة حرارياً مزودة بمقياس درجة حرارة (2°C إلى 8°C).
- **رمز التحقق النهائي للتسليم (Delivery OTP Handshake - BR-015 & Point 57)**: عدم انتقال الطلب إلى حالة "تم التسليم" إلا بعد إدخال السائق لرمز OTP المكون من 6 أرقام والموجود حصرياً في هاتف العميل.
- **سياسة الإلغاء وحساب الرسوم التشغيلية (Order Cancellation & Driver Release - BR-016 & Section 14)**: حظر الإلغاء التلقائي بمجرد استلام الأدوية وخروج السائق، وتحرير السائق فور إلغاء أي مهمة استلام مسبقة.

---

## 1.1 فحص مدى الالتزام بالمعايير الهندسية والطبية الصارمة (Strict Engineering & Medical Principles Evaluation)

لضمان سلامة الدواء ووثوقية التسليم، تم فحص الجزئية 10 بموجب المعايير الهندسية والطبية الخمسة:

1. **العمارة النظيفة وفصل المسؤوليات (Clean Architecture & Action-Driven Design)**:
   - تقسيم دورة حياة التسليم إلى أكشنات معزولة ومركزة: [VerifyPickupMedicineAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/VerifyPickupMedicineAction.php) لمعاينة الأدوية، [CompletePharmacyPickupAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/CompletePharmacyPickupAction.php) للمصافحة مع الصيدلي، [ConfirmDeliveryToCustomerAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/ConfirmDeliveryToCustomerAction.php) لتسليم العميل، و [ReportPickupIssueAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/ReportPickupIssueAction.php) لمعالجة الاستثناءات الميدانية.

2. **منع الهلوسة والتحقق الميداني الصارم (Zero Hallucination Physical Grounding)**:
   - نقل مفهوم "منع الهلوسة" من العالم الرقمي إلى الواقع الصيدلاني الميداني عبر **معالج الفحص الحقلي الصارم (Field-by-Field Physical Grounding)**؛ حيث يُلزم السائق بمطابقة الدواء الفيزيائي المستلم من كاونتر الصيدلية حرفياً مع سجل الكتالوج المعتمد (الاسم العلمي والتجاري، التركيز بالمليجرام، الشكل الدوائي، والكمية)، مع حظر قبول أي دواء بديل أو مغاير بدون موافقة مسبقة موثقة في النظام.

3. **الفحص الحقلي المستقل لبيانات الدواء (Confidence Scoring per Field & Expiry Policy)**:
   - تقييم دقيق لكل حقل رقابي على حدة: فحص الصلاحية وحساب فارق الأيام بتوقيت اليمن بدقة (`$diffDays < 180` يضعه تحت المراجعة، و `< 0` يرفضه فوراً وفق `BR-013`)، فحص تطابق الكمية المتوقعة مع الفعلية، فحص مطابقة الباركود، ورصد توثيق سلسلة التبريد (`BR-014`).

4. **المعالجة غير الإتلافية لصور الأدلة الميدانية (Non-Destructive Image Processing & Evidence Preservation)**:
   - عند رصد تلف أو كسر في العبوة الدوائية أو اشتباه في تزييفها، يتيح النظام للسائق رفع صور الأدلة الميدانية بدقتها الكاملة (حتى 10MB) وتخزينها كأدلة صيدلانية وقانونية موثقة للعمليات وإدارة النزاعات دون أي ضغط يشوه قراءة تاريخ الصلاحية أو رقم التشغيلة على شريط الدواء.

5. **الذرية الصارمة في دورة حياة التسليم والمصافحة (Atomic Multi-Stop Delivery & OTP Handshake)**:
   - إدارة كافة مراحل انتقال العهدة (من الصيدلية للسائق، ومن السائق للمريض) عبر معاملات ذرية `DB::transaction`، تضمن أن تحديث حالة بنود الطلب، واكتمال محطات الاستلام، والانطلاق للتسليم، وتأكيد كود الـ OTP، وتحرير جاهزية السائق (`is_available = true`) تتم كعملية ذرية واحدة غير قابلة للتناقض.

---

## 2. مصفوفة الملفات المفحوصة في هذه المرحلة (Inspected Files Matrix)

| الرقم | الملف | المسار | الدور والوظيفة |
| :--- | :--- | :--- | :--- |
| 1 | [DeliveryTaskController.php](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/DeliveryTaskController.php) | `app/Http/Controllers/Api/V1/` | وحدة التحكم المركزية لمهام السائق، محطات الاستلام، فحص الأدوية، والتسليم بالـ OTP |
| 2 | [VerifyPickupMedicineAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/VerifyPickupMedicineAction.php) | `app/Actions/Driver/` | تنفيذ معالج الفحص المتسلسل، فحص الصلاحية، وتقييم الأدوية متقاربة الصلاحية (`BR-013`) |
| 3 | [CompletePharmacyPickupAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/CompletePharmacyPickupAction.php) | `app/Actions/Driver/` | إتمام استلام محطة الصيدلية، مطابقة رمز الاستلام، ونقل عهدة الأدوية للسائق |
| 4 | [ConfirmDeliveryToCustomerAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/ConfirmDeliveryToCustomerAction.php) | `app/Actions/Driver/` | التحقق من رمز التسليم السري (OTP) وتسليم الطلب للعميل وتحرير السائق |
| 5 | [ReportPickupIssueAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/ReportPickupIssueAction.php) | `app/Actions/Driver/` | تسجيل استثناءات الاستلام وتوثيق الأدلة المصورة وإخطار العمليات (`FR-053`) |
| 6 | [CancelOrderAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Customer/CancelOrderAction.php) | `app/Actions/Customer/` | حوكمة إلغاء الطلبات والرسوم التشغيلية وحظر الإلغاء أثناء التوصيل (`BR-016`) |
| 7 | [TaskExecutionService.php](file:///c:/Users/lenovo/raf_project/app/Services/TaskExecutionService.php) | `app/Services/` | خدمة إسناد المهام، تهيئة المحطات وبنود الأدوية، والتحكم بدورة حياة المهمة |
| 8 | [DeliveryTask.php](file:///c:/Users/lenovo/raf_project/app/Models/DeliveryTask.php) | `app/Models/` | نموذج مهمة التوصيل، الحالات، ومحطات الاستلام والتسليم |
| 9 | [DeliveryTaskPickup.php](file:///c:/Users/lenovo/raf_project/app/Models/DeliveryTaskPickup.php) | `app/Models/` | نموذج محطة استلام الصيدلية الفردية ورمز المصافحة `handover_verification_code` |
| 10 | [DeliveryTaskMedicine.php](file:///c:/Users/lenovo/raf_project/app/Models/DeliveryTaskMedicine.php) | `app/Models/` | نموذج فحص بند الدواء وتاريخ الصلاحية وحالة التحقق والباركود |
| 11 | [VerifyPickupMedicineRequest.php](file:///c:/Users/lenovo/raf_project/app/Http/Requests/Driver/VerifyPickupMedicineRequest.php) | `app/Http/Requests/Driver/` | التحقق من مدخلات الفحص، الصلاحية، وصور الأدلة |
| 12 | [CompletePickupRequest.php](file:///c:/Users/lenovo/raf_project/app/Http/Requests/Driver/CompletePickupRequest.php) | `app/Http/Requests/Driver/` | التحقق من رمز المصافحة المشترك بين السائق والصيدلية |
| 13 | [ConfirmDeliveryRequest.php](file:///c:/Users/lenovo/raf_project/app/Http/Requests/Driver/ConfirmDeliveryRequest.php) | `app/Http/Requests/Driver/` | التحقق من إدخال 6 أرقام لرمز تسليم العميل (OTP) |
| 14 | [ReportPickupIssueRequest.php](file:///c:/Users/lenovo/raf_project/app/Http/Requests/Driver/ReportPickupIssueRequest.php) | `app/Http/Requests/Driver/` | التحقق من أسباب الإخفاق، الملاحظات، والصور المرفقة |
| 15 | [DeliveryTaskResource.php](file:///c:/Users/lenovo/raf_project/app/Http/Resources/DeliveryTaskResource.php) | `app/Http/Resources/` | تمثيل بيانات المهمة المرسلة لتطبيق السائق |
| 16 | [OrderDetailResource.php](file:///c:/Users/lenovo/raf_project/app/Http/Resources/Customer/OrderDetailResource.php) | `app/Http/Resources/Customer/` | تمثيل بيانات الطلب المعروضة لشاشة العميل |
| 17 | [DeliveryTaskAndDriverWorkflowTest.php](file:///c:/Users/lenovo/raf_project/tests/Feature/Api/DeliveryTaskAndDriverWorkflowTest.php) | `tests/Feature/Api/` | اختبارات التحقق من دورة حياة المهمة والمصافحة ومعالج الفحص والتسليم |

---

## 3. الفحص السطري التفصيلي للملفات (Line-by-Line Inspection)

### 3.1 فحص [DeliveryTaskController.php](file:///c:/Users/lenovo/raf_project/app/Http/Controllers/Api/V1/DeliveryTaskController.php)

- **الأسطر 44-62 (`assigned`)**:
  ```php
  $employee = DeliveryEmployee::where('user_id', $user->id)->first();
  if (! $employee) {
      return ApiResponse::error('حساب الموظف غير مسجل كسائق توصيل.', null, 403);
  }
  $tasks = DeliveryTask::with(['order.customer', 'pickups.pharmacy', 'taskMedicines.orderItem'])
      ->where('delivery_employee_id', $employee->id)
      ->latest()
      ->paginate((int) $request->input('per_page', 15));
  ```
  - **ما يفعله هذا الكود**: استرجاع المهام المسندة للسائق المصادق عليه مع التحميل الحثيث للعميل، محطات الاستلام، وبنود الأدوية.
  - **التقييم**: ممتاز ومحكم العزل الأمني.

- **الأسطر 121-142 (`verifyMedicineItem`)**:
  - تفويض معالج الفحص السطري للدواء لـ `VerifyPickupMedicineAction` مع التحقق من أن السائق الحالي هو المسند إليه المهمة.

- **الأسطر 149-170 (`completePickupStop`)**:
  - استقبال رمز المصافحة `handover_code` وتفويض إتمام المحطة لـ `CompletePharmacyPickupAction`.

- **الأسطر 178-198 (`confirmDelivery`)**:
  - استقبال رمز تسليم العميل `otp` وتفويض التسليم النهائي لـ `ConfirmDeliveryToCustomerAction`.

- **الأسطر 205-226 (`reportPickupIssue`)**:
  - استقبال بلاغ المشكلة واستدعاء `ReportPickupIssueAction`.

---

### 3.2 فحص [VerifyPickupMedicineAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/VerifyPickupMedicineAction.php)

- **الأسطر 27**:
  ```php
  public const NEAR_EXPIRY_THRESHOLD_MONTHS = 6;
  ```
  - يحدد مهلة الـ 6 أشهر للأدوية متقاربة الصلاحية التزاماً بقاعدة الأعمال **BR-013**.

- **الأسطر 44-56 (فحص الصلاحية)**:
  ```php
  $expiryDate = Carbon::parse($data['expiration_date']);
  $today = Carbon::today('Asia/Aden');
  $thresholdDays = (int) \App\Models\SystemSetting::get('near_expiry_threshold_days', 180);
  $diffDays = (int) $today->diffInDays($expiryDate, false);

  $expiryStatus = 'valid';
  if ($diffDays < 0 || $expiryDate->isPast()) {
      $expiryStatus = 'expired_rejected';
  } elseif ($diffDays < $thresholdDays) {
      $expiryStatus = 'near_expiry_review';
  }
  ```
  - **ما يفعله هذا الكود**: يقارن تاريخ الصلاحية المدخل أو الممسوح ضوئياً باليوم بتوقيت اليمن (`Asia/Aden`)، ويصنف الدواء:
    1. منتهي الصلاحية مرفوض فوراً (`expired_rejected`).
    2. متقارب الصلاحية يقل عن 180 يوماً ويحتاج مراجعة وموافقة العميل (`near_expiry_review`).
    3. صالح وسليم (`valid`).
  - **التقييم**: دقيق جداً ومتوافق مع المعايير الصحية.

- **الأسطر 73-85 (تحديث حالة التحقق)**:
  ```php
  $isVerified = ($expiryStatus === 'valid' && empty($problemReason) && (int) $data['quantity_actual'] >= (int) $taskMedicine->quantity_expected);
  $taskMedicine->update([
      'quantity_actual' => (int) $data['quantity_actual'],
      'expiration_date' => $expiryDate->toDateString(),
      'expiry_status' => $expiryStatus,
      'barcode_scanned' => $data['barcode_scanned'] ?? null,
      'problem_reason' => $problemReason,
      'problem_image' => $problemImagePath ?? $taskMedicine->problem_image,
      'driver_notes' => $data['driver_notes'] ?? null,
      'is_verified' => $isVerified,
      'verified_at' => now(),
  ]);
  ```
  - **الخلل الأول المكتشف (إغفال رقم التشغيلة Batch Number)**: لا يتم حفظ رقم التشغيلة `batch_number` في سجل فحص السائق أو مزامنته مع جدول `order_items`، رغم أن تتبع الدفعة إلزامي في اللوائح الدوائية.
  - **الخلل الثاني المكتشف (غياب التوثيق الحراري لسلسلة التبريد - BR-014)**: لا يوجد أي حقل لتوثيق فحص درجة الحرارة (مثل `temperature_celsius` أو `cold_chain_compliant`) للأدوية المبردة كالأنسولين.

---

### 3.3 فحص [CompletePharmacyPickupAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/CompletePharmacyPickupAction.php)

- **الأسطر 31-38 (مطابقة رمز المصافحة الإلكترونية)**:
  ```php
  // Optional verification code check if configured
  if ($pickup->handover_verification_code && $handoverCode !== null) {
      if ($pickup->handover_verification_code !== $handoverCode) {
          throw ValidationException::withMessages([
              'handover_code' => ['رمز استلام الصيدلية غير صحيح.'],
          ]);
      }
  }
  ```
  - **ثغرة أمنية قاتلة (Bypassing the Security Handshake)**:
    لاحظ الشرط: `if ($pickup->handover_verification_code && $handoverCode !== null)`.
    إذا أرسل السائق الطلب بدون تمرير قيمة `handover_code` (أي `null`)، يتم تجاوز التحقق تماماً ويتم استلام الأدوية بنجاح دون إدخال الرمز السري!
    جعل رمز المصافحة اختيارياً يُفرغ الحماية الإلكترونية ضد التحايل من مضمونها تماماً.
  - **الحل الواجب**: جعل `handover_code` حقلاً إجبارياً إلزامياً (`required`):
    ```php
    if (! $handoverCode || $pickup->handover_verification_code !== $handoverCode) {
        throw ValidationException::withMessages([
            'handover_code' => ['رمز المصافحة الإلكترونية لاستلام الصيدلية إلزامي وغير صحيح.'],
        ]);
    }
    ```

- **الأسطر 40-55 (اكتمال المحطة ونقل العهدة)**:
  ```php
  $pickup->update([
      'status' => 'completed',
      'completed_at' => now(),
  ]);
  if ($order) {
      OrderItem::where('order_id', $order->id)
          ->where('pharmacy_id', $pickup->pharmacy_id)
          ->update(['item_status' => 'picked_up']);
  }
  ```
  - **ثغرة معمارية قاتلة (التجاوز التام لمعالج الفحص - Skipping Inspection Wizard)**:
    لا يتحقق هذا الأكشن نهائياً مما إذا كان السائق قد قام بفحص أدوية هذه الصيدلية أصلاً!
    يمكن للسائق الاتصال بـ `completePickupStop` مباشرة، دون فحص أي دواء في المعالج، أو مع وجود أدوية بحالة `expired_rejected` أو `near_expiry_review`، ويتم استلام الأدوية وتحويلها إلى `picked_up`!
  - **الحل الواجب**: إضافة حاجز تحققي صارم:
    ```php
    $unverifiedMedicines = DeliveryTaskMedicine::where('delivery_task_id', $task->id)
        ->whereHas('orderItem', fn($q) => $q->where('pharmacy_id', $pickup->pharmacy_id))
        ->where('is_verified', false)
        ->count();

    if ($unverifiedMedicines > 0) {
        throw ValidationException::withMessages([
            'pickup' => ["لا يمكن إتمام استلام هذه المحطة قبل فحص واعتماد جميع أدويتها في معالج الفحص (متبقي {$unverifiedMedicines} صنف)."],
        ]);
    }
    ```

- **الأسطر 57-86 (اكتمال جميع المحطات والانطلاق للعميل)**:
  ```php
  $pendingStops = DeliveryTaskPickup::where('delivery_task_id', $task->id)
      ->where('status', '!=', 'completed')
      ->count();

  if ($pendingStops === 0) {
      $task->update([
          'status' => DeliveryTaskStatus::OutForDelivery,
          'pickup_completed_at' => now(),
          'out_for_delivery_at' => now(),
      ]);
      if ($order) {
          $order->update([
              'status' => OrderStatus::OutForDelivery,
              'picked_up_at' => now(),
          ]);
      }
  }
  ```
  - **التقييم**: ممتاز ومنطقي جداً؛ عندما ينتهي السائق من استلام جميع الصيدليات المجزأة، تتحول المهمة والطلب تلقائياً إلى حالة `OutForDelivery` (خارج للتسليم).

---

### 3.4 فحص [ConfirmDeliveryToCustomerAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Driver/ConfirmDeliveryToCustomerAction.php)

- **الأسطر 41-47 (التحقق من رمز OTP للعميل)**:
  ```php
  $expectedOtp = $order->delivery_otp ?? $task->otp;
  if (! $expectedOtp || (string) $customerOtp !== (string) $expectedOtp) {
      throw ValidationException::withMessages([
          'otp' => ['رمز التحقق (OTP) للتسليم غير صحيح.'],
      ]);
  }
  ```
  - **التقييم**: يمنع إنهاء التوصيل دون إدخال الرمز الصحيح المستلم من هاتف العميل مطابقاً لـ **BR-015**.

- **الأسطر 49-76 (المعاملة والتسليم واستعادة جاهزية السائق)**:
  ```php
  $task->update([
      'status' => DeliveryTaskStatus::Delivered,
      'delivered_at' => $now,
  ]);
  $order->update([
      'status' => OrderStatus::Delivered,
      'delivered_at' => $now,
      'completed_at' => $now,
  ]);
  OrderItem::where('order_id', $order->id)
      ->where('item_status', 'picked_up')
      ->update(['item_status' => 'delivered']);

  if ($task->deliveryEmployee) {
      $task->deliveryEmployee->update([
          'is_available' => true,
      ]);
  }
  ```
  - **التقييم**: معالجة متكاملة؛ تحديث حالة المهمة والطلب وبنود الأدوية بالكامل، وتوثيق وقت الانتهاء، وإعادة إتاحة السائق فورياً في النظام `is_available = true` لاستقبال مهام جديدة.

---

### 3.5 فحص [CancelOrderAction.php](file:///c:/Users/lenovo/raf_project/app/Actions/Customer/CancelOrderAction.php)

- **الأسطر 38-43 (حظر الإلغاء أثناء وجود الأدوية مع السائق - BR-016)**:
  ```php
  if ($order->status === OrderStatus::OutForDelivery || $order->status === OrderStatus::Delivered) {
      throw ValidationException::withMessages([
          'order' => ['لا يمكن إلغاء الطلب تلقائياً بعد استلام الأدوية من الصيدلية وخروجها مع السائق. يرجى التواصل مع فريق العمليات.'],
      ]);
  }
  ```
  - **التقييم**: يطبق متطلبات وثيقة SRA بدقة بالغة ويحمي الأدوية في عهدة السائق من الإلغاء العشوائي.

- **الأسطر 72-84 (إلغاء الطلب وتحرير العروض)**:
  ```php
  $order->orderItems()->update(['item_status' => 'cancelled']);
  $order->pharmacyOffers()->update(['status' => 'cancelled']);
  $order->update([
      'status' => OrderStatus::Cancelled,
      'cancelled_reason' => $reason,
      'cancelled_by' => $user->id,
  ]);
  ```
  - **الخلل القاتل المكتشف (تعليق السائق وحبسه في مهمة ملغاة)**:
    إذا تم إلغاء الطلب بعد إسناده لسائق (في حالة `Confirmed` أو `Processing`)، يقوم الأكشن بإلغاء الطلب والبنود والعروض، **لكنه لا يُلغي مهمة التوصيل `DeliveryTask` ولا يُعيد السائق إلى حالة الإتاحة (`is_available = true`)**!
    النتيجة: يظل السائق محبوساً بحالة `is_available = false` وتظل المهمة نشطة، مما يمنع إسناد أي مهام جديدة له مستقبلاً!
  - **الحل الواجب**:
    ```php
    if ($order->deliveryTask && $order->deliveryTask->isActive()) {
        $order->deliveryTask->update([
            'status' => DeliveryTaskStatus::Cancelled,
        ]);
        if ($order->deliveryTask->deliveryEmployee) {
            $order->deliveryTask->deliveryEmployee->update([
                'is_available' => true,
            ]);
        }
    }
    ```

---

### 3.6 فحص [DeliveryTaskResource.php](file:///c:/Users/lenovo/raf_project/app/Http/Resources/DeliveryTaskResource.php) و [OrderDetailResource.php](file:///c:/Users/lenovo/raf_project/app/Http/Resources/Customer/OrderDetailResource.php)

- **السطر 22 من `DeliveryTaskResource.php`**:
  ```php
  'otp' => $this->otp, // تسريب أمني كارثي للسائق!
  ```
- **السطر 70 من `DeliveryTaskResource.php`**:
  ```php
  'handover_code' => $p->handover_verification_code, // تسريب أمني كارثي لرمز الصيدلية!
  ```
- **الفحص المقارن مع `OrderDetailResource.php`**:
  في [OrderDetailResource.php](file:///c:/Users/lenovo/raf_project/app/Http/Resources/Customer/OrderDetailResource.php)، حقل `delivery_otp` **غير موجود نهائياً** في استجابة تفاصيل الطلب المرسلة للعميل!
  - **الكارثة الأمنية المعكوسة (Inverted Security Vulnerability)**:
    1. السائق هو الطرف المُطالَب بطلب الـ OTP من العميل، ولكنه يحصل عليه مسبقاً في JSON الـ API الخاص به! وبذلك يستطيع السائق تأكيد استلام العميل دون مقابلته.
    2. السائق هو الطرف المُطالَب بطلب كود الصيدلية من الصيدلي، ولكنه يحصل عليه مسبقاً في بيانات المحطات!
    3. العميل الحقيقي الذي يجب أن يرى الـ OTP على شاشته ليعطيه للسائق لا يظهر له الـ OTP في `OrderDetailResource`!
    4. الصيدلية لا تملك نقطة نهاية لعرض كود المصافحة الخاص بها للسائق!
  - **الحل المعماري الحاسم**:
    - حذف حقل `otp` وحقل `handover_code` فوراً من `DeliveryTaskResource.php`.
    - إضافة حقل `delivery_otp` إلى `OrderDetailResource.php` للعميل صاحب الطلب فقط.
    - إظهار `handover_verification_code` للصيدلية في شاشة تفاصيل طلب الاستلام.

---

## 4. قائمة الاختلالات المكتشفة والحلول المعمارية (Architectural Deficiencies & Resolutions)

### الخلل 1: تسريب الأسرار في استجابة السائق وحجبها عن أصحابها (Inverted Security Secrets)
- **الوصف**: كشف `otp` العميل و `handover_code` الصيدلية في استجابة السائق، بينما حُجب `delivery_otp` عن شاشة العميل في `OrderDetailResource`.
- **الحل**: تنظيف `DeliveryTaskResource` تماماً من الأسرار، وتضمين `delivery_otp` في استجابة العميل، وتوفير الرمز للصيدلية.

### الخلل 2: إمكانية تجاوز معالج الفحص بالكامل في `CompletePharmacyPickupAction`
- **الوصف**: إمكانية إتمام استلام المحطة والانطلاق للتوصيل دون فحص أي دواء في `VerifyPickupMedicineAction`، أو رغم وجود أدوية منتهية الصلاحية.
- **الحل**: فرض شرط برمجي صارم يتحقق من `DeliveryTaskMedicine::where('is_verified', false)->count() === 0` قبل إتمام المحطة.

### الخلل 3: جعل كود مصافحة الصيدلية اختيارياً (`nullable`)
- **الوصف**: الكود يسمح بإرسال `handover_code = null` لتجاوز المصافحة المشتركة.
- **الحل**: جعل الحقل `required` في `CompletePickupRequest` وفرض المطابقة الإلزامية في الأكشن.

### الخلل 4: حبس السائق وتعطيل حسابه عند إلغاء الطلب في `CancelOrderAction`
- **الوصف**: إلغاء الطلب لا يلغي مهمة التوصيل ولا يعيد السائق إلى حالة `is_available = true`.
- **الحل**: تحديث حالة المهمة إلى `Cancelled` وتحرير جاهزية موظف التوصيل فوراً داخل معاملة الإلغاء.

### الخلل 5: غياب توثيق سلسلة التبريد للأدوية الحساسة (`BR-014`)
- **الوصف**: عدم وجود حقول لفحص درجة الحرارة (2-8 درجات مئوية) والتأكد من الحقيبة المعزولة أثناء الفحص.
- **الحل**: إضافة حقل `cold_chain_verified` و `temperature_celsius` في جدول وعملية فحص الأدوية.

### الخلل 6: إغفال رقم التشغيلة (Batch Number) أثناء الفحص الميداني
- **الوصف**: عدم توثيق `batch_number` في `DeliveryTaskMedicine` ومزامنته مع `OrderItem`.
- **الحل**: دعم إدخال وتوثيق رقم التشغيلة وتحديثه في بند الطلب لضمان التتبع الدوائي التام.

---

## 5. مراجعة وتوثيق الكود التصحيحي (Proposed Code Patches)

### تصحيح 1: سد التسريب الأمني في `DeliveryTaskResource.php`
```diff
--- a/app/Http/Resources/DeliveryTaskResource.php
+++ b/app/Http/Resources/DeliveryTaskResource.php
@@ -21,3 +21,2 @@ public function toArray(Request $request): array
             'is_active' => (bool) $this->is_active,
-            'otp' => $this->otp,
             'pickup_started_at' => $this->pickup_started_at?->toIso8601String(),
@@ -69,3 +68,2 @@ public function toArray(Request $request): array
                     'status' => $p->status,
-                    'handover_code' => $p->handover_verification_code,
                     'arrived_at' => $p->arrived_at?->toIso8601String(),
```

### تصحيح 2: إظهار رمز التسليم في `OrderDetailResource.php` للعميل
```diff
--- a/app/Http/Resources/Customer/OrderDetailResource.php
+++ b/app/Http/Resources/Customer/OrderDetailResource.php
@@ -40,4 +40,5 @@ public function toArray(Request $request): array
             'discount_amount' => $this->discount_amount,
             'insurance_coverage' => $this->insurance_coverage,
+            'delivery_otp' => $this->when($this->customer_id === $request->user()?->id && in_array($this->status?->value, ['confirmed', 'processing', 'out_for_delivery']), $this->delivery_otp),
             'customer_notes' => $this->customer_notes,
```

### تصحيح 3: فرض إلزامية المصافحة وفحص الأدوية في `CompletePharmacyPickupAction.php`
```diff
--- a/app/Actions/Driver/CompletePharmacyPickupAction.php
+++ b/app/Actions/Driver/CompletePharmacyPickupAction.php
@@ -31,8 +31,18 @@ public function execute(DeliveryTaskPickup $pickup, ?string $handoverCode = null
-            // Optional verification code check if configured
-            if ($pickup->handover_verification_code && $handoverCode !== null) {
-                if ($pickup->handover_verification_code !== $handoverCode) {
-                    throw ValidationException::withMessages([
-                        'handover_code' => ['رمز استلام الصيدلية غير صحيح.'],
-                    ]);
-                }
+            // Mandatory handover PIN handshake (Spec Section 13, Point 55)
+            if (! $handoverCode || $pickup->handover_verification_code !== $handoverCode) {
+                throw ValidationException::withMessages([
+                    'handover_code' => ['رمز المصافحة الإلكترونية لتسليم الصيدلية غير صحيح أو مفقود.'],
+                ]);
+            }
+
+            // Guard: All medicines for this pharmacy stop must be fully verified
+            $unverifiedCount = \App\Models\DeliveryTaskMedicine::where('delivery_task_id', $pickup->delivery_task_id)
+                ->whereHas('orderItem', fn ($q) => $q->where('pharmacy_id', $pickup->pharmacy_id))
+                ->where('is_verified', false)
+                ->count();
+
+            if ($unverifiedCount > 0) {
+                throw ValidationException::withMessages([
+                    'handover_code' => ["يجب فحص واعتماد جميع أدوية هذه الصيدلية عبر معالج الفحص أولاً (متبقي {$unverifiedCount} أدوية لم تفحص)."],
+                ]);
             }
```

### تصحيح 4: تحرير السائق عند إلغاء الطلب في `CancelOrderAction.php`
```diff
--- a/app/Actions/Customer/CancelOrderAction.php
+++ b/app/Actions/Customer/CancelOrderAction.php
@@ -77,4 +77,14 @@ public function execute(Order $order, User $user, string $reason): array
             // Expire / cancel submitted pharmacy offers
             $order->pharmacyOffers()->update(['status' => 'cancelled']);
 
+            // Cancel active delivery task and release driver
+            if ($order->deliveryTask && $order->deliveryTask->isActive()) {
+                $order->deliveryTask->update([
+                    'status' => \App\Enums\DeliveryTaskStatus::Cancelled,
+                ]);
+                if ($order->deliveryTask->deliveryEmployee) {
+                    $order->deliveryTask->deliveryEmployee->update(['is_available' => true]);
+                }
+            }
+
             // Update order status
```

---

## 6. جدول المطابقة مع متطلبات النظام وقواعد الأعمال

| المتطلب / القاعدة | الوصف في SRA | مدى التحقق في الكود الحالي | الملاحظات والتقييم |
| :--- | :--- | :---: | :--- |
| **FR-050** | المصافحة الإلكترونية بين الصيدلية والسائق (PIN/QR) | 🟡 شبه مكتمل | يتطلب إغلاق ثغرة التسريب في Resource وجعل الرمز إجبارياً |
| **FR-051** | معالج فحص الأدوية المتسلسل بالصيدلية | 🟢 مكتمل | التحقق من الكمية والصلاحية والصور والباركود |
| **FR-052** | فحص سياسة الصلاحية (Near-Expiry Policy) | 🟢 مكتمل | التمييز بين الصالح، المنتهي، والمتقارب (180 يوماً) |
| **FR-053** | رفع بلاغات المشاكل والاستثناءات فورياً | 🟢 مكتمل | عبر `ReportPickupIssueAction` وتوثيق الصور للعمليات |
| **FR-055** | دعم المحطات المتعددة لتجزئة الطلب (Multi-Stop) | 🟢 مكتمل | تسلسل المحطات والانتقال لـ OutForDelivery بعد اكتمالها |
| **FR-057** | التسليم النهائي للعميل بالرمز السري OTP | 🟢 مكتمل | عبر `ConfirmDeliveryToCustomerAction` وتحرير جاهزية السائق |
| **BR-013** | رفض الأدوية التي تقل صلاحيتها عن 6 أشهر | 🟢 مكتمل | `thresholdDays = 180` ووضع الدواء تحت المراجعة |
| **BR-014** | سلسلة التبريد للأدوية الحساسة (2-8°C) | 🔴 مفقود | يتطلب إضافة حقل التحقق الحراري وحقيبة التبريد |
| **BR-015** | رمز التحقق السري للتسليم (Delivery OTP) | 🟡 شبه مكتمل | يتطلب إخفاء الرمز عن السائق وعرضه للعميل فقط |
| **BR-016** | حظر الإلغاء التلقائي أثناء خروج الطلب للتوصيل | 🟢 مكتمل | محمي بحاجز أمني في `CancelOrderAction` |

---

## 7. الخلاصة والجاهزية للمرحلة التالية (Conclusion & Next Step)

كشف التدقيق السطري العميق لمنظومة دورة حياة الطلب والمصافحة الإلكترونية وفحص الأدوية عن تصميم عالي الكفاءة للمسار التشغيلي الأساسي، مع اكتشاف **خلل أمني حرج للغاية يتمثل في التسريب العكسي لأسرار المصافحة (تسريب رمز الـ OTP وكود الصيدلية للسائق في الـ Resource، مع حجبهما عن العميل والصيدلية)**، فضلاً عن غياب حقول سلسلة التبريد (`BR-014`)، وإمكانية تجاوز معالج الفحص قبل إتمام الاستلام.

وثيقة الفحص التالية المعتمدة في المخطط العام هي:
👉 **[المرحلة 11: فحص مطالبات التأمين، الإلغاء العكسي، وتسويات المحفظة (11_INSURANCE_CLAIMS_REVERSALS_AND_PAYMENTS_AUDIT.md)](file:///c:/Users/lenovo/raf_project/11_INSURANCE_CLAIMS_REVERSALS_AND_PAYMENTS_AUDIT.md)**.
