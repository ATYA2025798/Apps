# Google Play listing draft — دوائي

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** دوائي — وين ألاقي دوائي؟
- **Short description (≤80):** ابحث عن دوائك في الصيدليات القريبة، وصيدلية تصرف بدون إنترنت
- **Category:** Medical · **Tags:** pharmacy, medicine finder, inventory
- **Package:** `com.atya.dawai` · minSdk 24 · targetSdk 36

## Full description (AR)
دوائي يجمع صيدليات منطقتك في مكان واحد. اكتب اسم الدواء أو امسح باركود العلبة لترى الصيدليات التي يتوفر فيها الآن، مرتبة بالأقرب إليك، مع زر اتصال وخريطة. لا نعرض كميات ولا أسعاراً — فقط «متوفر» أو «كمية محدودة».
لم تجده؟ اطّلع على البدائل بنفس المادة الفعالة والتركيز، أو اضغط «نبّهني عند التوفر» ليصلك إشعار عند وصوله إلى صيدلية قريبة.
للصيدليات: نقطة صرف بالباركود تعمل حتى بدون إنترنت وتصرف تلقائياً من الدفعة الأقرب انتهاءً، استلام البضاعة بالتشغيلات، تنبيهات قبل انتهاء الصلاحية، وسوق تبادل مع الصيدليات الأخرى للقريب من الانتهاء بدل إتلافه.
يعمل مع الصيدليات المشتركة في شبكة دوائي. التطبيق لا يقدم استشارة طبية؛ استشر الصيدلي قبل استبدال أي دواء.

## Full description (EN)
Dawai brings the pharmacies around you together. Type a medicine name or scan the pack's barcode to see which nearby pharmacies have it now, sorted by distance, with call and map buttons — an "available / limited" indicator only, never quantities or prices. See alternatives with the same active ingredient and strength, or tap "Notify me" to be told when it arrives nearby. Pharmacies get an offline barcode POS with automatic first-expiry-first-out dispensing, lot-level receiving, expiry warnings and an exchange board for near-expiry stock. Not medical advice; ask your pharmacist before switching medicines.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes (optional patient account): name, phone number. Pharmacy staff: name, phone number |
| Location | Approximate location, optional, to sort pharmacies by distance; stored only if the user saves it in an alert |
| Health info | No diagnoses or prescriptions. Availability alerts store which medicine the user asked about |
| App activity | Search terms are logged without the user's identity (unmet-demand statistics) |
| Camera | Barcode scanning only; no images stored |
| Shared with third parties | No |
| Device or other IDs | Yes: Firebase installation ID, for notifications only. Notifications pass through Google Firebase with a generic text, never a medicine name |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, alerts in the app; account through the network |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host at a public URL before submitting).
Medical category note: the listing must state that the app does not give medical advice and that the pharmacy network is the data controller.

## Screenshots to capture (phone, 1080×1920)
1. بحث المريض — `screenshots/app-patient-search.png`
2. الصيدليات المتوفر بها + البدائل — `screenshots/app-patient-availability.png`
3. نقطة الصرف بدون إنترنت — `screenshots/app-dispense.png`
4. إتمام الصرف بترتيب FEFO — `screenshots/app-checkout-fefo.png`
5. تنبيهات الصلاحية
6. سوق التبادل

## Closed testing plan
12+ testers (3 pharmacies: an owner and a pharmacist each, plus 6 patients) for 14 days on a closed track before production (Google Play requirement for new personal accounts). Check: dispensing with Wi-Fi off and sync after reconnecting (no duplicates, conflicts visible to the owner), FEFO on two lots of the same medicine, a full exchange cycle between two of the pharmacies, a patient alert firing once after a receipt, Arabic/English switch.
