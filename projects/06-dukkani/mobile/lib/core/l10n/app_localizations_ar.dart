// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'دكاني';

  @override
  String get tagline => 'بيعك ودفتر ديونك… في جيبك';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get phoneOptional => 'الجوال (اختياري)';

  @override
  String get password => 'كلمة المرور';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get logout => 'تسجيل الخروج';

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
  String get errorNetwork => 'لا يوجد اتصال بالخادم.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد.';

  @override
  String get errorForbidden => 'هذا الحساب لا يملك صلاحية هنا.';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع.';

  @override
  String get offlineBanner =>
      'أنت غير متصل، البيع والتسديد يُحفظان على الجهاز ويُرفعان تلقائياً.';

  @override
  String get syncNow => 'مزامنة الآن';

  @override
  String get tabSell => 'البيع';

  @override
  String get debts => 'الديون';

  @override
  String get stock => 'المخزون';

  @override
  String get tabReport => 'التقرير';

  @override
  String get more => 'المزيد';

  @override
  String get scanBarcode => 'مسح باركود';

  @override
  String get searchProducts => 'ابحث باسم الصنف أو الباركود';

  @override
  String get all => 'الكل';

  @override
  String get emptyCatalog => 'لا توجد أصناف بعد. اسحب الكتالوج بالمزامنة.';

  @override
  String get noResults => 'لا نتائج.';

  @override
  String get byWeight => 'بالوزن';

  @override
  String get cart => 'السلة';

  @override
  String get cartEmpty => 'السلة فارغة';

  @override
  String get clearCart => 'تفريغ';

  @override
  String get subtotal => 'المجموع';

  @override
  String get discount => 'خصم';

  @override
  String get pay => 'الدفع';

  @override
  String get decrease => 'إنقاص';

  @override
  String get increase => 'زيادة';

  @override
  String get remove => 'حذف';

  @override
  String get weightKg => 'الوزن';

  @override
  String get kg => 'كغ';

  @override
  String get cancel => 'إلغاء';

  @override
  String get add => 'إضافة';

  @override
  String get save => 'حفظ';

  @override
  String get confirm => 'تأكيد';

  @override
  String get ok => 'حسناً';

  @override
  String get done => 'تم';

  @override
  String get saved => 'تم الحفظ';

  @override
  String get checkout => 'الدفع';

  @override
  String get total => 'الإجمالي';

  @override
  String get payCash => 'نقدي';

  @override
  String get payDebt => 'دين';

  @override
  String get payMixed => 'مختلط';

  @override
  String get payApp => 'تطبيق';

  @override
  String get chooseCustomerRequired => 'اختر الزبون (مطلوب للدين)';

  @override
  String get chooseCustomerOptional => 'زبون (اختياري)';

  @override
  String get balance => 'الرصيد';

  @override
  String get limit => 'الحد';

  @override
  String get cashPart => 'نقداً';

  @override
  String get appPart => 'تطبيق';

  @override
  String get debtPart => 'على الحساب';

  @override
  String get payInUsd => 'الدفع بالدولار';

  @override
  String get usdTendered => 'المبلغ المستلم بالدولار';

  @override
  String get changeDue => 'الباقي للزبون';

  @override
  String get notEnough => 'المبلغ لا يكفي';

  @override
  String get confirmSale => 'إتمام البيع';

  @override
  String get badSplit => 'مجموع النقدي والتطبيق أكبر من الإجمالي.';

  @override
  String get debtNeedsCustomer => 'البيع بالدين يحتاج اختيار زبون.';

  @override
  String get overLimitTitle => 'تجاوز حد الائتمان';

  @override
  String get ownerPin => 'رمز المالك (PIN)';

  @override
  String get wrongPin => 'الرمز غير صحيح';

  @override
  String get pinOfflineNote =>
      'أنت غير متصل: سيتحقق الخادم من الرمز عند المزامنة، والرمز الخاطئ يجعل البيع «يحتاج مراجعة».';

  @override
  String get receipt => 'الإيصال';

  @override
  String get receiptNo => 'رقم';

  @override
  String get pendingNumber => 'يُرقّم بعد المزامنة';

  @override
  String get shareReceipt => 'مشاركة الإيصال كصورة';

  @override
  String get newSale => 'بيع جديد';

  @override
  String get thanks => 'شكراً لزيارتكم';

  @override
  String get receiptShareText => 'إيصال الشراء';

  @override
  String get notFound => 'غير موجود';

  @override
  String get torch => 'الكشاف';

  @override
  String get cameraError =>
      'تعذّر تشغيل الكاميرا. اسمح بالوصول للكاميرا أو ابحث بالاسم.';

  @override
  String get searchCustomers => 'ابحث بالاسم أو الجوال';

  @override
  String get newCustomer => 'زبون جديد';

  @override
  String get name => 'الاسم';

  @override
  String get newCustomerLimitNote =>
      'يحصل الزبون الجديد على حد الائتمان الافتراضي، والمالك يعدّله من اللوحة.';

  @override
  String get inDebtOnly => 'عليهم ديون';

  @override
  String get noDebts => 'لا أحد عليه دين.';

  @override
  String get noCustomers => 'لا يوجد زبائن بعد.';

  @override
  String get notSyncedYet => 'لم يُرفع بعد';

  @override
  String get overLimit => 'تجاوز الحد';

  @override
  String get customer => 'زبون';

  @override
  String get owes => 'عليه';

  @override
  String get inCredit => 'له رصيد';

  @override
  String get settled => 'لا يوجد رصيد';

  @override
  String get recordPayment => 'تسديد';

  @override
  String get whatsapp => 'واتساب';

  @override
  String get noPhoneForWhatsapp => 'لا يوجد رقم جوال لإرسال كشف الحساب.';

  @override
  String get whatsappAfterSync => 'زر واتساب يعمل بعد مزامنة الزبون.';

  @override
  String get statement => 'كشف الحساب';

  @override
  String get statementOffline =>
      'كشف الحساب يحتاج اتصالاً. الرصيد أعلاه محدّث بما على هذا الجهاز.';

  @override
  String get noEntries => 'لا قيود بعد.';

  @override
  String get reversal => 'عكس';

  @override
  String get typeDebt => 'دين';

  @override
  String get typePayment => 'تسديد';

  @override
  String get typeAdjustment => 'تسوية';

  @override
  String get shekel => 'شيكل';

  @override
  String get dollar => 'دولار';

  @override
  String get amount => 'المبلغ';

  @override
  String get paymentSaved => 'تم تسجيل التسديد';

  @override
  String get lowStockOnly => 'قاربت النفاد';

  @override
  String get noLowStock => 'لا أصناف قاربت النفاد.';

  @override
  String get costLabel => 'شراء: ';

  @override
  String get damage => 'تالف';

  @override
  String get countFix => 'تصحيح جرد';

  @override
  String get countFixHelp => 'موجب للزيادة وسالب للنقص';

  @override
  String get quantity => 'الكمية';

  @override
  String get note => 'ملاحظة';

  @override
  String get todayReport => 'تقرير اليوم';

  @override
  String get cachedReport => 'آخر تقرير محفوظ (غير متصل)';

  @override
  String get sales => 'المبيعات';

  @override
  String get profit => 'الربح';

  @override
  String get newDebt => 'دين جديد';

  @override
  String get collected => 'ديون محصّلة';

  @override
  String get outstandingDebts => 'إجمالي الديون المستحقة';

  @override
  String get topProducts => 'أكثر الأصناف مبيعاً';

  @override
  String get noSalesYet => 'لا مبيعات بعد.';

  @override
  String get lowStock => 'قاربت النفاد';

  @override
  String get cashSession => 'وردية الصندوق';

  @override
  String get noOpenSession => 'لا توجد وردية مفتوحة.';

  @override
  String get openSession => 'فتح وردية';

  @override
  String get closeSession => 'إغلاق الوردية';

  @override
  String get openingFloat => 'رصيد البداية';

  @override
  String get countedCash => 'النقد المعدود';

  @override
  String get openedAt => 'فُتحت';

  @override
  String get salesInSession => 'فواتير الوردية';

  @override
  String get expectedCash => 'النقد المتوقع';

  @override
  String get expectedNote =>
      'المتوقع = رصيد البداية + النقد من المبيعات + تسديدات الديون النقدية (بعد المزامنة).';

  @override
  String get sessionClosed => 'أُغلقت الوردية';

  @override
  String get difference => 'الفرق';

  @override
  String get sync => 'المزامنة';

  @override
  String get pendingItems => 'بانتظار الرفع';

  @override
  String get lastSync => 'آخر مزامنة';

  @override
  String get syncProblems => 'تنبيهات المزامنة';

  @override
  String get noSyncProblems => 'كل شيء مرفوع.';

  @override
  String get needsReviewNote =>
      'بيع فوق الحد بدون رمز مالك صحيح، بانتظار مراجعة المالك.';

  @override
  String get kindSale => 'فاتورة';

  @override
  String get kindPayment => 'تسديد';

  @override
  String get kindCustomer => 'زبون';

  @override
  String get roleOwner => 'المالك';

  @override
  String get roleCashier => 'كاشير';

  @override
  String pendingSync(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عنصراً بانتظار الرفع',
      few: '$count عناصر بانتظار الرفع',
      two: 'عنصران بانتظار الرفع',
      one: 'عنصر واحد بانتظار الرفع',
      zero: 'لا شيء بانتظار الرفع',
    );
    return '$_temp0';
  }

  @override
  String receiptsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count فاتورة',
      few: '$count فواتير',
      two: 'فاتورتان',
      one: 'فاتورة واحدة',
      zero: 'لا فواتير',
    );
    return '$_temp0';
  }

  @override
  String get logoutStay => 'ابقَ حتى تُرفع';

  @override
  String get logoutAnyway => 'اخرج واحذفها';

  @override
  String get closeAnyway => 'أغلق الآن';

  @override
  String get whatsappNeedsSync =>
      'آخر حركة لهذا الزبون لم تُرفع بعد، فالرسالة ستحمل الرصيد القديم. أعد المحاولة عند عودة الإنترنت.';

  @override
  String paymentOverDebt(String debt, String credit) {
    return 'المبلغ أكبر من دينه $debt. سيصبح له رصيد $credit.';
  }

  @override
  String closeWithUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عملية',
      few: '$count عمليات',
      two: 'عمليتان',
      one: 'عملية واحدة',
    );
    return 'لم يُرفع بعد: $_temp0. نقدها غير محسوب في المتوقع، فقد يظهر الفرق أكبر من الحقيقة حتى تُرفع.';
  }

  @override
  String logoutUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عملية',
      few: '$count عمليات',
      two: 'عمليتان',
      one: 'عملية واحدة',
    );
    return 'لم يُرفع بعد: $_temp0. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.';
  }

  @override
  String barcodeUnknown(String code) {
    return 'باركود غير معروف: $code';
  }

  @override
  String overLimitBody(String limit) {
    return 'هذا البيع يتجاوز حد ائتمان الزبون ($limit). أدخل رمز المالك للموافقة.';
  }

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'تمت المزامنة',
      'running': 'المزامنة جارية…',
      'offline': 'غير متصل، ستُعاد المحاولة',
      'error': 'رفض الخادم بعض البيانات',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String left(String count) {
    return 'باقي $count';
  }

  @override
  String get outOfStock => 'خلص';

  @override
  String get debtBook => 'دفتر الديون';

  @override
  String creditLeft(String left, String limit) {
    return 'باقي $left من حد $limit';
  }

  @override
  String overLimitBy(String amount) {
    return 'فوق الحد بمقدار $amount';
  }

  @override
  String get owedByAll => 'لك عند الزبائن';

  @override
  String debtorsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count زبوناً عليهم ديون',
      few: '$count زبائن عليهم ديون',
      two: 'زبونان عليهما دين',
      one: 'زبون واحد عليه دين',
      zero: 'لا أحد عليه دين',
    );
    return '$_temp0';
  }

  @override
  String overLimitCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count فوق الحد',
      few: '$count فوق الحد',
      two: 'اثنان فوق الحد',
      one: 'واحد فوق الحد',
      zero: 'لا أحد فوق الحد',
    );
    return '$_temp0';
  }

  @override
  String lowCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count صنفاً قارب النفاد',
      few: '$count أصناف قاربت النفاد',
      two: 'صنفان قاربا النفاد',
      one: 'صنف واحد قارب النفاد',
      zero: 'كل الأصناف متوفرة',
    );
    return '$_temp0';
  }

  @override
  String itemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count صنفاً',
      few: '$count أصناف',
      two: 'صنفان',
      one: 'صنف واحد',
      zero: 'لا أصناف',
    );
    return '$_temp0';
  }

  @override
  String get salesByHour => 'الفواتير حسب الساعة';

  @override
  String busiestHour(String hour) {
    return 'الأكثر: الساعة $hour';
  }

  @override
  String get paidHow => 'كيف دفع الزبائن';

  @override
  String get settings => 'الإعدادات';

  @override
  String get howToPay => 'طريقة الدفع';

  @override
  String dollarRate(String rate, String amount) {
    return 'سعر الدولار $rate، المطلوب $amount';
  }

  @override
  String balanceAfter(String amount) {
    return 'الرصيد بعدها $amount';
  }

  @override
  String soldQty(String count) {
    return 'بيع منه $count';
  }

  @override
  String get drawerNow => 'المفروض في الصندوق الآن';
}
