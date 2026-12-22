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
  /// **'نبض'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'نبضك ينقذ حياة'**
  String get tagline;

  /// No description provided for @disclaimer.
  ///
  /// In ar, this message translates to:
  /// **'نبض أداة تنسيق فقط. شروط الأهلية استرشادية والقرار النهائي لبنك الدم بعد الفحص.'**
  String get disclaimer;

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

  /// No description provided for @sendCode.
  ///
  /// In ar, this message translates to:
  /// **'أرسل رمز التحقق'**
  String get sendCode;

  /// No description provided for @otpCode.
  ///
  /// In ar, this message translates to:
  /// **'رمز التحقق (6 أرقام)'**
  String get otpCode;

  /// No description provided for @otpSentTo.
  ///
  /// In ar, this message translates to:
  /// **'أرسلنا رمزاً إلى {phone}'**
  String otpSentTo(String phone);

  /// No description provided for @demoCode.
  ///
  /// In ar, this message translates to:
  /// **'بيئة تجريبية: الرمز {code}'**
  String demoCode(String code);

  /// No description provided for @verify.
  ///
  /// In ar, this message translates to:
  /// **'تحقق وادخل'**
  String get verify;

  /// No description provided for @changePhone.
  ///
  /// In ar, this message translates to:
  /// **'تغيير الرقم'**
  String get changePhone;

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

  /// No description provided for @invalidCode.
  ///
  /// In ar, this message translates to:
  /// **'الرمز 6 أرقام'**
  String get invalidCode;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @account.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get account;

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

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @saved.
  ///
  /// In ar, this message translates to:
  /// **'تم الحفظ'**
  String get saved;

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
  /// **'هذا الحساب يستخدم لوحة التحكم على الويب'**
  String get errorForbidden;

  /// No description provided for @staleData.
  ///
  /// In ar, this message translates to:
  /// **'نسخة محفوظة على الجهاز، قد لا تكون الأحدث'**
  String get staleData;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل بالإنترنت'**
  String get offlineBanner;

  /// No description provided for @home.
  ///
  /// In ar, this message translates to:
  /// **'الرئيسية'**
  String get home;

  /// No description provided for @requests.
  ///
  /// In ar, this message translates to:
  /// **'الطلبات'**
  String get requests;

  /// No description provided for @myDonations.
  ///
  /// In ar, this message translates to:
  /// **'تبرعاتي'**
  String get myDonations;

  /// No description provided for @notifications.
  ///
  /// In ar, this message translates to:
  /// **'الإشعارات'**
  String get notifications;

  /// No description provided for @noNotifications.
  ///
  /// In ar, this message translates to:
  /// **'لا إشعارات بعد'**
  String get noNotifications;

  /// No description provided for @markAllRead.
  ///
  /// In ar, this message translates to:
  /// **'تعليم الكل كمقروء'**
  String get markAllRead;

  /// No description provided for @completeProfile.
  ///
  /// In ar, this message translates to:
  /// **'أكمل ملفك'**
  String get completeProfile;

  /// No description provided for @completeProfileHint.
  ///
  /// In ar, this message translates to:
  /// **'نحتاج فصيلتك ومدينتك لنرسل لك الطلبات المتوافقة القريبة فقط.'**
  String get completeProfileHint;

  /// No description provided for @name.
  ///
  /// In ar, this message translates to:
  /// **'الاسم'**
  String get name;

  /// No description provided for @gender.
  ///
  /// In ar, this message translates to:
  /// **'الجنس'**
  String get gender;

  /// No description provided for @male.
  ///
  /// In ar, this message translates to:
  /// **'ذكر'**
  String get male;

  /// No description provided for @female.
  ///
  /// In ar, this message translates to:
  /// **'أنثى'**
  String get female;

  /// No description provided for @birthYear.
  ///
  /// In ar, this message translates to:
  /// **'سنة الميلاد'**
  String get birthYear;

  /// No description provided for @invalidBirthYear.
  ///
  /// In ar, this message translates to:
  /// **'العمر المسموح 17–70 سنة (استرشادي)'**
  String get invalidBirthYear;

  /// No description provided for @bloodType.
  ///
  /// In ar, this message translates to:
  /// **'فصيلة الدم'**
  String get bloodType;

  /// No description provided for @chooseBloodType.
  ///
  /// In ar, this message translates to:
  /// **'اختر فصيلتك'**
  String get chooseBloodType;

  /// No description provided for @city.
  ///
  /// In ar, this message translates to:
  /// **'المدينة'**
  String get city;

  /// No description provided for @useMyLocation.
  ///
  /// In ar, this message translates to:
  /// **'استخدم موقعي التقريبي'**
  String get useMyLocation;

  /// No description provided for @locationHint.
  ///
  /// In ar, this message translates to:
  /// **'يُقرَّب لنحو 1 كم ولا يُعرض لأحد. بدونه نطابقك بمدينتك فقط.'**
  String get locationHint;

  /// No description provided for @locationSet.
  ///
  /// In ar, this message translates to:
  /// **'تم تحديد الموقع التقريبي'**
  String get locationSet;

  /// No description provided for @locationDenied.
  ///
  /// In ar, this message translates to:
  /// **'لم يُسمح بالوصول للموقع، سنستخدم المدينة'**
  String get locationDenied;

  /// No description provided for @radius.
  ///
  /// In ar, this message translates to:
  /// **'نطاق الإشعارات: {km} كم'**
  String radius(String km);

  /// No description provided for @lastDonation.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ آخر تبرع (إن وُجد)'**
  String get lastDonation;

  /// No description provided for @lastDonationLocked.
  ///
  /// In ar, this message translates to:
  /// **'يُحسب من التبرعات المؤكدة من المستشفيات'**
  String get lastDonationLocked;

  /// No description provided for @none.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد'**
  String get none;

  /// No description provided for @startSaving.
  ///
  /// In ar, this message translates to:
  /// **'ابدأ'**
  String get startSaving;

  /// No description provided for @available.
  ///
  /// In ar, this message translates to:
  /// **'متاح للتبرع'**
  String get available;

  /// No description provided for @availableHint.
  ///
  /// In ar, this message translates to:
  /// **'أوقفه مؤقتاً إن كنت مسافراً أو مريضاً'**
  String get availableHint;

  /// No description provided for @eligibleNow.
  ///
  /// In ar, this message translates to:
  /// **'يمكنك التبرع الآن'**
  String get eligibleNow;

  /// No description provided for @daysLeft.
  ///
  /// In ar, this message translates to:
  /// **'{days, plural, =1{يوم واحد} =2{يومان} few{{days} أيام} many{{days} يوماً} other{{days} يوم}}'**
  String daysLeft(int days);

  /// No description provided for @nextEligible.
  ///
  /// In ar, this message translates to:
  /// **'في {date} تقريباً'**
  String nextEligible(String date);

  /// No description provided for @youCanGiveTo.
  ///
  /// In ar, this message translates to:
  /// **'فصيلتك تعطي: {types}'**
  String youCanGiveTo(String types);

  /// No description provided for @nearbyTitle.
  ///
  /// In ar, this message translates to:
  /// **'طلبات قريبة متوافقة'**
  String get nearbyTitle;

  /// No description provided for @seeAll.
  ///
  /// In ar, this message translates to:
  /// **'عرض الكل'**
  String get seeAll;

  /// No description provided for @noRequests.
  ///
  /// In ar, this message translates to:
  /// **'لا طلبات متوافقة قريبة الآن. سنُشعرك عند الحاجة'**
  String get noRequests;

  /// No description provided for @unitsLeft.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{وحدة متبقية} =2{وحدتان متبقيتان} few{{n} وحدات متبقية} other{{n} وحدة متبقية}}'**
  String unitsLeft(int n);

  /// No description provided for @distanceKm.
  ///
  /// In ar, this message translates to:
  /// **'{km} كم'**
  String distanceKm(String km);

  /// No description provided for @sameCity.
  ///
  /// In ar, this message translates to:
  /// **'في مدينتك'**
  String get sameCity;

  /// No description provided for @department.
  ///
  /// In ar, this message translates to:
  /// **'القسم: {name}'**
  String department(String name);

  /// No description provided for @untilNext.
  ///
  /// In ar, this message translates to:
  /// **'تبرعك القادم بعد'**
  String get untilNext;

  /// No description provided for @railHint.
  ///
  /// In ar, this message translates to:
  /// **'الأحمر ما وصل من المطلوب'**
  String get railHint;

  /// No description provided for @onMyWay.
  ///
  /// In ar, this message translates to:
  /// **'وعدت بالحضور'**
  String get onMyWay;

  /// No description provided for @unitsOf.
  ///
  /// In ar, this message translates to:
  /// **'وصل {got} من {need}'**
  String unitsOf(int got, int need);

  /// No description provided for @distance.
  ///
  /// In ar, this message translates to:
  /// **'المسافة'**
  String get distance;

  /// No description provided for @arrived.
  ///
  /// In ar, this message translates to:
  /// **'وصل من المطلوب'**
  String get arrived;

  /// No description provided for @endsAt.
  ///
  /// In ar, this message translates to:
  /// **'ينتهي الطلب'**
  String get endsAt;

  /// No description provided for @patientLabel.
  ///
  /// In ar, this message translates to:
  /// **'حرفا المريض'**
  String get patientLabel;

  /// No description provided for @departmentLabel.
  ///
  /// In ar, this message translates to:
  /// **'القسم'**
  String get departmentLabel;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @expiresIn.
  ///
  /// In ar, this message translates to:
  /// **'ينتهي {when}'**
  String expiresIn(String when);

  /// No description provided for @accept.
  ///
  /// In ar, this message translates to:
  /// **'سأتبرع'**
  String get accept;

  /// No description provided for @decline.
  ///
  /// In ar, this message translates to:
  /// **'لا أستطيع الآن'**
  String get decline;

  /// No description provided for @callBloodBank.
  ///
  /// In ar, this message translates to:
  /// **'اتصل ببنك الدم'**
  String get callBloodBank;

  /// No description provided for @openMap.
  ///
  /// In ar, this message translates to:
  /// **'الخريطة'**
  String get openMap;

  /// No description provided for @youAccepted.
  ///
  /// In ar, this message translates to:
  /// **'شكراً! توجّه إلى بنك الدم واذكر أنك من نبض.'**
  String get youAccepted;

  /// No description provided for @youDeclined.
  ///
  /// In ar, this message translates to:
  /// **'سجّلنا اعتذارك. يمكنك التراجع ما دام الطلب مفتوحاً.'**
  String get youDeclined;

  /// No description provided for @youArrived.
  ///
  /// In ar, this message translates to:
  /// **'سجّلت المستشفى وصولك'**
  String get youArrived;

  /// No description provided for @youDonated.
  ///
  /// In ar, this message translates to:
  /// **'تم تأكيد تبرعك. شكراً لك'**
  String get youDonated;

  /// No description provided for @noLongerNeeded.
  ///
  /// In ar, this message translates to:
  /// **'اكتمل الطلب ولم تعد هناك حاجة للحضور. شكراً لاستعدادك.'**
  String get noLongerNeeded;

  /// No description provided for @cancelledByHospital.
  ///
  /// In ar, this message translates to:
  /// **'ألغى المستشفى الطلب. لا حاجة للحضور، شكراً لاستعدادك.'**
  String get cancelledByHospital;

  /// No description provided for @ranOutOfTime.
  ///
  /// In ar, this message translates to:
  /// **'انتهت مدة الطلب قبل أن يكتمل. إن كنت ما زلت مستعداً فاتصل ببنك الدم قبل أن تتحرك.'**
  String get ranOutOfTime;

  /// No description provided for @markedNoShow.
  ///
  /// In ar, this message translates to:
  /// **'سجّل المستشفى أنك لم تحضر. إن وصلت أو كنت في الطريق فاتصل ببنك الدم ليصحّح ذلك.'**
  String get markedNoShow;

  /// No description provided for @enoughComing.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{وعد متبرع آخر بالحضور} =2{وعد متبرعان بالحضور} few{وعد {n} متبرعين بالحضور} other{وعد {n} متبرعاً بالحضور}}، وقد يكفي ذلك. اتصل ببنك الدم قبل أن تتحرك.'**
  String enoughComing(int n);

  /// No description provided for @notEligibleYet.
  ///
  /// In ar, this message translates to:
  /// **'لم تنته فترة انتظارك بعد'**
  String get notEligibleYet;

  /// No description provided for @requestClosed.
  ///
  /// In ar, this message translates to:
  /// **'هذا الطلب مغلق'**
  String get requestClosed;

  /// No description provided for @patient.
  ///
  /// In ar, this message translates to:
  /// **'المريض: {initials}'**
  String patient(String initials);

  /// No description provided for @urgency_critical.
  ///
  /// In ar, this message translates to:
  /// **'حرج'**
  String get urgency_critical;

  /// No description provided for @urgency_urgent.
  ///
  /// In ar, this message translates to:
  /// **'عاجل'**
  String get urgency_urgent;

  /// No description provided for @urgency_normal.
  ///
  /// In ar, this message translates to:
  /// **'عادي'**
  String get urgency_normal;

  /// No description provided for @component_whole.
  ///
  /// In ar, this message translates to:
  /// **'دم كامل'**
  String get component_whole;

  /// No description provided for @component_platelets.
  ///
  /// In ar, this message translates to:
  /// **'صفائح'**
  String get component_platelets;

  /// No description provided for @component_plasma.
  ///
  /// In ar, this message translates to:
  /// **'بلازما'**
  String get component_plasma;

  /// No description provided for @noDonations.
  ///
  /// In ar, this message translates to:
  /// **'لا تبرعات مؤكدة بعد. أول تبرع قد ينقذ حتى 3 أرواح.'**
  String get noDonations;

  /// No description provided for @livesBadge.
  ///
  /// In ar, this message translates to:
  /// **'حتى {n} أرواح'**
  String livesBadge(int n);

  /// No description provided for @livesBadgeHint.
  ///
  /// In ar, this message translates to:
  /// **'تقدير شائع: كل تبرع قد يساعد حتى 3 مرضى'**
  String get livesBadgeHint;

  /// No description provided for @donationsCount.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لا تبرعات} =1{تبرع واحد} =2{تبرعان} few{{n} تبرعات} other{{n} تبرعاً}}'**
  String donationsCount(int n);

  /// No description provided for @about.
  ///
  /// In ar, this message translates to:
  /// **'عن التطبيق'**
  String get about;

  /// No description provided for @aboutText.
  ///
  /// In ar, this message translates to:
  /// **'طلبات موثّقة من مستشفيات معتمدة فقط. لا نخزن أي بيانات صحية سوى فصيلتك وتواريخ تبرعك.'**
  String get aboutText;

  /// No description provided for @editProfile.
  ///
  /// In ar, this message translates to:
  /// **'تعديل ملفي'**
  String get editProfile;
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
