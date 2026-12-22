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
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegates.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        ...GlobalMaterialLocalizations.delegates,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('ar'),
    Locale('en'),
  ];

  /// No description provided for @appName.
  ///
  /// In ar, this message translates to:
  /// **'دوائي'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'دواؤك أقرب مما تظن'**
  String get tagline;

  /// No description provided for @actAccept.
  ///
  /// In ar, this message translates to:
  /// **'قبول وحجز'**
  String get actAccept;

  /// No description provided for @actCancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء الطلب'**
  String get actCancel;

  /// No description provided for @actReceive.
  ///
  /// In ar, this message translates to:
  /// **'تم الاستلام'**
  String get actReceive;

  /// No description provided for @actReject.
  ///
  /// In ar, this message translates to:
  /// **'رفض'**
  String get actReject;

  /// No description provided for @actShip.
  ///
  /// In ar, this message translates to:
  /// **'تم الشحن'**
  String get actShip;

  /// No description provided for @alertCreated.
  ///
  /// In ar, this message translates to:
  /// **'سننبّهك عند توفره قريباً منك'**
  String get alertCreated;

  /// No description provided for @alternatives.
  ///
  /// In ar, this message translates to:
  /// **'البدائل'**
  String get alternatives;

  /// No description provided for @alternativesHint.
  ///
  /// In ar, this message translates to:
  /// **'نفس المادة الفعالة ونفس التركيز. استشر الصيدلي قبل الاستبدال.'**
  String get alternativesHint;

  /// No description provided for @anywhere.
  ///
  /// In ar, this message translates to:
  /// **'في كل الصيدليات'**
  String get anywhere;

  /// No description provided for @arabic.
  ///
  /// In ar, this message translates to:
  /// **'العربية'**
  String get arabic;

  /// No description provided for @english.
  ///
  /// In ar, this message translates to:
  /// **'English'**
  String get english;

  /// No description provided for @available.
  ///
  /// In ar, this message translates to:
  /// **'متوفر'**
  String get available;

  /// No description provided for @limited.
  ///
  /// In ar, this message translates to:
  /// **'كمية محدودة'**
  String get limited;

  /// No description provided for @notAvailable.
  ///
  /// In ar, this message translates to:
  /// **'غير متوفر'**
  String get notAvailable;

  /// No description provided for @back.
  ///
  /// In ar, this message translates to:
  /// **'رجوع'**
  String get back;

  /// No description provided for @barcodeUnknown.
  ///
  /// In ar, this message translates to:
  /// **'الباركود {code} غير موجود في الكتالوج'**
  String barcodeUnknown(String code);

  /// No description provided for @batch.
  ///
  /// In ar, this message translates to:
  /// **'تشغيلة'**
  String get batch;

  /// No description provided for @batchNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم التشغيلة'**
  String get batchNo;

  /// No description provided for @batchesCount.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{تشغيلة واحدة} =2{تشغيلتان} few{{n} تشغيلات} other{{n} تشغيلة}}'**
  String batchesCount(int n);

  /// No description provided for @board.
  ///
  /// In ar, this message translates to:
  /// **'السوق'**
  String get board;

  /// No description provided for @myOffers.
  ///
  /// In ar, this message translates to:
  /// **'عروضي'**
  String get myOffers;

  /// No description provided for @requests.
  ///
  /// In ar, this message translates to:
  /// **'الطلبات'**
  String get requests;

  /// No description provided for @call.
  ///
  /// In ar, this message translates to:
  /// **'اتصال'**
  String get call;

  /// No description provided for @map.
  ///
  /// In ar, this message translates to:
  /// **'الخريطة'**
  String get map;

  /// No description provided for @cameraError.
  ///
  /// In ar, this message translates to:
  /// **'لا يمكن فتح الكاميرا. اسمح للتطبيق باستخدامها من الإعدادات.'**
  String get cameraError;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @checkout.
  ///
  /// In ar, this message translates to:
  /// **'إتمام الصرف'**
  String get checkout;

  /// No description provided for @chooseMedicine.
  ///
  /// In ar, this message translates to:
  /// **'اختر الدواء'**
  String get chooseMedicine;

  /// No description provided for @clear.
  ///
  /// In ar, this message translates to:
  /// **'مسح'**
  String get clear;

  /// No description provided for @closeOffer.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق العرض'**
  String get closeOffer;

  /// No description provided for @confirmDispense.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد الصرف'**
  String get confirmDispense;

  /// No description provided for @conflictNotice.
  ///
  /// In ar, this message translates to:
  /// **'قُبلت مع تعارض في المخزون، ويراجعها صاحب الصيدلية'**
  String get conflictNotice;

  /// No description provided for @createAccount.
  ///
  /// In ar, this message translates to:
  /// **'إنشاء الحساب'**
  String get createAccount;

  /// No description provided for @createPatientAccount.
  ///
  /// In ar, this message translates to:
  /// **'إنشاء حساب مريض'**
  String get createPatientAccount;

  /// No description provided for @delete.
  ///
  /// In ar, this message translates to:
  /// **'حذف'**
  String get delete;

  /// No description provided for @discard.
  ///
  /// In ar, this message translates to:
  /// **'تجاهل'**
  String get discard;

  /// No description provided for @dispenseSaved.
  ///
  /// In ar, this message translates to:
  /// **'تم حفظ عملية الصرف'**
  String get dispenseSaved;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'لا تملك صلاحية لهذا الإجراء'**
  String get errorForbidden;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع'**
  String get errorGeneric;

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالخادم. حاول مرة أخرى.'**
  String get errorNetwork;

  /// No description provided for @errorUnauthorized.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة، سجّل الدخول من جديد'**
  String get errorUnauthorized;

  /// No description provided for @expiredAgo.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{انتهى أمس} =2{انتهى منذ يومين} few{انتهى منذ {n} أيام} other{انتهى منذ {n} يوماً}}'**
  String expiredAgo(int n);

  /// No description provided for @expiresIn.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{ينتهي اليوم} =1{ينتهي غداً} =2{بعد يومين} few{بعد {n} أيام} other{بعد {n} يوماً}}'**
  String expiresIn(int n);

  /// No description provided for @expiryDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ الانتهاء'**
  String get expiryDate;

  /// No description provided for @fefoNote.
  ///
  /// In ar, this message translates to:
  /// **'يُصرف أولاً ما ينتهي أولاً، تلقائياً.'**
  String get fefoNote;

  /// No description provided for @forPatients.
  ///
  /// In ar, this message translates to:
  /// **'للمرضى'**
  String get forPatients;

  /// No description provided for @foundAt.
  ///
  /// In ar, this message translates to:
  /// **'توفر في {name}'**
  String foundAt(String name);

  /// No description provided for @fromPharmacy.
  ///
  /// In ar, this message translates to:
  /// **'من: {name}'**
  String fromPharmacy(String name);

  /// No description provided for @toPharmacy.
  ///
  /// In ar, this message translates to:
  /// **'إلى: {name}'**
  String toPharmacy(String name);

  /// No description provided for @fullName.
  ///
  /// In ar, this message translates to:
  /// **'الاسم'**
  String get fullName;

  /// No description provided for @guest.
  ///
  /// In ar, this message translates to:
  /// **'زائر'**
  String get guest;

  /// No description provided for @guestHint.
  ///
  /// In ar, this message translates to:
  /// **'تبحث دون حساب. سجّل لتفعيل «نبّهني عند التوفر».'**
  String get guestHint;

  /// No description provided for @inPharmacies.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{في صيدلية واحدة} =2{في صيدليتين} few{في {n} صيدليات} other{في {n} صيدلية}}'**
  String inPharmacies(int n);

  /// No description provided for @inStockN.
  ///
  /// In ar, this message translates to:
  /// **'بالمخزون: {n}'**
  String inStockN(int n);

  /// No description provided for @invalidAmount.
  ///
  /// In ar, this message translates to:
  /// **'مبلغ غير صالح'**
  String get invalidAmount;

  /// No description provided for @invalidPhone.
  ///
  /// In ar, this message translates to:
  /// **'رقم الجوال يجب أن يكون 05XXXXXXXX أو +970…'**
  String get invalidPhone;

  /// No description provided for @invalidQuantity.
  ///
  /// In ar, this message translates to:
  /// **'كمية غير صالحة'**
  String get invalidQuantity;

  /// No description provided for @kindDispense.
  ///
  /// In ar, this message translates to:
  /// **'صرف'**
  String get kindDispense;

  /// No description provided for @kindReceipt.
  ///
  /// In ar, this message translates to:
  /// **'استلام'**
  String get kindReceipt;

  /// No description provided for @km.
  ///
  /// In ar, this message translates to:
  /// **'{v} كم'**
  String km(String v);

  /// No description provided for @language.
  ///
  /// In ar, this message translates to:
  /// **'اللغة'**
  String get language;

  /// No description provided for @lastSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر مزامنة'**
  String get lastSync;

  /// No description provided for @less.
  ///
  /// In ar, this message translates to:
  /// **'إنقاص'**
  String get less;

  /// No description provided for @locationOff.
  ///
  /// In ar, this message translates to:
  /// **'الموقع غير مفعّل: القائمة غير مرتبة بالمسافة.'**
  String get locationOff;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @loginForAlerts.
  ///
  /// In ar, this message translates to:
  /// **'سجّل الدخول لتصلك التنبيهات عند توفر دوائك'**
  String get loginForAlerts;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @logoutStay.
  ///
  /// In ar, this message translates to:
  /// **'ابقَ حتى تُرسل'**
  String get logoutStay;

  /// No description provided for @logoutAnyway.
  ///
  /// In ar, this message translates to:
  /// **'اخرج واحذفها'**
  String get logoutAnyway;

  /// No description provided for @logoutUnsent.
  ///
  /// In ar, this message translates to:
  /// **'لم يُرسل بعد: {n, plural, one{عملية واحدة} two{عمليتان} few{{n} عمليات} other{{n} عملية}}. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.'**
  String logoutUnsent(int n);

  /// No description provided for @markAllRead.
  ///
  /// In ar, this message translates to:
  /// **'تعليم الكل كمقروء'**
  String get markAllRead;

  /// No description provided for @maxN.
  ///
  /// In ar, this message translates to:
  /// **'الحد {n}'**
  String maxN(int n);

  /// No description provided for @more.
  ///
  /// In ar, this message translates to:
  /// **'المزيد'**
  String get more;

  /// No description provided for @newDispense.
  ///
  /// In ar, this message translates to:
  /// **'صرف جديد'**
  String get newDispense;

  /// No description provided for @nightShift.
  ///
  /// In ar, this message translates to:
  /// **'مناوبة ليلية'**
  String get nightShift;

  /// No description provided for @noAlerts.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد تنبيهات. ابحث عن دواء واضغط «نبّهني عند التوفر».'**
  String get noAlerts;

  /// No description provided for @noLocalCatalog.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد أدوية محلياً بعد. اتصل بالإنترنت للمزامنة الأولى.'**
  String get noLocalCatalog;

  /// No description provided for @noNotifications.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد إشعارات'**
  String get noNotifications;

  /// No description provided for @noOffers.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد عروض'**
  String get noOffers;

  /// No description provided for @noRequests.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد طلبات'**
  String get noRequests;

  /// No description provided for @noResults.
  ///
  /// In ar, this message translates to:
  /// **'لا نتائج. جرّب الاسم العلمي أو امسح الباركود.'**
  String get noResults;

  /// No description provided for @notAvailableNearby.
  ///
  /// In ar, this message translates to:
  /// **'غير متوفر حالياً في الصيدليات القريبة الظاهرة في البحث'**
  String get notAvailableNearby;

  /// No description provided for @notEnoughLocal.
  ///
  /// In ar, this message translates to:
  /// **'المتوفر محلياً {n} فقط'**
  String notEnoughLocal(int n);

  /// No description provided for @nothingExpiring.
  ///
  /// In ar, this message translates to:
  /// **'لا شيء ينتهي في هذه الفترة'**
  String get nothingExpiring;

  /// No description provided for @notifyAnyBrand.
  ///
  /// In ar, this message translates to:
  /// **'نبّهني بأي اسم تجاري بنفس المادة'**
  String get notifyAnyBrand;

  /// No description provided for @notifyMe.
  ///
  /// In ar, this message translates to:
  /// **'نبّهني عند التوفر'**
  String get notifyMe;

  /// No description provided for @offerForExchange.
  ///
  /// In ar, this message translates to:
  /// **'اعرض للتبادل'**
  String get offerForExchange;

  /// No description provided for @offerPrice.
  ///
  /// In ar, this message translates to:
  /// **'سعر العرض للعبوة'**
  String get offerPrice;

  /// No description provided for @offerPublished.
  ///
  /// In ar, this message translates to:
  /// **'نُشر العرض في سوق التبادل'**
  String get offerPublished;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل. الصرف يُحفظ على الجهاز ويُرسل لاحقاً.'**
  String get offlineBanner;

  /// No description provided for @otherForm.
  ///
  /// In ar, this message translates to:
  /// **'شكل مختلف'**
  String get otherForm;

  /// No description provided for @packsN.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{عبوة واحدة} =2{عبوتان} few{{n} عبوات} other{{n} عبوة}}'**
  String packsN(int n);

  /// No description provided for @password.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get password;

  /// No description provided for @passwordRule.
  ///
  /// In ar, this message translates to:
  /// **'8 أحرف على الأقل'**
  String get passwordRule;

  /// No description provided for @payApp.
  ///
  /// In ar, this message translates to:
  /// **'تطبيق'**
  String get payApp;

  /// No description provided for @payCash.
  ///
  /// In ar, this message translates to:
  /// **'نقدي'**
  String get payCash;

  /// No description provided for @payInsurance.
  ///
  /// In ar, this message translates to:
  /// **'تأمين'**
  String get payInsurance;

  /// No description provided for @paymentMethod.
  ///
  /// In ar, this message translates to:
  /// **'طريقة الدفع'**
  String get paymentMethod;

  /// No description provided for @pendingItems.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الإرسال'**
  String get pendingItems;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{n} بانتظار المزامنة'**
  String pendingSync(int n);

  /// No description provided for @phone.
  ///
  /// In ar, this message translates to:
  /// **'رقم الجوال'**
  String get phone;

  /// No description provided for @phoneHint.
  ///
  /// In ar, this message translates to:
  /// **'05XXXXXXXX'**
  String get phoneHint;

  /// No description provided for @prescriptionOnly.
  ///
  /// In ar, this message translates to:
  /// **'بوصفة طبية'**
  String get prescriptionOnly;

  /// No description provided for @prescriptionRequired.
  ///
  /// In ar, this message translates to:
  /// **'في السلة دواء يحتاج وصفة طبية'**
  String get prescriptionRequired;

  /// No description provided for @privacyNote.
  ///
  /// In ar, this message translates to:
  /// **'نعرض مؤشر التوفر فقط، لا الكميات ولا الأسعار.'**
  String get privacyNote;

  /// No description provided for @publish.
  ///
  /// In ar, this message translates to:
  /// **'نشر'**
  String get publish;

  /// No description provided for @purchasePrice.
  ///
  /// In ar, this message translates to:
  /// **'سعر الشراء'**
  String get purchasePrice;

  /// No description provided for @salePrice.
  ///
  /// In ar, this message translates to:
  /// **'سعر البيع'**
  String get salePrice;

  /// No description provided for @quantityPacks.
  ///
  /// In ar, this message translates to:
  /// **'الكمية (عبوات)'**
  String get quantityPacks;

  /// No description provided for @queueEmpty.
  ///
  /// In ar, this message translates to:
  /// **'كل العمليات مُرسلة'**
  String get queueEmpty;

  /// No description provided for @reason.
  ///
  /// In ar, this message translates to:
  /// **'السبب'**
  String get reason;

  /// No description provided for @reasonNearExpiry.
  ///
  /// In ar, this message translates to:
  /// **'قريب الانتهاء'**
  String get reasonNearExpiry;

  /// No description provided for @reasonSurplus.
  ///
  /// In ar, this message translates to:
  /// **'فائض'**
  String get reasonSurplus;

  /// No description provided for @receipt.
  ///
  /// In ar, this message translates to:
  /// **'الفاتورة'**
  String get receipt;

  /// No description provided for @receiptQueuedOffline.
  ///
  /// In ar, this message translates to:
  /// **'حُفظ الاستلام وسيُرسل عند الاتصال'**
  String get receiptQueuedOffline;

  /// No description provided for @receiptQueuedOnline.
  ///
  /// In ar, this message translates to:
  /// **'أُرسل الاستلام وسيظهر بالمخزون بعد المزامنة'**
  String get receiptQueuedOnline;

  /// No description provided for @registerHint.
  ///
  /// In ar, this message translates to:
  /// **'حساب المريض للبحث والتنبيه عند توفر الدواء. حسابات الصيدليات تُنشأ من لوحة الإدارة.'**
  String get registerHint;

  /// No description provided for @rejected.
  ///
  /// In ar, this message translates to:
  /// **'مرفوض'**
  String get rejected;

  /// No description provided for @remove.
  ///
  /// In ar, this message translates to:
  /// **'إزالة'**
  String get remove;

  /// No description provided for @requestSent.
  ///
  /// In ar, this message translates to:
  /// **'أُرسل طلب النقل'**
  String get requestSent;

  /// No description provided for @requestTransfer.
  ///
  /// In ar, this message translates to:
  /// **'اطلب نقل'**
  String get requestTransfer;

  /// No description provided for @requiredField.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب'**
  String get requiredField;

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @roleOwner.
  ///
  /// In ar, this message translates to:
  /// **'صاحب صيدلية'**
  String get roleOwner;

  /// No description provided for @rolePatient.
  ///
  /// In ar, this message translates to:
  /// **'مريض'**
  String get rolePatient;

  /// No description provided for @rolePharmacist.
  ///
  /// In ar, this message translates to:
  /// **'صيدلي'**
  String get rolePharmacist;

  /// No description provided for @saveReceipt.
  ///
  /// In ar, this message translates to:
  /// **'حفظ الاستلام'**
  String get saveReceipt;

  /// No description provided for @scanBarcode.
  ///
  /// In ar, this message translates to:
  /// **'مسح الباركود'**
  String get scanBarcode;

  /// No description provided for @searchIntro.
  ///
  /// In ar, this message translates to:
  /// **'اكتب اسم الدواء أو المادة الفعالة، أو امسح باركود العلبة'**
  String get searchIntro;

  /// No description provided for @searchMedicineHint.
  ///
  /// In ar, this message translates to:
  /// **'اسم الدواء / المادة الفعالة / الباركود'**
  String get searchMedicineHint;

  /// No description provided for @searchWithoutAccount.
  ///
  /// In ar, this message translates to:
  /// **'ابحث عن دواء دون حساب'**
  String get searchWithoutAccount;

  /// No description provided for @send.
  ///
  /// In ar, this message translates to:
  /// **'إرسال'**
  String get send;

  /// No description provided for @shortfallWarning.
  ///
  /// In ar, this message translates to:
  /// **'نقص {n} عبوة في المخزون المحلي'**
  String shortfallWarning(int n);

  /// No description provided for @supplier.
  ///
  /// In ar, this message translates to:
  /// **'المورد'**
  String get supplier;

  /// No description provided for @syncNow.
  ///
  /// In ar, this message translates to:
  /// **'زامن الآن'**
  String get syncNow;

  /// No description provided for @syncQueue.
  ///
  /// In ar, this message translates to:
  /// **'طابور المزامنة'**
  String get syncQueue;

  /// No description provided for @syncResult.
  ///
  /// In ar, this message translates to:
  /// **'{state, select, idle{تمت المزامنة} running{جارية…} offline{لا يوجد اتصال} other{تعذّرت المزامنة}}'**
  String syncResult(String state);

  /// No description provided for @tabAlerts.
  ///
  /// In ar, this message translates to:
  /// **'تنبيهاتي'**
  String get tabAlerts;

  /// No description provided for @tabDispense.
  ///
  /// In ar, this message translates to:
  /// **'الصرف'**
  String get tabDispense;

  /// No description provided for @tabExchange.
  ///
  /// In ar, this message translates to:
  /// **'التبادل'**
  String get tabExchange;

  /// No description provided for @tabExpiry.
  ///
  /// In ar, this message translates to:
  /// **'الصلاحية'**
  String get tabExpiry;

  /// No description provided for @tabInbox.
  ///
  /// In ar, this message translates to:
  /// **'الإشعارات'**
  String get tabInbox;

  /// No description provided for @tabReceive.
  ///
  /// In ar, this message translates to:
  /// **'الاستلام'**
  String get tabReceive;

  /// No description provided for @tabSearch.
  ///
  /// In ar, this message translates to:
  /// **'بحث'**
  String get tabSearch;

  /// No description provided for @theme.
  ///
  /// In ar, this message translates to:
  /// **'المظهر'**
  String get theme;

  /// No description provided for @themeDark.
  ///
  /// In ar, this message translates to:
  /// **'داكن'**
  String get themeDark;

  /// No description provided for @themeLight.
  ///
  /// In ar, this message translates to:
  /// **'فاتح'**
  String get themeLight;

  /// No description provided for @themeSystem.
  ///
  /// In ar, this message translates to:
  /// **'حسب النظام'**
  String get themeSystem;

  /// No description provided for @torch.
  ///
  /// In ar, this message translates to:
  /// **'الكشاف'**
  String get torch;

  /// No description provided for @total.
  ///
  /// In ar, this message translates to:
  /// **'الإجمالي'**
  String get total;

  /// No description provided for @transferStatus.
  ///
  /// In ar, this message translates to:
  /// **'{s, select, requested{مطلوب} accepted{مقبول} rejected{مرفوض} shipped{تم الشحن} received{تم الاستلام} cancelled{ملغى} other{{s}}}'**
  String transferStatus(String s);

  /// No description provided for @valueAtRisk.
  ///
  /// In ar, this message translates to:
  /// **'المعرّض للانتهاء (بسعر الشراء)'**
  String get valueAtRisk;

  /// No description provided for @waitingForSync.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار المزامنة للحصول على رقم الفاتورة'**
  String get waitingForSync;

  /// No description provided for @whereToFind.
  ///
  /// In ar, this message translates to:
  /// **'وين ألاقيه؟'**
  String get whereToFind;

  /// No description provided for @withPrescription.
  ///
  /// In ar, this message translates to:
  /// **'بوصفة طبية'**
  String get withPrescription;

  /// No description provided for @withinDays.
  ///
  /// In ar, this message translates to:
  /// **'{n} يوماً'**
  String withinDays(int n);

  /// No description provided for @withinKm.
  ///
  /// In ar, this message translates to:
  /// **'ضمن {n} كم'**
  String withinKm(int n);

  /// No description provided for @adminUseDashboard.
  ///
  /// In ar, this message translates to:
  /// **'حساب مدير الشبكة يعمل من لوحة الإدارة على الويب.'**
  String get adminUseDashboard;

  /// No description provided for @cartHint.
  ///
  /// In ar, this message translates to:
  /// **'اضغط على الدواء أو امسح علبته، وينزل في الشريط.'**
  String get cartHint;

  /// No description provided for @packHint.
  ///
  /// In ar, this message translates to:
  /// **'كل جيب أسبوع، وحجم الكبسولة بقيمة ما ينتهي فيه.'**
  String get packHint;

  /// No description provided for @valueAtRiskShort.
  ///
  /// In ar, this message translates to:
  /// **'قيمة ما سينتهي'**
  String get valueAtRiskShort;

  /// No description provided for @before30.
  ///
  /// In ar, this message translates to:
  /// **'تنتهي خلال 30 يوماً'**
  String get before30;

  /// No description provided for @expiredHeld.
  ///
  /// In ar, this message translates to:
  /// **'منتهية وما زالت على الرف'**
  String get expiredHeld;

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور'**
  String get showPassword;

  /// No description provided for @settings.
  ///
  /// In ar, this message translates to:
  /// **'الإعدادات'**
  String get settings;

  /// No description provided for @availableN.
  ///
  /// In ar, this message translates to:
  /// **'{n} في المخزون'**
  String availableN(int n);

  /// No description provided for @reservedN.
  ///
  /// In ar, this message translates to:
  /// **'{n} محجوزة'**
  String reservedN(int n);

  /// No description provided for @pharmaciesHaving.
  ///
  /// In ar, this message translates to:
  /// **'صيدليات فيها الدواء'**
  String get pharmaciesHaving;

  /// No description provided for @neverSynced.
  ///
  /// In ar, this message translates to:
  /// **'لم تتم بعد'**
  String get neverSynced;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['ar', 'en'].contains(locale.languageCode);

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
