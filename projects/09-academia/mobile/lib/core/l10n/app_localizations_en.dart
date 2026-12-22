// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Academia';

  @override
  String get tagline => 'Verified attendance, verifiable certificates';

  @override
  String get login => 'Sign in';

  @override
  String get loginHint =>
      'Sign in with your phone and the password your training center sent you.';

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'Password';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Use 05XXXXXXXX or international +970…';

  @override
  String get retry => 'Retry';

  @override
  String get errorNetwork =>
      'Cannot reach the server. Check your connection and retry.';

  @override
  String get errorUnauthorized => 'Session expired. Please sign in again.';

  @override
  String get errorForbidden => 'This account cannot open this screen.';

  @override
  String get errorGeneric => 'Something went wrong.';

  @override
  String get staleData => 'Saved copy, offline';

  @override
  String get offline => 'You are offline';

  @override
  String get profile => 'Account';

  @override
  String get settings => 'Settings';

  @override
  String get language => 'Language';

  @override
  String get arabic => 'العربية';

  @override
  String get english => 'English';

  @override
  String get theme => 'Theme';

  @override
  String get themeSystem => 'System';

  @override
  String get themeLight => 'Light';

  @override
  String get themeDark => 'Dark';

  @override
  String get logout => 'Sign out';

  @override
  String get about => 'About';

  @override
  String get attribution =>
      'Fonts IBM Plex Sans Arabic and Amiri under SIL OFL 1.1.';

  @override
  String get changePassword => 'Change password';

  @override
  String get currentPassword => 'Current password';

  @override
  String get newPassword => 'New password';

  @override
  String get confirmPassword => 'Confirm password';

  @override
  String get passwordChanged => 'Password changed';

  @override
  String get passwordTooShort => 'At least 6 characters';

  @override
  String get passwordsDontMatch => 'Passwords do not match';

  @override
  String get save => 'Save';

  @override
  String get cancel => 'Cancel';

  @override
  String get close => 'Close';

  @override
  String get home => 'Home';

  @override
  String get schedule => 'Schedule';

  @override
  String get myCourses => 'My courses';

  @override
  String get payments => 'Payments';

  @override
  String get certificates => 'Certificates';

  @override
  String get catalog => 'Course catalog';

  @override
  String hello(Object name) {
    return 'Hello $name';
  }

  @override
  String get nextSession => 'Next session';

  @override
  String get noUpcoming => 'No sessions in the next two weeks.';

  @override
  String get today => 'Today';

  @override
  String get scanAttendance => 'Scan attendance';

  @override
  String get scanHint => 'Scan the code on the hall screen during the session.';

  @override
  String get room => 'Room';

  @override
  String get trainer => 'Trainer';

  @override
  String get scanTitle => 'Scan attendance code';

  @override
  String get pointCamera => 'Point the camera at the QR on the hall screen';

  @override
  String get sending => 'Recording attendance…';

  @override
  String get notAcademiaQr => 'This is not an Academia attendance code.';

  @override
  String get cameraDenied =>
      'Allow camera access in settings to scan the attendance code.';

  @override
  String get offlineScan =>
      'Scanning needs a connection because the code changes every 30 seconds.';

  @override
  String get scanAgain => 'Scan again';

  @override
  String get done => 'Done';

  @override
  String get noSessions => 'No sessions in this period.';

  @override
  String get attendance => 'Attendance';

  @override
  String get grade => 'Grade';

  @override
  String minRequired(Object pct) {
    return 'Required $pct%';
  }

  @override
  String sessionsOf(Object attended, Object held) {
    return '$attended of $held sessions';
  }

  @override
  String get balance => 'Balance';

  @override
  String get paid => 'Paid';

  @override
  String get eligible => 'Eligible for the certificate';

  @override
  String get hasCertificate => 'Certificate issued';

  @override
  String get blockerAttendance => 'Attendance below the minimum';

  @override
  String get blockerGrade => 'Grade below the minimum';

  @override
  String get blockerPayment => 'Unpaid installments';

  @override
  String get blockerDropped => 'Dropped';

  @override
  String get blockerInProgress => 'Course not finished yet';

  @override
  String get noCourses => 'You are not enrolled in any course yet.';

  @override
  String get browseCatalog => 'Browse courses';

  @override
  String get noInstallments => 'No installments.';

  @override
  String dueOn(Object date) {
    return 'Due $date';
  }

  @override
  String paidOn(Object date) {
    return 'Paid $date';
  }

  @override
  String receipt(Object no) {
    return 'Receipt $no';
  }

  @override
  String get totalDue => 'Unpaid total';

  @override
  String installmentN(Object n) {
    return 'Installment $n';
  }

  @override
  String get noCertificates =>
      'No certificates yet. A certificate is issued when the course conditions are met.';

  @override
  String get revoked => 'Revoked';

  @override
  String get valid => 'Valid';

  @override
  String get verify => 'Verify';

  @override
  String get share => 'Share';

  @override
  String get downloadPdf => 'PDF file';

  @override
  String get serial => 'Serial';

  @override
  String issuedOn(Object date) {
    return 'Issued $date';
  }

  @override
  String shareText(Object course, Object serial, Object url) {
    return 'My certificate for \"$course\", no. $serial. Verify: $url';
  }

  @override
  String get noCatalog => 'No published courses yet.';

  @override
  String hours(Object n) {
    return '$n hours';
  }

  @override
  String openGroups(Object n) {
    return 'Open groups: $n';
  }

  @override
  String get registerOnline => 'Pre-register';

  @override
  String startsOn(Object date) {
    return 'Starts $date';
  }

  @override
  String get myGroups => 'My groups';

  @override
  String get noGroups => 'No groups assigned to you.';

  @override
  String get sessions => 'Sessions';

  @override
  String get students => 'Students';

  @override
  String studentsCount(Object n) {
    return '$n students';
  }

  @override
  String heldOf(Object held, Object total) {
    return '$held of $total sessions';
  }

  @override
  String get openSession => 'Open session';

  @override
  String get closeSession => 'Close session';

  @override
  String get closeConfirm =>
      'Everyone without a record will be marked absent. Close the session?';

  @override
  String get showQr => 'Show QR';

  @override
  String qrRefreshIn(Object s) {
    return 'Refreshes in ${s}s';
  }

  @override
  String presentCount(Object present, Object total) {
    return '$present / $total present';
  }

  @override
  String get manualAttendance => 'Manual attendance';

  @override
  String get statusPresent => 'Present';

  @override
  String get statusLate => 'Late';

  @override
  String get statusAbsent => 'Absent';

  @override
  String get statusExcused => 'Excused';

  @override
  String get notRecorded => 'Not recorded';

  @override
  String get methodQr => 'QR scan';

  @override
  String get methodManual => 'Manual';

  @override
  String get methodSystem => 'Automatic';

  @override
  String sessionN(Object n) {
    return 'Session $n';
  }

  @override
  String nextSessionOn(Object date) {
    return 'Next: $date';
  }

  @override
  String get showPassword => 'Show or hide the password';

  @override
  String get roleStudent => 'Student';

  @override
  String get seatWaiting =>
      'The white seat is yours. Scan the hall code when you arrive.';

  @override
  String get seatTaken => 'You are in your seat, attendance recorded.';

  @override
  String get beforeCertificate => 'Before the certificate';

  @override
  String get certificateEdge =>
      'The tiles on the edge belong to your certificate alone.';

  @override
  String get issued => 'Issued';

  @override
  String get price => 'Price';

  @override
  String get length => 'Length';

  @override
  String get nextGroup => 'Next group';

  @override
  String get registerInterest => 'Register your interest';

  @override
  String presentOf(Object total) {
    return 'present of $total';
  }
}
