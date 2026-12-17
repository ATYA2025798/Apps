# هوية كفالة — Kafala Brand

**الشخصية:** موثوقة · رحيمة · شفافة (Trustworthy · Compassionate · Transparent)
**الشعار اللفظي:** «كفالتك وصلت… وهذا هو الدليل» — *Your sponsorship arrived — here is the proof.*

## الشعار
- `logo.svg`: العلامة + كلمة «كفالة» (محوّلة إلى مسارات من خط IBM Plex Sans Arabic Bold عبر HarfBuzz، فلا تحتاج الخط عند العرض).
- `logo-on-dark.svg`: نسخة بيضاء للخلفيات الداكنة.
- `logo-mark.svg`: العلامة وحدها (128×128) — يدان مفتوحتان تحيطان بنجمة صغيرة. تُقرأ بوضوح عند 48px.
- `app-icon-1024.png` (خلفية كريمية) و`app-icon-foreground-432.png` (أيقونة Android التكيفية، داخل منطقة الأمان 66%).
- إعادة التوليد: `python3 brand/scripts/build_brand.py brand/fonts/IBMPlexSansArabic-Bold.ttf` (يحتاج `uharfbuzz fonttools` و`rsvg-convert`).

**افعل:** اترك مسافة حول الشعار تساوي ارتفاع النجمة · استخدم النسخة البيضاء على الأخضر أو الداكن.
**لا تفعل:** لا تغيّر ألوان العلامة · لا تضف ظلالاً أو تدرجات · لا تمدّ الشعار أفقياً · لا تضع النجمة الذهبية على خلفية فاتحة بنص صغير (تباين 2.17).

## الألوان
| الرمز | Hex | الاستخدام |
|---|---|---|
| primary | `#0F766E` | الأزرار، الروابط، العناوين، شريط التطبيق |
| accent | `#D4A72C` | النجمة، الشارات، التمييز (ليس لنص صغير على الكريمي) |
| surface | `#FFFBF2` | خلفية التطبيق والصفحات العامة |
| surfaceDark | `#0B1412` | خلفية الوضع الداكن |
| onSurface | `#1C2422` | النص الأساسي |
| muted | `#5B6B68` | النص الثانوي |
| success / warning / danger / info | `#15803D` / `#B45309` / `#B91C1C` / `#1D4ED8` | الحالات — بعيدة بصرياً عن الأخضر المزرق الأساسي، وتُرفق دائماً بأيقونة ونص |

سلم الأساسي (OKLCH) في `tokens.json → color.primaryScale` (50–900، و700 = الأساسي).

### التباين (WCAG AA)
| Pair | Ratio | AA text (4.5) |
|---|---|---|
| onPrimary on primary `#FFFFFF`/`#0F766E` | 5.47:1 | ✔ |
| primary on surface `#0F766E`/`#FFFBF2` | 5.30:1 | ✔ |
| onSurface on surface `#1C2422`/`#FFFBF2` | 15.35:1 | ✔ |
| onAccent on accent `#1A1A1A`/`#D4A72C` | 7.76:1 | ✔ |
| muted on surface `#5B6B68`/`#FFFBF2` | 5.43:1 | ✔ |
| onSurfaceDark on surfaceDark `#E8F0EE`/`#0B1412` | 16.14:1 | ✔ |
| primary-300 on surfaceDark `#75CDC3`/`#0B1412` | 10.04:1 | ✔ |
| white on success `#FFFFFF`/`#15803D` | 5.02:1 | ✔ |
| white on warning `#FFFFFF`/`#B45309` | 5.02:1 | ✔ |
| white on danger `#FFFFFF`/`#B91C1C` | 6.47:1 | ✔ |
| white on info `#FFFFFF`/`#1D4ED8` | 6.70:1 | ✔ |
| accent on surface (decorative only) `#D4A72C`/`#FFFBF2` | 2.17:1 | ✘ (large/decorative only) |

## الخطوط
IBM Plex Sans Arabic (رخصة OFL — `fonts/OFL.txt`) للعربية والإنجليزية معاً.
| المستوى | الحجم/الوزن |
|---|---|
| Display | 32 / Bold |
| Headline | 24 / SemiBold |
| Title | 18 / SemiBold |
| Body | 15 / Regular (ارتفاع سطر 1.6 للعربية) |
| Label | 13 / Medium |

## الزوايا والمسافات
radius: sm 8 · md 12 · lg 20 — وحدة المسافة 4px.

## الأيقونات
Heroicons (outline) في لوحة Filament · Material Symbols Rounded في Flutter.
