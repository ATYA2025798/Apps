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
  /// **'تكية'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'وجبة لكل بيت… بلا تكرار ولا انتظار'**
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

  /// No description provided for @logoutConfirm.
  ///
  /// In ar, this message translates to:
  /// **'استلامات لم تُرفع بعد: {count}. تبقى محفوظة على هذا الهاتف، ولا تُرفع إلا إذا دخلت أنت مرة أخرى من الهاتف نفسه.'**
  String logoutConfirm(int count);

  /// No description provided for @stay.
  ///
  /// In ar, this message translates to:
  /// **'ابقَ هنا'**
  String get stay;

  /// No description provided for @oldBatch.
  ///
  /// In ar, this message translates to:
  /// **'هذه دفعة بتاريخ {date} وليست دفعة اليوم. إن بدأ توزيع اليوم فاضغط مزامنة قبل أن تسلّم، وإلا ظهرت الأسر كأنها استلمت.'**
  String oldBatch(Object date);

  /// No description provided for @overAllocation.
  ///
  /// In ar, this message translates to:
  /// **'سُلّم أكثر من المخصص لهذه النقطة. الزيادة: {count} حصة. راجع مدير المطبخ.'**
  String overAllocation(Object count);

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
  /// **'ليست لديك صلاحية لهذا الإجراء. استخدم لوحة التحكم على الويب'**
  String get errorForbidden;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد إنترنت. المسح يعمل، والاستلامات تُحفظ على الجهاز وتُرفع تلقائياً'**
  String get offlineBanner;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{count} بانتظار الرفع'**
  String pendingSync(Object count);

  /// No description provided for @syncNow.
  ///
  /// In ar, this message translates to:
  /// **'مزامنة الآن'**
  String get syncNow;

  /// No description provided for @lastSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر مزامنة: {time}'**
  String lastSync(Object time);

  /// No description provided for @neverSynced.
  ///
  /// In ar, this message translates to:
  /// **'لم تتم المزامنة بعد'**
  String get neverSynced;

  /// No description provided for @choosePoint.
  ///
  /// In ar, this message translates to:
  /// **'اختر نقطة التوزيع'**
  String get choosePoint;

  /// No description provided for @choosePointHint.
  ///
  /// In ar, this message translates to:
  /// **'ستُحمّل أسر النقطة على الجهاز ليعمل المسح بدون إنترنت.'**
  String get choosePointHint;

  /// No description provided for @noPoints.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد نقاط مخصصة لك. راجع مدير المطبخ.'**
  String get noPoints;

  /// No description provided for @changePoint.
  ///
  /// In ar, this message translates to:
  /// **'تغيير النقطة'**
  String get changePoint;

  /// No description provided for @householdsCount.
  ///
  /// In ar, this message translates to:
  /// **'{count} أسرة'**
  String householdsCount(Object count);

  /// No description provided for @home.
  ///
  /// In ar, this message translates to:
  /// **'التوزيع'**
  String get home;

  /// No description provided for @scan.
  ///
  /// In ar, this message translates to:
  /// **'مسح البطاقة'**
  String get scan;

  /// No description provided for @manualSearch.
  ///
  /// In ar, this message translates to:
  /// **'بحث يدوي'**
  String get manualSearch;

  /// No description provided for @queue.
  ///
  /// In ar, this message translates to:
  /// **'طابور المزامنة'**
  String get queue;

  /// No description provided for @noBatch.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد دفعة مفتوحة للتوزيع'**
  String get noBatch;

  /// No description provided for @noBatchHint.
  ///
  /// In ar, this message translates to:
  /// **'عندما يبدأ مدير المطبخ التوزيع ستظهر الدفعة هنا. اسحب للتحديث.'**
  String get noBatchHint;

  /// No description provided for @allocation.
  ///
  /// In ar, this message translates to:
  /// **'المخصص'**
  String get allocation;

  /// No description provided for @distributed.
  ///
  /// In ar, this message translates to:
  /// **'الموزّع'**
  String get distributed;

  /// No description provided for @remaining.
  ///
  /// In ar, this message translates to:
  /// **'المتبقي'**
  String get remaining;

  /// No description provided for @sessionCount.
  ///
  /// In ar, this message translates to:
  /// **'استلامات هذه الجلسة'**
  String get sessionCount;

  /// No description provided for @sessionPortions.
  ///
  /// In ar, this message translates to:
  /// **'{count} حصة'**
  String sessionPortions(Object count);

  /// No description provided for @scanAccepted.
  ///
  /// In ar, this message translates to:
  /// **'استلم {portions} حصة'**
  String scanAccepted(Object portions);

  /// No description provided for @scanAlready.
  ///
  /// In ar, this message translates to:
  /// **'استلم سابقاً {time}'**
  String scanAlready(Object time);

  /// No description provided for @scanSuspended.
  ///
  /// In ar, this message translates to:
  /// **'الأسرة موقوفة، لا تُسلَّم'**
  String get scanSuspended;

  /// No description provided for @scanUnknown.
  ///
  /// In ar, this message translates to:
  /// **'بطاقة غير معروفة لهذه النقطة'**
  String get scanUnknown;

  /// No description provided for @scanNoBatch.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد دفعة مفتوحة'**
  String get scanNoBatch;

  /// No description provided for @searchHint.
  ///
  /// In ar, this message translates to:
  /// **'الاسم أو رقم البطاقة'**
  String get searchHint;

  /// No description provided for @searchEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا نتائج'**
  String get searchEmpty;

  /// No description provided for @confirmClaim.
  ///
  /// In ar, this message translates to:
  /// **'تسليم {name}؟'**
  String confirmClaim(Object name);

  /// No description provided for @membersCount.
  ///
  /// In ar, this message translates to:
  /// **'{count} أفراد'**
  String membersCount(Object count);

  /// No description provided for @cardNo.
  ///
  /// In ar, this message translates to:
  /// **'بطاقة {number}'**
  String cardNo(Object number);

  /// No description provided for @queueEmpty.
  ///
  /// In ar, this message translates to:
  /// **'كل الاستلامات رُفعت'**
  String get queueEmpty;

  /// No description provided for @statusPending.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الرفع'**
  String get statusPending;

  /// No description provided for @statusConflict.
  ///
  /// In ar, this message translates to:
  /// **'تعارض، سيراجعه المدير'**
  String get statusConflict;

  /// No description provided for @statusRejected.
  ///
  /// In ar, this message translates to:
  /// **'رفضه الخادم'**
  String get statusRejected;

  /// No description provided for @conflictNote.
  ///
  /// In ar, this message translates to:
  /// **'سجّل جهاز آخر استلاماً لهذه الأسرة في {time}'**
  String conflictNote(Object time);

  /// No description provided for @cameraError.
  ///
  /// In ar, this message translates to:
  /// **'تعذر تشغيل الكاميرا. اسمح بالوصول إلى الكاميرا من الإعدادات، أو استخدم البحث اليدوي.'**
  String get cameraError;

  /// No description provided for @torch.
  ///
  /// In ar, this message translates to:
  /// **'الفلاش'**
  String get torch;

  /// No description provided for @specialNeeds.
  ///
  /// In ar, this message translates to:
  /// **'احتياج خاص'**
  String get specialNeeds;

  /// No description provided for @noHouseholds.
  ///
  /// In ar, this message translates to:
  /// **'لم تُحمّل أسر هذه النقطة بعد. اتصل بالإنترنت ثم اضغط مزامنة.'**
  String get noHouseholds;

  /// No description provided for @donorHome.
  ///
  /// In ar, this message translates to:
  /// **'ما موّلته'**
  String get donorHome;

  /// No description provided for @cashTotal.
  ///
  /// In ar, this message translates to:
  /// **'مجموع تبرعاتك النقدية'**
  String get cashTotal;

  /// No description provided for @donationsCount.
  ///
  /// In ar, this message translates to:
  /// **'عدد التبرعات'**
  String get donationsCount;

  /// No description provided for @fundedBatches.
  ///
  /// In ar, this message translates to:
  /// **'دفعات موّلتها'**
  String get fundedBatches;

  /// No description provided for @reports.
  ///
  /// In ar, this message translates to:
  /// **'التقارير'**
  String get reports;

  /// No description provided for @noReports.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد تقارير منشورة بعد'**
  String get noReports;

  /// No description provided for @personalReport.
  ///
  /// In ar, this message translates to:
  /// **'تقرير خاص بك'**
  String get personalReport;

  /// No description provided for @period.
  ///
  /// In ar, this message translates to:
  /// **'من {from} إلى {to}'**
  String period(Object from, Object to);

  /// No description provided for @portionsCooked.
  ///
  /// In ar, this message translates to:
  /// **'حصة مطبوخة'**
  String get portionsCooked;

  /// No description provided for @portionsDistributed.
  ///
  /// In ar, this message translates to:
  /// **'حصة موزّعة'**
  String get portionsDistributed;

  /// No description provided for @householdsServed.
  ///
  /// In ar, this message translates to:
  /// **'أسرة استفادت'**
  String get householdsServed;

  /// No description provided for @cookingDays.
  ///
  /// In ar, this message translates to:
  /// **'يوم طبخ'**
  String get cookingDays;

  /// No description provided for @pointsCount.
  ///
  /// In ar, this message translates to:
  /// **'نقطة توزيع'**
  String get pointsCount;

  /// No description provided for @costPerPortion.
  ///
  /// In ar, this message translates to:
  /// **'تكلفة الحصة'**
  String get costPerPortion;

  /// No description provided for @copyLink.
  ///
  /// In ar, this message translates to:
  /// **'نسخ رابط التقرير'**
  String get copyLink;

  /// No description provided for @linkCopied.
  ///
  /// In ar, this message translates to:
  /// **'تم نسخ الرابط'**
  String get linkCopied;

  /// No description provided for @privacyNote.
  ///
  /// In ar, this message translates to:
  /// **'التقارير لا تعرض أسماء المستفيدين ولا أرقامهم حفاظاً على كرامتهم.'**
  String get privacyNote;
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
