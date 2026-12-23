# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl, gd), Composer 2, Flutter 3.50 stable. Docker optional. `poppler-utils` (pdftotext/pdffonts/pdfinfo) is used by one PDF acceptance test; it is skipped when missing.

## Backend (SQLite, fastest — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # 12 courses, 15 groups, 250 students, attendance, grades, 80 certificates (~5 s)
php artisan filament:assets
php artisan storage:link
php artisan serve                 # http://localhost:8000/admin · http://localhost:8000/courses
```
The demo data is built relative to the day you run the seeder (finished, running and upcoming groups; the demo trainer has a session **today**). Re-run `php artisan migrate:fresh --seed` on another day to get a fresh "today".

## Backend (Docker, MySQL 8)
```bash
cd backend && cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
لم يُجرب Docker في بيئة البناء (لا يوجد Docker daemon).

## Environment variables (academia-specific)
| Variable | Default | Meaning |
|---|---|---|
| `ACADEMIA_NAME` | أكاديمية التدريب | Academy name on certificates, public pages and WhatsApp messages |
| `ACADEMIA_QR_SECRET` | derived from `APP_KEY` | HMAC key for attendance QR payloads (rotate = all screens refresh within 30 s) |
| `ACADEMIA_QR_ROTATE` | 30 | Seconds between payloads on the hall screen |
| `ACADEMIA_QR_TTL` | 45 | Validity of one payload (rotation + grace for slow networks) |
| `ACADEMIA_LATE_AFTER` | 15 | Minutes after the start when a scan counts as "late" |
| `ACADEMIA_FX_USD` / `ACADEMIA_FX_JOD` | 3.65 / 5.15 | Rate to ILS snapshotted on each payment (dashboard revenue) |

## Useful commands
| Command | What |
|---|---|
| `php artisan test` | 183 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |
| `php artisan schedule:work` | reminders and queued phone notifications (Docker runs it already); needs the Firebase file, see `PUSH.ar.md` |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file (also served at `/docs/api`) |
| `python3 ../brand/scripts/build_brand.py ../brand/fonts/IBMPlexSansArabic-Bold.ttf` | rebuild logo, icons, tokens |
| `python3 ../brand/scripts/amiri_for_mpdf.py ../brand/fonts/Amiri-Regular.ttf public/fonts/AmiriPdf-Regular.ttf` | rebuild the mPDF-compatible Amiri (same for Bold) |

## Demo accounts (password `password`)
| Phone | Role | Notes |
|---|---|---|
| 0590000001 | admin | everything |
| 0590000002 | registrar | enrollments, installments, certificates |
| 0590000003 | trainer (م. سامي الحلبي) | teaches a running group with a session today and a finished group |
| 0590000004 | student | enrolled in that running group (2nd installment due in 2 days), has a certificate from a finished group, and is enrolled in an upcoming group |

Other trainers: 0569100001 … 0569100005. Seeded students with an app login use their own phone + `password`.

## Try the attendance flow end-to-end
1. Sign in to `/admin` as the trainer → «الحضور المباشر» → «فتح الجلسة» → «ملء الشاشة» (or open the session in the app → «عرض رمز QR»).
2. Sign in to the app as the student → «مسح الحضور» → scan the screen. The counter on the screen increases.
3. Close the session → everyone else is marked absent.

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
```
On a real phone use the computer's LAN IP, e.g. `http://192.168.1.20:8000/api/v1`, and run `php artisan serve --host 0.0.0.0`.
لم يُشغَّل التطبيق على جهاز أو محاكٍ في بيئة البناء (لا Android SDK)؛ الكاميرا والمسح الفعلي غير مجرَّبين، بينما منطق المسح مختبر بماسح وهمي.
