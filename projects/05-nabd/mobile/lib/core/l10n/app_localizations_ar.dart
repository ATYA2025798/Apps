// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'نبض';

  @override
  String get tagline => 'نبضك ينقذ حياة';

  @override
  String get disclaimer =>
      'نبض أداة تنسيق فقط. شروط الأهلية استرشادية والقرار النهائي لبنك الدم بعد الفحص.';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get sendCode => 'أرسل رمز التحقق';

  @override
  String get otpCode => 'رمز التحقق (6 أرقام)';

  @override
  String otpSentTo(String phone) {
    return 'أرسلنا رمزاً إلى $phone';
  }

  @override
  String demoCode(String code) {
    return 'بيئة تجريبية: الرمز $code';
  }

  @override
  String get verify => 'تحقق وادخل';

  @override
  String get changePhone => 'تغيير الرقم';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get invalidCode => 'الرمز 6 أرقام';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get account => 'حسابي';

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
  String get save => 'حفظ';

  @override
  String get saved => 'تم الحفظ';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'تعذر الاتصال بالخادم. تحقق من الإنترنت.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String get errorForbidden => 'هذا الحساب يستخدم لوحة التحكم على الويب';

  @override
  String get staleData => 'نسخة محفوظة على الجهاز، قد لا تكون الأحدث';

  @override
  String get offlineBanner => 'غير متصل بالإنترنت';

  @override
  String get home => 'الرئيسية';

  @override
  String get requests => 'الطلبات';

  @override
  String get myDonations => 'تبرعاتي';

  @override
  String get notifications => 'الإشعارات';

  @override
  String get noNotifications => 'لا إشعارات بعد';

  @override
  String get markAllRead => 'تعليم الكل كمقروء';

  @override
  String get completeProfile => 'أكمل ملفك';

  @override
  String get completeProfileHint =>
      'نحتاج فصيلتك ومدينتك لنرسل لك الطلبات المتوافقة القريبة فقط.';

  @override
  String get name => 'الاسم';

  @override
  String get gender => 'الجنس';

  @override
  String get male => 'ذكر';

  @override
  String get female => 'أنثى';

  @override
  String get birthYear => 'سنة الميلاد';

  @override
  String get invalidBirthYear => 'العمر المسموح 17–70 سنة (استرشادي)';

  @override
  String get bloodType => 'فصيلة الدم';

  @override
  String get chooseBloodType => 'اختر فصيلتك';

  @override
  String get city => 'المدينة';

  @override
  String get useMyLocation => 'استخدم موقعي التقريبي';

  @override
  String get locationHint =>
      'يُقرَّب لنحو 1 كم ولا يُعرض لأحد. بدونه نطابقك بمدينتك فقط.';

  @override
  String get locationSet => 'تم تحديد الموقع التقريبي';

  @override
  String get locationDenied => 'لم يُسمح بالوصول للموقع، سنستخدم المدينة';

  @override
  String radius(String km) {
    return 'نطاق الإشعارات: $km كم';
  }

  @override
  String get lastDonation => 'تاريخ آخر تبرع (إن وُجد)';

  @override
  String get lastDonationLocked => 'يُحسب من التبرعات المؤكدة من المستشفيات';

  @override
  String get none => 'لا يوجد';

  @override
  String get startSaving => 'ابدأ';

  @override
  String get available => 'متاح للتبرع';

  @override
  String get availableHint => 'أوقفه مؤقتاً إن كنت مسافراً أو مريضاً';

  @override
  String get eligibleNow => 'يمكنك التبرع الآن';

  @override
  String daysLeft(int days) {
    String _temp0 = intl.Intl.pluralLogic(
      days,
      locale: localeName,
      other: '$days يوم',
      many: '$days يوماً',
      few: '$days أيام',
      two: 'يومان',
      one: 'يوم واحد',
    );
    return '$_temp0';
  }

  @override
  String nextEligible(String date) {
    return 'في $date تقريباً';
  }

  @override
  String youCanGiveTo(String types) {
    return 'فصيلتك تعطي: $types';
  }

  @override
  String get nearbyTitle => 'طلبات قريبة متوافقة';

  @override
  String get seeAll => 'عرض الكل';

  @override
  String get noRequests => 'لا طلبات متوافقة قريبة الآن. سنُشعرك عند الحاجة';

  @override
  String unitsLeft(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n وحدة متبقية',
      few: '$n وحدات متبقية',
      two: 'وحدتان متبقيتان',
      one: 'وحدة متبقية',
    );
    return '$_temp0';
  }

  @override
  String distanceKm(String km) {
    return '$km كم';
  }

  @override
  String get sameCity => 'في مدينتك';

  @override
  String department(String name) {
    return 'القسم: $name';
  }

  @override
  String get untilNext => 'تبرعك القادم بعد';

  @override
  String get railHint => 'الأحمر ما وصل من المطلوب';

  @override
  String get onMyWay => 'وعدت بالحضور';

  @override
  String unitsOf(int got, int need) {
    return 'وصل $got من $need';
  }

  @override
  String get distance => 'المسافة';

  @override
  String get arrived => 'وصل من المطلوب';

  @override
  String get endsAt => 'ينتهي الطلب';

  @override
  String get patientLabel => 'حرفا المريض';

  @override
  String get departmentLabel => 'القسم';

  @override
  String get address => 'العنوان';

  @override
  String expiresIn(String when) {
    return 'ينتهي $when';
  }

  @override
  String get accept => 'سأتبرع';

  @override
  String get decline => 'لا أستطيع الآن';

  @override
  String get callBloodBank => 'اتصل ببنك الدم';

  @override
  String get openMap => 'الخريطة';

  @override
  String get youAccepted => 'شكراً! توجّه إلى بنك الدم واذكر أنك من نبض.';

  @override
  String get youDeclined =>
      'سجّلنا اعتذارك. يمكنك التراجع ما دام الطلب مفتوحاً.';

  @override
  String get youArrived => 'سجّلت المستشفى وصولك';

  @override
  String get youDonated => 'تم تأكيد تبرعك. شكراً لك';

  @override
  String get noLongerNeeded =>
      'اكتمل الطلب ولم تعد هناك حاجة للحضور. شكراً لاستعدادك.';

  @override
  String get cancelledByHospital =>
      'ألغى المستشفى الطلب. لا حاجة للحضور، شكراً لاستعدادك.';

  @override
  String get ranOutOfTime =>
      'انتهت مدة الطلب قبل أن يكتمل. إن كنت ما زلت مستعداً فاتصل ببنك الدم قبل أن تتحرك.';

  @override
  String get markedNoShow =>
      'سجّل المستشفى أنك لم تحضر. إن وصلت أو كنت في الطريق فاتصل ببنك الدم ليصحّح ذلك.';

  @override
  String enoughComing(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'وعد $n متبرعاً بالحضور',
      few: 'وعد $n متبرعين بالحضور',
      two: 'وعد متبرعان بالحضور',
      one: 'وعد متبرع آخر بالحضور',
    );
    return '$_temp0، وقد يكفي ذلك. اتصل ببنك الدم قبل أن تتحرك.';
  }

  @override
  String get notEligibleYet => 'لم تنته فترة انتظارك بعد';

  @override
  String get requestClosed => 'هذا الطلب مغلق';

  @override
  String patient(String initials) {
    return 'المريض: $initials';
  }

  @override
  String get urgency_critical => 'حرج';

  @override
  String get urgency_urgent => 'عاجل';

  @override
  String get urgency_normal => 'عادي';

  @override
  String get component_whole => 'دم كامل';

  @override
  String get component_platelets => 'صفائح';

  @override
  String get component_plasma => 'بلازما';

  @override
  String get noDonations =>
      'لا تبرعات مؤكدة بعد. أول تبرع قد ينقذ حتى 3 أرواح.';

  @override
  String livesBadge(int n) {
    return 'حتى $n أرواح';
  }

  @override
  String get livesBadgeHint => 'تقدير شائع: كل تبرع قد يساعد حتى 3 مرضى';

  @override
  String donationsCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n تبرعاً',
      few: '$n تبرعات',
      two: 'تبرعان',
      one: 'تبرع واحد',
      zero: 'لا تبرعات',
    );
    return '$_temp0';
  }

  @override
  String get about => 'عن التطبيق';

  @override
  String get aboutText =>
      'طلبات موثّقة من مستشفيات معتمدة فقط. لا نخزن أي بيانات صحية سوى فصيلتك وتواريخ تبرعك.';

  @override
  String get editProfile => 'تعديل ملفي';
}
