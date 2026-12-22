// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'دوائي';

  @override
  String get tagline => 'دواؤك أقرب مما تظن';

  @override
  String get actAccept => 'قبول وحجز';

  @override
  String get actCancel => 'إلغاء الطلب';

  @override
  String get actReceive => 'تم الاستلام';

  @override
  String get actReject => 'رفض';

  @override
  String get actShip => 'تم الشحن';

  @override
  String get alertCreated => 'سننبّهك عند توفره قريباً منك';

  @override
  String get alternatives => 'البدائل';

  @override
  String get alternativesHint =>
      'نفس المادة الفعالة ونفس التركيز. استشر الصيدلي قبل الاستبدال.';

  @override
  String get anywhere => 'في كل الصيدليات';

  @override
  String get arabic => 'العربية';

  @override
  String get english => 'English';

  @override
  String get available => 'متوفر';

  @override
  String get limited => 'كمية محدودة';

  @override
  String get notAvailable => 'غير متوفر';

  @override
  String get back => 'رجوع';

  @override
  String barcodeUnknown(String code) {
    return 'الباركود $code غير موجود في الكتالوج';
  }

  @override
  String get batch => 'تشغيلة';

  @override
  String get batchNo => 'رقم التشغيلة';

  @override
  String batchesCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n تشغيلة',
      few: '$n تشغيلات',
      two: 'تشغيلتان',
      one: 'تشغيلة واحدة',
    );
    return '$_temp0';
  }

  @override
  String get board => 'السوق';

  @override
  String get myOffers => 'عروضي';

  @override
  String get requests => 'الطلبات';

  @override
  String get call => 'اتصال';

  @override
  String get map => 'الخريطة';

  @override
  String get cameraError =>
      'لا يمكن فتح الكاميرا. اسمح للتطبيق باستخدامها من الإعدادات.';

  @override
  String get cancel => 'إلغاء';

  @override
  String get checkout => 'إتمام الصرف';

  @override
  String get chooseMedicine => 'اختر الدواء';

  @override
  String get clear => 'مسح';

  @override
  String get closeOffer => 'إغلاق العرض';

  @override
  String get confirmDispense => 'تأكيد الصرف';

  @override
  String get conflictNotice =>
      'قُبلت مع تعارض في المخزون، ويراجعها صاحب الصيدلية';

  @override
  String get createAccount => 'إنشاء الحساب';

  @override
  String get createPatientAccount => 'إنشاء حساب مريض';

  @override
  String get delete => 'حذف';

  @override
  String get discard => 'تجاهل';

  @override
  String get dispenseSaved => 'تم حفظ عملية الصرف';

  @override
  String get errorForbidden => 'لا تملك صلاحية لهذا الإجراء';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'لا يوجد اتصال بالخادم. حاول مرة أخرى.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String expiredAgo(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'انتهى منذ $n يوماً',
      few: 'انتهى منذ $n أيام',
      two: 'انتهى منذ يومين',
      one: 'انتهى أمس',
    );
    return '$_temp0';
  }

  @override
  String expiresIn(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'بعد $n يوماً',
      few: 'بعد $n أيام',
      two: 'بعد يومين',
      one: 'ينتهي غداً',
      zero: 'ينتهي اليوم',
    );
    return '$_temp0';
  }

  @override
  String get expiryDate => 'تاريخ الانتهاء';

  @override
  String get fefoNote => 'يُصرف أولاً ما ينتهي أولاً، تلقائياً.';

  @override
  String get forPatients => 'للمرضى';

  @override
  String foundAt(String name) {
    return 'توفر في $name';
  }

  @override
  String fromPharmacy(String name) {
    return 'من: $name';
  }

  @override
  String toPharmacy(String name) {
    return 'إلى: $name';
  }

  @override
  String get fullName => 'الاسم';

  @override
  String get guest => 'زائر';

  @override
  String get guestHint => 'تبحث دون حساب. سجّل لتفعيل «نبّهني عند التوفر».';

  @override
  String inPharmacies(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'في $n صيدلية',
      few: 'في $n صيدليات',
      two: 'في صيدليتين',
      one: 'في صيدلية واحدة',
    );
    return '$_temp0';
  }

  @override
  String inStockN(int n) {
    return 'بالمخزون: $n';
  }

  @override
  String get invalidAmount => 'مبلغ غير صالح';

  @override
  String get invalidPhone => 'رقم الجوال يجب أن يكون 05XXXXXXXX أو +970…';

  @override
  String get invalidQuantity => 'كمية غير صالحة';

  @override
  String get kindDispense => 'صرف';

  @override
  String get kindReceipt => 'استلام';

  @override
  String km(String v) {
    return '$v كم';
  }

  @override
  String get language => 'اللغة';

  @override
  String get lastSync => 'آخر مزامنة';

  @override
  String get less => 'إنقاص';

  @override
  String get locationOff => 'الموقع غير مفعّل: القائمة غير مرتبة بالمسافة.';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get loginForAlerts => 'سجّل الدخول لتصلك التنبيهات عند توفر دوائك';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get logoutStay => 'ابقَ حتى تُرسل';

  @override
  String get logoutAnyway => 'اخرج واحذفها';

  @override
  String logoutUnsent(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n عملية',
      few: '$n عمليات',
      two: 'عمليتان',
      one: 'عملية واحدة',
    );
    return 'لم يُرسل بعد: $_temp0. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.';
  }

  @override
  String get markAllRead => 'تعليم الكل كمقروء';

  @override
  String maxN(int n) {
    return 'الحد $n';
  }

  @override
  String get more => 'المزيد';

  @override
  String get newDispense => 'صرف جديد';

  @override
  String get nightShift => 'مناوبة ليلية';

  @override
  String get noAlerts =>
      'لا توجد تنبيهات. ابحث عن دواء واضغط «نبّهني عند التوفر».';

  @override
  String get noLocalCatalog =>
      'لا توجد أدوية محلياً بعد. اتصل بالإنترنت للمزامنة الأولى.';

  @override
  String get noNotifications => 'لا توجد إشعارات';

  @override
  String get noOffers => 'لا توجد عروض';

  @override
  String get noRequests => 'لا توجد طلبات';

  @override
  String get noResults => 'لا نتائج. جرّب الاسم العلمي أو امسح الباركود.';

  @override
  String get notAvailableNearby =>
      'غير متوفر حالياً في الصيدليات القريبة الظاهرة في البحث';

  @override
  String notEnoughLocal(int n) {
    return 'المتوفر محلياً $n فقط';
  }

  @override
  String get nothingExpiring => 'لا شيء ينتهي في هذه الفترة';

  @override
  String get notifyAnyBrand => 'نبّهني بأي اسم تجاري بنفس المادة';

  @override
  String get notifyMe => 'نبّهني عند التوفر';

  @override
  String get offerForExchange => 'اعرض للتبادل';

  @override
  String get offerPrice => 'سعر العرض للعبوة';

  @override
  String get offerPublished => 'نُشر العرض في سوق التبادل';

  @override
  String get offlineBanner =>
      'أنت غير متصل. الصرف يُحفظ على الجهاز ويُرسل لاحقاً.';

  @override
  String get otherForm => 'شكل مختلف';

  @override
  String packsN(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n عبوة',
      few: '$n عبوات',
      two: 'عبوتان',
      one: 'عبوة واحدة',
    );
    return '$_temp0';
  }

  @override
  String get password => 'كلمة المرور';

  @override
  String get passwordRule => '8 أحرف على الأقل';

  @override
  String get payApp => 'تطبيق';

  @override
  String get payCash => 'نقدي';

  @override
  String get payInsurance => 'تأمين';

  @override
  String get paymentMethod => 'طريقة الدفع';

  @override
  String get pendingItems => 'بانتظار الإرسال';

  @override
  String pendingSync(int n) {
    return '$n بانتظار المزامنة';
  }

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get prescriptionOnly => 'بوصفة طبية';

  @override
  String get prescriptionRequired => 'في السلة دواء يحتاج وصفة طبية';

  @override
  String get privacyNote => 'نعرض مؤشر التوفر فقط، لا الكميات ولا الأسعار.';

  @override
  String get publish => 'نشر';

  @override
  String get purchasePrice => 'سعر الشراء';

  @override
  String get salePrice => 'سعر البيع';

  @override
  String get quantityPacks => 'الكمية (عبوات)';

  @override
  String get queueEmpty => 'كل العمليات مُرسلة';

  @override
  String get reason => 'السبب';

  @override
  String get reasonNearExpiry => 'قريب الانتهاء';

  @override
  String get reasonSurplus => 'فائض';

  @override
  String get receipt => 'الفاتورة';

  @override
  String get receiptQueuedOffline => 'حُفظ الاستلام وسيُرسل عند الاتصال';

  @override
  String get receiptQueuedOnline =>
      'أُرسل الاستلام وسيظهر بالمخزون بعد المزامنة';

  @override
  String get registerHint =>
      'حساب المريض للبحث والتنبيه عند توفر الدواء. حسابات الصيدليات تُنشأ من لوحة الإدارة.';

  @override
  String get rejected => 'مرفوض';

  @override
  String get remove => 'إزالة';

  @override
  String get requestSent => 'أُرسل طلب النقل';

  @override
  String get requestTransfer => 'اطلب نقل';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get roleOwner => 'صاحب صيدلية';

  @override
  String get rolePatient => 'مريض';

  @override
  String get rolePharmacist => 'صيدلي';

  @override
  String get saveReceipt => 'حفظ الاستلام';

  @override
  String get scanBarcode => 'مسح الباركود';

  @override
  String get searchIntro =>
      'اكتب اسم الدواء أو المادة الفعالة، أو امسح باركود العلبة';

  @override
  String get searchMedicineHint => 'اسم الدواء / المادة الفعالة / الباركود';

  @override
  String get searchWithoutAccount => 'ابحث عن دواء دون حساب';

  @override
  String get send => 'إرسال';

  @override
  String shortfallWarning(int n) {
    return 'نقص $n عبوة في المخزون المحلي';
  }

  @override
  String get supplier => 'المورد';

  @override
  String get syncNow => 'زامن الآن';

  @override
  String get syncQueue => 'طابور المزامنة';

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'تمت المزامنة',
      'running': 'جارية…',
      'offline': 'لا يوجد اتصال',
      'other': 'تعذّرت المزامنة',
    });
    return '$_temp0';
  }

  @override
  String get tabAlerts => 'تنبيهاتي';

  @override
  String get tabDispense => 'الصرف';

  @override
  String get tabExchange => 'التبادل';

  @override
  String get tabExpiry => 'الصلاحية';

  @override
  String get tabInbox => 'الإشعارات';

  @override
  String get tabReceive => 'الاستلام';

  @override
  String get tabSearch => 'بحث';

  @override
  String get theme => 'المظهر';

  @override
  String get themeDark => 'داكن';

  @override
  String get themeLight => 'فاتح';

  @override
  String get themeSystem => 'حسب النظام';

  @override
  String get torch => 'الكشاف';

  @override
  String get total => 'الإجمالي';

  @override
  String transferStatus(String s) {
    String _temp0 = intl.Intl.selectLogic(s, {
      'requested': 'مطلوب',
      'accepted': 'مقبول',
      'rejected': 'مرفوض',
      'shipped': 'تم الشحن',
      'received': 'تم الاستلام',
      'cancelled': 'ملغى',
      'other': '$s',
    });
    return '$_temp0';
  }

  @override
  String get valueAtRisk => 'المعرّض للانتهاء (بسعر الشراء)';

  @override
  String get waitingForSync => 'بانتظار المزامنة للحصول على رقم الفاتورة';

  @override
  String get whereToFind => 'وين ألاقيه؟';

  @override
  String get withPrescription => 'بوصفة طبية';

  @override
  String withinDays(int n) {
    return '$n يوماً';
  }

  @override
  String withinKm(int n) {
    return 'ضمن $n كم';
  }

  @override
  String get adminUseDashboard =>
      'حساب مدير الشبكة يعمل من لوحة الإدارة على الويب.';

  @override
  String get cartHint => 'اضغط على الدواء أو امسح علبته، وينزل في الشريط.';

  @override
  String get packHint => 'كل جيب أسبوع، وحجم الكبسولة بقيمة ما ينتهي فيه.';

  @override
  String get valueAtRiskShort => 'قيمة ما سينتهي';

  @override
  String get before30 => 'تنتهي خلال 30 يوماً';

  @override
  String get expiredHeld => 'منتهية وما زالت على الرف';

  @override
  String get showPassword => 'إظهار كلمة المرور';

  @override
  String get settings => 'الإعدادات';

  @override
  String availableN(int n) {
    return '$n في المخزون';
  }

  @override
  String reservedN(int n) {
    return '$n محجوزة';
  }

  @override
  String get pharmaciesHaving => 'صيدليات فيها الدواء';

  @override
  String get neverSynced => 'لم تتم بعد';
}
