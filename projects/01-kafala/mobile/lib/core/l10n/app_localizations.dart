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
  /// **'كفالة'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'كفالتك وصلت، وهذا هو الدليل'**
  String get tagline;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @phone.
  ///
  /// In ar, this message translates to:
  /// **'رقم الهاتف'**
  String get phone;

  /// No description provided for @phoneHint.
  ///
  /// In ar, this message translates to:
  /// **'05XXXXXXXX أو ‎+9665…'**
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
  /// **'رقم هاتف غير صالح'**
  String get invalidPhone;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @logoutConfirm.
  ///
  /// In ar, this message translates to:
  /// **'لم يُرفع بعد: {count}. يبقى محفوظاً على هذا الهاتف، ولا يُرفع إلا إذا دخلت أنت مرة أخرى من الهاتف نفسه.'**
  String logoutConfirm(int count);

  /// No description provided for @uploadProblem.
  ///
  /// In ar, this message translates to:
  /// **'تعذر الرفع، أعد المحاولة'**
  String get uploadProblem;

  /// No description provided for @profile.
  ///
  /// In ar, this message translates to:
  /// **'الملف الشخصي'**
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

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل. كل شيء يُحفظ على الجهاز ويُرفع تلقائياً'**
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

  /// No description provided for @agentHomeTitle.
  ///
  /// In ar, this message translates to:
  /// **'مستحقات الشهر'**
  String get agentHomeTitle;

  /// No description provided for @noDue.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد كفالات مستحقة التسليم لهذا الشهر'**
  String get noDue;

  /// No description provided for @openSession.
  ///
  /// In ar, this message translates to:
  /// **'بدء جلسة تسليم'**
  String get openSession;

  /// No description provided for @sessionActive.
  ///
  /// In ar, this message translates to:
  /// **'جلسة تسليم مفتوحة في {region}'**
  String sessionActive(Object region);

  /// No description provided for @region.
  ///
  /// In ar, this message translates to:
  /// **'المنطقة'**
  String get region;

  /// No description provided for @deliver.
  ///
  /// In ar, this message translates to:
  /// **'تسليم'**
  String get deliver;

  /// No description provided for @sharedSponsorship.
  ///
  /// In ar, this message translates to:
  /// **'كفالة مشتركة'**
  String get sharedSponsorship;

  /// No description provided for @recordDelivery.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل تسليم'**
  String get recordDelivery;

  /// No description provided for @stepVideo.
  ///
  /// In ar, this message translates to:
  /// **'الفيديو'**
  String get stepVideo;

  /// No description provided for @stepSignature.
  ///
  /// In ar, this message translates to:
  /// **'التوقيع'**
  String get stepSignature;

  /// No description provided for @stepConfirm.
  ///
  /// In ar, this message translates to:
  /// **'التأكيد'**
  String get stepConfirm;

  /// No description provided for @recordVideo.
  ///
  /// In ar, this message translates to:
  /// **'ابدأ التصوير'**
  String get recordVideo;

  /// No description provided for @stopRecording.
  ///
  /// In ar, this message translates to:
  /// **'إيقاف'**
  String get stopRecording;

  /// No description provided for @retake.
  ///
  /// In ar, this message translates to:
  /// **'إعادة التصوير'**
  String get retake;

  /// No description provided for @videoLimit.
  ///
  /// In ar, this message translates to:
  /// **'الحد الأقصى {seconds} ثانية'**
  String videoLimit(Object seconds);

  /// No description provided for @videoReady.
  ///
  /// In ar, this message translates to:
  /// **'تم تسجيل الفيديو ({seconds} ث)'**
  String videoReady(Object seconds);

  /// No description provided for @cameraUnavailable.
  ///
  /// In ar, this message translates to:
  /// **'الكاميرا غير متاحة. امنح الإذن من الإعدادات.'**
  String get cameraUnavailable;

  /// No description provided for @hiddenFaceHint.
  ///
  /// In ar, this message translates to:
  /// **'خصوصية هذا اليتيم: إخفاء الوجه. صوّر اليدين والمبلغ فقط.'**
  String get hiddenFaceHint;

  /// No description provided for @signatureHint.
  ///
  /// In ar, this message translates to:
  /// **'يوقّع ولي الأمر هنا'**
  String get signatureHint;

  /// No description provided for @clear.
  ///
  /// In ar, this message translates to:
  /// **'مسح'**
  String get clear;

  /// No description provided for @next.
  ///
  /// In ar, this message translates to:
  /// **'التالي'**
  String get next;

  /// No description provided for @back.
  ///
  /// In ar, this message translates to:
  /// **'السابق'**
  String get back;

  /// No description provided for @confirmDelivery.
  ///
  /// In ar, this message translates to:
  /// **'حفظ التسليم'**
  String get confirmDelivery;

  /// No description provided for @deliverySaved.
  ///
  /// In ar, this message translates to:
  /// **'تم حفظ التسليم وسيُرفع الفيديو تلقائياً'**
  String get deliverySaved;

  /// No description provided for @signatureRequired.
  ///
  /// In ar, this message translates to:
  /// **'التوقيع مطلوب'**
  String get signatureRequired;

  /// No description provided for @videoRequired.
  ///
  /// In ar, this message translates to:
  /// **'الفيديو مطلوب'**
  String get videoRequired;

  /// No description provided for @uploadQueue.
  ///
  /// In ar, this message translates to:
  /// **'طابور الرفع'**
  String get uploadQueue;

  /// No description provided for @uploadsEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد عناصر بانتظار الرفع'**
  String get uploadsEmpty;

  /// No description provided for @statusQueued.
  ///
  /// In ar, this message translates to:
  /// **'بالانتظار'**
  String get statusQueued;

  /// No description provided for @statusCompressing.
  ///
  /// In ar, this message translates to:
  /// **'ضغط الفيديو…'**
  String get statusCompressing;

  /// No description provided for @statusUploading.
  ///
  /// In ar, this message translates to:
  /// **'جارٍ الرفع {percent}٪'**
  String statusUploading(Object percent);

  /// No description provided for @statusDone.
  ///
  /// In ar, this message translates to:
  /// **'تم الرفع'**
  String get statusDone;

  /// No description provided for @statusFailed.
  ///
  /// In ar, this message translates to:
  /// **'فشل: {error}'**
  String statusFailed(Object error);

  /// No description provided for @orphanUpdate.
  ///
  /// In ar, this message translates to:
  /// **'إضافة تحديث'**
  String get orphanUpdate;

  /// No description provided for @updateType.
  ///
  /// In ar, this message translates to:
  /// **'نوع التحديث'**
  String get updateType;

  /// No description provided for @typeAcademic.
  ///
  /// In ar, this message translates to:
  /// **'دراسي'**
  String get typeAcademic;

  /// No description provided for @typeHealth.
  ///
  /// In ar, this message translates to:
  /// **'صحي'**
  String get typeHealth;

  /// No description provided for @typeGeneral.
  ///
  /// In ar, this message translates to:
  /// **'عام'**
  String get typeGeneral;

  /// No description provided for @updateBody.
  ///
  /// In ar, this message translates to:
  /// **'نص التحديث'**
  String get updateBody;

  /// No description provided for @visibleToSponsor.
  ///
  /// In ar, this message translates to:
  /// **'يظهر للكافل'**
  String get visibleToSponsor;

  /// No description provided for @saved.
  ///
  /// In ar, this message translates to:
  /// **'تم الحفظ'**
  String get saved;

  /// No description provided for @amount.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ'**
  String get amount;

  /// No description provided for @month.
  ///
  /// In ar, this message translates to:
  /// **'الشهر'**
  String get month;

  /// No description provided for @guardian.
  ///
  /// In ar, this message translates to:
  /// **'ولي الأمر'**
  String get guardian;

  /// No description provided for @myOrphans.
  ///
  /// In ar, this message translates to:
  /// **'الأيتام'**
  String get myOrphans;

  /// No description provided for @sponsorHomeTitle.
  ///
  /// In ar, this message translates to:
  /// **'كفالاتي'**
  String get sponsorHomeTitle;

  /// No description provided for @noSponsorships.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد كفالات مرتبطة بحسابك بعد'**
  String get noSponsorships;

  /// No description provided for @ageYears.
  ///
  /// In ar, this message translates to:
  /// **'{age, plural, =1{سنة واحدة} =2{سنتان} few{{age} سنوات} other{{age} سنة}}'**
  String ageYears(int age);

  /// No description provided for @deliveries.
  ///
  /// In ar, this message translates to:
  /// **'التسليمات'**
  String get deliveries;

  /// No description provided for @noDeliveries.
  ///
  /// In ar, this message translates to:
  /// **'لم يُعتمد أي تسليم بعد'**
  String get noDeliveries;

  /// No description provided for @watched.
  ///
  /// In ar, this message translates to:
  /// **'تمت المشاهدة'**
  String get watched;

  /// No description provided for @notWatched.
  ///
  /// In ar, this message translates to:
  /// **'لم تُشاهد بعد'**
  String get notWatched;

  /// No description provided for @receipts.
  ///
  /// In ar, this message translates to:
  /// **'الإيصالات'**
  String get receipts;

  /// No description provided for @noReceipts.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد إيصالات بعد'**
  String get noReceipts;

  /// No description provided for @reports.
  ///
  /// In ar, this message translates to:
  /// **'التقارير'**
  String get reports;

  /// No description provided for @noReports.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد تقارير فصلية بعد'**
  String get noReports;

  /// No description provided for @updates.
  ///
  /// In ar, this message translates to:
  /// **'آخر الأخبار'**
  String get updates;

  /// No description provided for @noUpdates.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد أخبار بعد'**
  String get noUpdates;

  /// No description provided for @openPdf.
  ///
  /// In ar, this message translates to:
  /// **'فتح PDF'**
  String get openPdf;

  /// No description provided for @hiddenFace.
  ///
  /// In ar, this message translates to:
  /// **'إخفاء الوجه'**
  String get hiddenFace;

  /// No description provided for @play.
  ///
  /// In ar, this message translates to:
  /// **'تشغيل'**
  String get play;

  /// No description provided for @pause.
  ///
  /// In ar, this message translates to:
  /// **'إيقاف مؤقت'**
  String get pause;

  /// No description provided for @frequency.
  ///
  /// In ar, this message translates to:
  /// **'الدفع'**
  String get frequency;

  /// No description provided for @share.
  ///
  /// In ar, this message translates to:
  /// **'نسبة الكفالة'**
  String get share;

  /// No description provided for @watchVideo.
  ///
  /// In ar, this message translates to:
  /// **'شاهد فيديو {month}'**
  String watchVideo(Object month);

  /// No description provided for @dueCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =1{كفالة واحدة بانتظار التسليم} =2{كفالتان بانتظار التسليم} few{{count} كفالات بانتظار التسليم} other{{count} كفالة بانتظار التسليم}}'**
  String dueCount(int count);

  /// No description provided for @newVideos.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{شاهدت كل فيديوهات التسليم} =1{فيديو واحد لم تشاهده بعد} =2{فيديوهان لم تشاهدهما بعد} few{{count} فيديوهات لم تشاهدها بعد} other{{count} فيديو لم تشاهده بعد}}'**
  String newVideos(int count);

  /// No description provided for @home.
  ///
  /// In ar, this message translates to:
  /// **'الرئيسية'**
  String get home;

  /// No description provided for @lastDelivery.
  ///
  /// In ar, this message translates to:
  /// **'آخر تسليم: {date}'**
  String lastDelivery(Object date);

  /// No description provided for @deliveredCount.
  ///
  /// In ar, this message translates to:
  /// **'{count} تسليمات معتمدة'**
  String deliveredCount(Object count);

  /// No description provided for @rejectedReason.
  ///
  /// In ar, this message translates to:
  /// **'مرفوض: {reason}'**
  String rejectedReason(Object reason);

  /// No description provided for @rejectedRedo.
  ///
  /// In ar, this message translates to:
  /// **'سلّمت هذا المبلغ من قبل ورُفض الفيديو: {reason}. أعد التصوير والتوقيع فقط، ولا تدفع مرة ثانية.'**
  String rejectedRedo(Object reason);

  /// No description provided for @filmAgain.
  ///
  /// In ar, this message translates to:
  /// **'أعد التصوير، المبلغ سُلّم'**
  String get filmAgain;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @discardVideo.
  ///
  /// In ar, this message translates to:
  /// **'إن خرجت الآن يضيع الفيديو الذي صوّرته. هل تريد الخروج؟'**
  String get discardVideo;

  /// No description provided for @discard.
  ///
  /// In ar, this message translates to:
  /// **'اخرج واحذف الفيديو'**
  String get discard;

  /// No description provided for @stay.
  ///
  /// In ar, this message translates to:
  /// **'ابقَ هنا'**
  String get stay;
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
