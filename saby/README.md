# SABY — نظام مراقبة الطفل الذكي

تطبيق Laravel 12 مع Blade وTailwind v4 وAlpine.js، مبني على `docs/` (SRS، حالات الاستخدام، مخطط قاعدة البيانات).

## التشغيل

```bash
cd saby
composer install && npm install && npm run build
php artisan migrate:fresh --seed     # يطبع مفاتيح الأجهزة مرة واحدة
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=8000
```

جسر الجهاز على الحاسوب (من مجلد `device/`):

```bash
export SABY_DEVICE_KEY=$(grep '^SABY_DEVICE_KEY=' saby/.env | cut -d= -f2)
python3 mvp_app.py --saby-url http://127.0.0.1:8000 --monitor
```

- `--monitor`: يلتقط 5 ثوانٍ كل 15 ثانية أثناء البث عبر Wi-Fi ويصنّفها في الذاكرة دون حفظ الصوت (NFR-05).
- كل تصنيف يُرسل إلى `POST /api/v1/device/classifications` مع `X-Device-Code` و`X-Device-Key` (NFR-04).
- تسجيل جهاز جديد: `php artisan saby:device DEV-2001`.

حسابات التجربة (محلي فقط): `admin@saby.test` بكلمة المرور المضبوطة في `ADMIN_PASSWORD` (أو التي يطبعها `db:seed` إن تُركت فارغة)، و`salma@example.com` / `DEMO_PASSWORD`.

## البنية

| الطبقة | المسار | المسؤولية |
| --- | --- | --- |
| Controllers | `app/Http/Controllers` | استقبال الطلب وإرجاع الاستجابة فقط |
| Form Requests | `app/Http/Requests` | التحقق والصلاحيات (FR-14) |
| Actions | `app/Actions` | حالة استخدام واحدة لكل كلاس (UC-xx) |
| Services | `app/Services` | `MacBridgeGateway` (الاتصال بـ mvp_app.py)، الاتصال، العتبة، المفاتيح |
| DTOs | `app/DTOs` | نقل البيانات بين الطبقات (readonly) |
| Resources | `app/Http/Resources` | شكل موحّد لاستجابات JSON |
| UI | `resources/views/components/ui` | مكونات `<x-ui.*>` بأسلوب shadcn/ui |
| Device mock-up | `resources/views/components/device/mockup.blade.php` | نموذج SVG مرتبط بالجهاز الحقيقي |

## الاختبارات

```bash
php artisan test   # اختبارات الوحدة والتكامل وحالات الاختبار TC-01..TC-54 القابلة للأتمتة
```
