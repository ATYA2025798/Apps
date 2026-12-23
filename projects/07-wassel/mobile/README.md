# وصّل — تطبيق السائق (Flutter)

تطبيق Android للسائق: طلباتي، تغيير الحالة بخطوات، إثبات التسليم بالكاميرا، تعذّر التسليم بسبب من قائمة، عهدتي اليوم، السجل.
يعمل بدون إنترنت: كل خطوة تُحفظ في صندوق صادر (Drift) وتُرسل بالترتيب عند عودة الاتصال، والخادم لا يكررها (`client_uuid`).

## التشغيل
```bash
flutter pub get
dart run build_runner build --delete-conflicting-outputs   # Drift (app_database.g.dart is committed)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1    # Android emulator → local backend
```
حساب تجريبي للسائق: `0590000004` / `password`.

## الاختبارات
```bash
flutter analyze      # 0 issues
flutter test         # 52 tests: models, outbox sync, location tracker, login + driver flows, phone notifications
```

## البنية
```
lib/core/       theme (from brand/tokens.json), router (go_router), network (dio + retry), db (Drift: cached_orders + outbox),
                sync (SyncService), location (LocationTracker + GeolocatorSource), l10n (ar default, en), widgets
lib/features/   auth · orders (list, detail, deliver, fail) · custody (عهدتي) · history (السجل)
```
- **التتبع (خصوصية):** `LocationTracker` يبدأ فقط عندما يكون لدى السائق طلب "في الطريق"، يرسل كل 30 ثانية، ويتوقف فور انتهاء الطلب
  أو عندما يرد الخادم 409 (`tracking=false`). أثناء المشاركة يظهر إشعار ثابت (foreground service) — لا يوجد إذن موقع في الخلفية.
- **الإشعارات** (`lib/core/push`): يرن الجوال عند تعيين طلب أو سحبه أو إلغائه، بعد إضافة حساب Firebase: `../docs/PUSH.ar.md`. بدونه يُبنى التطبيق ويعمل كالمعتاد.
- **الصادر:** خطوة مرفوضة من الخادم (مثلاً سحب الموزع الطلب) تظهر في بطاقة "تغييرات لم يقبلها الخادم" ولا تُعاد.

## الإصدار
`applicationId com.atya.wassel`, `minSdk 24`, `targetSdk 36`. التوقيع يُقرأ من `android/key.properties` (غير مرفوع)؛ بدونه يُستخدم مفتاح debug.
```bash
flutter build appbundle --release --dart-define=API_BASE_URL=https://your-domain/api/v1
```
