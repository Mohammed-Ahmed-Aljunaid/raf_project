# الدليل الهندسي الشامل: ربط السيرفر بتطبيق الهاتف من أي شبكة خارجية (connectionLocal)

> **توثيق تطبيقي خطوة بخطوة:** يشرح بالتفصيل كيفية تشغيل نفق سحابي آمن (Secure Tunnel)، ربط تطبيق الفلاتر بالسيرفر المحلي من أي شبكة (سواء Wi-Fi مختلف أو إنترنت الهاتف 4G/5G)، معالجة كافة المشاكل المحتملة، ودليل النشر المستقبلي الكامل لاستضافة الويب ومتجر Google Play.

---

## 1. ما هو النفق السحابي (Secure Tunnel) ولماذا نستخدمه؟

عند تطوير تطبيقات الموبايل محلياً، تواجهنا دائماً مشكلة العناوين المحلية (`192.168.x.x`):
1. **تتغير باستمرار:** بمجرد الانتقال من شبكة واي فاي إلى أخرى أو إعادة تشغيل الراوتر.
2. **محصورة داخل نفس الراوتر:** لا يستطيع الهاتف الاتصال بها إذا كنت تستخدم إنترنت الشريحة (4G/5G/يمن موبايل) أو شبكة خارجية.

**الحل:** نقوم بإنشاء **نفق آمن (Tunnel)** يربط المنفذ `8000` بجهاز الكمبيوتر برابط إنترنت عالمي مشفر بـ `HTTPS` (مثل: `https://raf-health.loca.lt`).
- يصبح الهاتف قادراً على الوصول للباك إند من **أي مكان في العالم ومن أي شبكة** تماماً كأنه موقع مرفوع على الإنترنت.

---

## 2. خطوات التشغيل خطوة بخطوة (Step-by-Step)

### الخطوة الأولى: التأكد من تشغيل السيرفر وقاعدة البيانات (Backend & MySQL)
افتح التيرمنال (PowerShell) وتأكد من تشغيل:
1. **قاعدة بيانات MySQL** (عبر لوحة XAMPP أو كخدمة ويندوز).
2. **سيرفر لارافيل** بالأمر التالي:
   ```bash
   cd c:\Users\lenovo\raf_project
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   *(يجب إبقاء هذه النافذة مفتوحة طوال فترة عملك).*

---

### الخطوة الثانية: تشغيل النفق السحابي (Open the Public Tunnel)
افتح **نافذة تيرمنال ثانية مستقلة**، وشغّل الأمر التالي عبر أداة `localtunnel` المتاحة لديك في النظام:

```bash
npx localtunnel --port 8000 --subdomain raf-health
```

- **ماذا سيفعل هذا الأمر؟**
  سيقوم بحجز نطاق عالمي وربطه بمنفذ `8000`، وسيظهر لك في التيرمنال رسالة مثل:
  ```text
  your url is: https://raf-health.loca.lt
  ```
- *ملاحظة:* إذا كان النطاق `raf-health` مشغولاً، يمكنك تغيير الاسم لأي اسم تريده، مثلاً:
  ```bash
  npx localtunnel --port 8000 --subdomain raf-app-test
  ```

> [!TIP]
> **بديل ممتاز متاح أيضاً (Cloudflare Quick Tunnels):**
> يمكنك أيضاً استخدام أداة كلاودفلير المجانية الفائقة السرعة عبر الأمر:
> ```bash
> cloudflared tunnel --url http://localhost:8000
> ```

---

### الخطوة الثالثة: التعديل بالحرف في كود تطبيق الهاتف (Flutter)

افتح الملف التالي في مشروع الفلاتر:
`c:\Users\lenovo\raf_mobile\lib\core\constants\api_endpoints.dart`

ستجد الكود في السطور 15 إلى 30 معدّاً ومجهزاً بهذا الشكل:

```dart
  /// عنوان السيرفر عند التجربة على هاتف حقيقي عبر شبكة Wi-Fi
  static const String localDeviceBaseUrl = 'http://192.168.60.247:8000/api/v1';

  /// عنوان النفق السحابي للتجربة من أي شبكة ومن خارج المنزل (Tunnel URL)
  static const String tunnelBaseUrl = 'https://raf-health.loca.lt/api/v1';

  /// عنوان السيرفر الرسمي السحابي (Production)
  static const String productionBaseUrl = 'https://api.raf-health.com/api/v1';

  /// الرابط النشط حالياً (قابل للتغيير ديناميكياً لتسهيل التطوير والاختبار)
  static String activeBaseUrl = tunnelBaseUrl; // <--- هنا التعديل!
```

**التعديل المطلوب بالحرف:**
1. إذا تغير رابط النفق في التيرمنال، ضعه في متغير `tunnelBaseUrl` مع إضافة `/api/v1` في نهايته.
2. اجعل قيمة `activeBaseUrl` تساوي `tunnelBaseUrl`.

---

### الخطوة الرابعة: تشغيل التطبيق في الهاتف
قم بعمل **Hot Restart** (بالضغط على حرف `R` في تيرمنال الفلاتر) أو أعد تشغيل التطبيق.
- سيقوم التطبيق الآن بمخاطبة السيرفر عبر الرابط العالمي `https://raf-health.loca.lt/api/v1`.
- يمكنك تجربة إطفاء الواي فاي في هاتفك وتشغيل بيانات الهاتف (4G)، وستجد التطبيق يعمل بكفاءة 100%!

---

## 3. المشاكل المحتملة بين السيرفر والتطبيق وكيفية علاجها فوراً

