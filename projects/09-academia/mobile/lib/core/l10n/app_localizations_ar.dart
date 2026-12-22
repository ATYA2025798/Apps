// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'أكاديمية';

  @override
  String get tagline => 'حضورٌ موثّق وشهادةٌ تُصدَّق';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get loginHint =>
      'ادخل برقم جوالك وكلمة المرور التي أرسلها لك مركز التدريب.';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'كلمة المرور';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'أدخل رقماً بصيغة 05XXXXXXXX أو دولية +970…';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get errorNetwork =>
      'لا يوجد اتصال بالخادم. تحقق من الإنترنت ثم أعد المحاولة.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة. سجّل الدخول من جديد.';

  @override
  String get errorForbidden => 'هذا الحساب لا يملك صلاحية لهذه الشاشة.';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع.';

  @override
  String get staleData => 'نسخة محفوظة، لا يوجد اتصال';

  @override
  String get offline => 'أنت غير متصل';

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
  String get logout => 'تسجيل الخروج';

  @override
  String get about => 'عن التطبيق';

  @override
  String get attribution =>
      'خطوط IBM Plex Sans Arabic وAmiri برخصة SIL OFL 1.1.';

  @override
  String get changePassword => 'تغيير كلمة المرور';

  @override
  String get currentPassword => 'كلمة المرور الحالية';

  @override
  String get newPassword => 'كلمة المرور الجديدة';

  @override
  String get confirmPassword => 'تأكيد كلمة المرور';

  @override
  String get passwordChanged => 'تم تغيير كلمة المرور';

  @override
  String get passwordTooShort => '6 أحرف على الأقل';

  @override
  String get passwordsDontMatch => 'كلمتا المرور غير متطابقتين';

  @override
  String get save => 'حفظ';

  @override
  String get cancel => 'إلغاء';

  @override
  String get close => 'إغلاق';

  @override
  String get home => 'الرئيسية';

  @override
  String get schedule => 'جدولي';

  @override
  String get myCourses => 'دوراتي';

  @override
  String get payments => 'مدفوعاتي';

  @override
  String get certificates => 'شهاداتي';

  @override
  String get catalog => 'كتالوج الدورات';

  @override
  String hello(Object name) {
    return 'أهلاً $name';
  }

  @override
  String get nextSession => 'الجلسة القادمة';

  @override
  String get noUpcoming => 'لا جلسات قادمة في الأسبوعين القادمين.';

  @override
  String get today => 'اليوم';

  @override
  String get scanAttendance => 'مسح الحضور';

  @override
  String get scanHint => 'امسح الرمز المعروض على شاشة القاعة خلال الجلسة.';

  @override
  String get room => 'القاعة';

  @override
  String get trainer => 'المدرب';

  @override
  String get scanTitle => 'مسح رمز الحضور';

  @override
  String get pointCamera => 'وجّه الكاميرا نحو رمز QR على شاشة القاعة';

  @override
  String get sending => 'جارٍ تسجيل الحضور…';

  @override
  String get notAcademiaQr => 'هذا ليس رمز حضور أكاديمية.';

  @override
  String get cameraDenied =>
      'اسمح للتطبيق باستخدام الكاميرا من الإعدادات لمسح رمز الحضور.';

  @override
  String get offlineScan =>
      'المسح يحتاج اتصالاً بالإنترنت لأن الرمز يتجدد كل 30 ثانية.';

  @override
  String get scanAgain => 'امسح مرة أخرى';

  @override
  String get done => 'تم';

  @override
  String get noSessions => 'لا جلسات في هذه الفترة.';

  @override
  String get attendance => 'الحضور';

  @override
  String get grade => 'الدرجة';

  @override
  String minRequired(Object pct) {
    return 'المطلوب $pct%';
  }

  @override
  String sessionsOf(Object attended, Object held) {
    return '$attended من $held جلسة';
  }

  @override
  String get balance => 'المتبقي';

  @override
  String get paid => 'المدفوع';

  @override
  String get eligible => 'مؤهل للشهادة';

  @override
  String get hasCertificate => 'صدرت الشهادة';

  @override
  String get blockerAttendance => 'الحضور أقل من المطلوب';

  @override
  String get blockerGrade => 'الدرجة أقل من المطلوب';

  @override
  String get blockerPayment => 'توجد أقساط غير مسددة';

  @override
  String get blockerDropped => 'منسحب';

  @override
  String get blockerInProgress => 'الدورة لم تنتهِ بعد';

  @override
  String get noCourses => 'لم تسجّل في أي دورة بعد.';

  @override
  String get browseCatalog => 'تصفح الدورات';

  @override
  String get noInstallments => 'لا أقساط.';

  @override
  String dueOn(Object date) {
    return 'يستحق $date';
  }

  @override
  String paidOn(Object date) {
    return 'دُفع $date';
  }

  @override
  String receipt(Object no) {
    return 'إيصال $no';
  }

  @override
  String get totalDue => 'المستحق غير المدفوع';

  @override
  String installmentN(Object n) {
    return 'القسط $n';
  }

  @override
  String get noCertificates =>
      'لا شهادات بعد. تصدر الشهادة عند إتمام شروط الدورة.';

  @override
  String get revoked => 'ملغاة';

  @override
  String get valid => 'صالحة';

  @override
  String get verify => 'صفحة التحقق';

  @override
  String get share => 'مشاركة';

  @override
  String get downloadPdf => 'ملف PDF';

  @override
  String get serial => 'الرقم التسلسلي';

  @override
  String issuedOn(Object date) {
    return 'صدرت $date';
  }

  @override
  String shareText(Object course, Object serial, Object url) {
    return 'شهادتي في «$course»، رقم $serial. تحقق منها: $url';
  }

  @override
  String get noCatalog => 'لا دورات منشورة حالياً.';

  @override
  String hours(Object n) {
    return '$n ساعة';
  }

  @override
  String openGroups(Object n) {
    return 'مجموعات مفتوحة: $n';
  }

  @override
  String get registerOnline => 'سجّل مبدئياً';

  @override
  String startsOn(Object date) {
    return 'تبدأ $date';
  }

  @override
  String get myGroups => 'مجموعاتي';

  @override
  String get noGroups => 'لا مجموعات مسندة إليك.';

  @override
  String get sessions => 'الجلسات';

  @override
  String get students => 'الطلاب';

  @override
  String studentsCount(Object n) {
    return '$n طالب';
  }

  @override
  String heldOf(Object held, Object total) {
    return '$held من $total جلسة';
  }

  @override
  String get openSession => 'فتح الجلسة';

  @override
  String get closeSession => 'إغلاق الجلسة';

  @override
  String get closeConfirm => 'سيُسجَّل كل من لم يحضر غائباً. إغلاق الجلسة؟';

  @override
  String get showQr => 'عرض رمز QR';

  @override
  String qrRefreshIn(Object s) {
    return 'يتجدد خلال $s ث';
  }

  @override
  String presentCount(Object present, Object total) {
    return '$present / $total حاضر';
  }

  @override
  String get manualAttendance => 'الحضور اليدوي';

  @override
  String get statusPresent => 'حاضر';

  @override
  String get statusLate => 'متأخر';

  @override
  String get statusAbsent => 'غائب';

  @override
  String get statusExcused => 'معذور';

  @override
  String get notRecorded => 'لم يُسجَّل';

  @override
  String get methodQr => 'مسح رمز QR';

  @override
  String get methodManual => 'يدوي';

  @override
  String get methodSystem => 'تلقائي';

  @override
  String sessionN(Object n) {
    return 'الجلسة $n';
  }

  @override
  String nextSessionOn(Object date) {
    return 'القادمة: $date';
  }

  @override
  String get showPassword => 'إظهار كلمة المرور أو إخفاؤها';

  @override
  String get roleStudent => 'طالب';

  @override
  String get seatWaiting => 'المقعد الأبيض مقعدك. امسح رمز القاعة عندما تصل.';

  @override
  String get seatTaken => 'أنت في مقعدك، حضورك مسجّل.';

  @override
  String get beforeCertificate => 'قبل إصدار الشهادة';

  @override
  String get certificateEdge => 'مربعات الحافة تخص شهادتك وحدها.';

  @override
  String get issued => 'تاريخ الإصدار';

  @override
  String get price => 'السعر';

  @override
  String get length => 'المدة';

  @override
  String get nextGroup => 'المجموعة القادمة';

  @override
  String get registerInterest => 'سجّل اهتمامك';

  @override
  String presentOf(Object total) {
    return 'حاضر من $total';
  }
}
