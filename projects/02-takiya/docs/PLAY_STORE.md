# Google Play listing draft — تكية

> Draft only. The owner publishes; the agent never uploads to Google Play.

- **App name (≤30):** تكية — توزيع الوجبات
- **Short description (≤80) AR:** وزّع وجبات التكية بمسح بطاقة QR بلا تكرار، حتى بدون إنترنت
- **Short description EN:** Charity kitchen meal distribution by QR card, no duplicates, works offline
- **Category:** Productivity (alternative: Social) · **Tags:** charity, nonprofit
- **Package:** `com.atya.takiya` · targetSdk 36 · minSdk 24

## Full description (AR)
تكية تطبيق للمطابخ الخيرية والتكايا. الموزّع يختار نقطة التوزيع، يمسح بطاقة الأسرة فيظهر فوراً: أخضر «استلم 2 حصة» أو أحمر «استلم سابقاً». يعمل المسح بدون إنترنت ويمنع الاستلام المكرر، ثم يزامن تلقائياً، وإن سجّل جهازان الأسرة نفسها يظهر ذلك للمدير للمراجعة. المانح يرى تقارير ما موّله بالأرقام دون أي بيانات شخصية عن المستفيدين.
- مسح QR سريع وبحث يدوي
- يعمل بدون إنترنت
- الحصة حسب عدد أفراد الأسرة
- عربي بالكامل مع الإنجليزية والوضع الداكن
- الحساب يُنشأ من الجهة فقط

## Full description (EN)
Takiya is for charity kitchens. Distributors pick their point and scan a household's card: green "gets 2 portions" or red "already received". Scanning works offline and blocks duplicates; claims sync automatically and two-device conflicts go to a manager for review. Donors see anonymous reports of what they funded. Accounts are created by the organisation.

## Data safety (draft answers)
| Data | Collected | Shared | Purpose | Optional |
|---|---|---|---|---|
| Name, phone (account) | Yes | No | Account management | No |
| Household names / card numbers (stored on the distributor's device for offline scanning) | Yes (distributor role) | No | App functionality | No |
| Camera | Used to read QR codes; no images are stored or uploaded | — | App functionality | No |
| Location, contacts, photos | No | — | — | — |
- Data encrypted in transit: Yes (HTTPS in release). Users can request deletion via the organisation.

## Screenshots needed (phone, 1080×1920)
Login · اختيار النقطة · الرئيسية (الدفعة والعدادات) · الماسح (أخضر) · الماسح (أحمر) · البحث اليدوي · طابور المزامنة · تقارير المانح. Feature graphic 1024×500 from `brand/logo.svg` on `#C2410C`.

## Closed testing plan
12 testers × 14 days: 2 kitchen managers, 6 distributors across 3 points (two of them sharing a point to exercise conflicts, one with mobile data off for a full shift), 4 donors. Checklist: login, choose point, 20 scans offline then sync, a lost-card manual search, open a donor report.

Privacy policy: [`PRIVACY_POLICY.ar.md`](PRIVACY_POLICY.ar.md).
