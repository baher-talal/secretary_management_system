# تشغيل النظام على السيرفر المحلي للشركة (الشبكة الداخلية)

النظام بيشتغل على **سيرفر واحد جوه شبكة الشركة**. الموظفين محتاجين **متصفح** بس (Chrome / Edge / Firefox) على الكمبيوتر أو الموبايل. مفيش حاجة بتتحمّل من الإنترنت (Bootstrap والأيقونات والتقويم والرسوم كلها ملفات محلية)، فالنظام يفضل شغال حتى لو الإنترنت فصل.

```
 كمبيوترات / موبايلات الموظفين ──(شبكة الشركة أو الواي فاي)──►  السيرفر (ويب سيرفر + PHP + MySQL)
        المتصفح: http://secretary.company.local                  └─ ملفات المشروع، قاعدة البيانات، الملفات المرفوعة، النسخ الاحتياطية
```

## 1. حدّد عنوان السيرفر

| الخيار | الطريقة | ملاحظات |
|---|---|---|
| **عنوان IP** | اديّ السيرفر **IP ثابت** (Static أو حجز في DHCP بالراوتر) مثلًا `192.168.1.50`، والموظفين يفتحوا `http://192.168.1.50` | الأبسط. ما تستخدمش عنوان بيتغيّر. |
| **اسم على DNS الشركة** | سجّل `A record`: `secretary.company.local ← 192.168.1.50` في DNS الشركة / Active Directory / DNS الراوتر | الأفضل: الموظفين يحفظوا اسم. |
| **ملف hosts** | على كل جهاز أضف السطر `192.168.1.50  secretary.company.local` في `C:\Windows\System32\drivers\etc\hosts` | لو مفيش DNS. |

اكتب العنوان اللي اخترته في `.env` كده: `APP_URL=http://secretary.company.local`. ده بيتستخدم في الروابط اللي بتتولّد من المهام المجدولة (التذكيرات)، فلازم يكون هو العنوان الفعلي اللي الموظفين بيفتحوه.

## 2. تثبيت البرامج على السيرفر

**سيرفر Windows (الأسهل: Laragon)** — نزّل *Laragon Full* (فيه Apache وPHP 8.2 وMySQL وComposer). فعّل إضافات PHP: `mbstring, openssl, pdo_mysql, zip, fileinfo, xml, curl, intl` (غالبًا مفعّلة).

**سيرفر Ubuntu** — شغّل `deploy/linux/install-ubuntu.sh` (بيثبّت Nginx وPHP 8.2 وMySQL وComposer وبيعمل قاعدة البيانات). اقراه الأول وغيّر كلمة سر قاعدة البيانات.

المتطلبات: PHP **8.2 أو أحدث**، MySQL 8 / MariaDB 10.6+ (أو SQLite لتجربة صغيرة)، إضافات `mbstring xml zip curl pdo_mysql fileinfo openssl`.

## 3. ارفع المشروع على السيرفر

1. انسخ مجلد المشروع إلى `C:\laragon\www\secretary` (ويندوز) أو `/var/www/secretary` (لينكس).
2. داخل المجلد نفّذ:
   ```
   composer install --no-dev --optimize-autoloader     (محتاج إنترنت مرة واحدة؛ أو انسخ مجلد vendor من جهاز آخر)
   copy .env.example .env                              (لينكس: cp .env.example .env)
   ```
