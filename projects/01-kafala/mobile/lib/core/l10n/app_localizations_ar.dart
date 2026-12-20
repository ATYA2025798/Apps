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
  String get tagline => 'كفالتك وصلت… وهذا هو الدليل';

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
  String get logoutConfirm =>
      'يوجد عناصر لم تُرفع بعد. ستبقى محفوظة على الجهاز. هل تريد الخروج؟';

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
      'أنت غير متصل — يتم الحفظ على الجهاز وسيُرفع تلقائياً';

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
    return 'جلسة مفتوحة · $region';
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
      'خصوصية هذا اليتيم: إخفاء الوجه — صوّر اليدين والمبلغ فقط.';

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
  String ageYears(Object age) {
    return '$age سنة';
  }

  @override
  String get deliveries => 'التسليمات';

  @override
  String get noDeliveries => 'لم يُعتمد أي تسليم بعد';

  @override
  String get watched => 'تمت المشاهدة';

  @override
  String get notWatched => 'جديد';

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
}
