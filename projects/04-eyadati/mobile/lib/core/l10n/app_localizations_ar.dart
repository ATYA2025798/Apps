// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appName => 'عيادتي';

  @override
  String get tagline => 'تعرف دورك وأنت في مكانك';

  @override
  String get login => 'تسجيل الدخول';

  @override
  String get patientLogin => 'مريض';

  @override
  String get doctorLogin => 'طبيب';

  @override
  String get phone => 'رقم الجوال';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'كلمة المرور';

  @override
  String get yourName => 'اسمك (اختياري)';

  @override
  String get sendCode => 'أرسل رمز التحقق';

  @override
  String get otpCode => 'رمز التحقق (6 أرقام)';

  @override
  String otpSentTo(String phone) {
    return 'أرسلنا رمزاً إلى $phone';
  }

  @override
  String demoCode(String code) {
    return 'بيئة تجريبية: الرمز $code';
  }

  @override
  String get verify => 'تحقق وادخل';

  @override
  String get changePhone => 'تغيير الرقم';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get invalidPhone => 'رقم جوال غير صالح';

  @override
  String get invalidCode => 'الرمز 6 أرقام';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get profile => 'حسابي';

  @override
  String get settings => 'الإعدادات';

  @override
  String get language => 'اللغة';

  @override
  String get arabic => 'العربية';

  @override
  String get english => 'English';

  @override
  String get theme => 'المظهر';

  @override
  String get themeSystem => 'حسب النظام';

  @override
  String get themeLight => 'فاتح';

  @override
  String get themeDark => 'داكن';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get confirm => 'تأكيد';

  @override
  String get close => 'إغلاق';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع';

  @override
  String get errorNetwork => 'تعذر الاتصال بالخادم. تحقق من الإنترنت.';

  @override
  String get errorUnauthorized => 'انتهت الجلسة، سجّل الدخول من جديد';

  @override
  String get errorForbidden =>
      'هذا الحساب يستخدم لوحة التحكم على الويب، أو ليست لديك صلاحية';

  @override
  String get offlineBanner => 'لا يوجد اتصال. هذه آخر نسخة محفوظة.';

  @override
  String get staleData => 'نسخة محفوظة على الجهاز، وقد لا تكون الأحدث.';

  @override
  String get book => 'احجز';

  @override
  String get myTicket => 'دوري';

  @override
  String get myAppointments => 'مواعيدي';

  @override
  String get chooseClinic => 'اختر العيادة';

  @override
  String get chooseDoctor => 'اختر الطبيب';

  @override
  String get noClinics => 'لا توجد عيادات متاحة';

  @override
  String get noDoctors => 'لا يوجد أطباء متاحون';

  @override
  String get fee => 'رسوم الكشف';

  @override
  String room(String room) {
    return 'غرفة $room';
  }

  @override
  String get chooseTime => 'اختر الوقت';

  @override
  String get noSlots => 'لا مواعيد متاحة في هذا اليوم. جرّب يوماً آخر.';

  @override
  String get today => 'اليوم';

  @override
  String get tomorrow => 'غداً';

  @override
  String get confirmBooking => 'تأكيد الحجز';

  @override
  String get booked =>
      'تم الحجز. سجّل حضورك عند الاستقبال يوم الموعد لتحصل على رقمك.';

  @override
  String get noMedicalNote => 'لا نطلب ولا نخزّن أي معلومات طبية.';

  @override
  String get upcoming => 'القادمة';

  @override
  String get past => 'السابقة';

  @override
  String get noAppointments => 'لا مواعيد بعد';

  @override
  String get bookNow => 'احجز موعداً';

  @override
  String get cancelAppointment => 'إلغاء الموعد';

  @override
  String get cancelConfirm => 'هل تريد إلغاء هذا الموعد؟';

  @override
  String get cancelled => 'أُلغي الموعد';

  @override
  String get yourNumber => 'رقمك';

  @override
  String get nowServing => 'الرقم الحالي';

  @override
  String get ahead => 'قبلك';

  @override
  String get eta => 'تدخل بعد';

  @override
  String minutes(int n) {
    return '$n دقيقة';
  }

  @override
  String get noTicket => 'لا يوجد لديك دور اليوم.';

  @override
  String awaitingCheckIn(String time, String doctor) {
    return 'موعدك اليوم الساعة $time مع $doctor. سجّل حضورك عند الاستقبال لتحصل على رقمك.';
  }

  @override
  String turnApproaching(int n) {
    return 'اقترب دورك! قبلك $n فقط، توجّه إلى الصالة.';
  }

  @override
  String yourTurn(String room) {
    return 'جاء دورك! تفضّل إلى $room';
  }

  @override
  String get live => 'مباشر';

  @override
  String get polling => 'تحديث كل 15 ثانية';

  @override
  String get doctorQueue => 'الطابور';

  @override
  String get next => 'نادِ التالي';

  @override
  String get startVisit => 'دخل المريض';

  @override
  String get noShow => 'لم يحضر';

  @override
  String get recall => 'إعادة النداء';

  @override
  String get finishVisit => 'إنهاء الكشف';

  @override
  String get current => 'الحالي';

  @override
  String waiting(int n) {
    return 'بالانتظار ($n)';
  }

  @override
  String get doneToday => 'انتهى اليوم';

  @override
  String get nobodyWaiting => 'لا أحد بالانتظار';

  @override
  String get walkIn => 'مباشر';

  @override
  String appointmentAt(String time) {
    return 'موعد $time';
  }

  @override
  String get avgVisit => 'متوسط الزيارة';

  @override
  String get called => 'منادى';

  @override
  String get serving => 'في الكشف';

  @override
  String get about => 'عن التطبيق';

  @override
  String get attribution =>
      'الخط: IBM Plex Sans Arabic (رخصة SIL OFL 1.1). لا نخزّن سجلات طبية.';

  @override
  String get none => 'لا يوجد';

  @override
  String get noTicketHint =>
      'رقمك يصلك هنا بعد أن تسجّل حضورك عند الاستقبال يوم موعدك.';

  @override
  String get unnamedPatient => 'مريض بلا اسم';

  @override
  String get doctor => 'الطبيب';

  @override
  String get date => 'التاريخ';

  @override
  String get time => 'الوقت';

  @override
  String get morning => 'صباحاً';

  @override
  String get afternoon => 'بعد الظهر';

  @override
  String get clinic => 'العيادة';

  @override
  String skippedList(int n) {
    return 'تم تخطيهم ($n)';
  }

  @override
  String get restore => 'إرجاع';

  @override
  String skippedTurn(int n, String doctor) {
    return 'نودي على رقمك $n عند $doctor ولم تدخل. راجع الاستقبال ليعيدوك إلى الدور.';
  }

  @override
  String get callClinic => 'اتصل بالعيادة';
}
