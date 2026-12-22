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
  /// **'حلقات'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'حفظٌ يُرى، ومراجعةٌ لا تُنسى'**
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
  /// **'لم يُرفع بعد من الحضور والتسميع: {count}. إن خرجت يبقى محفوظاً على هذا الجهاز، ولا يُرفع إلا عندما تدخل بحسابك مرة أخرى.'**
  String logoutUnsent(int count);

  /// No description provided for @stay.
  ///
  /// In ar, this message translates to:
  /// **'البقاء'**
  String get stay;

  /// No description provided for @callParent.
  ///
  /// In ar, this message translates to:
  /// **'اتصال بولي الأمر'**
  String get callParent;

  /// No description provided for @callCenter.
  ///
  /// In ar, this message translates to:
  /// **'اتصال بالمركز'**
  String get callCenter;

  /// No description provided for @ayahNumber.
  ///
  /// In ar, this message translates to:
  /// **'رقم الآية (من 1 إلى {count})'**
  String ayahNumber(int count);

  /// No description provided for @ayahNumberWrong.
  ///
  /// In ar, this message translates to:
  /// **'اكتب رقماً من 1 إلى {count}'**
  String ayahNumberWrong(int count);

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
  /// **'هذا الحساب يستخدم لوحة التحكم على الويب، أو ليست لديك صلاحية'**
  String get errorForbidden;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل، الحضور والتسميع يُحفظان على الجهاز ويُرفعان تلقائياً'**
  String get offlineBanner;

  /// No description provided for @staleData.
  ///
  /// In ar, this message translates to:
  /// **'نسخة محفوظة على الجهاز، قد لا تكون الأحدث'**
  String get staleData;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{count} بانتظار الرفع'**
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

  /// No description provided for @about.
  ///
  /// In ar, this message translates to:
  /// **'حول التطبيق'**
  String get about;

  /// No description provided for @attribution.
  ///
  /// In ar, this message translates to:
  /// **'بيانات السور والصفحات: Tanzil Quran Metadata (tanzil.net) برخصة CC BY 3.0. الخطوط: Amiri و IBM Plex Sans Arabic (OFL).'**
  String get attribution;

  /// No description provided for @myCircle.
  ///
  /// In ar, this message translates to:
  /// **'حلقتي'**
  String get myCircle;

  /// No description provided for @queue.
  ///
  /// In ar, this message translates to:
  /// **'المزامنة'**
  String get queue;

  /// No description provided for @noCircle.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حلقة مسندة إليك. راجع مدير المركز.'**
  String get noCircle;

  /// No description provided for @present.
  ///
  /// In ar, this message translates to:
  /// **'حاضر'**
  String get present;

  /// No description provided for @absent.
  ///
  /// In ar, this message translates to:
  /// **'غائب'**
  String get absent;

  /// No description provided for @late.
  ///
  /// In ar, this message translates to:
  /// **'متأخر'**
  String get late;

  /// No description provided for @excused.
  ///
  /// In ar, this message translates to:
  /// **'معذور'**
  String get excused;

  /// No description provided for @unmarkedN.
  ///
  /// In ar, this message translates to:
  /// **'لم يُسجَّل {count}'**
  String unmarkedN(int count);

  /// No description provided for @markRestPresent.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الباقين حاضرين'**
  String get markRestPresent;

  /// No description provided for @memorizedN.
  ///
  /// In ar, this message translates to:
  /// **'{count} صفحة محفوظة'**
  String memorizedN(int count);

  /// No description provided for @lastRecitation.
  ///
  /// In ar, this message translates to:
  /// **'آخر تسميع'**
  String get lastRecitation;

  /// No description provided for @dueN.
  ///
  /// In ar, this message translates to:
  /// **'{count} مستحقة'**
  String dueN(int count);

  /// No description provided for @weakN.
  ///
  /// In ar, this message translates to:
  /// **'{count} ضعيفة'**
  String weakN(int count);

  /// No description provided for @notifyParentWhatsapp.
  ///
  /// In ar, this message translates to:
  /// **'إبلاغ ولي الأمر عبر واتساب'**
  String get notifyParentWhatsapp;

  /// No description provided for @statusPending.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الرفع'**
  String get statusPending;

  /// No description provided for @statusRejected.
  ///
  /// In ar, this message translates to:
  /// **'رفضه الخادم'**
  String get statusRejected;

  /// No description provided for @student.
  ///
  /// In ar, this message translates to:
  /// **'الطالب'**
  String get student;

  /// No description provided for @tabMap.
  ///
  /// In ar, this message translates to:
  /// **'الخريطة'**
  String get tabMap;

  /// No description provided for @tabWird.
  ///
  /// In ar, this message translates to:
  /// **'ورد اليوم'**
  String get tabWird;

  /// No description provided for @tabHistory.
  ///
  /// In ar, this message translates to:
  /// **'السجل'**
  String get tabHistory;

  /// No description provided for @tabAttendance.
  ///
  /// In ar, this message translates to:
  /// **'الحضور'**
  String get tabAttendance;

  /// No description provided for @recordRecitation.
  ///
  /// In ar, this message translates to:
  /// **'تسميع'**
  String get recordRecitation;

  /// No description provided for @recitationFor.
  ///
  /// In ar, this message translates to:
  /// **'تسميع: {name}'**
  String recitationFor(String name);

  /// No description provided for @statusMemorized.
  ///
  /// In ar, this message translates to:
  /// **'محفوظ'**
  String get statusMemorized;

  /// No description provided for @statusReviewDue.
  ///
  /// In ar, this message translates to:
  /// **'مستحق المراجعة'**
  String get statusReviewDue;

  /// No description provided for @statusWeak.
  ///
  /// In ar, this message translates to:
  /// **'ضعيف'**
  String get statusWeak;

  /// No description provided for @statusNone.
  ///
  /// In ar, this message translates to:
  /// **'لم يُحفظ'**
  String get statusNone;

  /// No description provided for @mapOverviewLabel.
  ///
  /// In ar, this message translates to:
  /// **'خريطة المصحف: {count} صفحة من 604 محفوظة'**
  String mapOverviewLabel(int count);

  /// No description provided for @knowsPages.
  ///
  /// In ar, this message translates to:
  /// **'يحفظ {count} صفحة من 604'**
  String knowsPages(int count);

  /// No description provided for @shelfHint.
  ///
  /// In ar, this message translates to:
  /// **'يعلو الجزء بقدر المحفوظ منه، والذهبي حان وقت مراجعته'**
  String get shelfHint;

  /// No description provided for @juzN.
  ///
  /// In ar, this message translates to:
  /// **'الجزء {juz}'**
  String juzN(int juz);

  /// No description provided for @pageN.
  ///
  /// In ar, this message translates to:
  /// **'صفحة {page}'**
  String pageN(int page);

  /// No description provided for @pagesRange.
  ///
  /// In ar, this message translates to:
  /// **'الصفحات {from}–{to}'**
  String pagesRange(int from, int to);

  /// No description provided for @pageStatusLabel.
  ///
  /// In ar, this message translates to:
  /// **'صفحة {page}: {status}'**
  String pageStatusLabel(int page, String status);

  /// No description provided for @wirdEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد صفحات مستحقة للمراجعة اليوم'**
  String get wirdEmpty;

  /// No description provided for @wirdSummary.
  ///
  /// In ar, this message translates to:
  /// **'{count} صفحات لليوم (المستحق كله {total})'**
  String wirdSummary(int count, int total);

  /// No description provided for @wirdHint.
  ///
  /// In ar, this message translates to:
  /// **'الأقدم استحقاقاً أولاً، والصفحات الضعيفة تتقدم عند التساوي.'**
  String get wirdHint;

  /// No description provided for @historyEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد تسميع مسجّل بعد'**
  String get historyEmpty;

  /// No description provided for @attendanceEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد حضور مسجّل بعد'**
  String get attendanceEmpty;

  /// No description provided for @localRecitation.
  ///
  /// In ar, this message translates to:
  /// **'تسميع محفوظ على الجهاز'**
  String get localRecitation;

  /// No description provided for @mistakesN.
  ///
  /// In ar, this message translates to:
  /// **'{count} أخطاء'**
  String mistakesN(int count);

  /// No description provided for @gradeOf.
  ///
  /// In ar, this message translates to:
  /// **'التقدير {grade} من 5'**
  String gradeOf(int grade);

  /// No description provided for @typeNew.
  ///
  /// In ar, this message translates to:
  /// **'حفظ جديد'**
  String get typeNew;

  /// No description provided for @typeNear.
  ///
  /// In ar, this message translates to:
  /// **'مراجعة قريبة'**
  String get typeNear;

  /// No description provided for @typeFar.
  ///
  /// In ar, this message translates to:
  /// **'مراجعة بعيدة'**
  String get typeFar;

  /// No description provided for @from.
  ///
  /// In ar, this message translates to:
  /// **'من'**
  String get from;

  /// No description provided for @to.
  ///
  /// In ar, this message translates to:
  /// **'إلى'**
  String get to;

  /// No description provided for @wholeSurah.
  ///
  /// In ar, this message translates to:
  /// **'السورة كاملة'**
  String get wholeSurah;

  /// No description provided for @invalidRange.
  ///
  /// In ar, this message translates to:
  /// **'المدى غير صحيح: البداية يجب أن تسبق النهاية'**
  String get invalidRange;

  /// No description provided for @coversPage.
  ///
  /// In ar, this message translates to:
  /// **'يشمل الصفحة {page}'**
  String coversPage(int page);

  /// No description provided for @coversPages.
  ///
  /// In ar, this message translates to:
  /// **'يشمل الصفحات {from}–{to} ({count} صفحة)'**
  String coversPages(int from, int to, int count);

  /// No description provided for @grade.
  ///
  /// In ar, this message translates to:
  /// **'التقدير'**
  String get grade;

  /// No description provided for @gradeRequired.
  ///
  /// In ar, this message translates to:
  /// **'اختر التقدير'**
  String get gradeRequired;

  /// No description provided for @gradeHint.
  ///
  /// In ar, this message translates to:
  /// **'{grade, select, 5{ممتاز، مراجعة بعد 14 يوماً} 4{جيد جداً، مراجعة بعد 7 أيام} 3{جيد، مراجعة بعد 3 أيام} other{ضعيف، مراجعة غداً وتُعلَّم الصفحات ضعيفة}}'**
  String gradeHint(String grade);

  /// No description provided for @mistakes.
  ///
  /// In ar, this message translates to:
  /// **'عدد الأخطاء'**
  String get mistakes;

  /// No description provided for @decrease.
  ///
  /// In ar, this message translates to:
  /// **'إنقاص'**
  String get decrease;

  /// No description provided for @increase.
  ///
  /// In ar, this message translates to:
  /// **'زيادة'**
  String get increase;

  /// No description provided for @note.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة (اختياري)'**
  String get note;

  /// No description provided for @recitationSaved.
  ///
  /// In ar, this message translates to:
  /// **'تم حفظ التسميع وسيُرفع تلقائياً'**
  String get recitationSaved;

  /// No description provided for @ayahOf.
  ///
  /// In ar, this message translates to:
  /// **'من {count}'**
  String ayahOf(int count);

  /// No description provided for @searchSurah.
  ///
  /// In ar, this message translates to:
  /// **'ابحث باسم السورة أو رقمها'**
  String get searchSurah;

  /// No description provided for @surahMeta.
  ///
  /// In ar, this message translates to:
  /// **'{ayahs} آية، تبدأ ص {page}'**
  String surahMeta(int ayahs, int page);

  /// No description provided for @queueEmpty.
  ///
  /// In ar, this message translates to:
  /// **'كل شيء مرفوع'**
  String get queueEmpty;

  /// No description provided for @queueAttendance.
  ///
  /// In ar, this message translates to:
  /// **'حضور ({status})، {date}'**
  String queueAttendance(String status, String date);

  /// No description provided for @queueRecitation.
  ///
  /// In ar, this message translates to:
  /// **'تسميع، {date}'**
  String queueRecitation(String date);

  /// No description provided for @attempts.
  ///
  /// In ar, this message translates to:
  /// **'محاولات: {count}'**
  String attempts(int count);

  /// No description provided for @discard.
  ///
  /// In ar, this message translates to:
  /// **'حذف من الجهاز'**
  String get discard;

  /// No description provided for @myChildren.
  ///
  /// In ar, this message translates to:
  /// **'أبنائي'**
  String get myChildren;

  /// No description provided for @noChildren.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد أبناء مرتبطون بحسابك. راجع إدارة المركز.'**
  String get noChildren;

  /// No description provided for @memorizedOfTotal.
  ///
  /// In ar, this message translates to:
  /// **'{count} من 604 صفحة'**
  String memorizedOfTotal(int count);

  /// No description provided for @notifications.
  ///
  /// In ar, this message translates to:
  /// **'الإشعارات'**
  String get notifications;

  /// No description provided for @noNotifications.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد إشعارات'**
  String get noNotifications;

  /// No description provided for @markAllRead.
  ///
  /// In ar, this message translates to:
  /// **'تعليم الكل كمقروء'**
  String get markAllRead;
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
