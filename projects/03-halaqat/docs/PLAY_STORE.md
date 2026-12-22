# Google Play listing draft — حلقات

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** حلقات — متابعة التحفيظ
- **Short description (≤80):** حضور وتسميع الحلقة بلمسة، خريطة المصحف وورد المراجعة لكل طالب
- **Category:** Education · **Tags:** Quran, memorization, education
- **Package:** `com.atya.halaqat` · minSdk 24 · targetSdk 36

## Full description (AR)
حلقات تطبيق لمعلمي حلقات تحفيظ القرآن وأولياء الأمور.
للمعلم: سجّل الحضور بلمسة، وسجّل التسميع باختيار السورة والآيات فيُحسب عدد الصفحات تلقائياً، وأعطِ التقدير بالنجوم وعدد الأخطاء. يعمل بدون إنترنت ويرفع كل شيء لاحقاً.
لولي الأمر: خريطة المصحف لابنك (604 صفحة ملونة: محفوظ، مستحق المراجعة، ضعيف)، ورد المراجعة لليوم، سجل التسميع والحضور، وتنبيه عند الغياب.
محرك المراجعة يقترح الصفحات التي حان وقت مراجعتها بناءً على آخر تقدير.
يتطلب حساباً من إدارة المركز.

## Full description (EN)
Halaqat helps Quran memorization teachers and parents. Teachers mark attendance with one tap and log recitations by surah and ayah — pages are calculated automatically — with a star grade and mistake count; it works offline. Parents see a 604-page mushaf map, today's review, recitation and attendance history, and get absence alerts. An account from the center is required.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes: name, phone number (account); children's names and education records entered by the center |
| Location / contacts / photos / audio | No |
| Device or other IDs | Yes: Firebase installation ID, for notifications only |
| Shared with third parties | No. Absence notifications (with the child's name) pass through Google Firebase as a service provider |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the center |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting).
Because the app handles children's data, answer the **Families / target audience** form honestly: target audience is adults (teachers and parents); children do not sign in.

## Screenshots to capture (phone, 1080×1920)
1. Teacher circle with attendance buttons (`screenshots/app-teacher-circle.png` is a test render, recapture on a device)
2. Recitation screen with pages preview and stars
3. Student mushaf map (juz 30 expanded)
4. Today's review wird
5. Parent: my children
6. Parent: notifications

## Closed testing plan
12+ testers (teachers and parents from one center) for 14 days on a closed track before production, as Google Play requires for new personal developer accounts. Collect feedback on: attendance speed, surah picker, offline sync, map readability.
