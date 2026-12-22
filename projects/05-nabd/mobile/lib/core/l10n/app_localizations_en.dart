// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Nabd';

  @override
  String get tagline => 'Your pulse saves a life';

  @override
  String get disclaimer =>
      'Nabd is a coordination tool only. Eligibility is guidance; the blood bank decides after screening.';

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get sendCode => 'Send code';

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
  String get invalidPhone => 'Invalid phone number';

  @override
  String get invalidCode => 'The code is 6 digits';

  @override
  String get logout => 'Sign out';

  @override
  String get account => 'My account';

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
  String get save => 'Save';

  @override
  String get saved => 'Saved';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork => 'Can\'t reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden => 'This account uses the web dashboard';

  @override
  String get staleData => 'Saved copy, may be out of date';

  @override
  String get offlineBanner => 'You are offline';

  @override
  String get home => 'Home';

  @override
  String get requests => 'Requests';

  @override
  String get myDonations => 'My donations';

  @override
  String get notifications => 'Notifications';

  @override
  String get noNotifications => 'No notifications yet';

  @override
  String get markAllRead => 'Mark all read';

  @override
  String get completeProfile => 'Complete your profile';

  @override
  String get completeProfileHint =>
      'We need your blood type and city to send you only compatible requests nearby.';

  @override
  String get name => 'Name';

  @override
  String get gender => 'Gender';

  @override
  String get male => 'Male';

  @override
  String get female => 'Female';

  @override
  String get birthYear => 'Birth year';

  @override
  String get invalidBirthYear => 'Allowed age 17–70 (guidance)';

  @override
  String get bloodType => 'Blood type';

  @override
  String get chooseBloodType => 'Choose your blood type';

  @override
  String get city => 'City';

  @override
  String get useMyLocation => 'Use my approximate location';

  @override
  String get locationHint =>
      'Rounded to about 1 km and never shown. Without it we match by city only.';

  @override
  String get locationSet => 'Approximate location set';

  @override
  String get locationDenied => 'Location not allowed, we\'ll use your city';

  @override
  String radius(String km) {
    return 'Notification radius: $km km';
  }

  @override
  String get lastDonation => 'Last donation date (if any)';

  @override
  String get lastDonationLocked =>
      'Calculated from hospital-confirmed donations';

  @override
  String get none => 'None';

  @override
  String get startSaving => 'Start';

  @override
  String get available => 'Available to donate';

  @override
  String get availableHint => 'Turn it off while travelling or unwell';

  @override
  String get eligibleNow => 'You can donate now';

  @override
  String daysLeft(int days) {
    String _temp0 = intl.Intl.pluralLogic(
      days,
      locale: localeName,
      other: '$days days',
      one: '1 day',
    );
    return '$_temp0';
  }

  @override
  String nextEligible(String date) {
    return 'Around $date';
  }

  @override
  String youCanGiveTo(String types) {
    return 'Your blood can go to: $types';
  }

  @override
  String get nearbyTitle => 'Nearby compatible requests';

  @override
  String get seeAll => 'See all';

  @override
  String get noRequests =>
      'No compatible requests nearby right now. We\'ll notify you';

  @override
  String unitsLeft(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n units left',
      one: '1 unit left',
    );
    return '$_temp0';
  }

  @override
  String distanceKm(String km) {
    return '$km km';
  }

  @override
  String get sameCity => 'In your city';

  @override
  String department(String name) {
    return 'Department: $name';
  }

  @override
  String get untilNext => 'Your next donation in';

  @override
  String get railHint => 'Red shows what has arrived';

  @override
  String get onMyWay => 'You said you are coming';

  @override
  String unitsOf(int got, int need) {
    return '$got of $need arrived';
  }

  @override
  String get distance => 'Distance';

  @override
  String get arrived => 'Arrived of needed';

  @override
  String get endsAt => 'Request ends';

  @override
  String get patientLabel => 'Patient initials';

  @override
  String get departmentLabel => 'Department';

  @override
  String get address => 'Address';

  @override
  String expiresIn(String when) {
    return 'Expires $when';
  }

  @override
  String get accept => 'I\'ll donate';

  @override
  String get decline => 'Can\'t right now';

  @override
  String get callBloodBank => 'Call the blood bank';

  @override
  String get openMap => 'Map';

  @override
  String get youAccepted =>
      'Thank you! Head to the blood bank and mention Nabd.';

  @override
  String get youDeclined =>
      'Noted. You can change this while the request is open.';

  @override
  String get youArrived => 'The hospital recorded your arrival';

  @override
  String get youDonated => 'Your donation is confirmed. Thank you';

  @override
  String get noLongerNeeded =>
      'The request is complete; no need to come. Thanks for being ready.';

  @override
  String get cancelledByHospital =>
      'The hospital cancelled the request. No need to come, thank you for being ready.';

  @override
  String get ranOutOfTime =>
      'The request ran out of time before it was complete. If you can still donate, call the blood bank before you go.';

  @override
  String get markedNoShow =>
      'The hospital recorded that you did not come. If you are there or on the way, call the blood bank to correct it.';

  @override
  String enoughComing(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n other donors',
      one: 'Another donor',
    );
    return '$_temp0 promised to come, which may be enough. Call the blood bank before you go.';
  }

  @override
  String get notEligibleYet => 'Your waiting period isn\'t over yet';

  @override
  String get requestClosed => 'This request is closed';

  @override
  String patient(String initials) {
    return 'Patient: $initials';
  }

  @override
  String get urgency_critical => 'Critical';

  @override
  String get urgency_urgent => 'Urgent';

  @override
  String get urgency_normal => 'Normal';

  @override
  String get component_whole => 'Whole blood';

  @override
  String get component_platelets => 'Platelets';

  @override
  String get component_plasma => 'Plasma';

  @override
  String get noDonations =>
      'No confirmed donations yet. One donation can save up to 3 lives.';

  @override
  String livesBadge(int n) {
    return 'Up to $n lives';
  }

  @override
  String get livesBadgeHint =>
      'A common estimate: each donation can help up to 3 patients';

  @override
  String donationsCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n donations',
      one: '1 donation',
      zero: 'No donations',
    );
    return '$_temp0';
  }

  @override
  String get about => 'About';

  @override
  String get aboutText =>
      'Requests come only from verified hospitals. We store no health data except your blood type and donation dates.';

  @override
  String get editProfile => 'Edit profile';
}
