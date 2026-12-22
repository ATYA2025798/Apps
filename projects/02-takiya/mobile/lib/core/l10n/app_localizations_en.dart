// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Takiya';

  @override
  String get tagline => 'A meal for every home, no duplicates, no queues';

  @override
  String get login => 'Sign in';

  @override
  String get phone => 'Phone';

  @override
  String get phoneHint => '05XXXXXXXX';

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
    return 'Meals not uploaded yet: $count. They stay on this phone and are uploaded only if you sign in again on this same phone.';
  }

  @override
  String get stay => 'Stay here';

  @override
  String oldBatch(Object date) {
    return 'This batch is from $date, not today. If today\'s distribution has started, sync before serving, or families will show as already served.';
  }

  @override
  String overAllocation(Object count) {
    return 'More was served than this point\'s share. Extra: $count portions. Check with the kitchen manager.';
  }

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
  String get errorNetwork => 'Can\'t reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden =>
      'You don\'t have access. Please use the web dashboard';

  @override
  String get offlineBanner =>
      'No internet. Scanning works; claims are saved on the device and uploaded automatically';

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
  String get choosePoint => 'Choose your distribution point';

  @override
  String get choosePointHint =>
      'The point\'s households are stored on the device so scanning works offline.';

  @override
  String get noPoints =>
      'No points are assigned to you. Ask the kitchen manager.';

  @override
  String get changePoint => 'Change point';

  @override
  String householdsCount(Object count) {
    return '$count households';
  }

  @override
  String get home => 'Distribution';

  @override
  String get scan => 'Scan card';

  @override
  String get manualSearch => 'Manual search';

  @override
  String get queue => 'Sync queue';

  @override
  String get noBatch => 'No batch is open for distribution';

  @override
  String get noBatchHint =>
      'When the kitchen manager starts distributing, the batch appears here. Pull to refresh.';

  @override
  String get allocation => 'Allocated';

  @override
  String get distributed => 'Distributed';

  @override
  String get remaining => 'Remaining';

  @override
  String get sessionCount => 'Claims this session';

  @override
  String sessionPortions(Object count) {
    return '$count portions';
  }

  @override
  String scanAccepted(Object portions) {
    return 'Gets $portions portions';
  }

  @override
  String scanAlready(Object time) {
    return 'Already received at $time';
  }

  @override
  String get scanSuspended => 'Household suspended, do not serve';

  @override
  String get scanUnknown => 'Unknown card for this point';

  @override
  String get scanNoBatch => 'No open batch';

  @override
  String get searchHint => 'Name or card number';

  @override
  String get searchEmpty => 'No results';

  @override
  String confirmClaim(Object name) {
    return 'Serve $name?';
  }

  @override
  String membersCount(Object count) {
    return '$count members';
  }

  @override
  String cardNo(Object number) {
    return 'Card $number';
  }

  @override
  String get queueEmpty => 'All claims uploaded';

  @override
  String get statusPending => 'Waiting to upload';

  @override
  String get statusConflict => 'Conflict, a manager will review';

  @override
  String get statusRejected => 'Rejected by server';

  @override
  String conflictNote(Object time) {
    return 'Another device recorded this household at $time';
  }

  @override
  String get cameraError =>
      'Camera unavailable. Allow camera access in settings, or use manual search.';

  @override
  String get torch => 'Torch';

  @override
  String get specialNeeds => 'Special needs';

  @override
  String get noHouseholds =>
      'This point\'s households are not downloaded yet. Go online and tap sync.';

  @override
  String get donorHome => 'What you funded';

  @override
  String get cashTotal => 'Your cash donations';

  @override
  String get donationsCount => 'Donations';

  @override
  String get fundedBatches => 'Batches funded';

  @override
  String get reports => 'Reports';

  @override
  String get noReports => 'No published reports yet';

  @override
  String get personalReport => 'Your personal report';

  @override
  String period(Object from, Object to) {
    return '$from to $to';
  }

  @override
  String get portionsCooked => 'portions cooked';

  @override
  String get portionsDistributed => 'portions distributed';

  @override
  String get householdsServed => 'households served';

  @override
  String get cookingDays => 'cooking days';

  @override
  String get pointsCount => 'distribution points';

  @override
  String get costPerPortion => 'Cost per portion';

  @override
  String get copyLink => 'Copy report link';

  @override
  String get linkCopied => 'Link copied';

  @override
  String get privacyNote =>
      'Reports never show beneficiaries\' names or numbers, to protect their dignity.';
}