3. عدّل `.env`: `APP_URL` و`DB_*` (أنشئ قاعدة بيانات فاضية الأول مثلًا `secretary`)، وسيب `APP_ENV=production` و`APP_DEBUG=false`.
4. ```
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. لينكس فقط: `chown -R www-data:www-data storage bootstrap/cache`.

أول دخول: رقم الموظف **`10000`** وكلمة المرور **`admin`** ← غيّر كلمة المرور فورًا (المستخدمون ← تعديل).

## 4. إعداد الويب سيرفر

الـ document root **لازم يكون مجلد `public`**.

- Apache: استخدم `deploy/apache/secretary.conf` (عدّل المسارات، `AllowOverride All`، فعّل `mod_rewrite`) وأعد تشغيل Apache.
- Nginx: استخدم `deploy/nginx/secretary.conf` ثم `nginx -t && systemctl reload nginx`.
- رفع الملفات: في `php.ini` اضبط `upload_max_filesize = 20M` و`post_max_size = 25M`.

ممكن تستخدم `php artisan serve --host=0.0.0.0 --port=8080` **للتجربة السريعة فقط** (`deploy/windows/quick-start-server.bat`) ومش للاستخدام اليومي.

## 5. إزاي الأجهزة التانية توصل للسيرفر

1. **الجدار الناري (Firewall) على السيرفر** — اسمح بالمنفذ TCP 80 الداخل **من الشبكة الداخلية فقط**.
   - ويندوز: شغّل `deploy/windows/open-firewall.bat` كـ Administrator (للشبكات Domain/Private فقط).
   - أوبونتو: `sudo ufw allow from 192.168.1.0/24 to any port 80 proto tcp`
2. **اختبر من السيرفر نفسه:** افتح `http://localhost/up` ← لازم تظهر صفحة OK.
3. **اختبر من جهاز تاني:** `ping 192.168.1.50` ثم افتح `http://192.168.1.50/up` ثم `http://secretary.company.local`.
4. **الموبايلات:** لازم تكون على واي فاي الشركة (مش شبكة الضيوف اللي بتعزل الأجهزة) أو توصل عن طريق VLAN/VPN حسب إعداداتكم.
5. **ما تنشرش السيرفر على الإنترنت أبدًا** (ممنوع Port-forwarding في الراوتر). لو الموظفين محتاجين يدخلوا من البيت استخدموا VPN.

## 6. المهام المجدولة (التذكيرات + النسخ الاحتياطي اليومي)

النظام محتاج مجدول واحد شغّال **كل دقيقة**:

- لينكس: انسخ `deploy/linux/secretary-cron` إلى `/etc/cron.d/secretary`.
- ويندوز: عدّل المسارات في `deploy/windows/run-scheduler.bat` ثم شغّل `deploy/windows/create-scheduler-task.bat` كـ Administrator.

بدونه **مفيش تذكيرات للمواعيد والمهام ومفيش نسخ احتياطي تلقائي**. بعد دقايق راجع `storage/logs/scheduler.log` (ويندوز).

## 7. النسخ الاحتياطي (مهم جدًا)

- النسخة اليومية بتتاخد مرتين في اليوم في المواعيد اللي في `SECRETARY_BACKUP_TIMES` (الافتراضي `08:00,16:00`) وفيها قاعدة البيانات **والملفات المرفوعة**. لتغيير المواعيد عدّل `SECRETARY_BACKUP_TIMES` في `.env` (مواعيد مفصولة بفاصلة، بصيغة 24 ساعة) — الجدولة في `routes/console.php` والمفتاح في `config/secretary.php` (`backup_times`).
- اضبط `SECRETARY_BACKUP_PATH` على **قرص تاني أو مجلد شبكة** (مثلًا `D:\Backups\secretary` أو `/mnt/nas/secretary`) مش نفس قرص السيرفر.
- نسخة يدوية / تنزيل / حذف: من قائمة **النسخ الاحتياطي** (للمدير) أو `php artisan secretary:backup`.
- الاستعادة (بتستبدل **كل** البيانات الحالية): `php artisan secretary:restore backup-YYYYMMDD-HHMMSS.zip`
- **جرّب الاستعادة** على جهاز تاني مرة واحدة على الأقل. وانسخ النسخ بعيد عن السيرفر بانتظام (USB / NAS / سحابة) — نسخة على نفس القرص مش بتحميك لو القرص باظ.

## 8. HTTPS داخل الشبكة (اختياري)

