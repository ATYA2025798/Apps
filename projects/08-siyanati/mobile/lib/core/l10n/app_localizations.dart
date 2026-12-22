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
  /// **'صيانتي'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'جهازك بأمان… وحالته أمام عينيك'**
  String get tagline;

  /// No description provided for @login.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get login;

  /// No description provided for @loginHint.
  ///
  /// In ar, this message translates to:
  /// **'حساب الفني يُنشئه صاحب المحل من لوحة التحكم.'**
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

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور'**
  String get showPassword;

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

  /// No description provided for @profile.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get profile;

  /// No description provided for @roleTechnician.
  ///
  /// In ar, this message translates to:
  /// **'فني صيانة'**
  String get roleTechnician;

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

  /// No description provided for @about.
  ///
  /// In ar, this message translates to:
  /// **'عن التطبيق'**
  String get about;

  /// No description provided for @attribution.
  ///
  /// In ar, this message translates to:
  /// **'صيانتي، تطبيق الفني. الخط: IBM Plex Sans Arabic (رخصة OFL).'**
  String get attribution;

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

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @add.
  ///
  /// In ar, this message translates to:
  /// **'إضافة'**
  String get add;

  /// No description provided for @remove.
  ///
  /// In ar, this message translates to:
  /// **'حذف'**
  String get remove;

  /// No description provided for @show.
  ///
  /// In ar, this message translates to:
  /// **'إظهار'**
  String get show;

  /// No description provided for @hide.
  ///
  /// In ar, this message translates to:
  /// **'إخفاء'**
  String get hide;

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
  /// **'ليست لديك صلاحية على هذه التذكرة'**
  String get errorForbidden;

  /// No description provided for @useDashboard.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب للاستقبال أو المالك؛ استخدم لوحة التحكم على الويب. التطبيق مخصص للفنيين.'**
  String get useDashboard;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل، تُعرض آخر نسخة محفوظة'**
  String get offlineBanner;

  /// No description provided for @staleData.
  ///
  /// In ar, this message translates to:
  /// **'نسخة محفوظة على الجهاز، قد لا تكون الأحدث'**
  String get staleData;

  /// No description provided for @myTickets.
  ///
  /// In ar, this message translates to:
  /// **'تذاكري'**
  String get myTickets;

  /// No description provided for @benchCount.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لا أجهزة معك} =1{جهاز واحد معك} =2{جهازان معك} few{{n} أجهزة معك} many{{n} جهازاً معك} other{{n} جهاز معك}}'**
  String benchCount(int n);

  /// No description provided for @lateCount.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{واحد تأخر عن موعده} =2{اثنان تأخرا عن موعدهما} other{{n} تأخرت عن موعدها}}'**
  String lateCount(int n);

  /// No description provided for @deviceFacts.
  ///
  /// In ar, this message translates to:
  /// **'الجهاز'**
  String get deviceFacts;

  /// No description provided for @serial.
  ///
  /// In ar, this message translates to:
  /// **'الرقم التسلسلي'**
  String get serial;

  /// No description provided for @fits.
  ///
  /// In ar, this message translates to:
  /// **'متوافقة'**
  String get fits;

  /// No description provided for @openTickets.
  ///
  /// In ar, this message translates to:
  /// **'المفتوحة'**
  String get openTickets;

  /// No description provided for @allTickets.
  ///
  /// In ar, this message translates to:
  /// **'الكل'**
  String get allTickets;

  /// No description provided for @noTickets.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد تذاكر مسندة إليك الآن.'**
  String get noTickets;

  /// No description provided for @ticket.
  ///
  /// In ar, this message translates to:
  /// **'تذكرة'**
  String get ticket;

  /// No description provided for @scanQr.
  ///
  /// In ar, this message translates to:
  /// **'مسح رمز الإيصال'**
  String get scanQr;

  /// No description provided for @scanHint.
  ///
  /// In ar, this message translates to:
  /// **'وجّه الكاميرا إلى رمز QR على إيصال الاستلام'**
  String get scanHint;

  /// No description provided for @notATicketQr.
  ///
  /// In ar, this message translates to:
  /// **'هذا الرمز ليس رمز تذكرة من صيانتي'**
  String get notATicketQr;

  /// No description provided for @cameraUnavailable.
  ///
  /// In ar, this message translates to:
  /// **'تعذر تشغيل الكاميرا. اسمح للتطبيق باستخدامها من الإعدادات.'**
  String get cameraUnavailable;

  /// No description provided for @underWarranty.
  ///
  /// In ar, this message translates to:
  /// **'تحت الضمان'**
  String get underWarranty;

  /// No description provided for @hasLock.
  ///
  /// In ar, this message translates to:
  /// **'مقفل برمز'**
  String get hasLock;

  /// No description provided for @customer.
  ///
  /// In ar, this message translates to:
  /// **'الزبون'**
  String get customer;

  /// No description provided for @priority.
  ///
  /// In ar, this message translates to:
  /// **'الأولوية'**
  String get priority;

  /// No description provided for @dueAt.
  ///
  /// In ar, this message translates to:
  /// **'الموعد'**
  String get dueAt;

  /// No description provided for @problem.
  ///
  /// In ar, this message translates to:
  /// **'العطل'**
  String get problem;

  /// No description provided for @changeStatus.
  ///
  /// In ar, this message translates to:
  /// **'تغيير الحالة'**
  String get changeStatus;

  /// No description provided for @statusChanged.
  ///
  /// In ar, this message translates to:
  /// **'تم تغيير الحالة'**
  String get statusChanged;

  /// No description provided for @note.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة'**
  String get note;

  /// No description provided for @noteVisibleToCustomer.
  ///
  /// In ar, this message translates to:
  /// **'تظهر للزبون في صفحة التتبع'**
  String get noteVisibleToCustomer;

  /// No description provided for @internalNote.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة داخلية'**
  String get internalNote;

  /// No description provided for @whatsappReady.
  ///
  /// In ar, this message translates to:
  /// **'رسالة واتساب جاهزة للزبون'**
  String get whatsappReady;

  /// No description provided for @openWhatsapp.
  ///
  /// In ar, this message translates to:
  /// **'فتح واتساب'**
  String get openWhatsapp;

  /// No description provided for @sendQuote.
  ///
  /// In ar, this message translates to:
  /// **'إرسال عرض سعر'**
  String get sendQuote;

  /// No description provided for @reviseQuote.
  ///
  /// In ar, this message translates to:
  /// **'تعديل عرض السعر'**
  String get reviseQuote;

  /// No description provided for @quoteSent.
  ///
  /// In ar, this message translates to:
  /// **'أُرسل العرض للزبون'**
  String get quoteSent;

  /// No description provided for @quote.
  ///
  /// In ar, this message translates to:
  /// **'عرض السعر'**
  String get quote;

  /// No description provided for @item.
  ///
  /// In ar, this message translates to:
  /// **'البند'**
  String get item;

  /// No description provided for @qty.
  ///
  /// In ar, this message translates to:
  /// **'العدد'**
  String get qty;

  /// No description provided for @priceShekel.
  ///
  /// In ar, this message translates to:
  /// **'السعر ₪'**
  String get priceShekel;

  /// No description provided for @invalidAmount.
  ///
  /// In ar, this message translates to:
  /// **'مبلغ غير صالح'**
  String get invalidAmount;

  /// No description provided for @addLine.
  ///
  /// In ar, this message translates to:
  /// **'إضافة بند'**
  String get addLine;

  /// No description provided for @sendToCustomer.
  ///
  /// In ar, this message translates to:
  /// **'إرسال للزبون'**
  String get sendToCustomer;

  /// No description provided for @total.
  ///
  /// In ar, this message translates to:
  /// **'الإجمالي'**
  String get total;

  /// No description provided for @intakeCheck.
  ///
  /// In ar, this message translates to:
  /// **'فحص الاستلام'**
  String get intakeCheck;

  /// No description provided for @accessories.
  ///
  /// In ar, this message translates to:
  /// **'المستلم مع الجهاز'**
  String get accessories;

  /// No description provided for @parts.
  ///
  /// In ar, this message translates to:
  /// **'قطع الغيار'**
  String get parts;

  /// No description provided for @noParts.
  ///
  /// In ar, this message translates to:
  /// **'لم تُستخدم قطع بعد'**
  String get noParts;

  /// No description provided for @addPart.
  ///
  /// In ar, this message translates to:
  /// **'إضافة قطعة'**
  String get addPart;

  /// No description provided for @partAdded.
  ///
  /// In ar, this message translates to:
  /// **'أُضيفت القطعة وخُصمت من المخزون'**
  String get partAdded;

  /// No description provided for @removePartConfirm.
  ///
  /// In ar, this message translates to:
  /// **'حذف «{name}» وإرجاعها للمخزون؟'**
  String removePartConfirm(String name);

  /// No description provided for @searchParts.
  ///
  /// In ar, this message translates to:
  /// **'ابحث بالاسم أو الموديل'**
  String get searchParts;

  /// No description provided for @noPartsFound.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد قطع متوفرة بهذا البحث'**
  String get noPartsFound;

  /// No description provided for @inStock.
  ///
  /// In ar, this message translates to:
  /// **'المتوفر {n}'**
  String inStock(int n);

  /// No description provided for @compatible.
  ///
  /// In ar, this message translates to:
  /// **'متوافقة مع هذا الموديل'**
  String get compatible;

  /// No description provided for @photos.
  ///
  /// In ar, this message translates to:
  /// **'الصور'**
  String get photos;

  /// No description provided for @noPhotos.
  ///
  /// In ar, this message translates to:
  /// **'لا صور بعد'**
  String get noPhotos;

  /// No description provided for @photoBefore.
  ///
  /// In ar, this message translates to:
  /// **'صورة قبل'**
  String get photoBefore;

  /// No description provided for @photoAfter.
  ///
  /// In ar, this message translates to:
  /// **'صورة بعد'**
  String get photoAfter;

  /// No description provided for @photoAdded.
  ///
  /// In ar, this message translates to:
  /// **'رُفعت الصورة'**
  String get photoAdded;

  /// No description provided for @timeline.
  ///
  /// In ar, this message translates to:
  /// **'الخط الزمني'**
  String get timeline;

  /// No description provided for @lockCode.
  ///
  /// In ar, this message translates to:
  /// **'رمز القفل'**
  String get lockCode;

  /// No description provided for @revealLock.
  ///
  /// In ar, this message translates to:
  /// **'إظهار رمز القفل'**
  String get revealLock;

  /// No description provided for @revealLockWarning.
  ///
  /// In ar, this message translates to:
  /// **'سيُسجَّل هذا الإظهار باسمك في سجل النشاط. لا تكتب الرمز في أي مكان.'**
  String get revealLockWarning;

  /// No description provided for @lockHidesIn.
  ///
  /// In ar, this message translates to:
  /// **'يختفي بعد {n} ثانية'**
  String lockHidesIn(int n);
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
