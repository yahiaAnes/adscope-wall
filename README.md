# AdScope Wall — MVP (Laravel + React + MySQL)

منصة لاكتشاف إعلانات ميتا (فيسبوك/إنستغرام) وفيديوهات تيك توك للسوق الجزائري.
الواجهة مبنية على نفس تصميم `adscope-wall-2.html` و`tiktok-video-finder.html`، لكن كل نداءات Apify وOpenRouter صارت **على الخادم** فلا يظهر أي مفتاح في المتصفح.

## الهيكل

```
adscope/
├── setup.sh              # ينشئ مشروع Laravel ويطبّق backend-overlay عليه
├── dev.sh                # خادم + 3 عمّال طابور + Vite
├── backend-overlay/      # كل ما نضيفه فوق Laravel 11/12
│   ├── app/
│   │   ├── Http/Controllers/Api/   Auth · Trial · Search · Image · Config
│   │   ├── Http/Middleware/EnforceGuestTrial.php
│   │   ├── Http/Requests|Resources/
│   │   ├── Jobs/RunSearchStepJob.php      # Job لكل (مصدر × كلمة)
│   │   ├── Models/                        User GuestTrial Search SearchStep SearchImage Ad TikTokVideo
│   │   └── Services/
│   │       ├── GuestTrialService.php      # تجربة واحدة لكل زائر
│   │       ├── SearchService / SearchOrchestrator / SearchResults
│   │       ├── ImageKeywordExtractor.php  # صورة -> كلمات (OpenRouter)
│   │       ├── TikTokOEmbed.php           # تحقق من الفيديوهات من الخادم
│   │       └── Sources/                   # المصادر خلف واجهات (Apify أو Fake)
│   ├── config/adscope.php
│   ├── database/migrations/               # 7 migrations
│   └── routes/api.php
└── frontend/             # React + Vite + React Router
    └── src/ api · auth · hooks · components · pages · styles
```

## التشغيل

المتطلبات: PHP 8.2+، Composer، Node 18+، MySQL.

```bash
./setup.sh                       # ينشئ backend/ ويضبط .env
# أنشئ قاعدة البيانات:  CREATE DATABASE adscope CHARACTER SET utf8mb4;
# عدّل DB_USERNAME / DB_PASSWORD في backend/.env
cd backend && php artisan migrate && cd ..
cd frontend && npm install && cd ..
./dev.sh                         # http://localhost:5173
```

افتراضيًا `ADSCOPE_SOURCE=fake`: بيانات تجريبية تسمح بتجربة الواجهة كاملة **بدون أي مفتاح**.
للجلب الحقيقي ضع في `backend/.env`:

```
ADSCOPE_SOURCE=apify
APIFY_TOKEN=apify_api_...
OPENROUTER_API_KEY=sk-or-...        # للبحث بالصورة
```

> **عامل الطابور ضروري.** البحث يعمل في الخلفية؛ لو لم يعمل `queue:work` تبقى البحوث «pending».
> `dev.sh` يشغّل 3 عمّال فتتوازى 3 خطوات معًا (كل كلمة × كل مصدر خطوة مستقلة).

## الجداول

| الجدول | الدور |
|---|---|
| `users` | المستخدمون (+ `locale`, `last_login_at`) |
| `guest_trials` | التجربة المجانية: `ip_hash` **UNIQUE** + `cookie_token_hash` + ربط التحويل بالمستخدم |
| `searches` | عملية بحث: الكلمات، المصادر، الفلاتر، الحالة، العدّادات |
| `search_steps` | خطوة = (مصدر × كلمة) مع تقدّمها وأخطائها (تغذّي الشريط السفلي) |
| `search_images` | الصور المرفوعة + الكلمات المستخرجة + النموذج المستعمل |
| `ads` + `search_ads` | إعلانات ميتا (مشتركة بين الجميع، unique على `external_id`) + pivot |
| `tiktok_videos` + `search_tiktok_videos` | فيديوهات تيك توك + حالة oEmbed + pivot |

## التجربة المجانية (مرة واحدة لكل زائر)

1. الزائر يبحث من الصفحة الرئيسية بدون حساب عبر `POST /api/trial/search`.
2. الخادم يحجز التجربة **ذرّيًا**: إدراج في `guest_trials` بقيد UNIQUE على `sha256(ip + APP_KEY)`، داخل نفس transaction إنشاء البحث. طلبان متزامنان لا يمرّان معًا.
3. يُمنع الزائر إذا تطابق **الـ IP أو الكوكي** (الكوكي يخفف الحجب الخاطئ في شبكات الجوال التي تشارك IP واحدًا).
4. بعد الاستهلاك: جدار التسجيل برسالة «الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح». لا أسعار في أي مكان.
5. نتائج التجربة تُقرأ بالكوكي فقط (وليس الـ IP)، وتُعاد عند تحديث الصفحة.
6. إن فشل البحث بسبب المزوّد (لا نتائج أبدًا) تُحرَّر التجربة ولا تُحرق.
7. حدود التجربة تُفرض على الخادم (3 كلمات، 10 إعلانات و6 فيديوهات لكل كلمة) في `config/adscope.php`.

**حدود يجب أن تعرفها:** IP + كوكي يمنعان الاستعمال العادي لا المتحايل (VPN + مسح الكوكي يمرّان). الهدف حماية تكلفة Apify/OpenRouter وليس منعًا مطلقًا. خلف Nginx/Cloudflare ضع `TRUSTED_PROXIES=*` في `.env`، وإلا سيظهر كل الزوار بنفس الـ IP فيُحجبون جميعًا بعد أول زائر.

## ملاحظات

- **مصدر البيانات أكبر خطر في المشروع:** Actors على Apify قد تتغير مخرجاتها أو تتوقف. المصادر معزولة خلف `AdSourceInterface` و`TikTokSourceInterface` لتبديلها دون لمس الباقي، و`TikTokNormalizer` يتحمل أسماء حقول مختلفة. اضبط `APIFY_TIKTOK_INPUT_TEMPLATE` إن اختلفت مدخلات الـ Actor.
- حقل «بدون حد» لعدد الإعلانات أُزيل عمدًا (حماية للتكلفة)؛ السقف 100 إعلان لكل كلمة.
- الفيديوهات لا تُحمَّل ولا تُحفظ: تُعرض عبر مشغّل تيك توك الرسمي، ويُتحقق منها بـ oEmbed من الخادم، والمحذوفة لا تظهر.
- ما ليس في هذا الـ MVP: البريد/استعادة كلمة المرور، لوحة إدارة، الدفع.
- وجود إعلان طويل التشغيل لا يعني منتجًا رابحًا؛ الواجهة تذكّر المستخدم بذلك.

## الإنتاج

`npm run build` في `frontend/` ثم قدّم `dist/` من Nginx على نفس الدومين، ووجّه `/api` و`/sanctum` إلى Laravel. اضبط `SANCTUM_STATEFUL_DOMAINS` و`SESSION_DOMAIN` و`APP_URL`، وشغّل `queue:work` تحت Supervisor.
# adscope-wall
