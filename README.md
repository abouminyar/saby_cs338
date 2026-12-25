# SABY — نظام مراقبة الطفل الذكي

نظام يراقب صوت تنفّس الطفل عبر سماعة تحتوي على ميكروفون ومتحكم ESP32-C3، ويصنّف كل مقطع صوتي (5 ثوانٍ) بنموذج CNN إلى **طبيعي** أو **غير طبيعي**. عندما يصنَّف المقطع غير طبيعي بدرجة ثقة ≥ 70% يُحفظ حدثًا ويظهر تنبيه فوري لولي الأمر في لوحة التحكم.

> SABY أداة مساندة وليس تشخيصًا طبيًا.

مقرر CS338 — هندسة البرمجيات.

## الفريق

| العضو | الدور | الأجزاء في المستودع |
| --- | --- | --- |
| محمد عبد الناصر المختار الكموشي | العتاد وخدمة التصنيف | `saby/saby_firmware` ، `saby/Bridge` |
| محمد احمد ابوالقاسم بومنيار | الخادم وقاعدة البيانات | `saby/app` ، `saby/database` ، `saby/routes` ، `saby/config` ، `saby/tests` ، Docker |
| منذر ابوالقاسم ابوبكر سليمان | لوحة التحكم والتوثيق | `saby/resources` ، `saby-prototype-dashboard` ، `docs` |

## مكونات النظام

```
السماعة (ESP32-C3 + INMP441)
        │  صوت عبر Wi-Fi (UDP)
        ▼
خدمة التصنيف  saby/Bridge  (Python + PyTorch)
        │  النتيجة: normal / abnormal + الثقة  (HTTP)
        ▼
الخادم  saby  (Laravel 12 + MySQL)
        │
        ▼
لوحة التحكم (ولي الأمر / المدير)
```

## هيكل المستودع

```
saby_cs338/
├── docs/                      وثيقة المتطلبات، حالات الاستخدام، خطة السبرنتات، تصميم قاعدة البيانات، Postman
├── saby-prototype-dashboard/  النموذج الأولي للواجهة (Next.js)
└── saby/                      تطبيق Laravel
    ├── app/ config/ database/ routes/ tests/
    ├── resources/             الصفحات (Blade) و JavaScript و CSS
    ├── Bridge/                خدمة التصنيف والنموذج
    ├── saby_firmware/         برنامج ESP32-C3
    ├── docker/                ملفات بناء الخوادم
    ├── Dockerfile
    └── docker-compose.yml
```

## التشغيل باستخدام Docker (الأسهل)

النظام مقسم إلى ثلاث حاويات، ولكل منها صورة على Docker Hub:

| الخادم | الصورة |
| --- | --- |
| خادم قاعدة البيانات (MySQL 8.4) | [abouminyar03/saby-database](https://hub.docker.com/r/abouminyar03/saby-database) |
| الخادم الخلفي (PHP-FPM + Laravel) | [abouminyar03/saby-backend](https://hub.docker.com/r/abouminyar03/saby-backend) |
| الخادم الأمامي (Nginx) | [abouminyar03/saby-frontend](https://hub.docker.com/r/abouminyar03/saby-frontend) |

يكفي تنزيل ملف [`saby/docker-compose.yml`](saby/docker-compose.yml) ثم تنفيذ:

```bash
docker compose up -d
```

ثم فتح المتصفح على: **http://localhost:8000**

عند أول تشغيل تُنشأ الجداول تلقائيًا ويُضاف حساب المدير والأجهزة وبيانات تجريبية.

### حسابات التجربة

| الدور | البريد | كلمة المرور |
| --- | --- | --- |
| مدير | `admin@saby.test` | `Admin@Saby2026` |
| ولي أمر (الطفل آدم) | `salma@example.com` | `Parent@Saby2026` |
| ولي أمر (الطفلة ليان) | `mona@example.com` | `Parent@Saby2026` |
| حساب موقوف | `khaled@example.com` | `Parent@Saby2026` |

يمكن تغيير كلمات المرور والمنفذ بإنشاء ملف `.env` بجانب `docker-compose.yml`:

```env
APP_PORT=8000
ADMIN_PASSWORD=...
DEMO_PASSWORD=...
DB_PASSWORD=...
SABY_DEMO_DATA=true
```

إيقاف النظام: `docker compose down` — وحذف البيانات أيضًا: `docker compose down -v`

### بناء الصور من الكود

```bash
cd saby
docker compose build
docker compose up -d
```

## التشغيل بدون Docker

المتطلبات: PHP 8.2 أو أحدث، Composer، Node.js 20 أو أحدث، MySQL 8.

```bash
cd saby
cp .env.example .env          # ثم ضبط بيانات قاعدة البيانات و ADMIN_PASSWORD
composer install
npm install && npm run build
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8000
```

## خدمة التصنيف (Bridge)

```bash
cd saby/Bridge
pip install -r requirements.txt
python mvp_app.py --saby-url http://127.0.0.1:8000 --saby-key <مفتاح الجهاز> --monitor
```

- تستقبل الصوت من السماعة على UDP 5005، وتعرض حالتها على http://127.0.0.1:8080
- `--monitor`: تلتقط 5 ثوانٍ كل 15 ثانية وتصنّفها دون حفظ الصوت.
- مفتاح الجهاز يظهر عند تنفيذ `php artisan db:seed` أو في سجل حاوية الخادم الخلفي (`docker compose logs backend`).
- إذا كان الخادم يعمل داخل Docker تُشغَّل الخدمة بالخيار `--http-host 0.0.0.0` حتى تصل إليها الحاوية.

### أوزان النموذج

ملف الأوزان `cnn14_saby3.pt` (حوالي 310 ميغابايت) غير موجود في المستودع بسبب حدّ الحجم في GitHub.
يُنزَّل من: **[رابط الأوزان](https://drive.google.com/file/d/1E-et-0jZcAongi4gcX7FKA9vqI3UJp6W/view?usp=sharing)** ويوضع في `saby/Bridge/cnn model/`.

## برنامج السماعة

`saby/saby_firmware/saby_firmware.ino` — يُرفع على ESP32-C3 من Arduino IDE، ثم تُضبط شبكة Wi-Fi من صفحة الجهاز في لوحة التحكم.

## الاختبارات

```bash
cd saby
php artisan test            # اختبارات الخادم
npm run test:js             # اختبارات الواجهة

cd Bridge
python -m unittest discover -s tests_bridge -t .   # اختبارات خدمة التصنيف
```

## التوثيق

- [وثيقة المتطلبات (SRS)](docs/srs_saby%20(1).md)
- [حالات الاستخدام](docs/saby%20(4).md)
- [خطة السبرنتات وتوزيع المهام](docs/4%20(2).md)
- [مخطط قاعدة البيانات](docs/saby_schema.sql)
- [مجموعة Postman لواجهات API](docs/postman/SABY.postman_collection.json)