HTTP العادي مقبول جوه شبكة مكتب مقفولة. لو عايز HTTPS: أنشئ شهادة للاسم `secretary.company.local` من الـ CA الداخلي عندكم (أو `mkcert`)، وفعّلها في Apache/Nginx، واضبط `APP_URL=https://secretary.company.local` و`SESSION_SECURE_COOKIE=true`، وثبّت شهادة الـ CA على الأجهزة.

## 9. قائمة الأمان

- [ ] تغيير كلمة مرور المدير، وحساب مدير مستقل لكل مسؤول.
- [ ] `APP_DEBUG=false` و`APP_ENV=production`.
- [ ] مستخدم قاعدة البيانات **مش** `root` وكلمة سر قوية.
- [ ] الجدار الناري محصور على الشبكة الداخلية، ولا Port-forwarding في الراوتر.
- [ ] النسخ الاحتياطية على قرص تاني + منسوخة خارج السيرفر، والاستعادة متجرّبة.
- [ ] تحديث ويندوز/لينكس وPHP وMySQL بانتظام.
- [ ] أقل عدد من الناس عندهم صلاحيات **النسخ الاحتياطي** و**الأدوار** و**الإدارات** و**المستخدمون ← منح الصلاحيات**.

## 10. تحديث النظام لنسخة جديدة

1. خد نسخة احتياطية (صفحة النسخ الاحتياطي).
2. استبدل ملفات المشروع بالنسخة الجديدة. **احتفظ** بـ `.env` و`storage/` و`vendor/` (واحذف الملفات اللي اتشالت من النسخة الجديدة — ما تنسخش فوق القديم بس).
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan migrate --force` ثم `php artisan db:seed --force`
5. `php artisan optimize:clear` ثم `php artisan config:cache && php artisan route:cache && php artisan view:cache`

## 11. حل المشاكل

| المشكلة | افحص |
|---|---|
| شغّال على السيرفر ومش من أجهزة تانية | قاعدة الجدار الناري؛ السيرفر مربوط على عنوان الشبكة (مش 127.0.0.1 بس)؛ الـ IP/الاسم صح؛ الجهاز والسيرفر على نفس الشبكة/VLAN؛ `ping` شغّال. |
| الصفحة بتفتح بدون تنسيق/أيقونات | `APP_URL` غلط أو الـ document root مش `public`؛ امسح كاش المتصفح؛ `php artisan view:clear`. |
| `View path not found` / `Please provide a valid cache path` | المجلدات `storage/framework/{views,cache/data,sessions}` و`storage/logs` و`storage/app/private` و`bootstrap/cache` ناقصة (المجلدات الفاضية بتضيع عند النسخ/الضغط). أنشئها (ويندوز: `mkdir storage\framework\views storage\framework\cache\data storage\framework\sessions storage\logs storage\app\private bootstrap\cache`؛ لينكس: `mkdir -p storage/framework/{views,cache/data,sessions} storage/logs storage/app/private bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache`). |
| خطأ 500 | `.env` أو `APP_KEY` ناقص؛ `storage` و`bootstrap/cache` مش قابلين للكتابة؛ شوف `storage/logs`. |
| 403/404 في كل الصفحات غير `/` | `mod_rewrite` مقفول / `AllowOverride All` ناقص (Apache)؛ سطر `try_files` ناقص (Nginx). |
| الوقت متأخر 2-3 ساعات | `APP_TIMEZONE=Africa/Cairo` ثم `php artisan config:cache`؛ راجع ساعة السيرفر. |
| مفيش تذكيرات / نسخ احتياطي | المجدول (القسم 6) مش شغّال. |
| رفع الملفات بيفشل | `upload_max_filesize` و`post_max_size` و`client_max_body_size` في Nginx. |
| أزرار واتساب مش شغّالة | بتفتح واتساب على جهاز **المستخدم** — محتاج إنترنت هناك (مش على السيرفر). |
| مش قادر أدخل بعد الاستعادة | الاستعادة بتستبدل جدول المستخدمين بمستخدمي النسخة. |
