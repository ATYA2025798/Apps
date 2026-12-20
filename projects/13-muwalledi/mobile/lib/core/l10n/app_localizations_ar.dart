// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'مولّدي';

  @override
  String get tagline => 'قراءة بصورة، فاتورة عادلة، تحصيل بلا دفاتر';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get password => 'كلمة المرور';

  @override
  String get required => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get sessionExpired => 'انتهت الجلسة، سجّل الدخول مرة أخرى';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get errorNetwork => 'لا يوجد اتصال بالخادم';

  @override
  String get errorUnauthorized => 'انتهت الجلسة';

  @override
  String get errorForbidden =>
      'هذا الحساب لا يستخدم التطبيق. المالك والمحاسب يعملان من لوحة التحكم.';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get offlineBanner =>
      'أنت غير متصل — ما تسجله يُحفظ ويُرسل عند عودة الاتصال';

  @override
  String get syncNow => 'مزامنة الآن';

  @override
  String pendingSync(int count) {
    return '$count بانتظار الإرسال';
  }

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'تمت المزامنة',
      'running': 'المزامنة جارية',
      'offline': 'لا اتصال — سيُعاد لاحقاً',
      'other': 'تعذّرت المزامنة',
    });
    return '$_temp0';
  }

  @override
  String get tabRoute => 'مساري';

  @override
  String get tabOrders => 'الأوامر';

  @override
  String get tabDay => 'اليوم';

  @override
  String get tabMore => 'المزيد';

  @override
  String get tabAccount => 'رصيدي';

  @override
  String get tabBills => 'فواتيري';

  @override
  String get tabReadings => 'قراءاتي';

  @override
  String get tabSchedule => 'الجدول';

  @override
  String get searchRoute => 'بحث بالاسم أو الرقم أو العداد';

  @override
  String get allLines => 'كل الخطوط';

  @override
  String get notReadOnly => 'لم تُقرأ هذا الأسبوع';

  @override
  String get routeEmpty =>
      'لا يوجد مشتركون على خطوطك بعد. اسحب للأسفل للمزامنة.';

  @override
  String get noResults => 'لا نتائج';

  @override
  String get readThisWeek => 'قُرئ هذا الأسبوع';

  @override
  String get balance => 'الرصيد';

  @override
  String get credit => 'رصيد دائن';

  @override
  String get lastReading => 'آخر قراءة';

  @override
  String get noReading => 'لا توجد قراءة';

  @override
  String get meter => 'العداد';

  @override
  String get line => 'الخط';

  @override
  String get address => 'العنوان';

  @override
  String amperes(int n) {
    return '$n أمبير';
  }

  @override
  String billingType(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {
      'metered': 'عداد',
      'ampere': 'أمبير',
      'flat': 'مقطوع',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String status(String status) {
    String _temp0 = intl.Intl.selectLogic(status, {
      'active': 'فعّال',
      'suspended': 'موقوف',
      'disconnected': 'مقطوع',
      'closed': 'مغلق',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String openBills(int n) {
    return '$n فاتورة مفتوحة';
  }

  @override
  String pendingOrderBadge(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {
      'disconnect': 'أمر قطع',
      'reconnect': 'أمر وصل',
      'other': 'أمر',
    });
    return '$_temp0';
  }

  @override
  String get takeReading => 'إدخال قراءة';

  @override
  String get collectPayment => 'تحصيل دفعة';

  @override
  String get call => 'اتصال';

  @override
  String get readingTitle => 'قراءة العداد';

  @override
  String get readingValue => 'القراءة (كيلوواط)';

  @override
  String previousValue(String v) {
    return 'السابقة: $v';
  }

  @override
  String consumptionPreview(int n) {
    return 'الاستهلاك: $n كيلوواط';
  }

  @override
  String get takePhoto => 'صوّر العداد';

  @override
  String get retakePhoto => 'إعادة التصوير';

  @override
  String get photoRequired => 'صورة العداد مطلوبة قبل الحفظ';

  @override
  String readingLower(String v) {
    return 'القراءة أقل من السابقة ($v). إن دار العداد أو استُبدل أبلغ المالك.';
  }

  @override
  String get readingHighHint =>
      'الاستهلاك أعلى بكثير من المعتاد — تأكد من الرقم والصورة';

  @override
  String get readingZeroHint => 'لا استهلاك منذ القراءة السابقة';

  @override
  String get save => 'حفظ';

  @override
  String get readingSaved => 'حُفظت القراءة وستُرسل مع الصورة';

  @override
  String get noMeter => 'لا يوجد عداد فعّال لهذا المشترك';

  @override
  String get paymentTitle => 'تحصيل دفعة';

  @override
  String get amount => 'المبلغ';

  @override
  String get invalidAmount => 'مبلغ غير صالح';

  @override
  String get method => 'طريقة الدفع';

  @override
  String methodName(String m) {
    String _temp0 = intl.Intl.selectLogic(m, {
      'cash': 'نقدي',
      'transfer': 'تحويل',
      'wallet': 'محفظة',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String get reference => 'رقم الحوالة / المرجع';

  @override
  String get payFull => 'كامل الرصيد';

  @override
  String get confirmPayment => 'تأكيد التحصيل';

  @override
  String get receiptTitle => 'إيصال';

  @override
  String get receiptPending => 'رقم الإيصال يصدر بعد المزامنة';

  @override
  String receiptNo(String no) {
    return 'رقم الإيصال: $no';
  }

  @override
  String balanceAfter(String v) {
    return 'الرصيد بعد الدفع: $v';
  }

  @override
  String get shareWhatsapp => 'مشاركة عبر واتساب';

  @override
  String get sharePdf => 'مشاركة PDF';

  @override
  String get pdfAfterSync => 'ملف PDF متاح بعد المزامنة';

  @override
  String whatsappReceipt(
    String account,
    String amount,
    String name,
    String receipt,
  ) {
    return 'مرحباً $name\nاستلمنا دفعتكم $amount — اشتراك $account.\n$receipt\n— مولّدي';
  }

  @override
  String get done => 'تم';

  @override
  String get ordersEmpty => 'لا أوامر قطع أو وصل بانتظارك';

  @override
  String orderType(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {
      'disconnect': 'قطع',
      'reconnect': 'وصل',
      'other': 'أمر',
    });
    return '$_temp0';
  }

  @override
  String get markDone => 'تم التنفيذ';

  @override
  String get doneWaitingSync => 'نُفذ — بانتظار المزامنة';

  @override
  String confirmOrder(String name, String type) {
    return 'تأكيد تنفيذ $type للمشترك $name؟';
  }

  @override
  String get notes => 'ملاحظات';

  @override
  String get cancel => 'إلغاء';

  @override
  String get dayTitle => 'إغلاق اليوم';

  @override
  String get cashToday => 'المحصّل نقداً اليوم (على هذا الجهاز)';

  @override
  String paymentsToday(int n) {
    return '$n دفعة نقدية';
  }

  @override
  String serverCash(String v) {
    return 'حسب الخادم: $v';
  }

  @override
  String get handedOver => 'المبلغ المسلَّم';

  @override
  String difference(String v) {
    return 'الفرق: $v';
  }

  @override
  String get closeDay => 'إغلاق اليوم وإرسال التسوية';

  @override
  String get dayClosed => 'أُرسلت تسوية اليوم (تُعتمد من المحاسب)';

  @override
  String get todayPayments => 'دفعات اليوم';

  @override
  String get syncTitle => 'طابور المزامنة';

  @override
  String lastSync(String t) {
    return 'آخر مزامنة: $t';
  }

  @override
  String get neverSynced => 'لم تتم المزامنة بعد';

  @override
  String get queueEmpty => 'لا شيء بانتظار الإرسال';

  @override
  String get problems => 'عناصر رفضها الخادم أو تتعثر';

  @override
  String kind(String k) {
    String _temp0 = intl.Intl.selectLogic(k, {
      'reading': 'قراءة',
      'photo': 'صورة عداد',
      'payment': 'دفعة',
      'order_done': 'تنفيذ أمر',
      'session_close': 'إغلاق يوم',
      'other': 'عنصر',
    });
    return '$_temp0';
  }

  @override
  String get retryItem => 'إعادة الإرسال';

  @override
  String get settings => 'الإعدادات';

  @override
  String get language => 'اللغة';

  @override
  String get theme => 'المظهر';

  @override
  String get themeSystem => 'حسب الجهاز';

  @override
  String get themeLight => 'فاتح';

  @override
  String get themeDark => 'داكن';

  @override
  String myLines(String lines) {
    return 'خطوطي: $lines';
  }

  @override
  String get accountTitle => 'حسابي';

  @override
  String get youOwe => 'المستحق عليك';

  @override
  String get youHaveCredit => 'رصيدك الدائن';

  @override
  String get lastBill => 'آخر فاتورة';

  @override
  String lastPayment(String amount, String date) {
    return 'آخر دفعة: $amount — $date';
  }

  @override
  String period(String from, String to) {
    return 'الدورة $from — $to';
  }

  @override
  String consumptionKwh(int n) {
    return '$n كيلوواط';
  }

  @override
  String dueDate(String d) {
    return 'الاستحقاق $d';
  }

  @override
  String billStatus(String s) {
    String _temp0 = intl.Intl.selectLogic(s, {
      'unpaid': 'غير مدفوعة',
      'partial': 'مدفوعة جزئياً',
      'paid': 'مدفوعة',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String get billsEmpty => 'لا فواتير بعد';

  @override
  String get readingsEmpty => 'لا قراءات بعد';

  @override
  String flag(String f) {
    String _temp0 = intl.Intl.selectLogic(f, {
      'anomaly_high': 'استهلاك مرتفع — قيد المراجعة',
      'anomaly_zero': 'استهلاك صفري',
      'rollover': 'دوران العداد',
      'other': '',
    });
    return '$_temp0';
  }

  @override
  String get viewPhoto => 'صورة العداد';

  @override
  String get noPhoto => 'الصورة لم تُرفع بعد';

  @override
  String operatingHours(String source) {
    return 'ساعات التشغيل — $source';
  }

  @override
  String get announcements => 'إعلانات وانقطاعات';

  @override
  String get noAnnouncements => 'لا إعلانات حالياً';

  @override
  String get noSchedule => 'لم يُحدد جدول تشغيل';

  @override
  String get everyDay => 'كل يوم';

  @override
  String days(String d) {
    String _temp0 = intl.Intl.selectLogic(d, {
      '0': 'الأحد',
      '1': 'الاثنين',
      '2': 'الثلاثاء',
      '3': 'الأربعاء',
      '4': 'الخميس',
      '5': 'الجمعة',
      '6': 'السبت',
      'other': '',
    });
    return '$_temp0';
  }

  @override
  String get billPdf => 'فاتورة PDF';
}
