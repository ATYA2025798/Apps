// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'كفالة';

  @override
  String get tagline => 'كفالتك وصلت، وهذا هو الدليل';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get phone => 'رقم الهاتف';

  @override
  String get phoneHint => '05XXXXXXXX أو ‎+9665…';

  @override
  String get password => 'كلمة المرور';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم هاتف غير صالح';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String logoutConfirm(int count) {
    return 'لم يُرفع بعد: $count. يبقى محفوظاً على هذا الهاتف، ولا يُرفع إلا إذا دخلت أنت مرة أخرى من الهاتف نفسه.';
  }

  @override
  String get uploadProblem => 'تعذر الرفع، أعد المحاولة';

  @override
  String get profile => 'الملف الشخصي';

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
  String get offlineBanner =>
      'أنت غير متصل. كل شيء يُحفظ على الجهاز ويُرفع تلقائياً';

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
  String get agentHomeTitle => 'مستحقات الشهر';

  @override
  String get noDue => 'لا توجد كفالات مستحقة التسليم لهذا الشهر';

  @override
  String get openSession => 'بدء جلسة تسليم';

  @override
  String sessionActive(Object region) {
    return 'جلسة تسليم مفتوحة في $region';
  }

  @override
  String get region => 'المنطقة';

  @override
  String get deliver => 'تسليم';

  @override
  String get sharedSponsorship => 'كفالة مشتركة';

  @override
  String get recordDelivery => 'تسجيل تسليم';

  @override
  String get stepVideo => 'الفيديو';

  @override
  String get stepSignature => 'التوقيع';

  @override
  String get stepConfirm => 'التأكيد';

  @override
  String get recordVideo => 'ابدأ التصوير';

  @override
  String get stopRecording => 'إيقاف';

  @override
  String get retake => 'إعادة التصوير';

  @override
  String videoLimit(Object seconds) {
    return 'الحد الأقصى $seconds ثانية';
  }

  @override
  String videoReady(Object seconds) {
    return 'تم تسجيل الفيديو ($seconds ث)';
  }

  @override
  String get cameraUnavailable =>
      'الكاميرا غير متاحة. امنح الإذن من الإعدادات.';

  @override
  String get hiddenFaceHint =>
      'خصوصية هذا اليتيم: إخفاء الوجه. صوّر اليدين والمبلغ فقط.';

  @override
  String get signatureHint => 'يوقّع ولي الأمر هنا';

  @override
  String get clear => 'مسح';

  @override
  String get next => 'التالي';

  @override
  String get back => 'السابق';

  @override
  String get confirmDelivery => 'حفظ التسليم';

  @override
  String get deliverySaved => 'تم حفظ التسليم وسيُرفع الفيديو تلقائياً';

  @override
  String get signatureRequired => 'التوقيع مطلوب';

  @override
  String get videoRequired => 'الفيديو مطلوب';

  @override
  String get uploadQueue => 'طابور الرفع';

  @override
  String get uploadsEmpty => 'لا توجد عناصر بانتظار الرفع';

  @override
  String get statusQueued => 'بالانتظار';

  @override
  String get statusCompressing => 'ضغط الفيديو…';

  @override
  String statusUploading(Object percent) {
    return 'جارٍ الرفع $percent٪';
  }

  @override
  String get statusDone => 'تم الرفع';

  @override
  String statusFailed(Object error) {
    return 'فشل: $error';
  }

  @override
  String get orphanUpdate => 'إضافة تحديث';

  @override
  String get updateType => 'نوع التحديث';

  @override
  String get typeAcademic => 'دراسي';

  @override
  String get typeHealth => 'صحي';

  @override
  String get typeGeneral => 'عام';

  @override
  String get updateBody => 'نص التحديث';

  @override
  String get visibleToSponsor => 'يظهر للكافل';

  @override
  String get saved => 'تم الحفظ';

  @override
  String get amount => 'المبلغ';

  @override
  String get month => 'الشهر';

  @override
  String get guardian => 'ولي الأمر';

  @override
  String get myOrphans => 'الأيتام';

  @override
  String get sponsorHomeTitle => 'كفالاتي';

  @override
  String get noSponsorships => 'لا توجد كفالات مرتبطة بحسابك بعد';

  @override
  String ageYears(int age) {
    String _temp0 = intl.Intl.pluralLogic(
      age,
      locale: localeName,
      other: '$age سنة',
      few: '$age سنوات',
      two: 'سنتان',
      one: 'سنة واحدة',
    );
    return '$_temp0';
  }

  @override
  String get deliveries => 'التسليمات';

  @override
  String get noDeliveries => 'لم يُعتمد أي تسليم بعد';

  @override
  String get watched => 'تمت المشاهدة';

  @override
  String get notWatched => 'لم تُشاهد بعد';

  @override
  String get receipts => 'الإيصالات';

  @override
  String get noReceipts => 'لا توجد إيصالات بعد';

  @override
  String get reports => 'التقارير';

  @override
  String get noReports => 'لا توجد تقارير فصلية بعد';

  @override
  String get updates => 'آخر الأخبار';

  @override
  String get noUpdates => 'لا توجد أخبار بعد';

  @override
  String get openPdf => 'فتح PDF';

  @override
  String get hiddenFace => 'إخفاء الوجه';

  @override
  String get play => 'تشغيل';

  @override
  String get pause => 'إيقاف مؤقت';

  @override
  String get frequency => 'الدفع';

  @override
  String get share => 'نسبة الكفالة';

  @override
  String watchVideo(Object month) {
    return 'شاهد فيديو $month';
  }

  @override
  String dueCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count كفالة بانتظار التسليم',
      few: '$count كفالات بانتظار التسليم',
      two: 'كفالتان بانتظار التسليم',
      one: 'كفالة واحدة بانتظار التسليم',
    );
    return '$_temp0';
  }

  @override
  String newVideos(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count فيديو لم تشاهده بعد',
      few: '$count فيديوهات لم تشاهدها بعد',
      two: 'فيديوهان لم تشاهدهما بعد',
      one: 'فيديو واحد لم تشاهده بعد',
      zero: 'شاهدت كل فيديوهات التسليم',
    );
    return '$_temp0';
  }

  @override
  String get home => 'الرئيسية';

  @override
  String lastDelivery(Object date) {
    return 'آخر تسليم: $date';
  }

  @override
  String deliveredCount(Object count) {
    return '$count تسليمات معتمدة';
  }

  @override
  String rejectedReason(Object reason) {
    return 'مرفوض: $reason';
  }

  @override
  String rejectedRedo(Object reason) {
    return 'سلّمت هذا المبلغ من قبل ورُفض الفيديو: $reason. أعد التصوير والتوقيع فقط، ولا تدفع مرة ثانية.';
  }

  @override
  String get filmAgain => 'أعد التصوير، المبلغ سُلّم';

  @override
  String get address => 'العنوان';

  @override
  String get discardVideo =>
      'إن خرجت الآن يضيع الفيديو الذي صوّرته. هل تريد الخروج؟';

  @override
  String get discard => 'اخرج واحذف الفيديو';

  @override
  String get stay => 'ابقَ هنا';
}