| المشكلة المحتملة | سببها التقني | الحل الجذري المنفذ |
|---|---|---|
| **ظهور صفحة ترحيبية / تذكيرية عند طلب التانيل (Tunnel Reminder Page)** | بعض خدمات النفق مثل `localtunnel` أو `ngrok` تُظهر صفحة تحذير للمتصفحات لمنع سوء الاستخدام. | **تم حلها برمجياً:** تم إضافة ترويسات خاصة في `ApiClient` تلقائياً:<br>`'Bypass-Tunnel-Reminder': 'true'`<br>`'ngrok-skip-browser-warning': 'true'` فتتجاوزها مكتبة Dio وتذهب للباك إند مباشرة. |
| **عدم ظهور صور الروشتات أو الأدوية** | الرابط المرجع للصور يبدأ بـ `http://localhost` أو مسار نسبي. | دالة `ApiEndpoints.sanitizeUrl()` المدمجة بالتطبيق تقوم تلقائياً باستبدال الدومين بالدومين النشط `tunnelBaseUrl` لضمان تحميل الصور. كما يجب التأكد من تنفيذ `php artisan storage:link`. |
| **خطأ رفض الوكيل / انقطاع شهادة SSL (Trust Proxies)** | لارافيل لا يثق برؤوس التوجيه الخارجية القادمة من الـ Tunnel. | **تم حلها في الباك إند:** تم تفعيل `$middleware->trustProxies(at: '*');` في ملف `bootstrap/app.php`. |
| **توقف الاتصال فجأة** | إغلاق نافذة التيرمنال الخاصة بالسيرفر أو النفق. | يجب إبقاء نافذتي التيرمنال (سيرفر لارافيل + أمر npx localtunnel) مفتوحتين أثناء جلسة العمل. |

---

## 4. دليل النشر المستقبلي (Future Production Deployment Guide)

عندما تقرر إنهاء مرحلة التطوير وإطلاق المشروع رسمياً للجمهور (رفع السيرفر على استضافة سحابية، ونشر التطبيق على متجر Google Play)، إليك بالضبط ما ستقوم بتعديله:

### أولاً: في جانب السيرفر والباك إند (Laravel Hosting / VPS)

1. **إعداد ملف البيئة الرسمي (`.env`):**
   عند رفع كود لارافيل إلى السيرفر السحابي (مثل DigitalOcean, Hetzner, AWS, أو استضافة cPanel/Cloud):
   ```env
   APP_NAME="RAF Health"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.raf-health.com

   # بيانات قاعدة البيانات الإنتاجية على السيرفر
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=raf_production_db
   DB_USERNAME=raf_db_user
   DB_PASSWORD=YOUR_STRONG_PASSWORD
   ```

2. **تشغيل أوامر تسريع وحماية السيرفر للإنتاج:**
   في تيرمنال السيرفر السحابي، نفّذ هذه الأوامر لحفظ الإعدادات في الكاش وتسريع الاستجابة بنسبة 400%:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan storage:link
   ```

3. **تفعيل شهادة الأمان المجانية (SSL / HTTPS):**
   تثبيت شهادة Let's Encrypt أو ربط النطاق بـ Cloudflare لضمان أن كافة الطلبات مشفرة ومحمية بـ `https://`.

---

### ثانياً: في جانب تطبيق الهاتف (Flutter & Google Play)

1. **توجيه التطبيق للرابط الرسمي السحابي (Production Base URL):**
   - افتح الملف: `lib/core/constants/api_endpoints.dart`
   - السطر 18: تأكد من كتابة نطاقك الحقيقي:
     ```dart
     static const String productionBaseUrl = 'https://api.raf-health.com/api/v1';
     ```
   - السطر 27: غيّر الرابط النشط ليكون هو رابط الإنتاج:
     ```dart
     static String activeBaseUrl = productionBaseUrl;
     ```

2. **تحديث رقم إصدار التطبيق (Version Code & Name):**
   - في ملف `pubspec.yaml`:
     ```yaml
     version: 1.0.0+1
     ```
   *(الرقم قبل علامة `+` هو اسم الإصدار المعروض للمستخدمين، والرقم بعد `+` هو رقم البناء التراكمي لمتجر جوجل بلاي).*

3. **إعداد التوقيع الرقمي للمتجر (Keystore Signing):**
   - توليد مفتاح التوقيع الرسمي عبر أمر:
     ```bash
     keytool -genkey -v -keystore C:\Users\lenovo\upload-keystore.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload
     ```
   - ربط ملف المفتاح في `android/key.properties` و `android/app/build.gradle`.

4. **بناء الحزمة النهائية المعتمدة لمتجر جوجل بلاي (AAB):**
   نفّذ الأمر التالي في تيرمنال الفلاتر:
   ```bash
   flutter build appbundle --release
   ```
   - سيقوم فلاتر بتوليد الملف المخصص للرفع على حساب مطوري جوجل:
     `build/app/outputs/bundle/release/app-release.aab`
   - هذا الملف هو الذي يتم رفعه مباشرة إلى Google Play Console.

---

### 5. ملخص سريع للروابط وحالات الاستخدام (Quick Reference)

```dart
// في ملف api_endpoints.dart:

// 1. للتجربة على محاكي الأندرويد في الكمبيوتر:
static String activeBaseUrl = emulatorBaseUrl; // http://10.0.2.2:8000/api/v1

// 2. للتجربة على هاتف حقيقي بنفس شبكة الواي فاي المنزلية:
static String activeBaseUrl = localDeviceBaseUrl; // http://192.168.60.247:8000/api/v1

// 3. للتجربة من أي مكان في العالم ومن أي شريحة 4G عبر النفق:
static String activeBaseUrl = tunnelBaseUrl; // https://raf-health.loca.lt/api/v1

// 4. عند نشر التطبيق في متجر جوجل بلاي والموقع السحابي:
static String activeBaseUrl = productionBaseUrl; // https://api.raf-health.com/api/v1
```
