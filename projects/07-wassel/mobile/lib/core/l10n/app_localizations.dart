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
  /// **'وصّل'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'الطلب يوصل، والحساب يطابق'**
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

  /// No description provided for @phoneHint.
  ///
  /// In ar, this message translates to:
  /// **'05XXXXXXXX'**
  String get phoneHint;

  /// No description provided for @password.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get password;

  /// No description provided for @requiredField.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب'**
  String get requiredField;

  /// No description provided for @invalidPhone.
  ///
  /// In ar, this message translates to:
  /// **'رقم جوال غير صالح'**
  String get invalidPhone;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @logoutUnsent.
  ///
  /// In ar, this message translates to:
  /// **'لم يصل إلى الشركة بعد: {count, plural, one{تغيير واحد} two{تغييران} few{{count} تغييرات} other{{count} تغييراً}}. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.'**
  String logoutUnsent(int count);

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

  /// No description provided for @profile.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get profile;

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

  /// No description provided for @theme.
  ///
  /// In ar, this message translates to:
  /// **'المظهر'**
  String get theme;

  /// No description provided for @themeSystem.
  ///
  /// In ar, this message translates to:
  /// **'حسب النظام'**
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

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @confirm.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد'**
  String get confirm;

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع'**
  String get errorGeneric;

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'تعذر الاتصال بالخادم. تحقق من الإنترنت.'**
  String get errorNetwork;

  /// No description provided for @errorUnauthorized.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة، سجّل الدخول من جديد'**
  String get errorUnauthorized;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'ليست لديك صلاحية لهذا الإجراء'**
  String get errorForbidden;

  /// No description provided for @onlyDrivers.
  ///
  /// In ar, this message translates to:
  /// **'هذا التطبيق للسائقين. التجار والموزعون يستخدمون لوحة التحكم على الويب.'**
  String get onlyDrivers;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل، تغييراتك تُحفظ على الجهاز وتُرسل تلقائياً'**
  String get offlineBanner;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{count} بانتظار الإرسال'**
  String pendingSync(int count);

  /// No description provided for @syncNow.
  ///
  /// In ar, this message translates to:
  /// **'مزامنة الآن'**
  String get syncNow;

  /// No description provided for @lastSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر مزامنة: {time}'**
  String lastSync(String time);

  /// No description provided for @neverSynced.
  ///
  /// In ar, this message translates to:
  /// **'لم تتم المزامنة بعد'**
  String get neverSynced;

  /// No description provided for @tabOrders.
  ///
  /// In ar, this message translates to:
  /// **'طلباتي'**
  String get tabOrders;

  /// No description provided for @tabCustody.
  ///
  /// In ar, this message translates to:
  /// **'عهدتي'**
  String get tabCustody;

  /// No description provided for @tabHistory.
  ///
  /// In ar, this message translates to:
  /// **'السجل'**
  String get tabHistory;

  /// No description provided for @available.
  ///
  /// In ar, this message translates to:
  /// **'أنا متاح'**
  String get available;

  /// No description provided for @availableOn.
  ///
  /// In ar, this message translates to:
  /// **'متاح لاستلام الطلبات'**
  String get availableOn;

  /// No description provided for @availableOff.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل، لن تصلك طلبات جديدة'**
  String get availableOff;

  /// No description provided for @trackingOn.
  ///
  /// In ar, this message translates to:
  /// **'مشاركة الموقع مفعّلة، طلب في الطريق'**
  String get trackingOn;

  /// No description provided for @trackingOffHint.
  ///
  /// In ar, this message translates to:
  /// **'لا نشارك موقعك إلا أثناء توصيل طلب'**
  String get trackingOffHint;

  /// No description provided for @locationDenied.
  ///
  /// In ar, this message translates to:
  /// **'فعّل خدمة الموقع والإذن ليرى الزبون أين وصلت'**
  String get locationDenied;

  /// No description provided for @noOrders.
  ///
  /// In ar, this message translates to:
  /// **'لا طلبات معك الآن'**
  String get noOrders;

  /// No description provided for @noOrdersHint.
  ///
  /// In ar, this message translates to:
  /// **'عندما يعيّن لك الموزّع طلباً سيظهر هنا.'**
  String get noOrdersHint;

  /// No description provided for @toCollect.
  ///
  /// In ar, this message translates to:
  /// **'اطلب من الزبون'**
  String get toCollect;

  /// No description provided for @prepaid.
  ///
  /// In ar, this message translates to:
  /// **'مدفوع مسبقاً، لا تحصيل'**
  String get prepaid;

  /// No description provided for @feeIncluded.
  ///
  /// In ar, this message translates to:
  /// **'يشمل رسوم التوصيل {fee}'**
  String feeIncluded(String fee);

  /// No description provided for @statusNew.
  ///
  /// In ar, this message translates to:
  /// **'جديد'**
  String get statusNew;

  /// No description provided for @statusAssigned.
  ///
  /// In ar, this message translates to:
  /// **'معيَّن لك'**
  String get statusAssigned;

  /// No description provided for @statusPickedUp.
  ///
  /// In ar, this message translates to:
  /// **'استلمته'**
  String get statusPickedUp;

  /// No description provided for @statusOnTheWay.
  ///
  /// In ar, this message translates to:
  /// **'في الطريق'**
  String get statusOnTheWay;

  /// No description provided for @statusDelivered.
  ///
  /// In ar, this message translates to:
  /// **'تم التسليم'**
  String get statusDelivered;

  /// No description provided for @statusFailed.
  ///
  /// In ar, this message translates to:
  /// **'فشل التسليم'**
  String get statusFailed;

  /// No description provided for @statusReturned.
  ///
  /// In ar, this message translates to:
  /// **'مرتجع'**
  String get statusReturned;

  /// No description provided for @actionPickUp.
  ///
  /// In ar, this message translates to:
  /// **'استلمت الطلب من المتجر'**
  String get actionPickUp;

  /// No description provided for @actionStart.
  ///
  /// In ar, this message translates to:
  /// **'انطلقت إلى الزبون'**
  String get actionStart;

  /// No description provided for @actionDeliver.
  ///
  /// In ar, this message translates to:
  /// **'تم التسليم'**
  String get actionDeliver;

  /// No description provided for @actionFail.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر التسليم'**
  String get actionFail;

  /// No description provided for @callCustomer.
  ///
  /// In ar, this message translates to:
  /// **'اتصل بالزبون'**
  String get callCustomer;

  /// No description provided for @callMerchant.
  ///
  /// In ar, this message translates to:
  /// **'اتصل بالمتجر'**
  String get callMerchant;

  /// No description provided for @openMaps.
  ///
  /// In ar, this message translates to:
  /// **'افتح الدبوس في الخرائط'**
  String get openMaps;

  /// No description provided for @noPin.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد دبوس، اعتمد على الوصف'**
  String get noPin;

  /// No description provided for @pickupFrom.
  ///
  /// In ar, this message translates to:
  /// **'الاستلام من'**
  String get pickupFrom;

  /// No description provided for @deliverTo.
  ///
  /// In ar, this message translates to:
  /// **'التسليم إلى'**
  String get deliverTo;

  /// No description provided for @notes.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات'**
  String get notes;

  /// No description provided for @customer.
  ///
  /// In ar, this message translates to:
  /// **'الزبون'**
  String get customer;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @previousAttempts.
  ///
  /// In ar, this message translates to:
  /// **'محاولات فاشلة سابقة: {n}'**
  String previousAttempts(int n);

  /// No description provided for @timeline.
  ///
  /// In ar, this message translates to:
  /// **'سجل الطلب'**
  String get timeline;

  /// No description provided for @waitingSync.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الإرسال'**
  String get waitingSync;

  /// No description provided for @proofTitle.
  ///
  /// In ar, this message translates to:
  /// **'إثبات التسليم'**
  String get proofTitle;

  /// No description provided for @takePhoto.
  ///
  /// In ar, this message translates to:
  /// **'صوّر الطلب عند التسليم'**
  String get takePhoto;

  /// No description provided for @retakePhoto.
  ///
  /// In ar, this message translates to:
  /// **'إعادة التصوير'**
  String get retakePhoto;

  /// No description provided for @photoHint.
  ///
  /// In ar, this message translates to:
  /// **'الصورة اختيارية إذا تعذّر التصوير'**
  String get photoHint;

  /// No description provided for @recipientName.
  ///
  /// In ar, this message translates to:
  /// **'اسم المستلم'**
  String get recipientName;

  /// No description provided for @collectedAmount.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ المحصّل (₪)'**
  String get collectedAmount;

  /// No description provided for @expectedAmount.
  ///
  /// In ar, this message translates to:
  /// **'المطلوب: {amount}'**
  String expectedAmount(String amount);

  /// No description provided for @differentAmountNote.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ مختلف عن المطلوب، اكتب السبب'**
  String get differentAmountNote;

  /// No description provided for @note.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة'**
  String get note;

  /// No description provided for @confirmDelivery.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد التسليم'**
  String get confirmDelivery;

  /// No description provided for @invalidAmount.
  ///
  /// In ar, this message translates to:
  /// **'مبلغ غير صالح'**
  String get invalidAmount;

  /// No description provided for @failTitle.
  ///
  /// In ar, this message translates to:
  /// **'لماذا تعذّر التسليم؟'**
  String get failTitle;

  /// No description provided for @reason_no_answer.
  ///
  /// In ar, this message translates to:
  /// **'الزبون لا يرد'**
  String get reason_no_answer;

  /// No description provided for @reason_wrong_address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان غير صحيح'**
  String get reason_wrong_address;

  /// No description provided for @reason_refused.
  ///
  /// In ar, this message translates to:
  /// **'الزبون رفض الاستلام'**
  String get reason_refused;

  /// No description provided for @reason_postponed.
  ///
  /// In ar, this message translates to:
  /// **'طلب التأجيل'**
  String get reason_postponed;

  /// No description provided for @reason_not_enough_cash.
  ///
  /// In ar, this message translates to:
  /// **'لا يملك المبلغ'**
  String get reason_not_enough_cash;

  /// No description provided for @reason_other.
  ///
  /// In ar, this message translates to:
  /// **'سبب آخر'**
  String get reason_other;

  /// No description provided for @failNoteRequired.
  ///
  /// In ar, this message translates to:
  /// **'اكتب السبب'**
  String get failNoteRequired;

  /// No description provided for @secondAttemptWarning.
  ///
  /// In ar, this message translates to:
  /// **'هذه المحاولة الثانية، سيُعاد الطلب إلى المتجر تلقائياً.'**
  String get secondAttemptWarning;

  /// No description provided for @confirmFail.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل التعذّر'**
  String get confirmFail;

  /// No description provided for @savedOffline.
  ///
  /// In ar, this message translates to:
  /// **'حُفظ على الجهاز وسيُرسل عند عودة الاتصال'**
  String get savedOffline;

  /// No description provided for @done.
  ///
  /// In ar, this message translates to:
  /// **'تم'**
  String get done;

  /// No description provided for @custodyTitle.
  ///
  /// In ar, this message translates to:
  /// **'عهدتي اليوم'**
  String get custodyTitle;

  /// No description provided for @cashOnHand.
  ///
  /// In ar, this message translates to:
  /// **'النقد معك'**
  String get cashOnHand;

  /// No description provided for @commission.
  ///
  /// In ar, this message translates to:
  /// **'عمولتك'**
  String get commission;

  /// No description provided for @toHandOver.
  ///
  /// In ar, this message translates to:
  /// **'سلّم للشركة'**
  String get toHandOver;

  /// No description provided for @toHandOverHint.
  ///
  /// In ar, this message translates to:
  /// **'النقد المحصّل ناقص عمولتك'**
  String get toHandOverHint;

  /// No description provided for @companyPaysYou.
  ///
  /// In ar, this message translates to:
  /// **'تدفع لك الشركة'**
  String get companyPaysYou;

  /// No description provided for @companyPaysYouHint.
  ///
  /// In ar, this message translates to:
  /// **'عمولتك أكبر من النقد الذي معك'**
  String get companyPaysYouHint;

  /// No description provided for @unsentCash.
  ///
  /// In ar, this message translates to:
  /// **'معك أيضاً {amount} من تسليمات لم تُرسل بعد. أرسلها قبل أن تسلّم النقد للشركة.'**
  String unsentCash(String amount);

  /// No description provided for @openSince.
  ///
  /// In ar, this message translates to:
  /// **'مفتوحة منذ {date}'**
  String openSince(String date);

  /// No description provided for @custodyOrders.
  ///
  /// In ar, this message translates to:
  /// **'طلبات في العهدة'**
  String get custodyOrders;

  /// No description provided for @closedToday.
  ///
  /// In ar, this message translates to:
  /// **'عهدات سُلّمت اليوم'**
  String get closedToday;

  /// No description provided for @received.
  ///
  /// In ar, this message translates to:
  /// **'المستلم'**
  String get received;

  /// No description provided for @difference.
  ///
  /// In ar, this message translates to:
  /// **'الفرق'**
  String get difference;

  /// No description provided for @noCustody.
  ///
  /// In ar, this message translates to:
  /// **'لا نقد في عهدتك الآن'**
  String get noCustody;

  /// No description provided for @custodyCachedNote.
  ///
  /// In ar, this message translates to:
  /// **'آخر أرقام معروفة، اتصل بالإنترنت للتحديث'**
  String get custodyCachedNote;

  /// No description provided for @settlementsTab.
  ///
  /// In ar, this message translates to:
  /// **'التسويات'**
  String get settlementsTab;

  /// No description provided for @ordersTab.
  ///
  /// In ar, this message translates to:
  /// **'الطلبات المنتهية'**
  String get ordersTab;

  /// No description provided for @noHistory.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد سجل بعد'**
  String get noHistory;

  /// No description provided for @ordersCount.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{طلب واحد} =2{طلبان} few{{n} طلبات} many{{n} طلباً} other{{n} طلب}}'**
  String ordersCount(int n);

  /// No description provided for @problemsTitle.
  ///
  /// In ar, this message translates to:
  /// **'تغييرات لم يقبلها الخادم'**
  String get problemsTitle;

  /// No description provided for @problemsHint.
  ///
  /// In ar, this message translates to:
  /// **'راجع الموزّع بخصوصها. يمكنك إخفاؤها بعد ذلك.'**
  String get problemsHint;

  /// No description provided for @ordersWithYou.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{طلب واحد معك} =2{طلبان معك} few{{n} طلبات معك} many{{n} طلباً معك} other{{n} طلب معك}}'**
  String ordersWithYou(int n);

  /// No description provided for @collectTotal.
  ///
  /// In ar, this message translates to:
  /// **'تحصّل من الزبائن {amount}'**
  String collectTotal(String amount);

  /// No description provided for @openMapsShort.
  ///
  /// In ar, this message translates to:
  /// **'الخريطة'**
  String get openMapsShort;

  /// No description provided for @matched.
  ///
  /// In ar, this message translates to:
  /// **'مطابق'**
  String get matched;

  /// No description provided for @account.
  ///
  /// In ar, this message translates to:
  /// **'الحساب'**
  String get account;

  /// No description provided for @dismiss.
  ///
  /// In ar, this message translates to:
  /// **'إخفاء'**
  String get dismiss;

  /// No description provided for @trackingNotificationTitle.
  ///
  /// In ar, this message translates to:
  /// **'وصّل'**
  String get trackingNotificationTitle;

  /// No description provided for @trackingNotificationText.
  ///
  /// In ar, this message translates to:
  /// **'يشارك موقعك أثناء توصيل الطلب فقط'**
  String get trackingNotificationText;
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
