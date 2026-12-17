# Google Play listing draft — صيانتي (Technician)

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** صيانتي — تطبيق الفني
- **Short description (≤80):** تذاكر الصيانة حسب الأولوية: الحالة، عرض السعر، القطع والصور من جوالك
- **Category:** Business · **Tags:** repair shop, tickets, technicians
- **Package:** `com.atya.siyanati` · minSdk 24 · targetSdk 36
- **Audience:** staff of shops using Siyanati (accounts are created by the shop owner; no public sign-up).

## Full description (AR)
صيانتي هو تطبيق الفني في محلات صيانة الجوالات التي تستخدم نظام صيانتي. يعرض تذاكرك حسب الأولوية والموعد، وتفتح أي تذكرة بمسح رمز QR على إيصال الاستلام. غيّر حالة الجهاز بضغطة (فقط الانتقالات المسموحة)، أرسل عرض السعر للزبون ليوافق من رابط على جواله، أضف قطع الغيار من مخزون المحل، والتقط صور قبل وبعد الإصلاح. رمز قفل الجهاز يُخزن مشفراً ويظهر لك فقط عند الحاجة لثوانٍ ثم يختفي.

## Full description (EN)
Siyanati is the technician app for phone repair shops running the Siyanati system: your tickets by priority and due time, open a ticket by scanning the receipt QR, change status (allowed moves only), send a quote the customer approves from a link, add spare parts from the shop's stock and take before/after photos. The device lock code is stored encrypted and shown to you only for a few seconds when you need it.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Staff: name and phone (account). Customer names are shown from the shop's server, not collected by the app |
| Photos | Yes — device photos taken by the technician, uploaded to the shop's server (app functionality) |
| Location / contacts / audio | No |
| Shared with third parties | No |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the shop owner |
| Ads | No |
Camera permission: QR scanning and device photos only.
Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting).

## Screenshots to capture (phone, 1080×1920)
1. My tickets (priority colours) · 2. Ticket detail · 3. Change status sheet · 4. Send quote · 5. Add part · 6. QR scan.
Rendered drafts: `screenshots/app-*.png`.

## Closed testing plan
12+ testers (technicians and reception of 2–3 partner shops) for 14 days on a closed track, as required for new personal developer accounts. Check: sign-in, QR scan on real receipts, status flow end to end with the tracking page, photo upload on shop Wi-Fi, lock-code reveal logging.
