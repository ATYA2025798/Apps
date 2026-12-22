// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Eyadati';

  @override
  String get tagline => 'Know your turn from where you are';

  @override
  String get login => 'Sign in';

  @override
  String get patientLogin => 'Patient';

  @override
  String get doctorLogin => 'Doctor';

  @override
  String get phone => 'Mobile number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'Password';

  @override
  String get yourName => 'Your name (optional)';

  @override
  String get sendCode => 'Send verification code';

  @override
  String get otpCode => 'Verification code (6 digits)';

  @override
  String otpSentTo(String phone) {
    return 'We sent a code to $phone';
  }

  @override
  String demoCode(String code) {
    return 'Demo environment: the code is $code';
  }

  @override
  String get verify => 'Verify and sign in';

  @override
  String get changePhone => 'Change number';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Invalid mobile number';

  @override
  String get invalidCode => 'The code has 6 digits';

  @override
  String get logout => 'Sign out';

  @override
  String get profile => 'Profile';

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
  String get retry => 'Retry';

  @override
  String get cancel => 'Cancel';

  @override
  String get confirm => 'Confirm';

  @override
  String get close => 'Close';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork => 'Can\'t reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden =>
      'This account uses the web dashboard, or you don\'t have permission';

  @override
  String get offlineBanner => 'No connection. This is the last saved copy.';

  @override
  String get staleData => 'Saved copy on this device. It may be out of date.';

  @override
  String get book => 'Book';

  @override
  String get myTicket => 'My turn';

  @override
  String get myAppointments => 'Appointments';

  @override
  String get chooseClinic => 'Choose a clinic';

  @override
  String get chooseDoctor => 'Choose a doctor';

  @override
  String get noClinics => 'No clinics available';

  @override
  String get noDoctors => 'No doctors available';

  @override
  String get fee => 'Visit fee';

  @override
  String room(String room) {
    return 'Room $room';
  }

  @override
  String get chooseTime => 'Choose a time';

  @override
  String get noSlots => 'No free slots on this day. Try another day.';

  @override
  String get today => 'Today';

  @override
  String get tomorrow => 'Tomorrow';

  @override
  String get confirmBooking => 'Confirm booking';

  @override
  String get booked =>
      'Booked. Check in at reception on the day to get your number.';

  @override
  String get noMedicalNote => 'We never ask for or store medical information.';

  @override
  String get upcoming => 'Upcoming';

  @override
  String get past => 'Past';

  @override
  String get noAppointments => 'No appointments yet';

  @override
  String get bookNow => 'Book an appointment';

  @override
  String get cancelAppointment => 'Cancel appointment';

  @override
  String get cancelConfirm => 'Cancel this appointment?';

  @override
  String get cancelled => 'Appointment cancelled';

  @override
  String get yourNumber => 'Your number';

  @override
  String get nowServing => 'Now serving';

  @override
  String get ahead => 'Before you';

  @override
  String get eta => 'You go in after';

  @override
  String minutes(int n) {
    return '$n min';
  }

  @override
  String get noTicket => 'You have no turn today.';

  @override
  String awaitingCheckIn(String time, String doctor) {
    return 'Your appointment today at $time with $doctor. Check in at reception to get your number.';
  }

  @override
  String turnApproaching(int n) {
    return 'Your turn is near! Only $n before you, head to the waiting room.';
  }

  @override
  String yourTurn(String room) {
    return 'It\'s your turn! Please go to $room';
  }

  @override
  String get live => 'Live';

  @override
  String get polling => 'Refreshing every 15 s';

  @override
  String get doctorQueue => 'Queue';

  @override
  String get next => 'Call next';

  @override
  String get startVisit => 'Patient is in';

  @override
  String get noShow => 'No-show';

  @override
  String get recall => 'Call again';

  @override
  String get finishVisit => 'Finish visit';

  @override
  String get current => 'Current';

  @override
  String waiting(int n) {
    return 'Waiting ($n)';
  }

  @override
  String get doneToday => 'Done today';

  @override
  String get nobodyWaiting => 'Nobody is waiting';

  @override
  String get walkIn => 'Walk-in';

  @override
  String appointmentAt(String time) {
    return 'Appt $time';
  }

  @override
  String get avgVisit => 'Average visit';

  @override
  String get called => 'Called';

  @override
  String get serving => 'In visit';

  @override
  String get about => 'About';

  @override
  String get attribution =>
      'Font: IBM Plex Sans Arabic (SIL OFL 1.1). No medical records are stored.';

  @override
  String get none => 'None';

  @override
  String get noTicketHint =>
      'Your number appears here after you check in at reception on the day.';

  @override
  String get unnamedPatient => 'Unnamed patient';

  @override
  String get doctor => 'Doctor';

  @override
  String get date => 'Date';

  @override
  String get time => 'Time';

  @override
  String get morning => 'Morning';

  @override
  String get afternoon => 'Afternoon';

  @override
  String get clinic => 'Clinic';

  @override
  String skippedList(int n) {
    return 'Skipped ($n)';
  }

  @override
  String get restore => 'Bring back';

  @override
  String skippedTurn(int n, String doctor) {
    return 'Your number $n was called at $doctor and you did not go in. Ask reception to put you back in line.';
  }

  @override
  String get callClinic => 'Call the clinic';
}
