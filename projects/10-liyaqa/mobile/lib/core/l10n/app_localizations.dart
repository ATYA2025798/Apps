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
  /// **'لياقة'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'كل زيارة وزن يُضاف.'**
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
  /// **'{count, plural, =1{عملية دخول واحدة لم تُرفع بعد} =2{عمليتا دخول لم تُرفعا بعد} few{{count} عمليات دخول لم تُرفع بعد} many{{count} عملية دخول لم تُرفع بعد} other{{count} عملية دخول لم تُرفع بعد}}. تبقى على هذا الجهاز وتُرفع عندما تدخل أنت من جديد.'**
  String logoutConfirm(int count);

  /// No description provided for @stay.
  ///
  /// In ar, this message translates to:
  /// **'البقاء'**
  String get stay;

  /// No description provided for @uploadingFirst.
  ///
  /// In ar, this message translates to:
  /// **'نرفع عمليات الدخول أولاً...'**
  String get uploadingFirst;

  /// No description provided for @syncHeld.
  ///
  /// In ar, this message translates to:
  /// **'تُرفع عندما يدخل صاحبها'**
  String get syncHeld;

  /// No description provided for @notMarkedYet.
  ///
  /// In ar, this message translates to:
  /// **'لم يُسجَّل بعد'**
  String get notMarkedYet;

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
  /// **'ليست لديك صلاحية لهذا الإجراء'**
  String get errorForbidden;

  /// No description provided for @unsupportedRole.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب لا يستخدم التطبيق. افتح لوحة التحكم على الويب.'**
  String get unsupportedRole;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل. المسح يعمل، والدخول يُحفظ على الجهاز ويُرفع تلقائياً.'**
  String get offlineBanner;

  /// No description provided for @offlineCached.
  ///
  /// In ar, this message translates to:
  /// **'غير متصل. هذه آخر نسخة محفوظة.'**
  String get offlineCached;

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

  /// No description provided for @daysCount.
  ///
  /// In ar, this message translates to:
  /// **'{count} يوم'**
  String daysCount(int count);

  /// No description provided for @myCard.
  ///
  /// In ar, this message translates to:
  /// **'بطاقتي'**
  String get myCard;

  /// No description provided for @classes.
  ///
  /// In ar, this message translates to:
  /// **'الحصص'**
  String get classes;

  /// No description provided for @myBookings.
  ///
  /// In ar, this message translates to:
  /// **'حجوزاتي'**
  String get myBookings;

  /// No description provided for @myProgress.
  ///
  /// In ar, this message translates to:
  /// **'تقدمي'**
  String get myProgress;

  /// No description provided for @showAtDoor.
  ///
  /// In ar, this message translates to:
  /// **'اعرض الرمز على موظف الاستقبال'**
  String get showAtDoor;

  /// No description provided for @membershipNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم العضوية {no}'**
  String membershipNo(String no);

  /// No description provided for @daysLeft.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{انتهت الأيام} =1{متبقٍ يوم واحد} =2{متبقٍ يومان} few{متبقية {count} أيام} many{متبقٍ {count} يوماً} other{متبقٍ {count} يوم}}'**
  String daysLeft(int count);

  /// No description provided for @validUntil.
  ///
  /// In ar, this message translates to:
  /// **'ساري حتى {date}'**
  String validUntil(String date);

  /// No description provided for @startsOn.
  ///
  /// In ar, this message translates to:
  /// **'يبدأ في {date}'**
  String startsOn(String date);

  /// No description provided for @noSubscription.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اشتراك. راجع الاستقبال.'**
  String get noSubscription;

  /// No description provided for @frozenUntil.
  ///
  /// In ar, this message translates to:
  /// **'مجمّد، وأيام التجميد تُضاف إلى نهاية الاشتراك.'**
  String get frozenUntil;

  /// No description provided for @freezeUsed.
  ///
  /// In ar, this message translates to:
  /// **'التجميد: {used} من {max} يوم'**
  String freezeUsed(int used, int max);

  /// No description provided for @credits.
  ///
  /// In ar, this message translates to:
  /// **'رصيد الحصص'**
  String get credits;

  /// No description provided for @creditsLeft.
  ///
  /// In ar, this message translates to:
  /// **'{left} من {limit}'**
  String creditsLeft(int left, int limit);

  /// No description provided for @unlimited.
  ///
  /// In ar, this message translates to:
  /// **'غير محدود'**
  String get unlimited;

  /// No description provided for @balanceDue.
  ///
  /// In ar, this message translates to:
  /// **'مستحق للدفع: {amount}'**
  String balanceDue(String amount);

  /// No description provided for @doorNow.
  ///
  /// In ar, this message translates to:
  /// **'الدخول الآن'**
  String get doorNow;

  /// No description provided for @statusActive.
  ///
  /// In ar, this message translates to:
  /// **'ساري'**
  String get statusActive;

  /// No description provided for @statusFrozen.
  ///
  /// In ar, this message translates to:
  /// **'مجمّد'**
  String get statusFrozen;

  /// No description provided for @statusExpired.
  ///
  /// In ar, this message translates to:
  /// **'منتهٍ'**
  String get statusExpired;

  /// No description provided for @statusCancelled.
  ///
  /// In ar, this message translates to:
  /// **'ملغى'**
  String get statusCancelled;

  /// No description provided for @book.
  ///
  /// In ar, this message translates to:
  /// **'احجز'**
  String get book;

  /// No description provided for @booked.
  ///
  /// In ar, this message translates to:
  /// **'محجوز'**
  String get booked;

  /// No description provided for @full.
  ///
  /// In ar, this message translates to:
  /// **'مكتملة'**
  String get full;

  /// No description provided for @cancelledSession.
  ///
  /// In ar, this message translates to:
  /// **'ملغاة'**
  String get cancelledSession;

  /// No description provided for @seatsLeft.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا مقاعد} =1{مقعد واحد متاح} =2{مقعدان متاحان} few{{count} مقاعد متاحة} many{{count} مقعداً متاحاً} other{{count} مقعد متاح}}'**
  String seatsLeft(int count);

  /// No description provided for @cancelBooking.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء الحجز'**
  String get cancelBooking;

  /// No description provided for @cancelBookingHint.
  ///
  /// In ar, this message translates to:
  /// **'الإلغاء قبل الحصة بساعتين على الأقل يعيد رصيد الحصة.'**
  String get cancelBookingHint;

  /// No description provided for @bookingDone.
  ///
  /// In ar, this message translates to:
  /// **'تم الحجز'**
  String get bookingDone;

  /// No description provided for @bookingCancelled.
  ///
  /// In ar, this message translates to:
  /// **'أُلغي الحجز'**
  String get bookingCancelled;

  /// No description provided for @creditRefunded.
  ///
  /// In ar, this message translates to:
  /// **'أُعيد رصيد الحصة'**
  String get creditRefunded;

  /// No description provided for @creditNotRefunded.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء متأخر: لم يُعد الرصيد'**
  String get creditNotRefunded;

  /// No description provided for @noClasses.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حصص في هذه الأيام'**
  String get noClasses;

  /// No description provided for @noBookings.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حجوزات قادمة'**
  String get noBookings;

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

  /// No description provided for @bookingStatusBooked.
  ///
  /// In ar, this message translates to:
  /// **'محجوز'**
  String get bookingStatusBooked;

  /// No description provided for @bookingStatusCancelled.
  ///
  /// In ar, this message translates to:
  /// **'ملغى'**
  String get bookingStatusCancelled;

  /// No description provided for @bookingStatusAttended.
  ///
  /// In ar, this message translates to:
  /// **'حضر'**
  String get bookingStatusAttended;

  /// No description provided for @bookingStatusNoShow.
  ///
  /// In ar, this message translates to:
  /// **'لم يحضر'**
  String get bookingStatusNoShow;

  /// No description provided for @weight.
  ///
  /// In ar, this message translates to:
  /// **'الوزن'**
  String get weight;

  /// No description provided for @bodyFat.
  ///
  /// In ar, this message translates to:
  /// **'نسبة الدهون'**
  String get bodyFat;

  /// No description provided for @kg.
  ///
  /// In ar, this message translates to:
  /// **'{value} كغ'**
  String kg(String value);

  /// No description provided for @noMeasurements.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد قياسات بعد. يسجلها مدربك.'**
  String get noMeasurements;

  /// No description provided for @workoutPlan.
  ///
  /// In ar, this message translates to:
  /// **'برنامجي'**
  String get workoutPlan;

  /// No description provided for @noPlan.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد برنامج بعد. اطلبه من مدربك.'**
  String get noPlan;

  /// No description provided for @setsReps.
  ///
  /// In ar, this message translates to:
  /// **'{sets} × {reps}'**
  String setsReps(int sets, String reps);

  /// No description provided for @restSec.
  ///
  /// In ar, this message translates to:
  /// **'راحة {sec} ث'**
  String restSec(int sec);

  /// No description provided for @visitsThisMonth.
  ///
  /// In ar, this message translates to:
  /// **'زيارات هذا الشهر'**
  String get visitsThisMonth;

  /// No description provided for @totalVisits.
  ///
  /// In ar, this message translates to:
  /// **'كل الزيارات'**
  String get totalVisits;

  /// No description provided for @byTrainer.
  ///
  /// In ar, this message translates to:
  /// **'بواسطة {name}'**
  String byTrainer(String name);

  /// No description provided for @door.
  ///
  /// In ar, this message translates to:
  /// **'الدخول'**
  String get door;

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

  /// No description provided for @chooseSection.
  ///
  /// In ar, this message translates to:
  /// **'اختر قسم هذا الباب'**
  String get chooseSection;

  /// No description provided for @chooseSectionHint.
  ///
  /// In ar, this message translates to:
  /// **'يُقارن قسم العضو وأوقات القسم بهذا الاختيار. حمّل البيانات مرة واحدة على الأقل.'**
  String get chooseSectionHint;

  /// No description provided for @noSections.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد أقسام محفوظة على الجهاز. اضغط مزامنة.'**
  String get noSections;

  /// No description provided for @changeSection.
  ///
  /// In ar, this message translates to:
  /// **'تغيير القسم'**
  String get changeSection;

  /// No description provided for @membersOnDevice.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا أعضاء على الجهاز} =1{عضو واحد على الجهاز} =2{عضوان على الجهاز} few{{count} أعضاء على الجهاز} many{{count} عضواً على الجهاز} other{{count} عضو على الجهاز}}'**
  String membersOnDevice(int count);

  /// No description provided for @todayVisits.
  ///
  /// In ar, this message translates to:
  /// **'دخول اليوم'**
  String get todayVisits;

  /// No description provided for @todayDenied.
  ///
  /// In ar, this message translates to:
  /// **'مرفوض'**
  String get todayDenied;

  /// No description provided for @recentScans.
  ///
  /// In ar, this message translates to:
  /// **'آخر المحاولات'**
  String get recentScans;

  /// No description provided for @welcomeDaysLeft.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{مرحباً} =1{مرحباً، متبقٍ يوم واحد} =2{مرحباً، متبقٍ يومان} few{مرحباً، متبقية {count} أيام} many{مرحباً، متبقٍ {count} يوماً} other{مرحباً، متبقٍ {count} يوم}}'**
  String welcomeDaysLeft(int count);

  /// No description provided for @alreadyIn.
  ///
  /// In ar, this message translates to:
  /// **'دخل اليوم مسبقاً'**
  String get alreadyIn;

  /// No description provided for @reasonUnknownCard.
  ///
  /// In ar, this message translates to:
  /// **'بطاقة غير معروفة'**
  String get reasonUnknownCard;

  /// No description provided for @reasonInactiveMember.
  ///
  /// In ar, this message translates to:
  /// **'العضوية موقوفة'**
  String get reasonInactiveMember;

  /// No description provided for @reasonNoSubscription.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اشتراك'**
  String get reasonNoSubscription;

  /// No description provided for @reasonNotStarted.
  ///
  /// In ar, this message translates to:
  /// **'الاشتراك لم يبدأ بعد'**
  String get reasonNotStarted;

  /// No description provided for @reasonExpired.
  ///
  /// In ar, this message translates to:
  /// **'الاشتراك منتهٍ'**
  String get reasonExpired;

  /// No description provided for @reasonFrozen.
  ///
  /// In ar, this message translates to:
  /// **'الاشتراك مجمّد'**
  String get reasonFrozen;

  /// No description provided for @reasonCancelled.
  ///
  /// In ar, this message translates to:
  /// **'الاشتراك ملغى'**
  String get reasonCancelled;

  /// No description provided for @reasonWrongSection.
  ///
  /// In ar, this message translates to:
  /// **'قسم غير قسم العضو'**
  String get reasonWrongSection;

  /// No description provided for @reasonOutsideHours.
  ///
  /// In ar, this message translates to:
  /// **'خارج أوقات القسم'**
  String get reasonOutsideHours;

  /// No description provided for @endedOn.
  ///
  /// In ar, this message translates to:
  /// **'انتهى في {date}'**
  String endedOn(String date);

  /// No description provided for @endsOn.
  ///
  /// In ar, this message translates to:
  /// **'ينتهي في {date}'**
  String endsOn(String date);

  /// No description provided for @torch.
  ///
  /// In ar, this message translates to:
  /// **'الإضاءة'**
  String get torch;

  /// No description provided for @cameraError.
  ///
  /// In ar, this message translates to:
  /// **'تعذر تشغيل الكاميرا. امنح الإذن أو استخدم البحث اليدوي.'**
  String get cameraError;

  /// No description provided for @searchHint.
  ///
  /// In ar, this message translates to:
  /// **'الاسم أو الجوال أو رقم العضوية'**
  String get searchHint;

  /// No description provided for @checkIn.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل دخول'**
  String get checkIn;

  /// No description provided for @noResults.
  ///
  /// In ar, this message translates to:
  /// **'لا نتائج'**
  String get noResults;

  /// No description provided for @queueEmpty.
  ///
  /// In ar, this message translates to:
  /// **'كل عمليات الدخول مرفوعة'**
  String get queueEmpty;

  /// No description provided for @syncPending.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الرفع'**
  String get syncPending;

  /// No description provided for @syncError.
  ///
  /// In ar, this message translates to:
  /// **'رفضه الخادم'**
  String get syncError;

  /// No description provided for @syncMismatch.
  ///
  /// In ar, this message translates to:
  /// **'قرار الخادم مختلف'**
  String get syncMismatch;

  /// No description provided for @serverSays.
  ///
  /// In ar, this message translates to:
  /// **'الخادم: {result}'**
  String serverSays(String result);

  /// No description provided for @allowed.
  ///
  /// In ar, this message translates to:
  /// **'مسموح'**
  String get allowed;

  /// No description provided for @denied.
  ///
  /// In ar, this message translates to:
  /// **'مرفوض'**
  String get denied;

  /// No description provided for @myTrainees.
  ///
  /// In ar, this message translates to:
  /// **'متدربيّ'**
  String get myTrainees;

  /// No description provided for @mySessions.
  ///
  /// In ar, this message translates to:
  /// **'حصصي'**
  String get mySessions;

  /// No description provided for @noTrainees.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد متدربون مسندون إليك'**
  String get noTrainees;

  /// No description provided for @lastMeasurement.
  ///
  /// In ar, this message translates to:
  /// **'آخر قياس: {date}'**
  String lastMeasurement(String date);

  /// No description provided for @noMeasurementShort.
  ///
  /// In ar, this message translates to:
  /// **'بلا قياس'**
  String get noMeasurementShort;

  /// No description provided for @addMeasurement.
  ///
  /// In ar, this message translates to:
  /// **'إضافة قياس'**
  String get addMeasurement;

  /// No description provided for @editPlan.
  ///
  /// In ar, this message translates to:
  /// **'تعديل البرنامج'**
  String get editPlan;

  /// No description provided for @healthNotes.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات صحية'**
  String get healthNotes;

  /// No description provided for @measuredOn.
  ///
  /// In ar, this message translates to:
  /// **'التاريخ'**
  String get measuredOn;

  /// No description provided for @notes.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات'**
  String get notes;

  /// No description provided for @chest.
  ///
  /// In ar, this message translates to:
  /// **'الصدر'**
  String get chest;

  /// No description provided for @waist.
  ///
  /// In ar, this message translates to:
  /// **'الخصر'**
  String get waist;

  /// No description provided for @hips.
  ///
  /// In ar, this message translates to:
  /// **'الورك'**
  String get hips;

  /// No description provided for @arm.
  ///
  /// In ar, this message translates to:
  /// **'الذراع'**
  String get arm;

  /// No description provided for @thigh.
  ///
  /// In ar, this message translates to:
  /// **'الفخذ'**
  String get thigh;

  /// No description provided for @circumferences.
  ///
  /// In ar, this message translates to:
  /// **'المحيطات (سم)'**
  String get circumferences;

  /// No description provided for @invalidNumber.
  ///
  /// In ar, this message translates to:
  /// **'رقم غير صالح'**
  String get invalidNumber;

  /// No description provided for @saved.
  ///
  /// In ar, this message translates to:
  /// **'تم الحفظ'**
  String get saved;

  /// No description provided for @planTitle.
  ///
  /// In ar, this message translates to:
  /// **'عنوان البرنامج'**
  String get planTitle;

  /// No description provided for @addDay.
  ///
  /// In ar, this message translates to:
  /// **'إضافة يوم'**
  String get addDay;

  /// No description provided for @addExercise.
  ///
  /// In ar, this message translates to:
  /// **'إضافة تمرين'**
  String get addExercise;

  /// No description provided for @dayName.
  ///
  /// In ar, this message translates to:
  /// **'اسم اليوم'**
  String get dayName;

  /// No description provided for @exercise.
  ///
  /// In ar, this message translates to:
  /// **'التمرين'**
  String get exercise;

  /// No description provided for @sets.
  ///
  /// In ar, this message translates to:
  /// **'مجموعات'**
  String get sets;

  /// No description provided for @reps.
  ///
  /// In ar, this message translates to:
  /// **'تكرار'**
  String get reps;

  /// No description provided for @rest.
  ///
  /// In ar, this message translates to:
  /// **'راحة (ث)'**
  String get rest;

  /// No description provided for @remove.
  ///
  /// In ar, this message translates to:
  /// **'حذف'**
  String get remove;

  /// No description provided for @dayN.
  ///
  /// In ar, this message translates to:
  /// **'اليوم {n}'**
  String dayN(int n);

  /// No description provided for @noSessionsToday.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حصص لك في هذا اليوم'**
  String get noSessionsToday;

  /// No description provided for @attendance.
  ///
  /// In ar, this message translates to:
  /// **'الحضور'**
  String get attendance;

  /// No description provided for @saveAttendance.
  ///
  /// In ar, this message translates to:
  /// **'حفظ الحضور'**
  String get saveAttendance;

  /// No description provided for @bookedCount.
  ///
  /// In ar, this message translates to:
  /// **'محجوز {booked} من {capacity}'**
  String bookedCount(int booked, int capacity);

  /// No description provided for @previousDay.
  ///
  /// In ar, this message translates to:
  /// **'اليوم السابق'**
  String get previousDay;

  /// No description provided for @nextDay.
  ///
  /// In ar, this message translates to:
  /// **'اليوم التالي'**
  String get nextDay;

  /// No description provided for @today.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get today;

  /// No description provided for @nOfAll.
  ///
  /// In ar, this message translates to:
  /// **'{n} من {all}'**
  String nOfAll(int n, int all);

  /// No description provided for @freezeDays.
  ///
  /// In ar, this message translates to:
  /// **'أيام التجميد'**
  String get freezeDays;

  /// No description provided for @visitsMonth.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا زيارات هذا الشهر} =1{زيارة واحدة هذا الشهر} =2{زيارتان هذا الشهر} few{{count} زيارات هذا الشهر} many{{count} زيارة هذا الشهر} other{{count} زيارة هذا الشهر}}'**
  String visitsMonth(int count);

  /// No description provided for @enteredToday.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لم يدخل أحد اليوم بعد} =1{دخل عضو واحد اليوم} =2{دخل عضوان اليوم} few{دخل {count} أعضاء اليوم} many{دخل {count} عضواً اليوم} other{دخل {count} عضو اليوم}}'**
  String enteredToday(int count);

  /// No description provided for @refusedToday.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{ولم يُرفض أحد} =1{ورُفض دخول واحد} =2{ورُفض دخولان} few{ورُفضت {count} محاولات} many{ورُفضت {count} محاولة} other{ورُفضت {count} محاولة}}'**
  String refusedToday(int count);

  /// No description provided for @previousWeek.
  ///
  /// In ar, this message translates to:
  /// **'الأسبوع السابق'**
  String get previousWeek;

  /// No description provided for @nextWeek.
  ///
  /// In ar, this message translates to:
  /// **'الأسبوع التالي'**
  String get nextWeek;

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور'**
  String get showPassword;

  /// No description provided for @noCurrent.
  ///
  /// In ar, this message translates to:
  /// **'لا اشتراك ساري'**
  String get noCurrent;

  /// No description provided for @measurements.
  ///
  /// In ar, this message translates to:
  /// **'القياسات'**
  String get measurements;

  /// No description provided for @traineePlan.
  ///
  /// In ar, this message translates to:
  /// **'برنامج التمرين'**
  String get traineePlan;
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
