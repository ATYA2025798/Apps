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
  /// **'دكاني'**
  String get appName;

  /// No description provided for @tagline.
  ///
  /// In ar, this message translates to:
  /// **'بيعك ودفتر ديونك… في جيبك'**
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

  /// No description provided for @phoneOptional.
  ///
  /// In ar, this message translates to:
  /// **'الجوال (اختياري)'**
  String get phoneOptional;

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

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالخادم.'**
  String get errorNetwork;

  /// No description provided for @errorUnauthorized.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة، سجّل الدخول من جديد.'**
  String get errorUnauthorized;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب لا يملك صلاحية هنا.'**
  String get errorForbidden;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع.'**
  String get errorGeneric;

  /// No description provided for @offlineBanner.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل، البيع والتسديد يُحفظان على الجهاز ويُرفعان تلقائياً.'**
  String get offlineBanner;

  /// No description provided for @syncNow.
  ///
  /// In ar, this message translates to:
  /// **'مزامنة الآن'**
  String get syncNow;

  /// No description provided for @tabSell.
  ///
  /// In ar, this message translates to:
  /// **'البيع'**
  String get tabSell;

  /// No description provided for @debts.
  ///
  /// In ar, this message translates to:
  /// **'الديون'**
  String get debts;

  /// No description provided for @stock.
  ///
  /// In ar, this message translates to:
  /// **'المخزون'**
  String get stock;

  /// No description provided for @tabReport.
  ///
  /// In ar, this message translates to:
  /// **'التقرير'**
  String get tabReport;

  /// No description provided for @more.
  ///
  /// In ar, this message translates to:
  /// **'المزيد'**
  String get more;

  /// No description provided for @scanBarcode.
  ///
  /// In ar, this message translates to:
  /// **'مسح باركود'**
  String get scanBarcode;

  /// No description provided for @searchProducts.
  ///
  /// In ar, this message translates to:
  /// **'ابحث باسم الصنف أو الباركود'**
  String get searchProducts;

  /// No description provided for @all.
  ///
  /// In ar, this message translates to:
  /// **'الكل'**
  String get all;

  /// No description provided for @emptyCatalog.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد أصناف بعد. اسحب الكتالوج بالمزامنة.'**
  String get emptyCatalog;

  /// No description provided for @noResults.
  ///
  /// In ar, this message translates to:
  /// **'لا نتائج.'**
  String get noResults;

  /// No description provided for @byWeight.
  ///
  /// In ar, this message translates to:
  /// **'بالوزن'**
  String get byWeight;

  /// No description provided for @cart.
  ///
  /// In ar, this message translates to:
  /// **'السلة'**
  String get cart;

  /// No description provided for @cartEmpty.
  ///
  /// In ar, this message translates to:
  /// **'السلة فارغة'**
  String get cartEmpty;

  /// No description provided for @clearCart.
  ///
  /// In ar, this message translates to:
  /// **'تفريغ'**
  String get clearCart;

  /// No description provided for @subtotal.
  ///
  /// In ar, this message translates to:
  /// **'المجموع'**
  String get subtotal;

  /// No description provided for @discount.
  ///
  /// In ar, this message translates to:
  /// **'خصم'**
  String get discount;

  /// No description provided for @pay.
  ///
  /// In ar, this message translates to:
  /// **'الدفع'**
  String get pay;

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

  /// No description provided for @remove.
  ///
  /// In ar, this message translates to:
  /// **'حذف'**
  String get remove;

  /// No description provided for @weightKg.
  ///
  /// In ar, this message translates to:
  /// **'الوزن'**
  String get weightKg;

  /// No description provided for @kg.
  ///
  /// In ar, this message translates to:
  /// **'كغ'**
  String get kg;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @add.
  ///
  /// In ar, this message translates to:
  /// **'إضافة'**
  String get add;

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @confirm.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد'**
  String get confirm;

  /// No description provided for @ok.
  ///
  /// In ar, this message translates to:
  /// **'حسناً'**
  String get ok;

  /// No description provided for @done.
  ///
  /// In ar, this message translates to:
  /// **'تم'**
  String get done;

  /// No description provided for @saved.
  ///
  /// In ar, this message translates to:
  /// **'تم الحفظ'**
  String get saved;

  /// No description provided for @checkout.
  ///
  /// In ar, this message translates to:
  /// **'الدفع'**
  String get checkout;

  /// No description provided for @total.
  ///
  /// In ar, this message translates to:
  /// **'الإجمالي'**
  String get total;

  /// No description provided for @payCash.
  ///
  /// In ar, this message translates to:
  /// **'نقدي'**
  String get payCash;

  /// No description provided for @payDebt.
  ///
  /// In ar, this message translates to:
  /// **'دين'**
  String get payDebt;

  /// No description provided for @payMixed.
  ///
  /// In ar, this message translates to:
  /// **'مختلط'**
  String get payMixed;

  /// No description provided for @payApp.
  ///
  /// In ar, this message translates to:
  /// **'تطبيق'**
  String get payApp;

  /// No description provided for @chooseCustomerRequired.
  ///
  /// In ar, this message translates to:
  /// **'اختر الزبون (مطلوب للدين)'**
  String get chooseCustomerRequired;

  /// No description provided for @chooseCustomerOptional.
  ///
  /// In ar, this message translates to:
  /// **'زبون (اختياري)'**
  String get chooseCustomerOptional;

  /// No description provided for @balance.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد'**
  String get balance;

  /// No description provided for @limit.
  ///
  /// In ar, this message translates to:
  /// **'الحد'**
  String get limit;

  /// No description provided for @cashPart.
  ///
  /// In ar, this message translates to:
  /// **'نقداً'**
  String get cashPart;

  /// No description provided for @appPart.
  ///
  /// In ar, this message translates to:
  /// **'تطبيق'**
  String get appPart;

  /// No description provided for @debtPart.
  ///
  /// In ar, this message translates to:
  /// **'على الحساب'**
  String get debtPart;

  /// No description provided for @payInUsd.
  ///
  /// In ar, this message translates to:
  /// **'الدفع بالدولار'**
  String get payInUsd;

  /// No description provided for @usdTendered.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ المستلم بالدولار'**
  String get usdTendered;

  /// No description provided for @changeDue.
  ///
  /// In ar, this message translates to:
  /// **'الباقي للزبون'**
  String get changeDue;

  /// No description provided for @notEnough.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ لا يكفي'**
  String get notEnough;

  /// No description provided for @confirmSale.
  ///
  /// In ar, this message translates to:
  /// **'إتمام البيع'**
  String get confirmSale;

  /// No description provided for @badSplit.
  ///
  /// In ar, this message translates to:
  /// **'مجموع النقدي والتطبيق أكبر من الإجمالي.'**
  String get badSplit;

  /// No description provided for @debtNeedsCustomer.
  ///
  /// In ar, this message translates to:
  /// **'البيع بالدين يحتاج اختيار زبون.'**
  String get debtNeedsCustomer;

  /// No description provided for @overLimitTitle.
  ///
  /// In ar, this message translates to:
  /// **'تجاوز حد الائتمان'**
  String get overLimitTitle;

  /// No description provided for @ownerPin.
  ///
  /// In ar, this message translates to:
  /// **'رمز المالك (PIN)'**
  String get ownerPin;

  /// No description provided for @wrongPin.
  ///
  /// In ar, this message translates to:
  /// **'الرمز غير صحيح'**
  String get wrongPin;

  /// No description provided for @pinOfflineNote.
  ///
  /// In ar, this message translates to:
  /// **'أنت غير متصل: سيتحقق الخادم من الرمز عند المزامنة، والرمز الخاطئ يجعل البيع «يحتاج مراجعة».'**
  String get pinOfflineNote;

  /// No description provided for @receipt.
  ///
  /// In ar, this message translates to:
  /// **'الإيصال'**
  String get receipt;

  /// No description provided for @receiptNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم'**
  String get receiptNo;

  /// No description provided for @pendingNumber.
  ///
  /// In ar, this message translates to:
  /// **'يُرقّم بعد المزامنة'**
  String get pendingNumber;

  /// No description provided for @shareReceipt.
  ///
  /// In ar, this message translates to:
  /// **'مشاركة الإيصال كصورة'**
  String get shareReceipt;

  /// No description provided for @newSale.
  ///
  /// In ar, this message translates to:
  /// **'بيع جديد'**
  String get newSale;

  /// No description provided for @thanks.
  ///
  /// In ar, this message translates to:
  /// **'شكراً لزيارتكم'**
  String get thanks;

  /// No description provided for @receiptShareText.
  ///
  /// In ar, this message translates to:
  /// **'إيصال الشراء'**
  String get receiptShareText;

  /// No description provided for @notFound.
  ///
  /// In ar, this message translates to:
  /// **'غير موجود'**
  String get notFound;

  /// No description provided for @torch.
  ///
  /// In ar, this message translates to:
  /// **'الكشاف'**
  String get torch;

  /// No description provided for @cameraError.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر تشغيل الكاميرا. اسمح بالوصول للكاميرا أو ابحث بالاسم.'**
  String get cameraError;

  /// No description provided for @searchCustomers.
  ///
  /// In ar, this message translates to:
  /// **'ابحث بالاسم أو الجوال'**
  String get searchCustomers;

  /// No description provided for @newCustomer.
  ///
  /// In ar, this message translates to:
  /// **'زبون جديد'**
  String get newCustomer;

  /// No description provided for @name.
  ///
  /// In ar, this message translates to:
  /// **'الاسم'**
  String get name;

  /// No description provided for @newCustomerLimitNote.
  ///
  /// In ar, this message translates to:
  /// **'يحصل الزبون الجديد على حد الائتمان الافتراضي، والمالك يعدّله من اللوحة.'**
  String get newCustomerLimitNote;

  /// No description provided for @inDebtOnly.
  ///
  /// In ar, this message translates to:
  /// **'عليهم ديون'**
  String get inDebtOnly;

  /// No description provided for @noDebts.
  ///
  /// In ar, this message translates to:
  /// **'لا أحد عليه دين.'**
  String get noDebts;

  /// No description provided for @noCustomers.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد زبائن بعد.'**
  String get noCustomers;

  /// No description provided for @notSyncedYet.
  ///
  /// In ar, this message translates to:
  /// **'لم يُرفع بعد'**
  String get notSyncedYet;

  /// No description provided for @overLimit.
  ///
  /// In ar, this message translates to:
  /// **'تجاوز الحد'**
  String get overLimit;

  /// No description provided for @customer.
  ///
  /// In ar, this message translates to:
  /// **'زبون'**
  String get customer;

  /// No description provided for @owes.
  ///
  /// In ar, this message translates to:
  /// **'عليه'**
  String get owes;

  /// No description provided for @inCredit.
  ///
  /// In ar, this message translates to:
  /// **'له رصيد'**
  String get inCredit;

  /// No description provided for @settled.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد رصيد'**
  String get settled;

  /// No description provided for @recordPayment.
  ///
  /// In ar, this message translates to:
  /// **'تسديد'**
  String get recordPayment;

  /// No description provided for @whatsapp.
  ///
  /// In ar, this message translates to:
  /// **'واتساب'**
  String get whatsapp;

  /// No description provided for @noPhoneForWhatsapp.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد رقم جوال لإرسال كشف الحساب.'**
  String get noPhoneForWhatsapp;

  /// No description provided for @whatsappAfterSync.
  ///
  /// In ar, this message translates to:
  /// **'زر واتساب يعمل بعد مزامنة الزبون.'**
  String get whatsappAfterSync;

  /// No description provided for @statement.
  ///
  /// In ar, this message translates to:
  /// **'كشف الحساب'**
  String get statement;

  /// No description provided for @statementOffline.
  ///
  /// In ar, this message translates to:
  /// **'كشف الحساب يحتاج اتصالاً. الرصيد أعلاه محدّث بما على هذا الجهاز.'**
  String get statementOffline;

  /// No description provided for @noEntries.
  ///
  /// In ar, this message translates to:
  /// **'لا قيود بعد.'**
  String get noEntries;

  /// No description provided for @reversal.
  ///
  /// In ar, this message translates to:
  /// **'عكس'**
  String get reversal;

  /// No description provided for @typeDebt.
  ///
  /// In ar, this message translates to:
  /// **'دين'**
  String get typeDebt;

  /// No description provided for @typePayment.
  ///
  /// In ar, this message translates to:
  /// **'تسديد'**
  String get typePayment;

  /// No description provided for @typeAdjustment.
  ///
  /// In ar, this message translates to:
  /// **'تسوية'**
  String get typeAdjustment;

  /// No description provided for @shekel.
  ///
  /// In ar, this message translates to:
  /// **'شيكل'**
  String get shekel;

  /// No description provided for @dollar.
  ///
  /// In ar, this message translates to:
  /// **'دولار'**
  String get dollar;

  /// No description provided for @amount.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ'**
  String get amount;

  /// No description provided for @paymentSaved.
  ///
  /// In ar, this message translates to:
  /// **'تم تسجيل التسديد'**
  String get paymentSaved;

  /// No description provided for @lowStockOnly.
  ///
  /// In ar, this message translates to:
  /// **'قاربت النفاد'**
  String get lowStockOnly;

  /// No description provided for @noLowStock.
  ///
  /// In ar, this message translates to:
  /// **'لا أصناف قاربت النفاد.'**
  String get noLowStock;

  /// No description provided for @costLabel.
  ///
  /// In ar, this message translates to:
  /// **'شراء: '**
  String get costLabel;

  /// No description provided for @damage.
  ///
  /// In ar, this message translates to:
  /// **'تالف'**
  String get damage;

  /// No description provided for @countFix.
  ///
  /// In ar, this message translates to:
  /// **'تصحيح جرد'**
  String get countFix;

  /// No description provided for @countFixHelp.
  ///
  /// In ar, this message translates to:
  /// **'موجب للزيادة وسالب للنقص'**
  String get countFixHelp;

  /// No description provided for @quantity.
  ///
  /// In ar, this message translates to:
  /// **'الكمية'**
  String get quantity;

  /// No description provided for @note.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة'**
  String get note;

  /// No description provided for @todayReport.
  ///
  /// In ar, this message translates to:
  /// **'تقرير اليوم'**
  String get todayReport;

  /// No description provided for @cachedReport.
  ///
  /// In ar, this message translates to:
  /// **'آخر تقرير محفوظ (غير متصل)'**
  String get cachedReport;

  /// No description provided for @sales.
  ///
  /// In ar, this message translates to:
  /// **'المبيعات'**
  String get sales;

  /// No description provided for @profit.
  ///
  /// In ar, this message translates to:
  /// **'الربح'**
  String get profit;

  /// No description provided for @newDebt.
  ///
  /// In ar, this message translates to:
  /// **'دين جديد'**
  String get newDebt;

  /// No description provided for @collected.
  ///
  /// In ar, this message translates to:
  /// **'ديون محصّلة'**
  String get collected;

  /// No description provided for @outstandingDebts.
  ///
  /// In ar, this message translates to:
  /// **'إجمالي الديون المستحقة'**
  String get outstandingDebts;

  /// No description provided for @topProducts.
  ///
  /// In ar, this message translates to:
  /// **'أكثر الأصناف مبيعاً'**
  String get topProducts;

  /// No description provided for @noSalesYet.
  ///
  /// In ar, this message translates to:
  /// **'لا مبيعات بعد.'**
  String get noSalesYet;

  /// No description provided for @lowStock.
  ///
  /// In ar, this message translates to:
  /// **'قاربت النفاد'**
  String get lowStock;

  /// No description provided for @cashSession.
  ///
  /// In ar, this message translates to:
  /// **'وردية الصندوق'**
  String get cashSession;

  /// No description provided for @noOpenSession.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد وردية مفتوحة.'**
  String get noOpenSession;

  /// No description provided for @openSession.
  ///
  /// In ar, this message translates to:
  /// **'فتح وردية'**
  String get openSession;

  /// No description provided for @closeSession.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق الوردية'**
  String get closeSession;

  /// No description provided for @openingFloat.
  ///
  /// In ar, this message translates to:
  /// **'رصيد البداية'**
  String get openingFloat;

  /// No description provided for @countedCash.
  ///
  /// In ar, this message translates to:
  /// **'النقد المعدود'**
  String get countedCash;

  /// No description provided for @openedAt.
  ///
  /// In ar, this message translates to:
  /// **'فُتحت'**
  String get openedAt;

  /// No description provided for @salesInSession.
  ///
  /// In ar, this message translates to:
  /// **'فواتير الوردية'**
  String get salesInSession;

  /// No description provided for @expectedCash.
  ///
  /// In ar, this message translates to:
  /// **'النقد المتوقع'**
  String get expectedCash;

  /// No description provided for @expectedNote.
  ///
  /// In ar, this message translates to:
  /// **'المتوقع = رصيد البداية + النقد من المبيعات + تسديدات الديون النقدية (بعد المزامنة).'**
  String get expectedNote;

  /// No description provided for @sessionClosed.
  ///
  /// In ar, this message translates to:
  /// **'أُغلقت الوردية'**
  String get sessionClosed;

  /// No description provided for @difference.
  ///
  /// In ar, this message translates to:
  /// **'الفرق'**
  String get difference;

  /// No description provided for @sync.
  ///
  /// In ar, this message translates to:
  /// **'المزامنة'**
  String get sync;

  /// No description provided for @pendingItems.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الرفع'**
  String get pendingItems;

  /// No description provided for @lastSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر مزامنة'**
  String get lastSync;

  /// No description provided for @syncProblems.
  ///
  /// In ar, this message translates to:
  /// **'تنبيهات المزامنة'**
  String get syncProblems;

  /// No description provided for @noSyncProblems.
  ///
  /// In ar, this message translates to:
  /// **'كل شيء مرفوع.'**
  String get noSyncProblems;

  /// No description provided for @needsReviewNote.
  ///
  /// In ar, this message translates to:
  /// **'بيع فوق الحد بدون رمز مالك صحيح، بانتظار مراجعة المالك.'**
  String get needsReviewNote;

  /// No description provided for @kindSale.
  ///
  /// In ar, this message translates to:
  /// **'فاتورة'**
  String get kindSale;

  /// No description provided for @kindPayment.
  ///
  /// In ar, this message translates to:
  /// **'تسديد'**
  String get kindPayment;

  /// No description provided for @kindCustomer.
  ///
  /// In ar, this message translates to:
  /// **'زبون'**
  String get kindCustomer;

  /// No description provided for @roleOwner.
  ///
  /// In ar, this message translates to:
  /// **'المالك'**
  String get roleOwner;

  /// No description provided for @roleCashier.
  ///
  /// In ar, this message translates to:
  /// **'كاشير'**
  String get roleCashier;

  /// No description provided for @pendingSync.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا شيء بانتظار الرفع} one{عنصر واحد بانتظار الرفع} two{عنصران بانتظار الرفع} few{{count} عناصر بانتظار الرفع} other{{count} عنصراً بانتظار الرفع}}'**
  String pendingSync(int count);

  /// No description provided for @receiptsCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا فواتير} one{فاتورة واحدة} two{فاتورتان} few{{count} فواتير} other{{count} فاتورة}}'**
  String receiptsCount(int count);

  /// No description provided for @logoutStay.
  ///
  /// In ar, this message translates to:
  /// **'ابقَ حتى تُرفع'**
  String get logoutStay;

  /// No description provided for @logoutAnyway.
  ///
  /// In ar, this message translates to:
  /// **'اخرج واحذفها'**
  String get logoutAnyway;

  /// No description provided for @closeAnyway.
  ///
  /// In ar, this message translates to:
  /// **'أغلق الآن'**
  String get closeAnyway;

  /// No description provided for @whatsappNeedsSync.
  ///
  /// In ar, this message translates to:
  /// **'آخر حركة لهذا الزبون لم تُرفع بعد، فالرسالة ستحمل الرصيد القديم. أعد المحاولة عند عودة الإنترنت.'**
  String get whatsappNeedsSync;

  /// No description provided for @paymentOverDebt.
  ///
  /// In ar, this message translates to:
  /// **'المبلغ أكبر من دينه {debt}. سيصبح له رصيد {credit}.'**
  String paymentOverDebt(String debt, String credit);

  /// No description provided for @closeWithUnsent.
  ///
  /// In ar, this message translates to:
  /// **'لم يُرفع بعد: {count, plural, one{عملية واحدة} two{عمليتان} few{{count} عمليات} other{{count} عملية}}. نقدها غير محسوب في المتوقع، فقد يظهر الفرق أكبر من الحقيقة حتى تُرفع.'**
  String closeWithUnsent(int count);

  /// No description provided for @logoutUnsent.
  ///
  /// In ar, this message translates to:
  /// **'لم يُرفع بعد: {count, plural, one{عملية واحدة} two{عمليتان} few{{count} عمليات} other{{count} عملية}}. إذا خرجت الآن تُحذف من الجهاز ولا يمكن استرجاعها.'**
  String logoutUnsent(int count);

  /// No description provided for @barcodeUnknown.
  ///
  /// In ar, this message translates to:
  /// **'باركود غير معروف: {code}'**
  String barcodeUnknown(String code);

  /// No description provided for @overLimitBody.
  ///
  /// In ar, this message translates to:
  /// **'هذا البيع يتجاوز حد ائتمان الزبون ({limit}). أدخل رمز المالك للموافقة.'**
  String overLimitBody(String limit);

  /// No description provided for @syncResult.
  ///
  /// In ar, this message translates to:
  /// **'{state, select, idle{تمت المزامنة} running{المزامنة جارية…} offline{غير متصل، ستُعاد المحاولة} error{رفض الخادم بعض البيانات} other{-}}'**
  String syncResult(String state);

  /// No description provided for @left.
  ///
  /// In ar, this message translates to:
  /// **'باقي {count}'**
  String left(String count);

  /// No description provided for @outOfStock.
  ///
  /// In ar, this message translates to:
  /// **'خلص'**
  String get outOfStock;

  /// No description provided for @debtBook.
  ///
  /// In ar, this message translates to:
  /// **'دفتر الديون'**
  String get debtBook;

  /// No description provided for @creditLeft.
  ///
  /// In ar, this message translates to:
  /// **'باقي {left} من حد {limit}'**
  String creditLeft(String left, String limit);

  /// No description provided for @overLimitBy.
  ///
  /// In ar, this message translates to:
  /// **'فوق الحد بمقدار {amount}'**
  String overLimitBy(String amount);

  /// No description provided for @owedByAll.
  ///
  /// In ar, this message translates to:
  /// **'لك عند الزبائن'**
  String get owedByAll;

  /// No description provided for @debtorsCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا أحد عليه دين} one{زبون واحد عليه دين} two{زبونان عليهما دين} few{{count} زبائن عليهم ديون} other{{count} زبوناً عليهم ديون}}'**
  String debtorsCount(int count);

  /// No description provided for @overLimitCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا أحد فوق الحد} one{واحد فوق الحد} two{اثنان فوق الحد} few{{count} فوق الحد} other{{count} فوق الحد}}'**
  String overLimitCount(int count);

  /// No description provided for @lowCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{كل الأصناف متوفرة} one{صنف واحد قارب النفاد} two{صنفان قاربا النفاد} few{{count} أصناف قاربت النفاد} other{{count} صنفاً قارب النفاد}}'**
  String lowCount(int count);

  /// No description provided for @itemsCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لا أصناف} one{صنف واحد} two{صنفان} few{{count} أصناف} other{{count} صنفاً}}'**
  String itemsCount(int count);

  /// No description provided for @salesByHour.
  ///
  /// In ar, this message translates to:
  /// **'الفواتير حسب الساعة'**
  String get salesByHour;

  /// No description provided for @busiestHour.
  ///
  /// In ar, this message translates to:
  /// **'الأكثر: الساعة {hour}'**
  String busiestHour(String hour);

  /// No description provided for @paidHow.
  ///
  /// In ar, this message translates to:
  /// **'كيف دفع الزبائن'**
  String get paidHow;

  /// No description provided for @settings.
  ///
  /// In ar, this message translates to:
  /// **'الإعدادات'**
  String get settings;

  /// No description provided for @howToPay.
  ///
  /// In ar, this message translates to:
  /// **'طريقة الدفع'**
  String get howToPay;

  /// No description provided for @dollarRate.
  ///
  /// In ar, this message translates to:
  /// **'سعر الدولار {rate}، المطلوب {amount}'**
  String dollarRate(String rate, String amount);

  /// No description provided for @balanceAfter.
  ///
  /// In ar, this message translates to:
  /// **'الرصيد بعدها {amount}'**
  String balanceAfter(String amount);

  /// No description provided for @soldQty.
  ///
  /// In ar, this message translates to:
  /// **'بيع منه {count}'**
  String soldQty(String count);

  /// No description provided for @drawerNow.
  ///
  /// In ar, this message translates to:
  /// **'المفروض في الصندوق الآن'**
  String get drawerNow;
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
