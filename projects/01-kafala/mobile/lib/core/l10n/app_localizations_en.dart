// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Kafala';

  @override
  String get tagline => 'Your sponsorship arrived. Here is the proof';

  @override
  String get login => 'Sign in';

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX or +9665…';

  @override
  String get password => 'Password';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Invalid phone number';

  @override
  String get logout => 'Sign out';

  @override
  String logoutConfirm(int count) {
    return 'Not uploaded yet: $count. It stays on this phone and is uploaded only when you sign in again on this same phone.';
  }

  @override
  String get uploadProblem => 'Upload failed, try again';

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
  String get save => 'Save';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork =>
      'Could not reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden => 'You are not allowed to do this';

  @override
  String get offlineBanner =>
      'You are offline. Everything is saved on the device and uploads automatically';

  @override
  String pendingSync(Object count) {
    return '$count waiting to upload';
  }

  @override
  String get syncNow => 'Sync now';

  @override
  String lastSync(Object time) {
    return 'Last sync: $time';
  }

  @override
  String get neverSynced => 'Not synced yet';

  @override
  String get agentHomeTitle => 'This month\'s deliveries';

  @override
  String get noDue => 'No sponsorships are due for delivery this month';

  @override
  String get openSession => 'Start delivery session';

  @override
  String sessionActive(Object region) {
    return 'Delivery session open in $region';
  }

  @override
  String get region => 'Region';

  @override
  String get deliver => 'Deliver';

  @override
  String get sharedSponsorship => 'Shared sponsorship';

  @override
  String get recordDelivery => 'Record delivery';

  @override
  String get stepVideo => 'Video';

  @override
  String get stepSignature => 'Signature';

  @override
  String get stepConfirm => 'Confirm';

  @override
  String get recordVideo => 'Start recording';

  @override
  String get stopRecording => 'Stop';

  @override
  String get retake => 'Retake';

  @override
  String videoLimit(Object seconds) {
    return 'Maximum $seconds seconds';
  }

  @override
  String videoReady(Object seconds) {
    return 'Video recorded (${seconds}s)';
  }

  @override
  String get cameraUnavailable =>
      'Camera unavailable. Allow access in settings.';

  @override
  String get hiddenFaceHint =>
      'Privacy for this child: hide face. Film hands and the money only.';

  @override
  String get signatureHint => 'Guardian signs here';

  @override
  String get clear => 'Clear';

  @override
  String get next => 'Next';

  @override
  String get back => 'Back';

  @override
  String get confirmDelivery => 'Save delivery';

  @override
  String get deliverySaved =>
      'Delivery saved; the video will upload automatically';

  @override
  String get signatureRequired => 'Signature is required';

  @override
  String get videoRequired => 'Video is required';

  @override
  String get uploadQueue => 'Upload queue';

  @override
  String get uploadsEmpty => 'Nothing waiting to upload';

  @override
  String get statusQueued => 'Queued';

  @override
  String get statusCompressing => 'Compressing…';

  @override
  String statusUploading(Object percent) {
    return 'Uploading $percent%';
  }

  @override
  String get statusDone => 'Uploaded';

  @override
  String statusFailed(Object error) {
    return 'Failed: $error';
  }

  @override
  String get orphanUpdate => 'Add update';

  @override
  String get updateType => 'Update type';

  @override
  String get typeAcademic => 'Academic';

  @override
  String get typeHealth => 'Health';

  @override
  String get typeGeneral => 'General';

  @override
  String get updateBody => 'Update text';

  @override
  String get visibleToSponsor => 'Visible to sponsor';

  @override
  String get saved => 'Saved';

  @override
  String get amount => 'Amount';

  @override
  String get month => 'Month';

  @override
  String get guardian => 'Guardian';

  @override
  String get myOrphans => 'Orphans';

  @override
  String get sponsorHomeTitle => 'My sponsorships';

  @override
  String get noSponsorships => 'No sponsorships are linked to your account yet';

  @override
  String ageYears(int age) {
    String _temp0 = intl.Intl.pluralLogic(
      age,
      locale: localeName,
      other: '$age years',
      one: '1 year',
    );
    return '$_temp0';
  }

  @override
  String get deliveries => 'Deliveries';

  @override
  String get noDeliveries => 'No approved deliveries yet';

  @override
  String get watched => 'Watched';

  @override
  String get notWatched => 'Not watched yet';

  @override
  String get receipts => 'Receipts';

  @override
  String get noReceipts => 'No receipts yet';

  @override
  String get reports => 'Reports';

  @override
  String get noReports => 'No quarterly reports yet';

  @override
  String get updates => 'Latest news';

  @override
  String get noUpdates => 'No news yet';

  @override
  String get openPdf => 'Open PDF';

  @override
  String get hiddenFace => 'Hide face';

  @override
  String get play => 'Play';

  @override
  String get pause => 'Pause';

  @override
  String get frequency => 'Paid';

  @override
  String get share => 'Your share';

  @override
  String watchVideo(Object month) {
    return 'Watch the $month video';
  }

  @override
  String dueCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count sponsorships to deliver',
      one: '1 sponsorship to deliver',
    );
    return '$_temp0';
  }

  @override
  String newVideos(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count videos you have not watched',
      one: '1 video you have not watched',
      zero: 'You have watched every delivery video',
    );
    return '$_temp0';
  }

  @override
  String get home => 'Home';

  @override
  String lastDelivery(Object date) {
    return 'Last delivery: $date';
  }

  @override
  String deliveredCount(Object count) {
    return '$count approved deliveries';
  }

  @override
  String rejectedReason(Object reason) {
    return 'Rejected: $reason';
  }

  @override
  String rejectedRedo(Object reason) {
    return 'You already handed over this money and the video was refused: $reason. Only film and sign again, do not pay twice.';
  }

  @override
  String get filmAgain => 'Film again, money delivered';

  @override
  String get address => 'Address';

  @override
  String get discardVideo =>
      'If you leave now, the video you filmed is lost. Leave?';

  @override
  String get discard => 'Leave and delete it';

  @override
  String get stay => 'Stay';
}
