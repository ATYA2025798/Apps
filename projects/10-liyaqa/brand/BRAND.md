# لياقة — Liyaqa · دليل الهوية

## الشخصية
**حيوي · منضبط · قوي.** نادٍ يعرف أعضاءه بالاسم، والباب يقول «أهلاً» أو «لا» بوضوح.

## الشعار
- **العلامة:** قضيب دمبل مرسوم كحرف «ل»: الساق يمين، والقوس يلتف يساراً ثم يصعد، وعلى طرفي القضيب أقراص أوزان ليمونية بحدّ فحمي وطوق فحمي.
- ملفات: `logo.svg` (علامة + كلمة «لياقة» محوّلة إلى مسارات من خط Cairo ExtraBold) · `logo-on-dark.svg` · `logo-mark.svg` (مربع، يُقرأ عند 48px — انظر `preview-mark-48.png`) · `icon-foreground.svg` (أيقونة Android التكيفية داخل منطقة الأمان 66%) · `icon-full.svg` / `app-icon-1024.png`.
- يُولَّد كل شيء من `scripts/build_brand.py` (يتطلب `uharfbuzz`, `fonttools`, `rsvg-convert`).
- **لا:** تدوير العلامة، تغيير ألوان الأقراص، وضعها على خلفية خضراء (يضيع القضيب)، إضافة ظلال أو تدرجات.

## الألوان (`tokens.json` هو المرجع)
| الرمز | Hex | الاستخدام |
|---|---|---|
| primary | `#15803D` | الأزرار الرئيسية، الشريط، حالة «مسموح» |
| accent | `#A3E635` | أقراص الشعار، شارات وتمييز على الخلفيات الداكنة فقط (لا نص ليموني على فاتح) |
| ink | `#111827` | النص الأساسي، النص فوق الليموني |
| surface | `#F7FEE7` | خلفية التطبيق الفاتحة |
| surfaceDark | `#0B1210` | خلفية الوضع الداكن |
| success / warning / danger / info | `#047857` / `#B45309` / `#B91C1C` / `#1D4ED8` | الحالات |
| subscription.* | active أخضر · frozen أزرق · expired برتقالي · cancelled رمادي | شارات الاشتراك |
| checkin.allowed / denied | `#15803D` / `#B91C1C` | شاشة الماسح بملء الشاشة (دائماً مع أيقونة ونص، لا لون وحده) |

`success` أغمق من primary عمداً حتى لا تختلط الحالة بلون العلامة.

### التباين (WCAG AA)
| Pair | Ratio | AA text (4.5) |
|---|---|---|
| onPrimary on primary `#FFFFFF`/`#15803D` | 5.02:1 | ✔ |
| primary on surface `#15803D`/`#F7FEE7` | 4.84:1 | ✔ |
| onSurface on surface `#111827`/`#F7FEE7` | 17.14:1 | ✔ |
| onAccent on accent `#111827`/`#A3E635` | 11.77:1 | ✔ |
| muted on surface `#4B5563`/`#F7FEE7` | 7.30:1 | ✔ |
| onSurfaceDark on surfaceDark `#ECFCCB`/`#0B1210` | 17.46:1 | ✔ |
| primary-300 on surfaceDark `#74D38B`/`#0B1210` | 10.32:1 | ✔ |
| white on success `#FFFFFF`/`#047857` | 5.48:1 | ✔ |
| white on warning `#FFFFFF`/`#B45309` | 5.02:1 | ✔ |
| white on danger `#FFFFFF`/`#B91C1C` | 6.47:1 | ✔ |
| white on info `#FFFFFF`/`#1D4ED8` | 6.70:1 | ✔ |
| accent on surfaceDark `#A3E635`/`#0B1210` | 12.57:1 | ✔ |
| accent on surface (decorative) `#A3E635`/`#F7FEE7` | 1.46:1 | ✘ (large/decorative only) |
| ink on accent (plates, chips) `#111827`/`#A3E635` | 11.77:1 | ✔ |
| white on checkin.denied `#FFFFFF`/`#B91C1C` | 6.47:1 | ✔ |

## الخط
**Cairo** (SIL OFL 1.1 — `fonts/OFL-Cairo.txt`) للعربية واللاتينية. الملفات TTF مدمجة من حزم `@fontsource/cairo` (arabic + latin) عبر fontTools.
| المستوى | الوزن | الحجم (تطبيق) |
|---|---|---|
| Display (أرقام البطاقة والعداد) | ExtraBold 800 | 40–56 |
| Headline | Bold 700 | 24 |
| Title | SemiBold 600 | 18 |
| Body | Regular 400 | 15 |
| Label | Medium 500 | 13 |

## الأيقونات
Heroicons (Filament) · Material Symbols Rounded / Material Icons (Flutter).

## الزوايا والمسافات
radius 8 / 12 / 20 · وحدة المسافة 4.
