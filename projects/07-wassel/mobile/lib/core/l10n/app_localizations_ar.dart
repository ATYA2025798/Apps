// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'وصّل';

  @override
  String get tagline => 'الطلب يوصل، والحساب يطابق';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'كلمة المرور';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String logoutUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count تغييراً',
      few: '$count تغييرات',
      two: 'تغييران',
      one: 'تغيير واحد',
    );
    return 'لم يصل إلى الشركة بعد: $_temp0. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.';
  }

  @override
  String get logoutStay => 'ابقَ حتى تُرسل';

  @override
  String get logoutAnyway => 'اخرج واحذفها';

  @override
  String get profile => 'حسابي';

  @override
  String get settings => 'الإعدادات';

  @override
  String get language => 'اللغة';

  @override
  String get arabic => 'العربية';

  @override
  String get english => 'English';

  @override
  String get theme => 'المظهر';

  @override
  String get themeSystem => 'حسب النظام';

  @override
  String get themeLight => 'فاتح';

  @override
  String get themeDark => 'داكن';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get confirm => 'تأكيد';

  @override
  String get save => 'حفظ';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'تعذر الاتصال بالخادم. تحقق من الإنترنت.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String get errorForbidden => 'ليست لديك صلاحية لهذا الإجراء';

  @override
  String get onlyDrivers =>
      'هذا التطبيق للسائقين. التجار والموزعون يستخدمون لوحة التحكم على الويب.';

  @override
  String get offlineBanner =>
      'غير متصل، تغييراتك تُحفظ على الجهاز وتُرسل تلقائياً';

  @override
  String pendingSync(int count) {
    return '$count بانتظار الإرسال';
  }

  @override
  String get syncNow => 'مزامنة الآن';

  @override
  String lastSync(String time) {
    return 'آخر مزامنة: $time';
  }

  @override
  String get neverSynced => 'لم تتم المزامنة بعد';

  @override
  String get tabOrders => 'طلباتي';

  @override
  String get tabCustody => 'عهدتي';

  @override
  String get tabHistory => 'السجل';

  @override
  String get available => 'أنا متاح';

  @override
  String get availableOn => 'متاح لاستلام الطلبات';

  @override
  String get availableOff => 'غير متصل، لن تصلك طلبات جديدة';

  @override
  String get trackingOn => 'مشاركة الموقع مفعّلة، طلب في الطريق';

  @override
  String get trackingOffHint => 'لا نشارك موقعك إلا أثناء توصيل طلب';

  @override
  String get locationDenied => 'فعّل خدمة الموقع والإذن ليرى الزبون أين وصلت';

  @override
  String get noOrders => 'لا طلبات معك الآن';

  @override
  String get noOrdersHint => 'عندما يعيّن لك الموزّع طلباً سيظهر هنا.';

  @override
  String get toCollect => 'اطلب من الزبون';

  @override
  String get prepaid => 'مدفوع مسبقاً، لا تحصيل';

  @override
  String feeIncluded(String fee) {
    return 'يشمل رسوم التوصيل $fee';
  }

  @override
  String get statusNew => 'جديد';

  @override
  String get statusAssigned => 'معيَّن لك';

  @override
  String get statusPickedUp => 'استلمته';

  @override
  String get statusOnTheWay => 'في الطريق';

  @override
  String get statusDelivered => 'تم التسليم';

  @override
  String get statusFailed => 'فشل التسليم';

  @override
  String get statusReturned => 'مرتجع';

  @override
  String get actionPickUp => 'استلمت الطلب من المتجر';

  @override
  String get actionStart => 'انطلقت إلى الزبون';

  @override
  String get actionDeliver => 'تم التسليم';

  @override
  String get actionFail => 'تعذّر التسليم';

  @override
  String get callCustomer => 'اتصل بالزبون';

  @override
  String get callMerchant => 'اتصل بالمتجر';

  @override
  String get openMaps => 'افتح الدبوس في الخرائط';

  @override
  String get noPin => 'لا يوجد دبوس، اعتمد على الوصف';

  @override
  String get pickupFrom => 'الاستلام من';

  @override
  String get deliverTo => 'التسليم إلى';

  @override
  String get notes => 'ملاحظات';

  @override
  String get customer => 'الزبون';

  @override
  String get address => 'العنوان';

  @override
  String previousAttempts(int n) {
    return 'محاولات فاشلة سابقة: $n';
  }

  @override
  String get timeline => 'سجل الطلب';

  @override
  String get waitingSync => 'بانتظار الإرسال';

  @override
  String get proofTitle => 'إثبات التسليم';

  @override
  String get takePhoto => 'صوّر الطلب عند التسليم';

  @override
  String get retakePhoto => 'إعادة التصوير';

  @override
  String get photoHint => 'الصورة اختيارية إذا تعذّر التصوير';

  @override
  String get recipientName => 'اسم المستلم';

  @override
  String get collectedAmount => 'المبلغ المحصّل (₪)';

  @override
  String expectedAmount(String amount) {
    return 'المطلوب: $amount';
  }

  @override
  String get differentAmountNote => 'المبلغ مختلف عن المطلوب، اكتب السبب';

  @override
  String get note => 'ملاحظة';

  @override
  String get confirmDelivery => 'تأكيد التسليم';

  @override
  String get invalidAmount => 'مبلغ غير صالح';

  @override
  String get failTitle => 'لماذا تعذّر التسليم؟';

  @override
  String get reason_no_answer => 'الزبون لا يرد';

  @override
  String get reason_wrong_address => 'العنوان غير صحيح';

  @override
  String get reason_refused => 'الزبون رفض الاستلام';

  @override
  String get reason_postponed => 'طلب التأجيل';

  @override
  String get reason_not_enough_cash => 'لا يملك المبلغ';

  @override
  String get reason_other => 'سبب آخر';

  @override
  String get failNoteRequired => 'اكتب السبب';

  @override
  String get secondAttemptWarning =>
      'هذه المحاولة الثانية، سيُعاد الطلب إلى المتجر تلقائياً.';

  @override
  String get confirmFail => 'تسجيل التعذّر';

  @override
  String get savedOffline => 'حُفظ على الجهاز وسيُرسل عند عودة الاتصال';

  @override
  String get done => 'تم';

  @override
  String get custodyTitle => 'عهدتي اليوم';

  @override
  String get cashOnHand => 'النقد معك';

  @override
  String get commission => 'عمولتك';

  @override
  String get toHandOver => 'سلّم للشركة';

  @override
  String get toHandOverHint => 'النقد المحصّل ناقص عمولتك';

  @override
  String get companyPaysYou => 'تدفع لك الشركة';

  @override
  String get companyPaysYouHint => 'عمولتك أكبر من النقد الذي معك';

  @override
  String unsentCash(String amount) {
    return 'معك أيضاً $amount من تسليمات لم تُرسل بعد. أرسلها قبل أن تسلّم النقد للشركة.';
  }

  @override
  String openSince(String date) {
    return 'مفتوحة منذ $date';
  }

  @override
  String get custodyOrders => 'طلبات في العهدة';

  @override
  String get closedToday => 'عهدات سُلّمت اليوم';

  @override
  String get received => 'المستلم';

  @override
  String get difference => 'الفرق';

  @override
  String get noCustody => 'لا نقد في عهدتك الآن';

  @override
  String get custodyCachedNote => 'آخر أرقام معروفة، اتصل بالإنترنت للتحديث';

  @override
  String get settlementsTab => 'التسويات';

  @override
  String get ordersTab => 'الطلبات المنتهية';

  @override
  String get noHistory => 'لا يوجد سجل بعد';

  @override
  String ordersCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n طلب',
      many: '$n طلباً',
      few: '$n طلبات',
      two: 'طلبان',
      one: 'طلب واحد',
    );
    return '$_temp0';
  }

  @override
  String get problemsTitle => 'تغييرات لم يقبلها الخادم';

  @override
  String get problemsHint => 'راجع الموزّع بخصوصها. يمكنك إخفاؤها بعد ذلك.';

  @override
  String ordersWithYou(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n طلب معك',
      many: '$n طلباً معك',
      few: '$n طلبات معك',
      two: 'طلبان معك',
      one: 'طلب واحد معك',
    );
    return '$_temp0';
  }

  @override
  String collectTotal(String amount) {
    return 'تحصّل من الزبائن $amount';
  }

  @override
  String get openMapsShort => 'الخريطة';

  @override
  String get matched => 'مطابق';

  @override
  String get account => 'الحساب';

  @override
  String get dismiss => 'إخفاء';

  @override
  String get trackingNotificationTitle => 'وصّل';

  @override
  String get trackingNotificationText => 'يشارك موقعك أثناء توصيل الطلب فقط';
}
