# Apps — Portfolio Lab

مختبر مشاريع أسبوعي: كل مشروع نظام متكامل (لوحة تحكم Laravel + API + تطبيق Flutter).

A weekly lab of full-stack projects: **Laravel dashboard + REST API + Flutter Android app**.

## Structure
```
projects/
  NN-project-slug/
    backend/    # Laravel (dashboard + API)
    mobile/     # Flutter app
    README.md   # idea, features, screenshots, setup
```

## Projects
| # | Project | الفكرة | Stack | Status |
|---|---------|-------|-------|--------|
| 01 | [كفالة — Kafala](projects/01-kafala) | إدارة كفالات الأيتام مع توثيق التسليم بالفيديو | Laravel 13 · Filament 5 · Flutter 3.50 | In review ([PR #1](https://github.com/ATYA2025798/Apps/pull/1)) |
| 02 | [تكية — Takiya](projects/02-takiya) | المطابخ الخيرية وتوزيع الوجبات بـQR بدون إنترنت | Laravel 13 · Filament 5 · Flutter 3.50 | In review ([PR #2](https://github.com/ATYA2025798/Apps/pull/2)) |
| 03 | [حلقات — Halaqat](projects/03-halaqat) | حلقات التحفيظ: خريطة المصحف ومحرك المراجعة وحضور بلمسة بدون إنترنت | Laravel 13 · Filament 5 · Flutter 3.50 | Done ([PR #3](https://github.com/ATYA2025798/Apps/pull/3)) |
| 04 | [عيادتي — Eyadati](projects/04-eyadati) | مواعيد وطابور موحّد للعيادات الصغيرة: دمج عادل للمواعيد والحضور المباشر، شاشة تلفاز بنداء عربي، حجز بلا تطبيق | Laravel 13 · Filament 5 · Reverb · Flutter 3.50 | In review ([PR #4](https://github.com/ATYA2025798/Apps/pull/4)) |
| 05 | [نبض — Nabd](projects/05-nabd) | شبكة متبرعين بالدم: طلبات موثّقة من المستشفيات، توافق الفصائل والمكوّنات، أهلية حسب آخر تبرع، إشعار على دفعات وإغلاق تلقائي | Laravel 13 · Filament 5 · Flutter 3.50 | Done ([PR #5](https://github.com/ATYA2025798/Apps/pull/5)) |
| 06 | [دكاني — Dukkani](projects/06-dukkani) | نقطة بيع ودفتر ديون كقيود محاسبية يعمل بدون إنترنت: حد ائتمان برمز المالك، عملتان ₪/$، كشف حساب برابط وواتساب، ربح حقيقي | Laravel 13 · Filament 5 · Flutter 3.50 | Done ([PR #9](https://github.com/ATYA2025798/Apps/pull/9)) |
| 07 | [وصّل — Wassel](projects/07-wassel) | التوصيل المحلي: لوحة توزيع بالسحب والإفلات، تطبيق سائق يعمل بلا إنترنت مع إثبات بالصورة، رابط تتبع للزبون بلا تطبيق، تسوية نقد يومية مع السائقين والمتاجر | Laravel 13 · Filament 5 · Reverb · Flutter 3.50 | In review ([PR #10](https://github.com/ATYA2025798/Apps/pull/10)) |
| 08 | [صيانتي — Siyanati](projects/08-siyanati) | محلات صيانة الجوالات: إيصال حراري بـQR يفتح حالة الجهاز بلا تطبيق، استلام موثّق ورمز قفل مشفّر، موافقة الزبون على السعر من رابط، ضمان بالـIMEI | Laravel 13 · Filament 5 · Flutter 3.50 | In review ([PR #6](https://github.com/ATYA2025798/Apps/pull/6)) |
| 09 | [أكاديمية — Academia](projects/09-academia) | مراكز التدريب: حضور بـQR متغير موقّع يتجدد كل 30 ثانية، شهادات PDF عربية برقم تسلسلي وصفحة تحقق عامة، أقساط وتذكير واتساب | Laravel 13 · Filament 5 · Flutter 3.50 | In review ([PR #7](https://github.com/ATYA2025798/Apps/pull/7)) |
| 10 | [لياقة — Liyaqa](projects/10-liyaqa) | النادي الرياضي: دخول QR بدون إنترنت، تجميد محسوب، تذكير واتساب، حصص ومدربون | Laravel 13 · Filament 5 · Flutter 3.50 | Done ([PR #8](https://github.com/ATYA2025798/Apps/pull/8)) |
| 11 | [دوائي — Dawai](projects/11-dawai) | شبكة صيدليات: مخزون بالدفعات وصرف الأقرب انتهاءً، «وين ألاقيه؟» للمريض، تبادل الأدوية القريبة من الانتهاء | Laravel 13 · Filament 5 · Flutter 3.50 | In review ([PR #11](https://github.com/ATYA2025798/Apps/pull/11)) |
| 12 | [إعمار — I'mar](projects/12-imar) | حصر أضرار المساكن بدون إنترنت، كشف التكرار، مسار الملف من الحصر حتى التسليم، متابعة صاحب البيت | Laravel 13 · Filament 5 · Flutter 3.50 | Queued |
| 13 | [مولّدي — Muwalledi](projects/13-muwalledi) | اشتراكات المولدات والطاقة الشمسية: قراءة عداد بالصورة، فوترة أسبوعية بالكيلوواط/الأمبير، ديون وقطع، ربح حقيقي بعد الوقود | Laravel 13 · Filament 5 · Flutter 3.50 | Queued |

## Docs
- [ROADMAP.md](ROADMAP.md) — build queue and progress
- [docs/research/](docs/research/) — competitor research per app
- [docs/specs/](docs/specs/) — full specification per app
- [docs/STANDARDS.md](docs/STANDARDS.md) — shared stack and conventions
- [.claude/skills/](.claude/skills/) — agent skills used to build every app
