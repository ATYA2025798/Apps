// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'تكية';

  @override
  String get tagline => 'وجبة لكل بيت… بلا تكرار ولا انتظار';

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
    return 'استلامات لم تُرفع بعد: $count. تبقى محفوظة على هذا الهاتف، ولا تُرفع إلا إذا دخلت أنت مرة أخرى من الهاتف نفسه.';
  }

  @override
  String get stay => 'ابقَ هنا';

  @override
  String oldBatch(Object date) {
    return 'هذه دفعة بتاريخ $date وليست دفعة اليوم. إن بدأ توزيع اليوم فاضغط مزامنة قبل أن تسلّم، وإلا ظهرت الأسر كأنها استلمت.';
  }

  @override
  String overAllocation(Object count) {
    return 'سُلّم أكثر من المخصص لهذه النقطة. الزيادة: $count حصة. راجع مدير المطبخ.';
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
      'ليست لديك صلاحية لهذا الإجراء. استخدم لوحة التحكم على الويب';

  @override
  String get offlineBanner =>
      'لا يوجد إنترنت. المسح يعمل، والاستلامات تُحفظ على الجهاز وتُرفع تلقائياً';

  @override
  String pendingSync(Object count) {
    return '$count بانتظار الرفع';
  }

  @override
  String get syncNow => 'مزامنة الآن';

  @override
  String lastSync(Object time) {
    return 'آخر مزامنة: $time';
  }

  @override
  String get neverSynced => 'لم تتم المزامنة بعد';

  @override
  String get choosePoint => 'اختر نقطة التوزيع';

  @override
  String get choosePointHint =>
      'ستُحمّل أسر النقطة على الجهاز ليعمل المسح بدون إنترنت.';

  @override
  String get noPoints => 'لا توجد نقاط مخصصة لك. راجع مدير المطبخ.';

  @override
  String get changePoint => 'تغيير النقطة';

  @override
  String householdsCount(Object count) {
    return '$count أسرة';
  }

  @override
  String get home => 'التوزيع';

  @override
  String get scan => 'مسح البطاقة';

  @override
  String get manualSearch => 'بحث يدوي';

  @override
  String get queue => 'طابور المزامنة';

  @override
  String get noBatch => 'لا توجد دفعة مفتوحة للتوزيع';

  @override
  String get noBatchHint =>
      'عندما يبدأ مدير المطبخ التوزيع ستظهر الدفعة هنا. اسحب للتحديث.';

  @override
  String get allocation => 'المخصص';

  @override
  String get distributed => 'الموزّع';

  @override
  String get remaining => 'المتبقي';

  @override
  String get sessionCount => 'استلامات هذه الجلسة';

  @override
  String sessionPortions(Object count) {
    return '$count حصة';
  }

  @override
  String scanAccepted(Object portions) {
    return 'استلم $portions حصة';
  }

  @override
  String scanAlready(Object time) {
    return 'استلم سابقاً $time';
  }

  @override
  String get scanSuspended => 'الأسرة موقوفة، لا تُسلَّم';

  @override
  String get scanUnknown => 'بطاقة غير معروفة لهذه النقطة';

  @override
  String get scanNoBatch => 'لا توجد دفعة مفتوحة';

  @override
  String get searchHint => 'الاسم أو رقم البطاقة';

  @override
  String get searchEmpty => 'لا نتائج';

  @override
  String confirmClaim(Object name) {
    return 'تسليم $name؟';
  }

  @override
  String membersCount(Object count) {
    return '$count أفراد';
  }

  @override
  String cardNo(Object number) {
    return 'بطاقة $number';
  }

  @override
  String get queueEmpty => 'كل الاستلامات رُفعت';

  @override
  String get statusPending => 'بانتظار الرفع';

  @override
  String get statusConflict => 'تعارض، سيراجعه المدير';

  @override
  String get statusRejected => 'رفضه الخادم';

  @override
  String conflictNote(Object time) {
    return 'سجّل جهاز آخر استلاماً لهذه الأسرة في $time';
  }

  @override
  String get cameraError =>
      'تعذر تشغيل الكاميرا. اسمح بالوصول إلى الكاميرا من الإعدادات، أو استخدم البحث اليدوي.';

  @override
  String get torch => 'الفلاش';

  @override
  String get specialNeeds => 'احتياج خاص';

  @override
  String get noHouseholds =>
      'لم تُحمّل أسر هذه النقطة بعد. اتصل بالإنترنت ثم اضغط مزامنة.';

  @override
  String get donorHome => 'ما موّلته';

  @override
  String get cashTotal => 'مجموع تبرعاتك النقدية';

  @override
  String get donationsCount => 'عدد التبرعات';

  @override
  String get fundedBatches => 'دفعات موّلتها';

  @override
  String get reports => 'التقارير';

  @override
  String get noReports => 'لا توجد تقارير منشورة بعد';

  @override
  String get personalReport => 'تقرير خاص بك';

  @override
  String period(Object from, Object to) {
    return 'من $from إلى $to';
  }

  @override
  String get portionsCooked => 'حصة مطبوخة';

  @override
  String get portionsDistributed => 'حصة موزّعة';

  @override
  String get householdsServed => 'أسرة استفادت';

  @override
  String get cookingDays => 'يوم طبخ';

  @override
  String get pointsCount => 'نقطة توزيع';

  @override
  String get costPerPortion => 'تكلفة الحصة';

  @override
  String get copyLink => 'نسخ رابط التقرير';

  @override
  String get linkCopied => 'تم نسخ الرابط';

  @override
  String get privacyNote =>
      'التقارير لا تعرض أسماء المستفيدين ولا أرقامهم حفاظاً على كرامتهم.';
}
