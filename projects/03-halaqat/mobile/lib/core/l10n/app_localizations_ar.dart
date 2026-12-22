// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'حلقات';

  @override
  String get tagline => 'حفظٌ يُرى، ومراجعةٌ لا تُنسى';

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
    return 'لم يُرفع بعد من الحضور والتسميع: $count. إن خرجت يبقى محفوظاً على هذا الجهاز، ولا يُرفع إلا عندما تدخل بحسابك مرة أخرى.';
  }

  @override
  String get stay => 'البقاء';

  @override
  String get callParent => 'اتصال بولي الأمر';

  @override
  String get callCenter => 'اتصال بالمركز';

  @override
  String ayahNumber(int count) {
    return 'رقم الآية (من 1 إلى $count)';
  }

  @override
  String ayahNumberWrong(int count) {
    return 'اكتب رقماً من 1 إلى $count';
  }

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
  String get errorForbidden =>
      'هذا الحساب يستخدم لوحة التحكم على الويب، أو ليست لديك صلاحية';

  @override
  String get offlineBanner =>
      'غير متصل، الحضور والتسميع يُحفظان على الجهاز ويُرفعان تلقائياً';

  @override
  String get staleData => 'نسخة محفوظة على الجهاز، قد لا تكون الأحدث';

  @override
  String pendingSync(int count) {
    return '$count بانتظار الرفع';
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
  String get about => 'حول التطبيق';

  @override
  String get attribution =>
      'بيانات السور والصفحات: Tanzil Quran Metadata (tanzil.net) برخصة CC BY 3.0. الخطوط: Amiri و IBM Plex Sans Arabic (OFL).';

  @override
  String get myCircle => 'حلقتي';

  @override
  String get queue => 'المزامنة';

  @override
  String get noCircle => 'لا توجد حلقة مسندة إليك. راجع مدير المركز.';

  @override
  String get present => 'حاضر';

  @override
  String get absent => 'غائب';

  @override
  String get late => 'متأخر';

  @override
  String get excused => 'معذور';

  @override
  String unmarkedN(int count) {
    return 'لم يُسجَّل $count';
  }

  @override
  String get markRestPresent => 'تسجيل الباقين حاضرين';

  @override
  String memorizedN(int count) {
    return '$count صفحة محفوظة';
  }

  @override
  String get lastRecitation => 'آخر تسميع';

  @override
  String dueN(int count) {
    return '$count مستحقة';
  }

  @override
  String weakN(int count) {
    return '$count ضعيفة';
  }

  @override
  String get notifyParentWhatsapp => 'إبلاغ ولي الأمر عبر واتساب';

  @override
  String get statusPending => 'بانتظار الرفع';

  @override
  String get statusRejected => 'رفضه الخادم';

  @override
  String get student => 'الطالب';

  @override
  String get tabMap => 'الخريطة';

  @override
  String get tabWird => 'ورد اليوم';

  @override
  String get tabHistory => 'السجل';

  @override
  String get tabAttendance => 'الحضور';

  @override
  String get recordRecitation => 'تسميع';

  @override
  String recitationFor(String name) {
    return 'تسميع: $name';
  }

  @override
  String get statusMemorized => 'محفوظ';

  @override
  String get statusReviewDue => 'مستحق المراجعة';

  @override
  String get statusWeak => 'ضعيف';

  @override
  String get statusNone => 'لم يُحفظ';

  @override
  String mapOverviewLabel(int count) {
    return 'خريطة المصحف: $count صفحة من 604 محفوظة';
  }

  @override
  String knowsPages(int count) {
    return 'يحفظ $count صفحة من 604';
  }

  @override
  String get shelfHint =>
      'يعلو الجزء بقدر المحفوظ منه، والذهبي حان وقت مراجعته';

  @override
  String juzN(int juz) {
    return 'الجزء $juz';
  }

  @override
  String pageN(int page) {
    return 'صفحة $page';
  }

  @override
  String pagesRange(int from, int to) {
    return 'الصفحات $from–$to';
  }

  @override
  String pageStatusLabel(int page, String status) {
    return 'صفحة $page: $status';
  }

  @override
  String get wirdEmpty => 'لا توجد صفحات مستحقة للمراجعة اليوم';

  @override
  String wirdSummary(int count, int total) {
    return '$count صفحات لليوم (المستحق كله $total)';
  }

  @override
  String get wirdHint =>
      'الأقدم استحقاقاً أولاً، والصفحات الضعيفة تتقدم عند التساوي.';

  @override
  String get historyEmpty => 'لا يوجد تسميع مسجّل بعد';

  @override
  String get attendanceEmpty => 'لا يوجد حضور مسجّل بعد';

  @override
  String get localRecitation => 'تسميع محفوظ على الجهاز';

  @override
  String mistakesN(int count) {
    return '$count أخطاء';
  }

  @override
  String gradeOf(int grade) {
    return 'التقدير $grade من 5';
  }

  @override
  String get typeNew => 'حفظ جديد';

  @override
  String get typeNear => 'مراجعة قريبة';

  @override
  String get typeFar => 'مراجعة بعيدة';

  @override
  String get from => 'من';

  @override
  String get to => 'إلى';

  @override
  String get wholeSurah => 'السورة كاملة';

  @override
  String get invalidRange => 'المدى غير صحيح: البداية يجب أن تسبق النهاية';

  @override
  String coversPage(int page) {
    return 'يشمل الصفحة $page';
  }

  @override
  String coversPages(int from, int to, int count) {
    return 'يشمل الصفحات $from–$to ($count صفحة)';
  }

  @override
  String get grade => 'التقدير';

  @override
  String get gradeRequired => 'اختر التقدير';

  @override
  String gradeHint(String grade) {
    String _temp0 = intl.Intl.selectLogic(grade, {
      '5': 'ممتاز، مراجعة بعد 14 يوماً',
      '4': 'جيد جداً، مراجعة بعد 7 أيام',
      '3': 'جيد، مراجعة بعد 3 أيام',
      'other': 'ضعيف، مراجعة غداً وتُعلَّم الصفحات ضعيفة',
    });
    return '$_temp0';
  }

  @override
  String get mistakes => 'عدد الأخطاء';

  @override
  String get decrease => 'إنقاص';

  @override
  String get increase => 'زيادة';

  @override
  String get note => 'ملاحظة (اختياري)';

  @override
  String get recitationSaved => 'تم حفظ التسميع وسيُرفع تلقائياً';

  @override
  String ayahOf(int count) {
    return 'من $count';
  }

  @override
  String get searchSurah => 'ابحث باسم السورة أو رقمها';

  @override
  String surahMeta(int ayahs, int page) {
    return '$ayahs آية، تبدأ ص $page';
  }

  @override
  String get queueEmpty => 'كل شيء مرفوع';

  @override
  String queueAttendance(String status, String date) {
    return 'حضور ($status)، $date';
  }

  @override
  String queueRecitation(String date) {
    return 'تسميع، $date';
  }

  @override
  String attempts(int count) {
    return 'محاولات: $count';
  }

  @override
  String get discard => 'حذف من الجهاز';

  @override
  String get myChildren => 'أبنائي';

  @override
  String get noChildren => 'لا يوجد أبناء مرتبطون بحسابك. راجع إدارة المركز.';

  @override
  String memorizedOfTotal(int count) {
    return '$count من 604 صفحة';
  }

  @override
  String get notifications => 'الإشعارات';

  @override
  String get noNotifications => 'لا توجد إشعارات';

  @override
  String get markAllRead => 'تعليم الكل كمقروء';
}
