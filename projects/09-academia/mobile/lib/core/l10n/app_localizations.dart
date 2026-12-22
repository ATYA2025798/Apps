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
  /// **'أكاديمية'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'حضورٌ موثّق وشهادةٌ تُصدَّق'**
  String get tagline;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @loginHint.
  ///
  /// In ar, this message translates to:
  /// **'ادخل برقم جوالك وكلمة المرور التي أرسلها لك مركز التدريب.'**
  String get loginHint;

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
  /// **'أدخل رقماً بصيغة 05XXXXXXXX أو دولية +970…'**
  String get invalidPhone;

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالخادم. تحقق من الإنترنت ثم أعد المحاولة.'**
  String get errorNetwork;

  /// No description provided for @errorUnauthorized.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة. سجّل الدخول من جديد.'**
  String get errorUnauthorized;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب لا يملك صلاحية لهذه الشاشة.'**
  String get errorForbidden;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع.'**
  String get errorGeneric;

  /// No description provided for @staleData.
  ///
  /// In ar, this message translates to:
  /// **'نسخة محفوظة، لا يوجد اتصال'**
  String get staleData;

  /// No description provided for @offline.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل'**
  String get offline;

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

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @about.
  ///
  /// In ar, this message translates to:
  /// **'عن التطبيق'**
  String get about;

  /// No description provided for @attribution.
  ///
  /// In ar, this message translates to:
  /// **'خطوط IBM Plex Sans Arabic وAmiri برخصة SIL OFL 1.1.'**
  String get attribution;

  /// No description provided for @changePassword.
  ///
  /// In ar, this message translates to:
  /// **'تغيير كلمة المرور'**
  String get changePassword;

  /// No description provided for @currentPassword.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور الحالية'**
  String get currentPassword;

  /// No description provided for @newPassword.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور الجديدة'**
  String get newPassword;

  /// No description provided for @confirmPassword.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد كلمة المرور'**
  String get confirmPassword;

  /// No description provided for @passwordChanged.
  ///
  /// In ar, this message translates to:
  /// **'تم تغيير كلمة المرور'**
  String get passwordChanged;

  /// No description provided for @passwordTooShort.
  ///
  /// In ar, this message translates to:
  /// **'6 أحرف على الأقل'**
  String get passwordTooShort;

  /// No description provided for @passwordsDontMatch.
  ///
  /// In ar, this message translates to:
  /// **'كلمتا المرور غير متطابقتين'**
  String get passwordsDontMatch;

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @close.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق'**
  String get close;

  /// No description provided for @home.
  ///
  /// In ar, this message translates to:
  /// **'الرئيسية'**
  String get home;

  /// No description provided for @schedule.
  ///
  /// In ar, this message translates to:
  /// **'جدولي'**
  String get schedule;

  /// No description provided for @myCourses.
  ///
  /// In ar, this message translates to:
  /// **'دوراتي'**
  String get myCourses;

  /// No description provided for @payments.
  ///
  /// In ar, this message translates to:
  /// **'مدفوعاتي'**
  String get payments;

  /// No description provided for @certificates.
  ///
  /// In ar, this message translates to:
  /// **'شهاداتي'**
  String get certificates;

  /// No description provided for @catalog.
  ///
  /// In ar, this message translates to:
  /// **'كتالوج الدورات'**
  String get catalog;

  /// No description provided for @hello.
  ///
  /// In ar, this message translates to:
  /// **'أهلاً {name}'**
  String hello(Object name);

  /// No description provided for @nextSession.
  ///
  /// In ar, this message translates to:
  /// **'الجلسة القادمة'**
  String get nextSession;

  /// No description provided for @noUpcoming.
  ///
  /// In ar, this message translates to:
  /// **'لا جلسات قادمة في الأسبوعين القادمين.'**
  String get noUpcoming;

  /// No description provided for @today.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get today;

  /// No description provided for @scanAttendance.
  ///
  /// In ar, this message translates to:
  /// **'مسح الحضور'**
  String get scanAttendance;

  /// No description provided for @scanHint.
  ///
  /// In ar, this message translates to:
  /// **'امسح الرمز المعروض على شاشة القاعة خلال الجلسة.'**
  String get scanHint;

  /// No description provided for @room.
  ///
  /// In ar, this message translates to:
  /// **'القاعة'**
  String get room;

  /// No description provided for @trainer.
  ///
  /// In ar, this message translates to:
  /// **'المدرب'**
  String get trainer;

  /// No description provided for @scanTitle.
  ///
  /// In ar, this message translates to:
  /// **'مسح رمز الحضور'**
  String get scanTitle;

  /// No description provided for @pointCamera.
  ///
  /// In ar, this message translates to:
  /// **'وجّه الكاميرا نحو رمز QR على شاشة القاعة'**
  String get pointCamera;

  /// No description provided for @sending.
  ///
  /// In ar, this message translates to:
  /// **'جارٍ تسجيل الحضور…'**
  String get sending;

  /// No description provided for @notAcademiaQr.
  ///
  /// In ar, this message translates to:
  /// **'هذا ليس رمز حضور أكاديمية.'**
  String get notAcademiaQr;

  /// No description provided for @cameraDenied.
  ///
  /// In ar, this message translates to:
  /// **'اسمح للتطبيق باستخدام الكاميرا من الإعدادات لمسح رمز الحضور.'**
  String get cameraDenied;

  /// No description provided for @offlineScan.
  ///
  /// In ar, this message translates to:
  /// **'المسح يحتاج اتصالاً بالإنترنت لأن الرمز يتجدد كل 30 ثانية.'**
  String get offlineScan;

  /// No description provided for @scanAgain.
  ///
  /// In ar, this message translates to:
  /// **'امسح مرة أخرى'**
  String get scanAgain;

  /// No description provided for @done.
  ///
  /// In ar, this message translates to:
  /// **'تم'**
  String get done;

  /// No description provided for @noSessions.
  ///
  /// In ar, this message translates to:
  /// **'لا جلسات في هذه الفترة.'**
  String get noSessions;

  /// No description provided for @attendance.
  ///
  /// In ar, this message translates to:
  /// **'الحضور'**
  String get attendance;

  /// No description provided for @grade.
  ///
  /// In ar, this message translates to:
  /// **'الدرجة'**
  String get grade;

  /// No description provided for @minRequired.
  ///
  /// In ar, this message translates to:
  /// **'المطلوب {pct}%'**
  String minRequired(Object pct);

  /// No description provided for @sessionsOf.
  ///
  /// In ar, this message translates to:
  /// **'{attended} من {held} جلسة'**
  String sessionsOf(Object attended, Object held);

  /// No description provided for @balance.
  ///
  /// In ar, this message translates to:
  /// **'المتبقي'**
  String get balance;

  /// No description provided for @paid.
  ///
  /// In ar, this message translates to:
  /// **'المدفوع'**
  String get paid;

  /// No description provided for @eligible.
  ///
  /// In ar, this message translates to:
  /// **'مؤهل للشهادة'**
  String get eligible;

  /// No description provided for @hasCertificate.
  ///
  /// In ar, this message translates to:
  /// **'صدرت الشهادة'**
  String get hasCertificate;

  /// No description provided for @blockerAttendance.
  ///
  /// In ar, this message translates to:
  /// **'الحضور أقل من المطلوب'**
  String get blockerAttendance;

  /// No description provided for @blockerGrade.
  ///
  /// In ar, this message translates to:
  /// **'الدرجة أقل من المطلوب'**
  String get blockerGrade;

  /// No description provided for @blockerPayment.
  ///
  /// In ar, this message translates to:
  /// **'توجد أقساط غير مسددة'**
  String get blockerPayment;

  /// No description provided for @blockerDropped.
  ///
  /// In ar, this message translates to:
  /// **'منسحب'**
  String get blockerDropped;

  /// No description provided for @blockerInProgress.
  ///
  /// In ar, this message translates to:
  /// **'الدورة لم تنتهِ بعد'**
  String get blockerInProgress;

  /// No description provided for @noCourses.
  ///
  /// In ar, this message translates to:
  /// **'لم تسجّل في أي دورة بعد.'**
  String get noCourses;

  /// No description provided for @browseCatalog.
  ///
  /// In ar, this message translates to:
  /// **'تصفح الدورات'**
  String get browseCatalog;

  /// No description provided for @noInstallments.
  ///
  /// In ar, this message translates to:
  /// **'لا أقساط.'**
  String get noInstallments;

  /// No description provided for @dueOn.
  ///
  /// In ar, this message translates to:
  /// **'يستحق {date}'**
  String dueOn(Object date);

  /// No description provided for @paidOn.
  ///
  /// In ar, this message translates to:
  /// **'دُفع {date}'**
  String paidOn(Object date);

  /// No description provided for @receipt.
  ///
  /// In ar, this message translates to:
  /// **'إيصال {no}'**
  String receipt(Object no);

  /// No description provided for @totalDue.
  ///
  /// In ar, this message translates to:
  /// **'المستحق غير المدفوع'**
  String get totalDue;

  /// No description provided for @installmentN.
  ///
  /// In ar, this message translates to:
  /// **'القسط {n}'**
  String installmentN(Object n);

  /// No description provided for @noCertificates.
  ///
  /// In ar, this message translates to:
  /// **'لا شهادات بعد. تصدر الشهادة عند إتمام شروط الدورة.'**
  String get noCertificates;

  /// No description provided for @revoked.
  ///
  /// In ar, this message translates to:
  /// **'ملغاة'**
  String get revoked;

  /// No description provided for @valid.
  ///
  /// In ar, this message translates to:
  /// **'صالحة'**
  String get valid;

  /// No description provided for @verify.
  ///
  /// In ar, this message translates to:
  /// **'صفحة التحقق'**
  String get verify;

  /// No description provided for @share.
  ///
  /// In ar, this message translates to:
  /// **'مشاركة'**
  String get share;

  /// No description provided for @downloadPdf.
  ///
  /// In ar, this message translates to:
  /// **'ملف PDF'**
  String get downloadPdf;

  /// No description provided for @serial.
  ///
  /// In ar, this message translates to:
  /// **'الرقم التسلسلي'**
  String get serial;

  /// No description provided for @issuedOn.
  ///
  /// In ar, this message translates to:
  /// **'صدرت {date}'**
  String issuedOn(Object date);

  /// No description provided for @shareText.
  ///
  /// In ar, this message translates to:
  /// **'شهادتي في «{course}»، رقم {serial}. تحقق منها: {url}'**
  String shareText(Object course, Object serial, Object url);

  /// No description provided for @noCatalog.
  ///
  /// In ar, this message translates to:
  /// **'لا دورات منشورة حالياً.'**
  String get noCatalog;

  /// No description provided for @hours.
  ///
  /// In ar, this message translates to:
  /// **'{n} ساعة'**
  String hours(Object n);

  /// No description provided for @openGroups.
  ///
  /// In ar, this message translates to:
  /// **'مجموعات مفتوحة: {n}'**
  String openGroups(Object n);

  /// No description provided for @registerOnline.
  ///
  /// In ar, this message translates to:
  /// **'سجّل مبدئياً'**
  String get registerOnline;

  /// No description provided for @startsOn.
  ///
  /// In ar, this message translates to:
  /// **'تبدأ {date}'**
  String startsOn(Object date);

  /// No description provided for @myGroups.
  ///
  /// In ar, this message translates to:
  /// **'مجموعاتي'**
  String get myGroups;

  /// No description provided for @noGroups.
  ///
  /// In ar, this message translates to:
  /// **'لا مجموعات مسندة إليك.'**
  String get noGroups;

  /// No description provided for @sessions.
  ///
  /// In ar, this message translates to:
  /// **'الجلسات'**
  String get sessions;

  /// No description provided for @students.
  ///
  /// In ar, this message translates to:
  /// **'الطلاب'**
  String get students;

  /// No description provided for @studentsCount.
  ///
  /// In ar, this message translates to:
  /// **'{n} طالب'**
  String studentsCount(Object n);

  /// No description provided for @heldOf.
  ///
  /// In ar, this message translates to:
  /// **'{held} من {total} جلسة'**
  String heldOf(Object held, Object total);

  /// No description provided for @openSession.
  ///
  /// In ar, this message translates to:
  /// **'فتح الجلسة'**
  String get openSession;

  /// No description provided for @closeSession.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق الجلسة'**
  String get closeSession;

  /// No description provided for @closeConfirm.
  ///
  /// In ar, this message translates to:
  /// **'سيُسجَّل كل من لم يحضر غائباً. إغلاق الجلسة؟'**
  String get closeConfirm;

  /// No description provided for @showQr.
  ///
  /// In ar, this message translates to:
  /// **'عرض رمز QR'**
  String get showQr;

  /// No description provided for @qrRefreshIn.
  ///
  /// In ar, this message translates to:
  /// **'يتجدد خلال {s} ث'**
  String qrRefreshIn(Object s);

  /// No description provided for @presentCount.
  ///
  /// In ar, this message translates to:
  /// **'{present} / {total} حاضر'**
  String presentCount(Object present, Object total);

  /// No description provided for @manualAttendance.
  ///
  /// In ar, this message translates to:
  /// **'الحضور اليدوي'**
  String get manualAttendance;

  /// No description provided for @statusPresent.
  ///
  /// In ar, this message translates to:
  /// **'حاضر'**
  String get statusPresent;

  /// No description provided for @statusLate.
  ///
  /// In ar, this message translates to:
  /// **'متأخر'**
  String get statusLate;

  /// No description provided for @statusAbsent.
  ///
  /// In ar, this message translates to:
  /// **'غائب'**
  String get statusAbsent;

  /// No description provided for @statusExcused.
  ///
  /// In ar, this message translates to:
  /// **'معذور'**
  String get statusExcused;

  /// No description provided for @notRecorded.
  ///
  /// In ar, this message translates to:
  /// **'لم يُسجَّل'**
  String get notRecorded;

  /// No description provided for @methodQr.
  ///
  /// In ar, this message translates to:
  /// **'مسح رمز QR'**
  String get methodQr;

  /// No description provided for @methodManual.
  ///
  /// In ar, this message translates to:
  /// **'يدوي'**
  String get methodManual;

  /// No description provided for @methodSystem.
  ///
  /// In ar, this message translates to:
  /// **'تلقائي'**
  String get methodSystem;

  /// No description provided for @sessionN.
  ///
  /// In ar, this message translates to:
  /// **'الجلسة {n}'**
  String sessionN(Object n);

  /// No description provided for @nextSessionOn.
  ///
  /// In ar, this message translates to:
  /// **'القادمة: {date}'**
  String nextSessionOn(Object date);

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور أو إخفاؤها'**
  String get showPassword;

  /// No description provided for @roleStudent.
  ///
  /// In ar, this message translates to:
  /// **'طالب'**
  String get roleStudent;

  /// No description provided for @seatWaiting.
  ///
  /// In ar, this message translates to:
  /// **'المقعد الأبيض مقعدك. امسح رمز القاعة عندما تصل.'**
  String get seatWaiting;

  /// No description provided for @seatTaken.
  ///
  /// In ar, this message translates to:
  /// **'أنت في مقعدك، حضورك مسجّل.'**
  String get seatTaken;

  /// No description provided for @beforeCertificate.
  ///
  /// In ar, this message translates to:
  /// **'قبل إصدار الشهادة'**
  String get beforeCertificate;

  /// No description provided for @certificateEdge.
  ///
  /// In ar, this message translates to:
  /// **'مربعات الحافة تخص شهادتك وحدها.'**
  String get certificateEdge;

  /// No description provided for @issued.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ الإصدار'**
  String get issued;

  /// No description provided for @price.
  ///
  /// In ar, this message translates to:
  /// **'السعر'**
  String get price;

  /// No description provided for @length.
  ///
  /// In ar, this message translates to:
  /// **'المدة'**
  String get length;

  /// No description provided for @nextGroup.
  ///
  /// In ar, this message translates to:
  /// **'المجموعة القادمة'**
  String get nextGroup;

  /// No description provided for @registerInterest.
  ///
  /// In ar, this message translates to:
  /// **'سجّل اهتمامك'**
  String get registerInterest;

  /// No description provided for @presentOf.
  ///
  /// In ar, this message translates to:
  /// **'حاضر من {total}'**
  String presentOf(Object total);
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
