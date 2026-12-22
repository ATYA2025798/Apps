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
  /// **'عيادتي'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'تعرف دورك وأنت في مكانك'**
  String get tagline;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @patientLogin.
  ///
  /// In ar, this message translates to:
  /// **'مريض'**
  String get patientLogin;

  /// No description provided for @doctorLogin.
  ///
  /// In ar, this message translates to:
  /// **'طبيب'**
  String get doctorLogin;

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

  /// No description provided for @yourName.
  ///
  /// In ar, this message translates to:
  /// **'اسمك (اختياري)'**
  String get yourName;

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

  /// No description provided for @close.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق'**
  String get close;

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
  /// **'هذا الحساب يستخدم لوحة التحكم على الويب، أو ليست لديك صلاحية'**
  String get errorForbidden;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال. هذه آخر نسخة محفوظة.'**
  String get offlineBanner;

  /// No description provided for @staleData.
  ///
  /// In ar, this message translates to:
  /// **'نسخة محفوظة على الجهاز، وقد لا تكون الأحدث.'**
  String get staleData;

  /// No description provided for @book.
  ///
  /// In ar, this message translates to:
  /// **'احجز'**
  String get book;

  /// No description provided for @myTicket.
  ///
  /// In ar, this message translates to:
  /// **'دوري'**
  String get myTicket;

  /// No description provided for @myAppointments.
  ///
  /// In ar, this message translates to:
  /// **'مواعيدي'**
  String get myAppointments;

  /// No description provided for @chooseClinic.
  ///
  /// In ar, this message translates to:
  /// **'اختر العيادة'**
  String get chooseClinic;

  /// No description provided for @chooseDoctor.
  ///
  /// In ar, this message translates to:
  /// **'اختر الطبيب'**
  String get chooseDoctor;

  /// No description provided for @noClinics.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد عيادات متاحة'**
  String get noClinics;

  /// No description provided for @noDoctors.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد أطباء متاحون'**
  String get noDoctors;

  /// No description provided for @fee.
  ///
  /// In ar, this message translates to:
  /// **'رسوم الكشف'**
  String get fee;

  /// No description provided for @room.
  ///
  /// In ar, this message translates to:
  /// **'غرفة {room}'**
  String room(String room);

  /// No description provided for @chooseTime.
  ///
  /// In ar, this message translates to:
  /// **'اختر الوقت'**
  String get chooseTime;

  /// No description provided for @noSlots.
  ///
  /// In ar, this message translates to:
  /// **'لا مواعيد متاحة في هذا اليوم. جرّب يوماً آخر.'**
  String get noSlots;

  /// No description provided for @today.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get today;

  /// No description provided for @tomorrow.
  ///
  /// In ar, this message translates to:
  /// **'غداً'**
  String get tomorrow;

  /// No description provided for @confirmBooking.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد الحجز'**
  String get confirmBooking;

  /// No description provided for @booked.
  ///
  /// In ar, this message translates to:
  /// **'تم الحجز. سجّل حضورك عند الاستقبال يوم الموعد لتحصل على رقمك.'**
  String get booked;

  /// No description provided for @noMedicalNote.
  ///
  /// In ar, this message translates to:
  /// **'لا نطلب ولا نخزّن أي معلومات طبية.'**
  String get noMedicalNote;

  /// No description provided for @upcoming.
  ///
  /// In ar, this message translates to:
  /// **'القادمة'**
  String get upcoming;

  /// No description provided for @past.
  ///
  /// In ar, this message translates to:
  /// **'السابقة'**
  String get past;

  /// No description provided for @noAppointments.
  ///
  /// In ar, this message translates to:
  /// **'لا مواعيد بعد'**
  String get noAppointments;

  /// No description provided for @bookNow.
  ///
  /// In ar, this message translates to:
  /// **'احجز موعداً'**
  String get bookNow;

  /// No description provided for @cancelAppointment.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء الموعد'**
  String get cancelAppointment;

  /// No description provided for @cancelConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد إلغاء هذا الموعد؟'**
  String get cancelConfirm;

  /// No description provided for @cancelled.
  ///
  /// In ar, this message translates to:
  /// **'أُلغي الموعد'**
  String get cancelled;

  /// No description provided for @yourNumber.
  ///
  /// In ar, this message translates to:
  /// **'رقمك'**
  String get yourNumber;

  /// No description provided for @nowServing.
  ///
  /// In ar, this message translates to:
  /// **'الرقم الحالي'**
  String get nowServing;

  /// No description provided for @ahead.
  ///
  /// In ar, this message translates to:
  /// **'قبلك'**
  String get ahead;

  /// No description provided for @eta.
  ///
  /// In ar, this message translates to:
  /// **'تدخل بعد'**
  String get eta;

  /// No description provided for @minutes.
  ///
  /// In ar, this message translates to:
  /// **'{n} دقيقة'**
  String minutes(int n);

  /// No description provided for @noTicket.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد لديك دور اليوم.'**
  String get noTicket;

  /// No description provided for @awaitingCheckIn.
  ///
  /// In ar, this message translates to:
  /// **'موعدك اليوم الساعة {time} مع {doctor}. سجّل حضورك عند الاستقبال لتحصل على رقمك.'**
  String awaitingCheckIn(String time, String doctor);

  /// No description provided for @turnApproaching.
  ///
  /// In ar, this message translates to:
  /// **'اقترب دورك! قبلك {n} فقط، توجّه إلى الصالة.'**
  String turnApproaching(int n);

  /// No description provided for @yourTurn.
  ///
  /// In ar, this message translates to:
  /// **'جاء دورك! تفضّل إلى {room}'**
  String yourTurn(String room);

  /// No description provided for @live.
  ///
  /// In ar, this message translates to:
  /// **'مباشر'**
  String get live;

  /// No description provided for @polling.
  ///
  /// In ar, this message translates to:
  /// **'تحديث كل 15 ثانية'**
  String get polling;

  /// No description provided for @doctorQueue.
  ///
  /// In ar, this message translates to:
  /// **'الطابور'**
  String get doctorQueue;

  /// No description provided for @next.
  ///
  /// In ar, this message translates to:
  /// **'نادِ التالي'**
  String get next;

  /// No description provided for @startVisit.
  ///
  /// In ar, this message translates to:
  /// **'دخل المريض'**
  String get startVisit;

  /// No description provided for @noShow.
  ///
  /// In ar, this message translates to:
  /// **'لم يحضر'**
  String get noShow;

  /// No description provided for @recall.
  ///
  /// In ar, this message translates to:
  /// **'إعادة النداء'**
  String get recall;

  /// No description provided for @finishVisit.
  ///
  /// In ar, this message translates to:
  /// **'إنهاء الكشف'**
  String get finishVisit;

  /// No description provided for @current.
  ///
  /// In ar, this message translates to:
  /// **'الحالي'**
  String get current;

  /// No description provided for @waiting.
  ///
  /// In ar, this message translates to:
  /// **'بالانتظار ({n})'**
  String waiting(int n);

  /// No description provided for @doneToday.
  ///
  /// In ar, this message translates to:
  /// **'انتهى اليوم'**
  String get doneToday;

  /// No description provided for @nobodyWaiting.
  ///
  /// In ar, this message translates to:
  /// **'لا أحد بالانتظار'**
  String get nobodyWaiting;

  /// No description provided for @walkIn.
  ///
  /// In ar, this message translates to:
  /// **'مباشر'**
  String get walkIn;

  /// No description provided for @appointmentAt.
  ///
  /// In ar, this message translates to:
  /// **'موعد {time}'**
  String appointmentAt(String time);

  /// No description provided for @avgVisit.
  ///
  /// In ar, this message translates to:
  /// **'متوسط الزيارة'**
  String get avgVisit;

  /// No description provided for @called.
  ///
  /// In ar, this message translates to:
  /// **'منادى'**
  String get called;

  /// No description provided for @serving.
  ///
  /// In ar, this message translates to:
  /// **'في الكشف'**
  String get serving;

  /// No description provided for @about.
  ///
  /// In ar, this message translates to:
  /// **'عن التطبيق'**
  String get about;

  /// No description provided for @attribution.
  ///
  /// In ar, this message translates to:
  /// **'الخط: IBM Plex Sans Arabic (رخصة SIL OFL 1.1). لا نخزّن سجلات طبية.'**
  String get attribution;

  /// No description provided for @none.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد'**
  String get none;

  /// No description provided for @noTicketHint.
  ///
  /// In ar, this message translates to:
  /// **'رقمك يصلك هنا بعد أن تسجّل حضورك عند الاستقبال يوم موعدك.'**
  String get noTicketHint;

  /// No description provided for @unnamedPatient.
  ///
  /// In ar, this message translates to:
  /// **'مريض بلا اسم'**
  String get unnamedPatient;

  /// No description provided for @doctor.
  ///
  /// In ar, this message translates to:
  /// **'الطبيب'**
  String get doctor;

  /// No description provided for @date.
  ///
  /// In ar, this message translates to:
  /// **'التاريخ'**
  String get date;

  /// No description provided for @time.
  ///
  /// In ar, this message translates to:
  /// **'الوقت'**
  String get time;

  /// No description provided for @morning.
  ///
  /// In ar, this message translates to:
  /// **'صباحاً'**
  String get morning;

  /// No description provided for @afternoon.
  ///
  /// In ar, this message translates to:
  /// **'بعد الظهر'**
  String get afternoon;

  /// No description provided for @clinic.
  ///
  /// In ar, this message translates to:
  /// **'العيادة'**
  String get clinic;

  /// No description provided for @skippedList.
  ///
  /// In ar, this message translates to:
  /// **'تم تخطيهم ({n})'**
  String skippedList(int n);

  /// No description provided for @restore.
  ///
  /// In ar, this message translates to:
  /// **'إرجاع'**
  String get restore;

  /// No description provided for @skippedTurn.
  ///
  /// In ar, this message translates to:
  /// **'نودي على رقمك {n} عند {doctor} ولم تدخل. راجع الاستقبال ليعيدوك إلى الدور.'**
  String skippedTurn(int n, String doctor);

  /// No description provided for @callClinic.
  ///
  /// In ar, this message translates to:
  /// **'اتصل بالعيادة'**
  String get callClinic;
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
