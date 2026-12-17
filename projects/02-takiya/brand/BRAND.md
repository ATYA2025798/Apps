# هوية تكية — Takiya Brand

**الشخصية:** دافئة · كريمة · منظّمة (Warm · Generous · Organised)
**الشعار اللفظي:** «وجبة لكل بيت… بلا تكرار ولا انتظار» — *A meal for every home — no duplicates, no queues.*

## الشعار
- `logo.svg`: قِدر تتصاعد منه نجمة بخار على شكل قلب + كلمة «تكية» محوّلة إلى مسارات من خط Tajawal Bold (HarfBuzz).
- `logo-on-dark.svg` للنسخة البيضاء، `logo-mark.svg` للعلامة وحدها (تُقرأ عند 48px).
- `app-icon-1024.png` و`app-icon-foreground-432.png` (أيقونة Android التكيفية داخل منطقة الأمان 66%).
- إعادة التوليد: `python3 brand/scripts/build_brand.py brand/fonts/Tajawal-Bold.ttf`.

**افعل:** مسافة حول الشعار بارتفاع القلب · النسخة البيضاء على البرتقالي أو الداكن. **لا تفعل:** تغيير الألوان · إضافة ظلال أو تدرجات · مطّ الشعار.

## الألوان
| الرمز | Hex | الاستخدام |
|---|---|---|
| primary | `#C2410C` | الأزرار، العناوين، شريط التطبيق |
| accent | `#92400E` | القلب، الشارات، نص ثانوي مميز |
| surface | `#FFF7ED` | الخلفية |
| surfaceDark | `#1A0F0A` | خلفية الوضع الداكن |
| onSurface / muted | `#2A1A12` / `#6B5B52` | النص الأساسي / الثانوي |
| success / warning / danger / info | `#15803D` / `#A16207` / `#9F1239` / `#1D4ED8` | الحالات — الخطر بلون عنابي مختلف عن البرتقالي الأساسي، وتُرفق دائماً بأيقونة ونص |

سلم الأساسي (OKLCH) في `tokens.json → color.primaryScale`.

### التباين (WCAG AA)
| Pair | Ratio | AA text (4.5) |
|---|---|---|
| onPrimary on primary `#FFFFFF`/`#C2410C` | 5.18:1 | ✔ |
| primary on surface `#C2410C`/`#FFF7ED` | 4.88:1 | ✔ |
| onSurface on surface `#2A1A12`/`#FFF7ED` | 15.76:1 | ✔ |
| onAccent on accent `#FFFFFF`/`#92400E` | 7.09:1 | ✔ |
| muted on surface `#6B5B52`/`#FFF7ED` | 6.10:1 | ✔ |
| onSurfaceDark on surfaceDark `#F5E9E0`/`#1A0F0A` | 15.77:1 | ✔ |
| primary-300 on surfaceDark `#FF8E62`/`#1A0F0A` | 8.33:1 | ✔ |
| white on success `#FFFFFF`/`#15803D` | 5.02:1 | ✔ |
| white on warning `#FFFFFF`/`#A16207` | 4.92:1 | ✔ |
| white on danger `#FFFFFF`/`#9F1239` | 8.02:1 | ✔ |
| white on info `#FFFFFF`/`#1D4ED8` | 6.70:1 | ✔ |
| accent on surface `#92400E`/`#FFF7ED` | 6.68:1 | ✔ |

## الخطوط
Tajawal (رخصة OFL — `fonts/OFL.txt`): Display 32/ExtraBold · Headline 24/Bold · Title 18/Bold · Body 15/Regular (ارتفاع سطر 1.6) · Label 13/Medium.

## الزوايا والمسافات والأيقونات
radius: 8 / 12 / 20 · وحدة المسافة 4px · Heroicons في Filament · Material Symbols Rounded في Flutter.
