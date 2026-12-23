# Google Play listing draft — أكاديمية

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** أكاديمية — حضورك وشهاداتك
- **Short description (≤80):** امسح رمز الحضور، تابع جدولك وأقساطك، واحصل على شهادة قابلة للتحقق
- **Category:** Education · **Tags:** training center, attendance, certificates
- **Package:** `com.atya.academia` · minSdk 24 · targetSdk 36

## Full description (AR)
أكاديمية هو تطبيق طلاب ومدربي مراكز التدريب المشتركة في نظام أكاديمية.
للطالب: الجلسة القادمة وزر «مسح الحضور» — امسح الرمز المعروض على شاشة القاعة فيُسجَّل حضورك فوراً. تابع جدولك، ونسبة حضورك ودرجتك في كل دورة وما ينقصك للحصول على الشهادة، وأقساطك وإيصالاتك، وشهاداتك مع رابط تحقق ورقم تسلسلي يمكن مشاركته مع أي جهة عمل.
للمدرب: مجموعاتك وجلساتها، فتح الجلسة وعرض رمز QR يتجدد كل 30 ثانية بملء الشاشة، وعدّاد الحاضرين، والحضور اليدوي، وإغلاق الجلسة.
الرمز يتجدد باستمرار فلا تنفع صورته المرسلة لاحقاً — حضور موثّق وعادل للجميع.

## Full description (EN)
Academia is the student and trainer app for training centers that use the Academia system. Students scan the rotating QR on the hall screen to record attendance, follow their schedule, attendance and grade against the certificate conditions, installments and receipts, and their certificates with a shareable verification link. Trainers open sessions, show a full-screen QR that changes every 30 seconds, watch the live counter, correct attendance and close the session.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes: name and phone number (account), attendance, grades and payment records kept by the training center |
| Financial info | Installment amounts and receipts are shown; **no card or bank data** is collected by the app |
| Camera | Yes, only to scan the attendance QR; images are not stored or uploaded |
| Device or other IDs | Yes: Firebase installation ID (students), for notifications only |
| Notifications (Android 13+ permission) | Students only: sessions, and installment dates without the amount |
| Location / contacts / photos / audio | No |
| Shared with third parties | No (WhatsApp reminders are opened by the registrar on the center's own phone). Notification texts pass through Google Firebase as a service provider |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the training center |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting).
If the center accepts students under 18, review Google Play's Families policy before choosing the target audience (the app has no ads and no social features).

## Screenshots to capture (phone, 1080×1920)
1. Home: next session + big scan button
2. Scan screen with the camera frame
3. "Attendance recorded" result
4. My courses with attendance and grade meters
5. Certificates with the verify/share buttons
6. Trainer full-screen rotating QR with the counter

## Closed testing plan
12+ testers (one trainer, the registrar and students of one group) for 14 days on a closed track before production, as Google Play requires for new personal developer accounts. Check: sign-in with the password sent on WhatsApp, scanning in a real hall (lighting, distance, weak network), late scans, the trainer's manual corrections, certificate PDF sharing.
