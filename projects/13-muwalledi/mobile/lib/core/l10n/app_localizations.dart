import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:material_ui/material_ui.dart' show GlobalMaterialLocalizations;
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegates.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    ...GlobalMaterialLocalizations.delegates,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[Locale('ar'), Locale('en')];

  /// No description provided for @appName.
  ///
  /// In ar, this message translates to:
  /// **'مولّدي'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'قراءة بصورة، فاتورة عادلة، تحصيل بلا دفاتر'**
  String get tagline;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @phone.
  ///
  /// In ar, this message translates to:
  /// **'رقم الجوال'**
  String get phone;

  /// No description provided for @password.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get password;

  /// No description provided for @required.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب'**
  String get required;

  /// No description provided for @invalidPhone.
  ///
  /// In ar, this message translates to:
  /// **'رقم جوال غير صالح'**
  String get invalidPhone;

  /// No description provided for @sessionExpired.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة، سجّل الدخول مرة أخرى'**
  String get sessionExpired;

  /// No description provided for @payTooMuch.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ أكبر من الرصيد'**
  String get payTooMuch;

  /// No description provided for @payTooMuchBody.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد {balance} والمبلغ {amount}. الزيادة {extra} تُحفظ رصيداً للمشترك. هل استلمت هذا المبلغ فعلاً؟'**
  String payTooMuchBody(String balance, String amount, String extra);

  /// No description provided for @payTooMuchYes.
  ///
  /// In ar, this message translates to:
  /// **'نعم، استلمته'**
  String get payTooMuchYes;

  /// No description provided for @payTooMuchEdit.
  ///
  /// In ar, this message translates to:
  /// **'أعدّل المبلغ'**
  String get payTooMuchEdit;

  /// No description provided for @unsentTitle.
  ///
  /// In ar, this message translates to:
  /// **'عندك ما لم يُرسل بعد'**
  String get unsentTitle;

  /// No description provided for @unsentBody.
  ///
  /// In ar, this message translates to:
  /// **'{n} من القراءات والدفعات محفوظة على هذا الجهاز فقط. إن خرجت الآن تُحذف نهائياً. اتصل بالإنترنت وزامن أولاً.'**
  String unsentBody(int n);

  /// No description provided for @stay.
  ///
  /// In ar, this message translates to:
  /// **'أبقى وأزامن'**
  String get stay;

  /// No description provided for @logoutAnyway.
  ///
  /// In ar, this message translates to:
  /// **'خروج وحذفها'**
  String get logoutAnyway;

  /// No description provided for @otherUserUnsent.
  ///
  /// In ar, this message translates to:
  /// **'على هذا الجهاز {n} غير مرسلة باسم {name}. يجب أن يدخل {name} ويزامن أولاً.'**
  String otherUserUnsent(int n, String name);

  /// No description provided for @dayClosedState.
  ///
  /// In ar, this message translates to:
  /// **'أُغلق اليوم: سلّمت {handed}، {diff}'**
  String dayClosedState(String handed, String diff);

  /// No description provided for @dayConfirmed.
  ///
  /// In ar, this message translates to:
  /// **'اعتمد المحاسب هذه التسوية'**
  String get dayConfirmed;

  /// No description provided for @reversedByOwner.
  ///
  /// In ar, this message translates to:
  /// **'ملغاة من الإدارة'**
  String get reversedByOwner;

  /// No description provided for @balanceNow.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد الآن'**
  String get balanceNow;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالخادم'**
  String get errorNetwork;

  /// No description provided for @errorUnauthorized.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة'**
  String get errorUnauthorized;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب لا يستخدم التطبيق. المالك والمحاسب يعملان من لوحة التحكم.'**
  String get errorForbidden;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع'**
  String get errorGeneric;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل — ما تسجله يُحفظ ويُرسل عند عودة الاتصال'**
  String get offlineBanner;

  /// No description provided for @syncNow.
  ///
  /// In ar, this message translates to:
  /// **'مزامنة الآن'**
  String get syncNow;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{count} بانتظار الإرسال'**
  String pendingSync(int count);

  /// No description provided for @syncResult.
  ///
  /// In ar, this message translates to:
  /// **'{state, select, idle{تمت المزامنة} running{المزامنة جارية} offline{لا اتصال — سيُعاد لاحقاً} other{تعذّرت المزامنة}}'**
  String syncResult(String state);

  /// No description provided for @tabRoute.
  ///
  /// In ar, this message translates to:
  /// **'مساري'**
  String get tabRoute;

  /// No description provided for @tabOrders.
  ///
  /// In ar, this message translates to:
  /// **'الأوامر'**
  String get tabOrders;

  /// No description provided for @tabDay.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get tabDay;

  /// No description provided for @tabMore.
  ///
  /// In ar, this message translates to:
  /// **'المزيد'**
  String get tabMore;

  /// No description provided for @tabAccount.
  ///
  /// In ar, this message translates to:
  /// **'رصيدي'**
  String get tabAccount;

  /// No description provided for @tabBills.
  ///
  /// In ar, this message translates to:
  /// **'فواتيري'**
  String get tabBills;

  /// No description provided for @tabReadings.
  ///
  /// In ar, this message translates to:
  /// **'قراءاتي'**
  String get tabReadings;

  /// No description provided for @tabSchedule.
  ///
  /// In ar, this message translates to:
  /// **'الجدول'**
  String get tabSchedule;

  /// No description provided for @searchRoute.
  ///
  /// In ar, this message translates to:
  /// **'بحث بالاسم أو الرقم أو العداد'**
  String get searchRoute;

  /// No description provided for @allLines.
  ///
  /// In ar, this message translates to:
  /// **'كل الخطوط'**
  String get allLines;

  /// No description provided for @notReadOnly.
  ///
  /// In ar, this message translates to:
  /// **'لم تُقرأ هذا الأسبوع'**
  String get notReadOnly;

  /// No description provided for @routeEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد مشتركون على خطوطك بعد. اسحب للأسفل للمزامنة.'**
  String get routeEmpty;

  /// No description provided for @noResults.
  ///
  /// In ar, this message translates to:
  /// **'لا نتائج'**
  String get noResults;

  /// No description provided for @readThisWeek.
  ///
  /// In ar, this message translates to:
  /// **'قُرئ هذا الأسبوع'**
  String get readThisWeek;

  /// No description provided for @balance.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد'**
  String get balance;

  /// No description provided for @credit.
  ///
  /// In ar, this message translates to:
  /// **'رصيد دائن'**
  String get credit;

  /// No description provided for @lastReading.
  ///
  /// In ar, this message translates to:
  /// **'آخر قراءة'**
  String get lastReading;

  /// No description provided for @noReading.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد قراءة'**
  String get noReading;

  /// No description provided for @meter.
  ///
  /// In ar, this message translates to:
  /// **'العداد'**
  String get meter;

  /// No description provided for @line.
  ///
  /// In ar, this message translates to:
  /// **'الخط'**
  String get line;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @amperes.
  ///
  /// In ar, this message translates to:
  /// **'{n} أمبير'**
  String amperes(int n);

  /// No description provided for @billingType.
  ///
  /// In ar, this message translates to:
  /// **'{type, select, metered{عداد} ampere{أمبير} flat{مقطوع} other{-}}'**
  String billingType(String type);

  /// No description provided for @status.
  ///
  /// In ar, this message translates to:
  /// **'{status, select, active{فعّال} suspended{موقوف} disconnected{مقطوع} closed{مغلق} other{-}}'**
  String status(String status);

  /// No description provided for @openBills.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{فاتورة واحدة مفتوحة} =2{فاتورتان مفتوحتان} few{{n} فواتير مفتوحة} other{{n} فاتورة مفتوحة}}'**
  String openBills(int n);

  /// No description provided for @pendingOrderBadge.
  ///
  /// In ar, this message translates to:
  /// **'{type, select, disconnect{أمر قطع} reconnect{أمر وصل} other{أمر}}'**
  String pendingOrderBadge(String type);

  /// No description provided for @takeReading.
  ///
  /// In ar, this message translates to:
  /// **'إدخال قراءة'**
  String get takeReading;

  /// No description provided for @collectPayment.
  ///
  /// In ar, this message translates to:
  /// **'تحصيل دفعة'**
  String get collectPayment;

  /// No description provided for @call.
  ///
  /// In ar, this message translates to:
  /// **'اتصال'**
  String get call;

  /// No description provided for @readingTitle.
  ///
  /// In ar, this message translates to:
  /// **'قراءة العداد'**
  String get readingTitle;

  /// No description provided for @readingValue.
  ///
  /// In ar, this message translates to:
  /// **'القراءة (كيلوواط ساعة)'**
  String get readingValue;

  /// No description provided for @previousValue.
  ///
  /// In ar, this message translates to:
  /// **'السابقة: {v}'**
  String previousValue(String v);

  /// No description provided for @consumptionPreview.
  ///
  /// In ar, this message translates to:
  /// **'الاستهلاك: {n} كيلوواط ساعة'**
  String consumptionPreview(int n);

  /// No description provided for @takePhoto.
  ///
  /// In ar, this message translates to:
  /// **'صوّر العداد'**
  String get takePhoto;

  /// No description provided for @retakePhoto.
  ///
  /// In ar, this message translates to:
  /// **'إعادة التصوير'**
  String get retakePhoto;

  /// No description provided for @photoRequired.
  ///
  /// In ar, this message translates to:
  /// **'صورة العداد مطلوبة قبل الحفظ'**
  String get photoRequired;

  /// No description provided for @readingLower.
  ///
  /// In ar, this message translates to:
  /// **'القراءة أقل من السابقة ({v}). إن دار العداد أو استُبدل أبلغ المالك.'**
  String readingLower(String v);

  /// No description provided for @readingHighHint.
  ///
  /// In ar, this message translates to:
  /// **'الاستهلاك أعلى بكثير من المعتاد — تأكد من الرقم والصورة'**
  String get readingHighHint;

  /// No description provided for @readingZeroHint.
  ///
  /// In ar, this message translates to:
  /// **'لا استهلاك منذ القراءة السابقة'**
  String get readingZeroHint;

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @readingSaved.
  ///
  /// In ar, this message translates to:
  /// **'حُفظت القراءة وستُرسل مع الصورة'**
  String get readingSaved;

  /// No description provided for @noMeter.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد عداد فعّال لهذا المشترك'**
  String get noMeter;

  /// No description provided for @paymentTitle.
  ///
  /// In ar, this message translates to:
  /// **'تحصيل دفعة'**
  String get paymentTitle;

  /// No description provided for @amount.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ'**
  String get amount;

  /// No description provided for @invalidAmount.
  ///
  /// In ar, this message translates to:
  /// **'مبلغ غير صالح'**
  String get invalidAmount;

  /// No description provided for @method.
  ///
  /// In ar, this message translates to:
  /// **'طريقة الدفع'**
  String get method;

  /// No description provided for @methodName.
  ///
  /// In ar, this message translates to:
  /// **'{m, select, cash{نقدي} transfer{تحويل} wallet{محفظة} other{-}}'**
  String methodName(String m);

  /// No description provided for @reference.
  ///
  /// In ar, this message translates to:
  /// **'رقم الحوالة / المرجع'**
  String get reference;

  /// No description provided for @payFull.
  ///
  /// In ar, this message translates to:
  /// **'كامل الرصيد'**
  String get payFull;

  /// No description provided for @confirmPayment.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد التحصيل'**
  String get confirmPayment;

  /// No description provided for @receiptTitle.
  ///
  /// In ar, this message translates to:
  /// **'إيصال'**
  String get receiptTitle;

  /// No description provided for @receiptPending.
  ///
  /// In ar, this message translates to:
  /// **'رقم الإيصال يصدر بعد المزامنة'**
  String get receiptPending;

  /// No description provided for @receiptNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم الإيصال: {no}'**
  String receiptNo(String no);

  /// No description provided for @balanceAfter.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد بعد الدفع: {v}'**
  String balanceAfter(String v);

  /// No description provided for @shareWhatsapp.
  ///
  /// In ar, this message translates to:
  /// **'واتساب'**
  String get shareWhatsapp;

  /// No description provided for @sharePdf.
  ///
  /// In ar, this message translates to:
  /// **'مشاركة PDF'**
  String get sharePdf;

  /// No description provided for @pdfAfterSync.
  ///
  /// In ar, this message translates to:
  /// **'ملف PDF متاح بعد المزامنة'**
  String get pdfAfterSync;

  /// No description provided for @whatsappReceipt.
  ///
  /// In ar, this message translates to:
  /// **'مرحباً {name}\nاستلمنا دفعتكم {amount} — اشتراك {account}.\n{receipt}\n— مولّدي'**
  String whatsappReceipt(String account, String amount, String name, String receipt);

  /// No description provided for @done.
  ///
  /// In ar, this message translates to:
  /// **'تم'**
  String get done;

  /// No description provided for @ordersEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا أوامر قطع أو وصل بانتظارك'**
  String get ordersEmpty;

  /// No description provided for @orderType.
  ///
  /// In ar, this message translates to:
  /// **'{type, select, disconnect{قطع} reconnect{وصل} other{أمر}}'**
  String orderType(String type);

  /// No description provided for @markDone.
  ///
  /// In ar, this message translates to:
  /// **'تم التنفيذ'**
  String get markDone;

  /// No description provided for @doneWaitingSync.
  ///
  /// In ar, this message translates to:
  /// **'نُفذ — بانتظار المزامنة'**
  String get doneWaitingSync;

  /// No description provided for @confirmOrder.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد تنفيذ {type} للمشترك {name}؟'**
  String confirmOrder(String name, String type);

  /// No description provided for @notes.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات'**
  String get notes;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @dayTitle.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق اليوم'**
  String get dayTitle;

  /// No description provided for @cashToday.
  ///
  /// In ar, this message translates to:
  /// **'المحصّل نقداً اليوم (على هذا الجهاز)'**
  String get cashToday;

  /// No description provided for @paymentsToday.
  ///
  /// In ar, this message translates to:
  /// **'{n} دفعة نقدية'**
  String paymentsToday(int n);

  /// No description provided for @serverCash.
  ///
  /// In ar, this message translates to:
  /// **'حسب الخادم: {v}'**
  String serverCash(String v);

  /// No description provided for @handedOver.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ المسلَّم'**
  String get handedOver;

  /// No description provided for @difference.
  ///
  /// In ar, this message translates to:
  /// **'الفرق: {v}'**
  String difference(String v);

  /// No description provided for @closeDay.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق اليوم وإرسال التسوية'**
  String get closeDay;

  /// No description provided for @dayClosed.
  ///
  /// In ar, this message translates to:
  /// **'أُرسلت تسوية اليوم (تُعتمد من المحاسب)'**
  String get dayClosed;

  /// No description provided for @todayPayments.
  ///
  /// In ar, this message translates to:
  /// **'دفعات اليوم'**
  String get todayPayments;

  /// No description provided for @syncTitle.
  ///
  /// In ar, this message translates to:
  /// **'طابور المزامنة'**
  String get syncTitle;

  /// No description provided for @lastSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر مزامنة: {t}'**
  String lastSync(String t);

  /// No description provided for @neverSynced.
  ///
  /// In ar, this message translates to:
  /// **'لم تتم المزامنة بعد'**
  String get neverSynced;

  /// No description provided for @queueEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا شيء بانتظار الإرسال'**
  String get queueEmpty;

  /// No description provided for @problems.
  ///
  /// In ar, this message translates to:
  /// **'عناصر رفضها الخادم أو تتعثر'**
  String get problems;

  /// No description provided for @kind.
  ///
  /// In ar, this message translates to:
  /// **'{k, select, reading{قراءة} photo{صورة عداد} payment{دفعة} order_done{تنفيذ أمر} session_close{إغلاق يوم} other{عنصر}}'**
  String kind(String k);

  /// No description provided for @retryItem.
  ///
  /// In ar, this message translates to:
  /// **'إعادة الإرسال'**
  String get retryItem;

  /// No description provided for @settings.
  ///
  /// In ar, this message translates to:
  /// **'الإعدادات'**
  String get settings;

  /// No description provided for @language.
  ///
  /// In ar, this message translates to:
  /// **'اللغة'**
  String get language;

  /// No description provided for @theme.
  ///
  /// In ar, this message translates to:
  /// **'المظهر'**
  String get theme;

  /// No description provided for @themeSystem.
  ///
  /// In ar, this message translates to:
  /// **'حسب الجهاز'**
  String get themeSystem;

  /// No description provided for @themeLight.
  ///
  /// In ar, this message translates to:
  /// **'فاتح'**
  String get themeLight;

  /// No description provided for @themeDark.
  ///
  /// In ar, this message translates to:
  /// **'داكن'**
  String get themeDark;

  /// No description provided for @myLines.
  ///
  /// In ar, this message translates to:
  /// **'خطوطي: {lines}'**
  String myLines(String lines);

  /// No description provided for @accountTitle.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get accountTitle;

  /// No description provided for @youOwe.
  ///
  /// In ar, this message translates to:
  /// **'المستحق عليك'**
  String get youOwe;

  /// No description provided for @youHaveCredit.
  ///
  /// In ar, this message translates to:
  /// **'رصيدك الدائن'**
  String get youHaveCredit;

  /// No description provided for @lastBill.
  ///
  /// In ar, this message translates to:
  /// **'آخر فاتورة'**
  String get lastBill;

  /// No description provided for @period.
  ///
  /// In ar, this message translates to:
  /// **'الدورة {from} — {to}'**
  String period(String from, String to);

  /// No description provided for @consumptionKwh.
  ///
  /// In ar, this message translates to:
  /// **'{n} كيلوواط ساعة'**
  String consumptionKwh(int n);

  /// No description provided for @dueDate.
  ///
  /// In ar, this message translates to:
  /// **'الاستحقاق {d}'**
  String dueDate(String d);

  /// No description provided for @billStatus.
  ///
  /// In ar, this message translates to:
  /// **'{s, select, unpaid{غير مدفوعة} partial{مدفوعة جزئياً} paid{مدفوعة} other{-}}'**
  String billStatus(String s);

  /// No description provided for @billsEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا فواتير بعد'**
  String get billsEmpty;

  /// No description provided for @readingsEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا قراءات بعد'**
  String get readingsEmpty;

  /// No description provided for @flag.
  ///
  /// In ar, this message translates to:
  /// **'{f, select, anomaly_high{استهلاك مرتفع — قيد المراجعة} anomaly_zero{استهلاك صفري} rollover{دوران العداد} other{}}'**
  String flag(String f);

  /// No description provided for @viewPhoto.
  ///
  /// In ar, this message translates to:
  /// **'صورة العداد'**
  String get viewPhoto;

  /// No description provided for @noPhoto.
  ///
  /// In ar, this message translates to:
  /// **'الصورة لم تُرفع بعد'**
  String get noPhoto;

  /// No description provided for @operatingHours.
  ///
  /// In ar, this message translates to:
  /// **'ساعات التشغيل — {source}'**
  String operatingHours(String source);

  /// No description provided for @announcements.
  ///
  /// In ar, this message translates to:
  /// **'إعلانات وانقطاعات'**
  String get announcements;

  /// No description provided for @noAnnouncements.
  ///
  /// In ar, this message translates to:
  /// **'لا إعلانات حالياً'**
  String get noAnnouncements;

  /// No description provided for @noSchedule.
  ///
  /// In ar, this message translates to:
  /// **'لم يُحدد جدول تشغيل'**
  String get noSchedule;

  /// No description provided for @everyDay.
  ///
  /// In ar, this message translates to:
  /// **'كل يوم'**
  String get everyDay;

  /// No description provided for @days.
  ///
  /// In ar, this message translates to:
  /// **'{d, select, 0{الأحد} 1{الاثنين} 2{الثلاثاء} 3{الأربعاء} 4{الخميس} 5{الجمعة} 6{السبت} other{}}'**
  String days(String d);

  /// No description provided for @billPdf.
  ///
  /// In ar, this message translates to:
  /// **'فاتورة PDF'**
  String get billPdf;

  /// No description provided for @powerOn.
  ///
  /// In ar, this message translates to:
  /// **'الكهرباء واصلة'**
  String get powerOn;

  /// No description provided for @powerOff.
  ///
  /// In ar, this message translates to:
  /// **'الكهرباء واقفة الآن'**
  String get powerOff;

  /// No description provided for @powerUntil.
  ///
  /// In ar, this message translates to:
  /// **'حتى {t} حسب الجدول'**
  String powerUntil(String t);

  /// No description provided for @powerNext.
  ///
  /// In ar, this message translates to:
  /// **'تبدأ {t} حسب الجدول'**
  String powerNext(String t);

  /// No description provided for @powerLineOff.
  ///
  /// In ar, this message translates to:
  /// **'اشتراكك مقطوع'**
  String get powerLineOff;

  /// No description provided for @payFirst.
  ///
  /// In ar, this message translates to:
  /// **'راجع المحصّل أو المكتب لإعادة الوصل.'**
  String get payFirst;

  /// No description provided for @readProgress.
  ///
  /// In ar, this message translates to:
  /// **'{done} من {all}'**
  String readProgress(int done, int all);

  /// No description provided for @date.
  ///
  /// In ar, this message translates to:
  /// **'التاريخ'**
  String get date;

  /// No description provided for @tomorrow.
  ///
  /// In ar, this message translates to:
  /// **'غداً'**
  String get tomorrow;

  /// No description provided for @subscriberNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم الاشتراك'**
  String get subscriberNo;

  /// No description provided for @subscription.
  ///
  /// In ar, this message translates to:
  /// **'الاشتراك'**
  String get subscription;

  /// No description provided for @state.
  ///
  /// In ar, this message translates to:
  /// **'الحالة'**
  String get state;

  /// No description provided for @source.
  ///
  /// In ar, this message translates to:
  /// **'المصدر'**
  String get source;

  /// No description provided for @lastPaymentTitle.
  ///
  /// In ar, this message translates to:
  /// **'آخر دفعة'**
  String get lastPaymentTitle;

  /// No description provided for @syncProblemsNone.
  ///
  /// In ar, this message translates to:
  /// **'كل ما سجلته وصل'**
  String get syncProblemsNone;

  /// No description provided for @listSeparator.
  ///
  /// In ar, this message translates to:
  /// **'، '**
  String get listSeparator;

  /// No description provided for @owes.
  ///
  /// In ar, this message translates to:
  /// **'عليه'**
  String get owes;

  /// No description provided for @inCredit.
  ///
  /// In ar, this message translates to:
  /// **'له'**
  String get inCredit;

  /// No description provided for @settled.
  ///
  /// In ar, this message translates to:
  /// **'مسدّد'**
  String get settled;

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور'**
  String get showPassword;

  /// No description provided for @hidePassword.
  ///
  /// In ar, this message translates to:
  /// **'إخفاء كلمة المرور'**
  String get hidePassword;

  /// No description provided for @receiptSent.
  ///
  /// In ar, this message translates to:
  /// **'وصلت الدفعة إلى الخادم'**
  String get receiptSent;

  /// No description provided for @scheduleFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر تحميل جدول الكهرباء'**
  String get scheduleFailed;

  /// No description provided for @outageUntil.
  ///
  /// In ar, this message translates to:
  /// **'انقطاع معلن حتى {t}'**
  String outageUntil(String t);

  /// No description provided for @outageOpen.
  ///
  /// In ar, this message translates to:
  /// **'انقطاع معلن، وموعد العودة غير محدد'**
  String get outageOpen;

  /// No description provided for @bandHours.
  ///
  /// In ar, this message translates to:
  /// **'ساعات التشغيل اليوم: {hours}.'**
  String bandHours(String hours);

  /// No description provided for @bandSpan.
  ///
  /// In ar, this message translates to:
  /// **'من {from} إلى {to}'**
  String bandSpan(String from, String to);

  /// No description provided for @bandNone.
  ///
  /// In ar, this message translates to:
  /// **'لا تشغيل اليوم.'**
  String get bandNone;

  /// No description provided for @bandOn.
  ///
  /// In ar, this message translates to:
  /// **'الكهرباء واصلة الآن.'**
  String get bandOn;

  /// No description provided for @bandOff.
  ///
  /// In ar, this message translates to:
  /// **'الكهرباء واقفة الآن.'**
  String get bandOff;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
    case 'en':
      return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
