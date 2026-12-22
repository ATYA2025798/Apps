// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'صيانتي';

  @override
  String get tagline => 'جهازك بأمان… وحالته أمام عينيك';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get loginHint => 'حساب الفني يُنشئه صاحب المحل من لوحة التحكم.';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'كلمة المرور';

  @override
  String get showPassword => 'إظهار كلمة المرور';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get profile => 'حسابي';

  @override
  String get roleTechnician => 'فني صيانة';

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
  String get about => 'عن التطبيق';

  @override
  String get attribution =>
      'صيانتي، تطبيق الفني. الخط: IBM Plex Sans Arabic (رخصة OFL).';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get confirm => 'تأكيد';

  @override
  String get close => 'إغلاق';

  @override
  String get save => 'حفظ';

  @override
  String get add => 'إضافة';

  @override
  String get remove => 'حذف';

  @override
  String get show => 'إظهار';

  @override
  String get hide => 'إخفاء';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'تعذر الاتصال بالخادم. تحقق من الإنترنت.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String get errorForbidden => 'ليست لديك صلاحية على هذه التذكرة';

  @override
  String get useDashboard =>
      'هذا الحساب للاستقبال أو المالك؛ استخدم لوحة التحكم على الويب. التطبيق مخصص للفنيين.';

  @override
  String get offlineBanner => 'غير متصل، تُعرض آخر نسخة محفوظة';

  @override
  String get staleData => 'نسخة محفوظة على الجهاز، قد لا تكون الأحدث';

  @override
  String get myTickets => 'تذاكري';

  @override
  String benchCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n جهاز معك',
      many: '$n جهازاً معك',
      few: '$n أجهزة معك',
      two: 'جهازان معك',
      one: 'جهاز واحد معك',
      zero: 'لا أجهزة معك',
    );
    return '$_temp0';
  }

  @override
  String lateCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n تأخرت عن موعدها',
      two: 'اثنان تأخرا عن موعدهما',
      one: 'واحد تأخر عن موعده',
    );
    return '$_temp0';
  }

  @override
  String get deviceFacts => 'الجهاز';

  @override
  String get serial => 'الرقم التسلسلي';

  @override
  String get fits => 'متوافقة';

  @override
  String get openTickets => 'المفتوحة';

  @override
  String get allTickets => 'الكل';

  @override
  String get noTickets => 'لا توجد تذاكر مسندة إليك الآن.';

  @override
  String get ticket => 'تذكرة';

  @override
  String get scanQr => 'مسح رمز الإيصال';

  @override
  String get scanHint => 'وجّه الكاميرا إلى رمز QR على إيصال الاستلام';

  @override
  String get notATicketQr => 'هذا الرمز ليس رمز تذكرة من صيانتي';

  @override
  String get cameraUnavailable =>
      'تعذر تشغيل الكاميرا. اسمح للتطبيق باستخدامها من الإعدادات.';

  @override
  String get underWarranty => 'تحت الضمان';

  @override
  String get hasLock => 'مقفل برمز';

  @override
  String get customer => 'الزبون';

  @override
  String get priority => 'الأولوية';

  @override
  String get dueAt => 'الموعد';

  @override
  String get problem => 'العطل';

  @override
  String get changeStatus => 'تغيير الحالة';

  @override
  String get statusChanged => 'تم تغيير الحالة';

  @override
  String get note => 'ملاحظة';

  @override
  String get noteVisibleToCustomer => 'تظهر للزبون في صفحة التتبع';

  @override
  String get internalNote => 'ملاحظة داخلية';

  @override
  String get whatsappReady => 'رسالة واتساب جاهزة للزبون';

  @override
  String get openWhatsapp => 'فتح واتساب';

  @override
  String get sendQuote => 'إرسال عرض سعر';

  @override
  String get reviseQuote => 'تعديل عرض السعر';

  @override
  String get quoteSent => 'أُرسل العرض للزبون';

  @override
  String get quote => 'عرض السعر';

  @override
  String get item => 'البند';

  @override
  String get qty => 'العدد';

  @override
  String get priceShekel => 'السعر ₪';

  @override
  String get invalidAmount => 'مبلغ غير صالح';

  @override
  String get addLine => 'إضافة بند';

  @override
  String get sendToCustomer => 'إرسال للزبون';

  @override
  String get total => 'الإجمالي';

  @override
  String get intakeCheck => 'فحص الاستلام';

  @override
  String get accessories => 'المستلم مع الجهاز';

  @override
  String get parts => 'قطع الغيار';

  @override
  String get noParts => 'لم تُستخدم قطع بعد';

  @override
  String get addPart => 'إضافة قطعة';

  @override
  String get partAdded => 'أُضيفت القطعة وخُصمت من المخزون';

  @override
  String removePartConfirm(String name) {
    return 'حذف «$name» وإرجاعها للمخزون؟';
  }

  @override
  String get searchParts => 'ابحث بالاسم أو الموديل';

  @override
  String get noPartsFound => 'لا توجد قطع متوفرة بهذا البحث';

  @override
  String inStock(int n) {
    return 'المتوفر $n';
  }

  @override
  String get compatible => 'متوافقة مع هذا الموديل';

  @override
  String get photos => 'الصور';

  @override
  String get noPhotos => 'لا صور بعد';

  @override
  String get photoBefore => 'صورة قبل';

  @override
  String get photoAfter => 'صورة بعد';

  @override
  String get photoAdded => 'رُفعت الصورة';

  @override
  String get timeline => 'الخط الزمني';

  @override
  String get lockCode => 'رمز القفل';

  @override
  String get revealLock => 'إظهار رمز القفل';

  @override
  String get revealLockWarning =>
      'سيُسجَّل هذا الإظهار باسمك في سجل النشاط. لا تكتب الرمز في أي مكان.';

  @override
  String lockHidesIn(int n) {
    return 'يختفي بعد $n ثانية';
  }
}
