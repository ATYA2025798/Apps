# إعمار — I'mar · Brand guide

**Tagline:** من الحصر إلى المفتاح، ملف واحد لكل بيت · *From survey to keys: one file per home*

## الشخصية · Personality
صلب (solid) · أمين (trustworthy) · مُتفائل (hopeful). Terracotta brick + sand roof: the material of the homes being rebuilt, not the colors of disaster.

## الشعار · Logo
- `logo-mark.svg` — لبنات متراصة بنمط جدار حقيقي (صفوف متناوبة) مع فتحة باب، تحت سقف مائل رملي، داخل مربع طوبي مستدير. يُقرأ بوضوح عند 48px (`preview-mark-48.png`).
- `logo.svg` — الرمز + كلمة «إعمار» محوّلة إلى مسارات (Tajawal ExtraBold، عبر HarfBuzz) فلا تعتمد على وجود الخط. `logo-on-dark.svg` للخلفيات الداكنة.
- `icon-foreground.svg` / `app-icon-foreground-432.png` — طبقة أمامية لأيقونة Android التكيفية داخل منطقة الأمان 66%. الخلفية = primary.
- `app-icon-1024.png` — الأيقونة الكاملة.
- **لا:** لا تمدد الشعار، لا تغير ألوانه، لا تضعه على صور مزدحمة، لا تضف ظلالاً أو تدرجات.

جميع الملفات تُولَّد من `scripts/build_brand.py` (`python3 brand/scripts/build_brand.py brand/fonts/Tajawal-ExtraBold.ttf`؛ يتطلب uharfbuzz و fonttools و rsvg-convert).

## الألوان · Colors
| Token | Hex | الاستخدام |
|---|---|---|
| primary | `#9A3412` | أزرار رئيسية، شريط التطبيق، الروابط |
| onPrimary | `#FFFFFF` | نص فوق primary |
| accent | `#FBBF24` | السقف في الشعار، إبرازات، شارات الانتباه (نص داكن فوقه) |
| ink / onSurface | `#1C1917` | النص الأساسي |
| cement / muted | `#57534E` | نص ثانوي، حدود |
| surface | `#FAFAF9` | الخلفية الفاتحة |
| surfaceDark | `#151210` | الخلفية الداكنة |
| success / warning / danger / info | `#15803D` / `#B45309` / `#B91C1C` / `#1D4ED8` | الحالات |

**ألوان درجة الضرر** (الخريطة والشارات): total `#7F1D1D` · severe `#C2410C` · partial `#A16207` · minor `#4D7C0F` · none `#15803D`. تُرافق دائماً بالنص (كلي/بليغ/جزئي/طفيف/لا ضرر) وليس اللون وحده.

**ألوان المراحل:** surveyed `#57534E` · verified `#1D4ED8` · approved `#6D28D9` · funded `#0F766E` · in_progress `#B45309` · handed_over `#15803D` · closed `#44403C`.

Primary scale (OKLCH, base at 700): 50 `#FFECDF` · 100 `#FFE0D4` · 200 `#FFC1A8` · 300 `#FF9B79` · 400 `#EF8161` · 500 `#D46849` · 600 `#B85030` · 700 `#9A3412` · 800 `#831D00` · 900 `#6C0000`.

### التباين · Contrast (WCAG AA)
كل الأزواج المستخدمة للنص ≥ 4.5:1 — التفاصيل في [`contrast.md`](contrast.md).

## الخط · Typography
**Tajawal** (SIL OFL 1.1 — `fonts/OFL-Tajawal.txt`) بأوزان 400 / 500 / 700 / 800، مدموجة من مجموعات arabic + latin في `@fontsource/tajawal`.
| الدور | الوزن | الحجم (تطبيق) |
|---|---|---|
| Display | 800 | 28 |
| Title | 700 | 20 |
| Label | 500 | 14 |
| Body | 400 | 15 |

## الأيقونات · Icons
Heroicons (outline) في لوحة Filament · Material Symbols Rounded (أيقونات Material في Flutter).

## الزوايا والمسافات
radius sm 6 / md 10 / lg 16 · وحدة المسافة 4.
