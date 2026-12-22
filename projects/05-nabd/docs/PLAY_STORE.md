# Google Play listing draft — نبض

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** نبض — متبرعو الدم
- **Short description (≤80):** طلبات دم موثقة من المستشفيات تصلك إن كانت فصيلتك مناسبة وأنت قريب
- **Category:** Medical · **Tags:** blood donation, donors, hospital
- **Package:** `com.atya.nabd` · minSdk 24 · targetSdk 36

## Full description (AR)
نبض يوصل طلبات الدم العاجلة من المستشفيات وبنوك الدم **الموثّقة** إلى المتبرعين المناسبين فقط: من فصيلته متوافقة، وانتهت فترة انتظاره بعد آخر تبرع، ويسكن قريباً.
- سجّل بجوالك واختر فصيلتك ومدينتك.
- دائرة تعرض كم يوماً بقي حتى تستطيع التبرع مجدداً.
- الطلبات القريبة المتوافقة مع درجة الإلحاح والوحدات المتبقية والمسافة.
- اقبل الطلب، اتصل ببنك الدم، وافتح الخريطة.
- يُغلق الطلب تلقائياً عند اكتمال الوحدات فلا تذهب بلا حاجة.
- سجل تبرعاتك وشارة «حتى N أرواح».
لا نخزّن أي بيانات صحية سوى فصيلتك وتواريخ تبرعك، وموقعك تقريبي ولا يظهر لأحد.
تنبيه: نبض أداة تنسيق؛ القرار النهائي في الأهلية لبنك الدم بعد الفحص.

## Full description (EN)
Nabd delivers urgent blood requests from **verified** hospitals and blood banks only to suitable donors: compatible blood type, waiting period over, nearby. See how many days remain until you can donate again, accept a request, call the blood bank, open the map. Requests close automatically when the units are complete. We store no health data except your blood type and donation dates; your location is approximate and never shown. Nabd is a coordination tool — the blood bank makes the final eligibility decision.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Personal info | Yes: name, phone, gender, birth year, city |
| Health info | Yes, limited: blood type and donation dates (needed for matching) |
| Location | Approximate, optional, user-initiated; rounded to ~1 km; not shared |
| Shared with third parties | Hospitals see a donor's name and phone **only after the donor accepts** their request |
| Device or other IDs | Yes: Firebase installation ID, for notifications only. Notification text passes through Google Firebase |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes (contact the operator; the admin deletes the profile and disables the sign-in) |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting). Medical-category apps may need extra declarations; the app gives no medical advice.

## Screenshots to capture (phone, 1080×1920)
Already rendered drafts in `screenshots/app-*.png`: home countdown, nearby requests, request details, registration grid, donations badge. Replace with real-device captures before submitting.

## Closed testing plan
12+ testers (staff of one partner blood bank + regular donors) for 14 days on a closed track, as Google Play requires for new personal developer accounts. Check: OTP sign-in, registration, receiving a batch notification (in-app), accept → confirm-donation → auto-close, weak-connection behaviour.
