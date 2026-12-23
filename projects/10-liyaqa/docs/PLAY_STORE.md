# Google Play listing draft — لياقة

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** لياقة — نادٍ رياضي منظّم
- **Short description (≤80):** بطاقة عضويتك QR، احجز حصصك، وتابع تقدمك مع مدربك في ناديك
- **Category:** Health & Fitness · **Tags:** gym, membership, classes
- **Package:** `com.atya.liyaqa` · minSdk 24 · targetSdk 36

## Full description (AR)
لياقة هو تطبيق ناديك الرياضي: اعرض بطاقة عضويتك (رمز QR) على الاستقبال للدخول، واعرف حالة اشتراكك والأيام المتبقية ورصيد حصصك. احجز الحصص الجماعية (كروس فت، يوغا، زومبا…) وألغِ قبل الموعد بساعتين ليعود رصيدك. تابع وزنك ونسبة الدهون برسم بياني من قياسات مدربك، واطلع على برنامج تمارينك.
لموظفي الاستقبال: ماسح دخول سريع يعمل حتى بدون إنترنت، يعطي قراراً فورياً أخضر أو أحمر مع السبب.
للمدربين: متدربوك، قياساتهم، برامجهم، وتسجيل حضور حصصك.
يعمل مع الأندية المشتركة في نظام لياقة.

## Full description (EN)
Liyaqa is your gym's app: show your membership QR at reception, see your subscription, days left and class credits, book group classes and cancel up to 2 hours before to get the credit back, and follow your weight and body-fat progress from your trainer's measurements. Reception gets an offline-capable door scanner with an instant green/red verdict; trainers get their trainees, measurements, plans and attendance.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes: name, phone number, gender, birth date (membership); optional photo uploaded by the gym |
| Health & fitness info | Yes: body measurements (weight, body fat, circumferences) entered by the trainer; optional short health note visible to the trainer |
| Location / contacts / audio | No |
| Device or other IDs | Yes: Firebase installation ID, members only, for notifications (renewal, booked classes); the notification text passes through Google Firebase and holds no health data |
| Camera | Reception/admin accounts only, to scan membership QR codes; no images stored |
| Shared with third parties | No (WhatsApp reminders are opened by the gym's reception on its own phone) |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the gym |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host at a public URL before submitting).

## Screenshots to capture (phone, 1080×1920)
1. بطاقتي (QR + days left) — `screenshots/app-member-card.png`
2. الحصص والحجز — `screenshots/app-member-classes.png`
3. نتيجة المسح أخضر/أحمر — `screenshots/app-scan-verdicts.png`
4. تقدمي (chart)
5. البحث اليدوي — `screenshots/app-reception-search.png`
6. حصص المدرب وتسجيل الحضور

## Closed testing plan
12+ testers (2 reception staff, 2 trainers, 8 members of one gym) for 14 days on a closed track before production (Google Play requirement for new personal accounts). Check: offline scanning with Wi-Fi off and sync after reconnecting, booking/cancelling around the 2-hour limit, measurement entry, Arabic/English switch.
