# Google Play listing draft — كفالة

> Draft only. The owner publishes; the agent never uploads to Google Play.

- **App name (≤30):** كفالة — توثيق تسليم الكفالات
- **Short description (≤80) AR:** وثّق تسليم كفالة اليتيم بالفيديو وأرسل الدليل للكافل حتى بدون إنترنت
- **Short description EN:** Document orphan sponsorship hand-overs with video, even offline
- **Category:** Social (alternative: Productivity) · **Tags:** charity, nonprofit
- **Package:** `com.atya.kafala` · targetSdk 36 · minSdk 24

## Full description (AR)
كفالة تطبيق للجمعيات التي تدير كفالات الأيتام. الوسيط الميداني يرى الكفالات المستحقة هذا الشهر، يصوّر لحظة التسليم، ويأخذ توقيع ولي الأمر على الشاشة — كل ذلك بدون إنترنت. يُرفع الفيديو تلقائياً بقطع صغيرة ويكمل من حيث انقطع. أما الكافل فيرى كفالاته وفيديوهات التسليم والإيصالات والتقارير الفصلية، مع احترام خصوصية الطفل.
- يعمل بدون إنترنت ويزامن لاحقاً
- رفع فيديو قابل للاستئناف
- عربي بالكامل مع دعم الإنجليزية والوضع الداكن
- الحساب يُنشأ من الجمعية فقط

## Full description (EN)
Kafala is for charities that run orphan sponsorships. Field agents see this month's due hand-overs, film the delivery and capture the guardian's signature — fully offline. Videos upload in small resumable chunks. Sponsors see their sponsorships, delivery videos, receipts and quarterly reports, with the child's privacy respected. Accounts are created by the organisation.

## Data safety (draft answers)
| Data | Collected | Shared | Purpose | Optional |
|---|---|---|---|---|
| Name, phone (account) | Yes | No | Account management | No |
| Photos and videos (delivery proof) | Yes (agent role) | Shared with the sponsor of that child only | App functionality | No (agent) |
| Signature image | Yes (agent role) | No | App functionality | No |
| Device or other IDs (Firebase installation ID) | Yes (sponsor role) | No (processed by Google Firebase to deliver notifications) | App functionality | Yes (notifications can be refused) |
| Approximate/precise location | No (field exists in API, not used by the app yet) | — | — | — |
- Data encrypted in transit: Yes (HTTPS in release). Users can request deletion: Yes, via the organisation.

## Screenshots needed (phone, 1080×1920)
Login · مستحقات الشهر · تصوير التسليم (عداد الوقت) · توقيع ولي الأمر · طابور الرفع · كفالاتي · خط التسليمات مع الفيديو · الإيصالات. Feature graphic 1024×500 from `brand/logo.svg` on `#0F766E`.

## Closed testing plan
12 testers × 14 days (Play requirement for new personal accounts): 2 officers, 4 field agents in different areas (weak-network scenario), 6 sponsors abroad. Checklist per tester: login, one delivery offline then online, watch a video, open a receipt; collect feedback in a shared sheet.

Privacy policy: [`PRIVACY_POLICY.ar.md`](PRIVACY_POLICY.ar.md).
