// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Liyaqa';

  @override
  String get tagline => 'Every visit adds a plate.';

  @override
  String get login => 'Log in';

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'Password';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Invalid phone number';

  @override
  String get logout => 'Log out';

  @override
  String logoutConfirm(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count check-ins are not uploaded yet',
      one: '1 check-in is not uploaded yet',
    );
    return '$_temp0. They stay on this device and are uploaded when you sign in here again.';
  }

  @override
  String get stay => 'Stay';

  @override
  String get uploadingFirst => 'Uploading check-ins first...';

  @override
  String get syncHeld => 'Uploaded when its user signs in';

  @override
  String get notMarkedYet => 'Not marked yet';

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
  String get close => 'Close';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork => 'Can\'t reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please log in again';

  @override
  String get errorForbidden => 'You don\'t have permission for this';

  @override
  String get unsupportedRole =>
      'This account doesn\'t use the app. Open the web dashboard.';

  @override
  String get offlineBanner =>
      'Offline. Scanning works; check-ins are saved and uploaded automatically.';

  @override
  String get offlineCached => 'Offline. This is the last saved copy.';

  @override
  String pendingSync(int count) {
    return '$count waiting to upload';
  }

  @override
  String get syncNow => 'Sync now';

  @override
  String lastSync(String time) {
    return 'Last sync: $time';
  }

  @override
  String get neverSynced => 'Never synced';

  @override
  String daysCount(int count) {
    return '$count days';
  }

  @override
  String get myCard => 'My card';

  @override
  String get classes => 'Classes';

  @override
  String get myBookings => 'My bookings';

  @override
  String get myProgress => 'Progress';

  @override
  String get showAtDoor => 'Show this code at reception';

  @override
  String membershipNo(String no) {
    return 'Membership no. $no';
  }

  @override
  String daysLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days left',
      one: '1 day left',
    );
    return '$_temp0';
  }

  @override
  String validUntil(String date) {
    return 'Valid until $date';
  }

  @override
  String startsOn(String date) {
    return 'Starts on $date';
  }

  @override
  String get noSubscription => 'No subscription. Please visit reception.';

  @override
  String get frozenUntil => 'Frozen. The days are added to your end date.';

  @override
  String freezeUsed(int used, int max) {
    return 'Freeze: $used of $max days';
  }

  @override
  String get credits => 'Class credits';

  @override
  String creditsLeft(int left, int limit) {
    return '$left of $limit';
  }

  @override
  String get unlimited => 'Unlimited';

  @override
  String balanceDue(String amount) {
    return 'Balance due: $amount';
  }

  @override
  String get doorNow => 'Entry now';

  @override
  String get statusActive => 'Active';

  @override
  String get statusFrozen => 'Frozen';

  @override
  String get statusExpired => 'Expired';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get book => 'Book';

  @override
  String get booked => 'Booked';

  @override
  String get full => 'Full';

  @override
  String get cancelledSession => 'Cancelled';

  @override
  String seatsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count seats left',
      one: '1 seat left',
    );
    return '$_temp0';
  }

  @override
  String get cancelBooking => 'Cancel booking';

  @override
  String get cancelBookingHint =>
      'Cancelling at least 2 hours before returns the class credit.';

  @override
  String get bookingDone => 'Booked';

  @override
  String get bookingCancelled => 'Booking cancelled';

  @override
  String get creditRefunded => 'Class credit returned';

  @override
  String get creditNotRefunded => 'Late cancellation: credit not returned';

  @override
  String get noClasses => 'No classes on these days';

  @override
  String get noBookings => 'No upcoming bookings';

  @override
  String get upcoming => 'Upcoming';

  @override
  String get past => 'Past';

  @override
  String get bookingStatusBooked => 'Booked';

  @override
  String get bookingStatusCancelled => 'Cancelled';

  @override
  String get bookingStatusAttended => 'Attended';

  @override
  String get bookingStatusNoShow => 'No-show';

  @override
  String get weight => 'Weight';

  @override
  String get bodyFat => 'Body fat';

  @override
  String kg(String value) {
    return '$value kg';
  }

  @override
  String get noMeasurements =>
      'No measurements yet. Your trainer records them.';

  @override
  String get workoutPlan => 'My plan';

  @override
  String get noPlan => 'No plan yet. Ask your trainer.';

  @override
  String setsReps(int sets, String reps) {
    return '$sets × $reps';
  }

  @override
  String restSec(int sec) {
    return 'Rest ${sec}s';
  }

  @override
  String get visitsThisMonth => 'Visits this month';

  @override
  String get totalVisits => 'All visits';

  @override
  String byTrainer(String name) {
    return 'By $name';
  }

  @override
  String get door => 'Door';

  @override
  String get scan => 'Scan card';

  @override
  String get manualSearch => 'Manual search';

  @override
  String get queue => 'Sync queue';

  @override
  String get chooseSection => 'Choose this door\'s section';

  @override
  String get chooseSectionHint =>
      'Members\' section and opening hours are checked against this. Sync at least once first.';

  @override
  String get noSections => 'No sections on this device. Tap sync.';

  @override
  String get changeSection => 'Change section';

  @override
  String membersOnDevice(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count members on this device',
      one: '1 member on this device',
    );
    return '$_temp0';
  }

  @override
  String get todayVisits => 'Visits today';

  @override
  String get todayDenied => 'Denied';

  @override
  String get recentScans => 'Recent attempts';

  @override
  String welcomeDaysLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Welcome, $count days left',
      one: 'Welcome, 1 day left',
    );
    return '$_temp0';
  }

  @override
  String get alreadyIn => 'Already in today';

  @override
  String get reasonUnknownCard => 'Unknown card';

  @override
  String get reasonInactiveMember => 'Membership suspended';

  @override
  String get reasonNoSubscription => 'No subscription';

  @override
  String get reasonNotStarted => 'Subscription not started';

  @override
  String get reasonExpired => 'Subscription expired';

  @override
  String get reasonFrozen => 'Subscription frozen';

  @override
  String get reasonCancelled => 'Subscription cancelled';

  @override
  String get reasonWrongSection => 'Not this member\'s section';

  @override
  String get reasonOutsideHours => 'Outside section hours';

  @override
  String endedOn(String date) {
    return 'Ended on $date';
  }

  @override
  String endsOn(String date) {
    return 'Ends on $date';
  }

  @override
  String get torch => 'Torch';

  @override
  String get cameraError =>
      'Camera unavailable. Allow access or use manual search.';

  @override
  String get searchHint => 'Name, phone or membership no.';

  @override
  String get checkIn => 'Check in';

  @override
  String get noResults => 'No results';

  @override
  String get queueEmpty => 'Every check-in is uploaded';

  @override
  String get syncPending => 'Waiting';

  @override
  String get syncError => 'Refused by server';

  @override
  String get syncMismatch => 'Server decided differently';

  @override
  String serverSays(String result) {
    return 'Server: $result';
  }

  @override
  String get allowed => 'Allowed';

  @override
  String get denied => 'Denied';

  @override
  String get myTrainees => 'My trainees';

  @override
  String get mySessions => 'My sessions';

  @override
  String get noTrainees => 'No trainees assigned to you';

  @override
  String lastMeasurement(String date) {
    return 'Last measurement: $date';
  }

  @override
  String get noMeasurementShort => 'No measurement';

  @override
  String get addMeasurement => 'Add measurement';

  @override
  String get editPlan => 'Edit plan';

  @override
  String get healthNotes => 'Health notes';

  @override
  String get measuredOn => 'Date';

  @override
  String get notes => 'Notes';

  @override
  String get chest => 'Chest';

  @override
  String get waist => 'Waist';

  @override
  String get hips => 'Hips';

  @override
  String get arm => 'Arm';

  @override
  String get thigh => 'Thigh';

  @override
  String get circumferences => 'Circumferences (cm)';

  @override
  String get invalidNumber => 'Invalid number';

  @override
  String get saved => 'Saved';

  @override
  String get planTitle => 'Plan title';

  @override
  String get addDay => 'Add day';

  @override
  String get addExercise => 'Add exercise';

  @override
  String get dayName => 'Day name';

  @override
  String get exercise => 'Exercise';

  @override
  String get sets => 'Sets';

  @override
  String get reps => 'Reps';

  @override
  String get rest => 'Rest (s)';

  @override
  String get remove => 'Remove';

  @override
  String dayN(int n) {
    return 'Day $n';
  }

  @override
  String get noSessionsToday => 'You have no sessions that day';

  @override
  String get attendance => 'Attendance';

  @override
  String get saveAttendance => 'Save attendance';

  @override
  String bookedCount(int booked, int capacity) {
    return '$booked of $capacity booked';
  }

  @override
  String get previousDay => 'Previous day';

  @override
  String get nextDay => 'Next day';

  @override
  String get today => 'Today';

  @override
  String nOfAll(int n, int all) {
    return '$n of $all';
  }

  @override
  String get freezeDays => 'Freeze days';

  @override
  String visitsMonth(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count visits this month',
      one: '1 visit this month',
      zero: 'No visits this month',
    );
    return '$_temp0';
  }

  @override
  String enteredToday(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count members came in today',
      one: '1 member came in today',
      zero: 'Nobody has come in yet',
    );
    return '$_temp0';
  }

  @override
  String refusedToday(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count turned away',
      zero: 'nobody turned away',
    );
    return '$_temp0';
  }

  @override
  String get previousWeek => 'Previous week';

  @override
  String get nextWeek => 'Next week';

  @override
  String get showPassword => 'Show password';

  @override
  String get noCurrent => 'No current subscription';

  @override
  String get measurements => 'Measurements';

  @override
  String get traineePlan => 'Workout plan';
}
