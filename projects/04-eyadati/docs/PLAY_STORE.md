# Google Play listing draft — عيادتي

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** عيادتي — موعدك ودورك
- **Short description (≤80):** احجز موعدك وتابع دورك في العيادة لحظةً بلحظة دون انتظار طويل
- **Category:** Medical · **Tags:** appointments, queue, clinic
- **Package:** `com.atya.eyadati` · minSdk 24 · targetSdk 36

## Full description (AR)
عيادتي يربطك بعيادتك: احجز موعداً مع الطبيب في الوقت المتاح، وفي يوم الموعد تابع دورك من جوالك: رقمك، الرقم الحالي، كم مريضاً قبلك، والوقت التقديري. ينبّهك التطبيق عندما يقترب دورك فلا تضطر للجلوس في الصالة ساعات.
للأطباء: شاشة بسيطة بزر «التالي» لنداء المريض التالي وتسجيل من لم يحضر.
لا نطلب ولا نخزّن أي معلومات طبية — مواعيد وبيانات تواصل فقط.
تعمل مع العيادات المشتركة في نظام عيادتي.

## Full description (EN)
Eyadati connects you to your clinic: book a free slot with your doctor, and on the day follow your turn live — your number, the number being served, how many are before you and the estimated wait. The app alerts you when your turn is near. Doctors get a one-button "Next" screen. No medical information is requested or stored.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes: name and phone number (account and bookings) |
| Health info | **No** — appointment times only, no medical records |
| Location / contacts / photos / audio | No |
| Shared with third parties | No (WhatsApp reminders are opened by the clinic's reception on its own phone) |
| Device or other IDs | Yes: Firebase installation ID, for notifications only. Notification text passes through Google Firebase |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the clinic |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting).
Medical category apps may need extra declarations; the app gives no medical advice.

## Screenshots to capture (phone, 1080×1920)
1. My turn (big number, before you, ETA)
2. "Your turn is near" alert
3. Choose a doctor
4. Choose a time
5. My appointments
6. Doctor screen with the big Next button

## Closed testing plan
12+ testers (reception, two doctors and regular patients of one clinic) for 14 days on a closed track before production, as Google Play requires for new personal developer accounts. Check: OTP sign-in, booking, live ticket updates on weak connections, doctor Next flow.
