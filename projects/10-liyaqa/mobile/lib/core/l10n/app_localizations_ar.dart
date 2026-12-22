// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'لياقة';

  @override
  String get tagline => 'كل زيارة وزن يُضاف.';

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
  String logoutConfirm(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عملية دخول لم تُرفع بعد',
      many: '$count عملية دخول لم تُرفع بعد',
      few: '$count عمليات دخول لم تُرفع بعد',
      two: 'عمليتا دخول لم تُرفعا بعد',
      one: 'عملية دخول واحدة لم تُرفع بعد',
    );
    return '$_temp0. تبقى على هذا الجهاز وتُرفع عندما تدخل أنت من جديد.';
  }

  @override
  String get stay => 'البقاء';

  @override
  String get uploadingFirst => 'نرفع عمليات الدخول أولاً...';

  @override
  String get syncHeld => 'تُرفع عندما يدخل صاحبها';

  @override
  String get notMarkedYet => 'لم يُسجَّل بعد';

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
  String get close => 'إغلاق';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'تعذر الاتصال بالخادم. تحقق من الإنترنت.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String get errorForbidden => 'ليست لديك صلاحية لهذا الإجراء';

  @override
  String get unsupportedRole =>
      'هذا الحساب لا يستخدم التطبيق. افتح لوحة التحكم على الويب.';

  @override
  String get offlineBanner =>
      'غير متصل. المسح يعمل، والدخول يُحفظ على الجهاز ويُرفع تلقائياً.';

  @override
  String get offlineCached => 'غير متصل. هذه آخر نسخة محفوظة.';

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
  String daysCount(int count) {
    return '$count يوم';
  }

  @override
  String get myCard => 'بطاقتي';

  @override
  String get classes => 'الحصص';

  @override
  String get myBookings => 'حجوزاتي';

  @override
  String get myProgress => 'تقدمي';

  @override
  String get showAtDoor => 'اعرض الرمز على موظف الاستقبال';

  @override
  String membershipNo(String no) {
    return 'رقم العضوية $no';
  }

  @override
  String daysLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'متبقٍ $count يوم',
      many: 'متبقٍ $count يوماً',
      few: 'متبقية $count أيام',
      two: 'متبقٍ يومان',
      one: 'متبقٍ يوم واحد',
      zero: 'انتهت الأيام',
    );
    return '$_temp0';
  }

  @override
  String validUntil(String date) {
    return 'ساري حتى $date';
  }

  @override
  String startsOn(String date) {
    return 'يبدأ في $date';
  }

  @override
  String get noSubscription => 'لا يوجد اشتراك. راجع الاستقبال.';

  @override
  String get frozenUntil => 'مجمّد، وأيام التجميد تُضاف إلى نهاية الاشتراك.';

  @override
  String freezeUsed(int used, int max) {
    return 'التجميد: $used من $max يوم';
  }

  @override
  String get credits => 'رصيد الحصص';

  @override
  String creditsLeft(int left, int limit) {
    return '$left من $limit';
  }

  @override
  String get unlimited => 'غير محدود';

  @override
  String balanceDue(String amount) {
    return 'مستحق للدفع: $amount';
  }

  @override
  String get doorNow => 'الدخول الآن';

  @override
  String get statusActive => 'ساري';

  @override
  String get statusFrozen => 'مجمّد';

  @override
  String get statusExpired => 'منتهٍ';

  @override
  String get statusCancelled => 'ملغى';

  @override
  String get book => 'احجز';

  @override
  String get booked => 'محجوز';

  @override
  String get full => 'مكتملة';

  @override
  String get cancelledSession => 'ملغاة';

  @override
  String seatsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مقعد متاح',
      many: '$count مقعداً متاحاً',
      few: '$count مقاعد متاحة',
      two: 'مقعدان متاحان',
      one: 'مقعد واحد متاح',
      zero: 'لا مقاعد',
    );
    return '$_temp0';
  }

  @override
  String get cancelBooking => 'إلغاء الحجز';

  @override
  String get cancelBookingHint =>
      'الإلغاء قبل الحصة بساعتين على الأقل يعيد رصيد الحصة.';

  @override
  String get bookingDone => 'تم الحجز';

  @override
  String get bookingCancelled => 'أُلغي الحجز';

  @override
  String get creditRefunded => 'أُعيد رصيد الحصة';

  @override
  String get creditNotRefunded => 'إلغاء متأخر: لم يُعد الرصيد';

  @override
  String get noClasses => 'لا توجد حصص في هذه الأيام';

  @override
  String get noBookings => 'لا توجد حجوزات قادمة';

  @override
  String get upcoming => 'القادمة';

  @override
  String get past => 'السابقة';

  @override
  String get bookingStatusBooked => 'محجوز';

  @override
  String get bookingStatusCancelled => 'ملغى';

  @override
  String get bookingStatusAttended => 'حضر';

  @override
  String get bookingStatusNoShow => 'لم يحضر';

  @override
  String get weight => 'الوزن';

  @override
  String get bodyFat => 'نسبة الدهون';

  @override
  String kg(String value) {
    return '$value كغ';
  }

  @override
  String get noMeasurements => 'لا توجد قياسات بعد. يسجلها مدربك.';

  @override
  String get workoutPlan => 'برنامجي';

  @override
  String get noPlan => 'لا يوجد برنامج بعد. اطلبه من مدربك.';

  @override
  String setsReps(int sets, String reps) {
    return '$sets × $reps';
  }

  @override
  String restSec(int sec) {
    return 'راحة $sec ث';
  }

  @override
  String get visitsThisMonth => 'زيارات هذا الشهر';

  @override
  String get totalVisits => 'كل الزيارات';

  @override
  String byTrainer(String name) {
    return 'بواسطة $name';
  }

  @override
  String get door => 'الدخول';

  @override
  String get scan => 'مسح البطاقة';

  @override
  String get manualSearch => 'بحث يدوي';

  @override
  String get queue => 'طابور المزامنة';

  @override
  String get chooseSection => 'اختر قسم هذا الباب';

  @override
  String get chooseSectionHint =>
      'يُقارن قسم العضو وأوقات القسم بهذا الاختيار. حمّل البيانات مرة واحدة على الأقل.';

  @override
  String get noSections => 'لا توجد أقسام محفوظة على الجهاز. اضغط مزامنة.';

  @override
  String get changeSection => 'تغيير القسم';

  @override
  String membersOnDevice(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عضو على الجهاز',
      many: '$count عضواً على الجهاز',
      few: '$count أعضاء على الجهاز',
      two: 'عضوان على الجهاز',
      one: 'عضو واحد على الجهاز',
      zero: 'لا أعضاء على الجهاز',
    );
    return '$_temp0';
  }

  @override
  String get todayVisits => 'دخول اليوم';

  @override
  String get todayDenied => 'مرفوض';

  @override
  String get recentScans => 'آخر المحاولات';

  @override
  String welcomeDaysLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'مرحباً، متبقٍ $count يوم',
      many: 'مرحباً، متبقٍ $count يوماً',
      few: 'مرحباً، متبقية $count أيام',
      two: 'مرحباً، متبقٍ يومان',
      one: 'مرحباً، متبقٍ يوم واحد',
      zero: 'مرحباً',
    );
    return '$_temp0';
  }

  @override
  String get alreadyIn => 'دخل اليوم مسبقاً';

  @override
  String get reasonUnknownCard => 'بطاقة غير معروفة';

  @override
  String get reasonInactiveMember => 'العضوية موقوفة';

  @override
  String get reasonNoSubscription => 'لا يوجد اشتراك';

  @override
  String get reasonNotStarted => 'الاشتراك لم يبدأ بعد';

  @override
  String get reasonExpired => 'الاشتراك منتهٍ';

  @override
  String get reasonFrozen => 'الاشتراك مجمّد';

  @override
  String get reasonCancelled => 'الاشتراك ملغى';

  @override
  String get reasonWrongSection => 'قسم غير قسم العضو';

  @override
  String get reasonOutsideHours => 'خارج أوقات القسم';

  @override
  String endedOn(String date) {
    return 'انتهى في $date';
  }

  @override
  String endsOn(String date) {
    return 'ينتهي في $date';
  }

  @override
  String get torch => 'الإضاءة';

  @override
  String get cameraError =>
      'تعذر تشغيل الكاميرا. امنح الإذن أو استخدم البحث اليدوي.';

  @override
  String get searchHint => 'الاسم أو الجوال أو رقم العضوية';

  @override
  String get checkIn => 'تسجيل دخول';

  @override
  String get noResults => 'لا نتائج';

  @override
  String get queueEmpty => 'كل عمليات الدخول مرفوعة';

  @override
  String get syncPending => 'بانتظار الرفع';

  @override
  String get syncError => 'رفضه الخادم';

  @override
  String get syncMismatch => 'قرار الخادم مختلف';

  @override
  String serverSays(String result) {
    return 'الخادم: $result';
  }

  @override
  String get allowed => 'مسموح';

  @override
  String get denied => 'مرفوض';

  @override
  String get myTrainees => 'متدربيّ';

  @override
  String get mySessions => 'حصصي';

  @override
  String get noTrainees => 'لا يوجد متدربون مسندون إليك';

  @override
  String lastMeasurement(String date) {
    return 'آخر قياس: $date';
  }

  @override
  String get noMeasurementShort => 'بلا قياس';

  @override
  String get addMeasurement => 'إضافة قياس';

  @override
  String get editPlan => 'تعديل البرنامج';

  @override
  String get healthNotes => 'ملاحظات صحية';

  @override
  String get measuredOn => 'التاريخ';

  @override
  String get notes => 'ملاحظات';

  @override
  String get chest => 'الصدر';

  @override
  String get waist => 'الخصر';

  @override
  String get hips => 'الورك';

  @override
  String get arm => 'الذراع';

  @override
  String get thigh => 'الفخذ';

  @override
  String get circumferences => 'المحيطات (سم)';

  @override
  String get invalidNumber => 'رقم غير صالح';

  @override
  String get saved => 'تم الحفظ';

  @override
  String get planTitle => 'عنوان البرنامج';

  @override
  String get addDay => 'إضافة يوم';

  @override
  String get addExercise => 'إضافة تمرين';

  @override
  String get dayName => 'اسم اليوم';

  @override
  String get exercise => 'التمرين';

  @override
  String get sets => 'مجموعات';

  @override
  String get reps => 'تكرار';

  @override
  String get rest => 'راحة (ث)';

  @override
  String get remove => 'حذف';

  @override
  String dayN(int n) {
    return 'اليوم $n';
  }

  @override
  String get noSessionsToday => 'لا توجد حصص لك في هذا اليوم';

  @override
  String get attendance => 'الحضور';

  @override
  String get saveAttendance => 'حفظ الحضور';

  @override
  String bookedCount(int booked, int capacity) {
    return 'محجوز $booked من $capacity';
  }

  @override
  String get previousDay => 'اليوم السابق';

  @override
  String get nextDay => 'اليوم التالي';

  @override
  String get today => 'اليوم';

  @override
  String nOfAll(int n, int all) {
    return '$n من $all';
  }

  @override
  String get freezeDays => 'أيام التجميد';

  @override
  String visitsMonth(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count زيارة هذا الشهر',
      many: '$count زيارة هذا الشهر',
      few: '$count زيارات هذا الشهر',
      two: 'زيارتان هذا الشهر',
      one: 'زيارة واحدة هذا الشهر',
      zero: 'لا زيارات هذا الشهر',
    );
    return '$_temp0';
  }

  @override
  String enteredToday(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'دخل $count عضو اليوم',
      many: 'دخل $count عضواً اليوم',
      few: 'دخل $count أعضاء اليوم',
      two: 'دخل عضوان اليوم',
      one: 'دخل عضو واحد اليوم',
      zero: 'لم يدخل أحد اليوم بعد',
    );
    return '$_temp0';
  }

  @override
  String refusedToday(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'ورُفضت $count محاولة',
      many: 'ورُفضت $count محاولة',
      few: 'ورُفضت $count محاولات',
      two: 'ورُفض دخولان',
      one: 'ورُفض دخول واحد',
      zero: 'ولم يُرفض أحد',
    );
    return '$_temp0';
  }

  @override
  String get previousWeek => 'الأسبوع السابق';

  @override
  String get nextWeek => 'الأسبوع التالي';

  @override
  String get showPassword => 'إظهار كلمة المرور';

  @override
  String get noCurrent => 'لا اشتراك ساري';

  @override
  String get measurements => 'القياسات';

  @override
  String get traineePlan => 'برنامج التمرين';
}
