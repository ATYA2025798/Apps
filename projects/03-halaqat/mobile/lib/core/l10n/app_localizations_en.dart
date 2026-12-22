// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Halaqat';

  @override
  String get tagline => 'Memorization you can see, review you never miss';

  @override
  String get login => 'Sign in';

  @override
  String get phone => 'Mobile number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'Password';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Invalid mobile number';

  @override
  String get logout => 'Sign out';

  @override
  String logoutUnsent(int count) {
    return 'Attendance and recitations not uploaded yet: $count. If you sign out they stay on this phone and are only uploaded when you sign in with your account again.';
  }

  @override
  String get stay => 'Stay';

  @override
  String get callParent => 'Call the parent';

  @override
  String get callCenter => 'Call the center';

  @override
  String ayahNumber(int count) {
    return 'Ayah number (1 to $count)';
  }

  @override
  String ayahNumberWrong(int count) {
    return 'Enter a number from 1 to $count';
  }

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
  String get errorNetwork => 'Cannot reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden =>
      'This account uses the web dashboard, or you lack permission';

  @override
  String get offlineBanner =>
      'Offline, attendance and recitations are saved on the device and uploaded automatically';

  @override
  String get staleData => 'Saved copy on this device, may not be the latest';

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
  String get neverSynced => 'Not synced yet';

  @override
  String get about => 'About';

  @override
  String get attribution =>
      'Surah and page data: Tanzil Quran Metadata (tanzil.net), CC BY 3.0. Fonts: Amiri and IBM Plex Sans Arabic (OFL).';

  @override
  String get myCircle => 'My circle';

  @override
  String get queue => 'Sync queue';

  @override
  String get noCircle =>
      'No circle is assigned to you. Contact your center manager.';

  @override
  String get present => 'Present';

  @override
  String get absent => 'Absent';

  @override
  String get late => 'Late';

  @override
  String get excused => 'Excused';

  @override
  String unmarkedN(int count) {
    return 'Unmarked $count';
  }

  @override
  String get markRestPresent => 'Mark the rest present';

  @override
  String memorizedN(int count) {
    return '$count pages memorized';
  }

  @override
  String get lastRecitation => 'Last';

  @override
  String dueN(int count) {
    return '$count due';
  }

  @override
  String weakN(int count) {
    return '$count weak';
  }

  @override
  String get notifyParentWhatsapp => 'Tell the parent on WhatsApp';

  @override
  String get statusPending => 'Waiting to upload';

  @override
  String get statusRejected => 'Refused by the server';

  @override
  String get student => 'Student';

  @override
  String get tabMap => 'Map';

  @override
  String get tabWird => 'Today\'s review';

  @override
  String get tabHistory => 'History';

  @override
  String get tabAttendance => 'Attendance';

  @override
  String get recordRecitation => 'Record recitation';

  @override
  String recitationFor(String name) {
    return 'Recitation: $name';
  }

  @override
  String get statusMemorized => 'Memorized';

  @override
  String get statusReviewDue => 'Review due';

  @override
  String get statusWeak => 'Weak';

  @override
  String get statusNone => 'Not memorized';

  @override
  String mapOverviewLabel(int count) {
    return 'Mushaf map: $count of 604 pages memorized';
  }

  @override
  String knowsPages(int count) {
    return 'Knows $count of 604 pages';
  }

  @override
  String get shelfHint =>
      'A volume stands as high as its memorised share. Gold is due for review.';

  @override
  String juzN(int juz) {
    return 'Juz $juz';
  }

  @override
  String pageN(int page) {
    return 'Page $page';
  }

  @override
  String pagesRange(int from, int to) {
    return 'Pages $from–$to';
  }

  @override
  String pageStatusLabel(int page, String status) {
    return 'Page $page: $status';
  }

  @override
  String get wirdEmpty => 'Nothing is due for review today';

  @override
  String wirdSummary(int count, int total) {
    return '$count pages today ($total due in total)';
  }

  @override
  String get wirdHint => 'Oldest due first; weak pages first on ties.';

  @override
  String get historyEmpty => 'No recitations yet';

  @override
  String get attendanceEmpty => 'No attendance yet';

  @override
  String get localRecitation => 'Recitation saved on this device';

  @override
  String mistakesN(int count) {
    return '$count mistakes';
  }

  @override
  String gradeOf(int grade) {
    return 'Grade $grade of 5';
  }

  @override
  String get typeNew => 'New';

  @override
  String get typeNear => 'Recent review';

  @override
  String get typeFar => 'Older review';

  @override
  String get from => 'From';

  @override
  String get to => 'To';

  @override
  String get wholeSurah => 'Whole surah';

  @override
  String get invalidRange =>
      'Invalid range: the start must come before the end';

  @override
  String coversPage(int page) {
    return 'Covers page $page';
  }

  @override
  String coversPages(int from, int to, int count) {
    return 'Covers pages $from–$to ($count pages)';
  }

  @override
  String get grade => 'Grade';

  @override
  String get gradeRequired => 'Choose a grade';

  @override
  String gradeHint(String grade) {
    String _temp0 = intl.Intl.selectLogic(grade, {
      '5': 'Excellent, review in 14 days',
      '4': 'Very good, review in 7 days',
      '3': 'Good, review in 3 days',
      'other': 'Weak, review tomorrow, pages marked weak',
    });
    return '$_temp0';
  }

  @override
  String get mistakes => 'Mistakes';

  @override
  String get decrease => 'Decrease';

  @override
  String get increase => 'Increase';

  @override
  String get note => 'Note (optional)';

  @override
  String get recitationSaved =>
      'Recitation saved; it will upload automatically';

  @override
  String ayahOf(int count) {
    return 'of $count';
  }

  @override
  String get searchSurah => 'Search surah by name or number';

  @override
  String surahMeta(int ayahs, int page) {
    return '$ayahs ayahs, starts p. $page';
  }

  @override
  String get queueEmpty => 'Everything is uploaded';

  @override
  String queueAttendance(String status, String date) {
    return 'Attendance ($status), $date';
  }

  @override
  String queueRecitation(String date) {
    return 'Recitation, $date';
  }

  @override
  String attempts(int count) {
    return 'Attempts: $count';
  }

  @override
  String get discard => 'Remove from device';

  @override
  String get myChildren => 'My children';

  @override
  String get noChildren =>
      'No children are linked to your account. Contact the center.';

  @override
  String memorizedOfTotal(int count) {
    return '$count of 604 pages';
  }

  @override
  String get notifications => 'Notifications';

  @override
  String get noNotifications => 'No notifications';

  @override
  String get markAllRead => 'Mark all read';
}
