// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Muwalledi';

  @override
  String get tagline => 'Photo-proof readings, fair bills, paperless collection';

  @override
  String get login => 'Sign in';

  @override
  String get phone => 'Mobile number';

  @override
  String get password => 'Password';

  @override
  String get required => 'This field is required';

  @override
  String get invalidPhone => 'Invalid mobile number';

  @override
  String get sessionExpired => 'Session expired, please sign in again';

  @override
  String get payTooMuch => 'More than the balance';

  @override
  String payTooMuchBody(String balance, String amount, String extra) {
    return 'The balance is $balance and the amount is $amount. The extra $extra stays as the subscriber\'s credit. Did you really receive this amount?';
  }

  @override
  String get payTooMuchYes => 'Yes, I received it';

  @override
  String get payTooMuchEdit => 'Change the amount';

  @override
  String get unsentTitle => 'Some work is not sent yet';

  @override
  String unsentBody(int n) {
    return '$n readings and payments are stored on this phone only. If you sign out now they are deleted for good. Connect and sync first.';
  }

  @override
  String get stay => 'Stay and sync';

  @override
  String get logoutAnyway => 'Sign out and delete';

  @override
  String otherUserUnsent(int n, String name) {
    return 'This phone holds $n unsent items recorded by $name. $name must sign in and sync first.';
  }

  @override
  String dayClosedState(String handed, String diff) {
    return 'Day closed: you handed over $handed, $diff';
  }

  @override
  String get dayConfirmed => 'The accountant confirmed this settlement';

  @override
  String get reversedByOwner => 'Cancelled by the office';

  @override
  String get balanceNow => 'Balance now';

  @override
  String get logout => 'Sign out';

  @override
  String get retry => 'Retry';

  @override
  String get errorNetwork => 'Cannot reach the server';

  @override
  String get errorUnauthorized => 'Session expired';

  @override
  String get errorForbidden => 'This account does not use the app. The owner and accountant use the dashboard.';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get offlineBanner => 'You are offline — what you record is saved and sent when back online';

  @override
  String get syncNow => 'Sync now';

  @override
  String pendingSync(int count) {
    return '$count waiting to be sent';
  }

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'Synced',
      'running': 'Sync in progress',
      'offline': 'Offline — will retry',
      'other': 'Sync failed',
    });
    return '$_temp0';
  }

  @override
  String get tabRoute => 'My route';

  @override
  String get tabOrders => 'Orders';

  @override
  String get tabDay => 'Today';

  @override
  String get tabMore => 'More';

  @override
  String get tabAccount => 'Balance';

  @override
  String get tabBills => 'My bills';

  @override
  String get tabReadings => 'My readings';

  @override
  String get tabSchedule => 'Schedule';

  @override
  String get searchRoute => 'Search name, number or meter';

  @override
  String get allLines => 'All lines';

  @override
  String get notReadOnly => 'Not read this week';

  @override
  String get routeEmpty => 'No subscribers on your lines yet. Pull down to sync.';

  @override
  String get noResults => 'No results';

  @override
  String get readThisWeek => 'Read this week';

  @override
  String get balance => 'Balance';

  @override
  String get credit => 'Credit';

  @override
  String get lastReading => 'Last reading';

  @override
  String get noReading => 'No reading yet';

  @override
  String get meter => 'Meter';

  @override
  String get line => 'Line';

  @override
  String get address => 'Address';

  @override
  String amperes(int n) {
    return '$n A';
  }

  @override
  String billingType(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {'metered': 'Metered', 'ampere': 'Ampere', 'flat': 'Flat', 'other': '-'});
    return '$_temp0';
  }

  @override
  String status(String status) {
    String _temp0 = intl.Intl.selectLogic(status, {
      'active': 'Active',
      'suspended': 'Suspended',
      'disconnected': 'Disconnected',
      'closed': 'Closed',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String openBills(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n open bills', one: '1 open bill');
    return '$_temp0';
  }

  @override
  String pendingOrderBadge(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {'disconnect': 'Disconnect order', 'reconnect': 'Reconnect order', 'other': 'Order'});
    return '$_temp0';
  }

  @override
  String get takeReading => 'Take reading';

  @override
  String get collectPayment => 'Collect payment';

  @override
  String get call => 'Call';

  @override
  String get readingTitle => 'Meter reading';

  @override
  String get readingValue => 'Reading (kWh)';

  @override
  String previousValue(String v) {
    return 'Previous: $v';
  }

  @override
  String consumptionPreview(int n) {
    return 'Consumption: $n kWh';
  }

  @override
  String get takePhoto => 'Photograph the meter';

  @override
  String get retakePhoto => 'Retake photo';

  @override
  String get photoRequired => 'A meter photo is required before saving';

  @override
  String readingLower(String v) {
    return 'Lower than the previous reading ($v). If the meter wrapped or was replaced, tell the owner.';
  }

  @override
  String get readingHighHint => 'Consumption is much higher than usual — double-check the number and photo';

  @override
  String get readingZeroHint => 'No consumption since the previous reading';

  @override
  String get save => 'Save';

  @override
  String get readingSaved => 'Reading saved; it will be sent with the photo';

  @override
  String get noMeter => 'This subscriber has no active meter';

  @override
  String get paymentTitle => 'Collect payment';

  @override
  String get amount => 'Amount';

  @override
  String get invalidAmount => 'Invalid amount';

  @override
  String get method => 'Payment method';

  @override
  String methodName(String m) {
    String _temp0 = intl.Intl.selectLogic(m, {'cash': 'Cash', 'transfer': 'Transfer', 'wallet': 'Wallet', 'other': '-'});
    return '$_temp0';
  }

  @override
  String get reference => 'Transfer / reference no.';

  @override
  String get payFull => 'Full balance';

  @override
  String get confirmPayment => 'Confirm payment';

  @override
  String get receiptTitle => 'Receipt';

  @override
  String get receiptPending => 'The receipt number is issued after sync';

  @override
  String receiptNo(String no) {
    return 'Receipt no.: $no';
  }

  @override
  String balanceAfter(String v) {
    return 'Balance after payment: $v';
  }

  @override
  String get shareWhatsapp => 'WhatsApp';

  @override
  String get sharePdf => 'Share PDF';

  @override
  String get pdfAfterSync => 'PDF available after sync';

  @override
  String whatsappReceipt(String account, String amount, String name, String receipt) {
    return 'Hello $name\nWe received your payment $amount — account $account.\n$receipt\n— Muwalledi';
  }

  @override
  String get done => 'Done';

  @override
  String get ordersEmpty => 'No disconnect or reconnect orders for you';

  @override
  String orderType(String type) {
    String _temp0 = intl.Intl.selectLogic(type, {'disconnect': 'Disconnect', 'reconnect': 'Reconnect', 'other': 'Order'});
    return '$_temp0';
  }

  @override
  String get markDone => 'Mark done';

  @override
  String get doneWaitingSync => 'Done — waiting for sync';

  @override
  String confirmOrder(String name, String type) {
    return 'Confirm $type for $name?';
  }

  @override
  String get notes => 'Notes';

  @override
  String get cancel => 'Cancel';

  @override
  String get dayTitle => 'Close the day';

  @override
  String get cashToday => 'Cash collected today (this device)';

  @override
  String paymentsToday(int n) {
    return '$n cash payments';
  }

  @override
  String serverCash(String v) {
    return 'According to the server: $v';
  }

  @override
  String get handedOver => 'Amount handed over';

  @override
  String difference(String v) {
    return 'Difference: $v';
  }

  @override
  String get closeDay => 'Close the day and send';

  @override
  String get dayClosed => 'Day settlement sent (the accountant confirms it)';

  @override
  String get todayPayments => 'Today\'s payments';

  @override
  String get syncTitle => 'Sync queue';

  @override
  String lastSync(String t) {
    return 'Last sync: $t';
  }

  @override
  String get neverSynced => 'Not synced yet';

  @override
  String get queueEmpty => 'Nothing waiting to be sent';

  @override
  String get problems => 'Items refused by the server or failing';

  @override
  String kind(String k) {
    String _temp0 = intl.Intl.selectLogic(k, {
      'reading': 'Reading',
      'photo': 'Meter photo',
      'payment': 'Payment',
      'order_done': 'Order done',
      'session_close': 'Day close',
      'other': 'Item',
    });
    return '$_temp0';
  }

  @override
  String get retryItem => 'Send again';

  @override
  String get settings => 'Settings';

  @override
  String get language => 'Language';

  @override
  String get theme => 'Theme';

  @override
  String get themeSystem => 'System';

  @override
  String get themeLight => 'Light';

  @override
  String get themeDark => 'Dark';

  @override
  String myLines(String lines) {
    return 'My lines: $lines';
  }

  @override
  String get accountTitle => 'My account';

  @override
  String get youOwe => 'You owe';

  @override
  String get youHaveCredit => 'Your credit';

  @override
  String get lastBill => 'Last bill';

  @override
  String period(String from, String to) {
    return 'Period $from — $to';
  }

  @override
  String consumptionKwh(int n) {
    return '$n kWh';
  }

  @override
  String dueDate(String d) {
    return 'Due $d';
  }

  @override
  String billStatus(String s) {
    String _temp0 = intl.Intl.selectLogic(s, {'unpaid': 'Unpaid', 'partial': 'Partially paid', 'paid': 'Paid', 'other': '-'});
    return '$_temp0';
  }

  @override
  String get billsEmpty => 'No bills yet';

  @override
  String get readingsEmpty => 'No readings yet';

  @override
  String flag(String f) {
    String _temp0 = intl.Intl.selectLogic(f, {
      'anomaly_high': 'High consumption — under review',
      'anomaly_zero': 'Zero consumption',
      'rollover': 'Meter rollover',
      'other': '',
    });
    return '$_temp0';
  }

  @override
  String get viewPhoto => 'Meter photo';

  @override
  String get noPhoto => 'Photo not uploaded yet';

  @override
  String operatingHours(String source) {
    return 'Operating hours — $source';
  }

  @override
  String get announcements => 'Notices and outages';

  @override
  String get noAnnouncements => 'No notices right now';

  @override
  String get noSchedule => 'No operating schedule set';

  @override
  String get everyDay => 'Every day';

  @override
  String days(String d) {
    String _temp0 = intl.Intl.selectLogic(d, {
      '0': 'Sun',
      '1': 'Mon',
      '2': 'Tue',
      '3': 'Wed',
      '4': 'Thu',
      '5': 'Fri',
      '6': 'Sat',
      'other': '',
    });
    return '$_temp0';
  }

  @override
  String get billPdf => 'Bill PDF';

  @override
  String get powerOn => 'Electricity is on';

  @override
  String get powerOff => 'Electricity is off now';

  @override
  String powerUntil(String t) {
    return 'Until $t, per the schedule';
  }

  @override
  String powerNext(String t) {
    return 'Starts $t, per the schedule';
  }

  @override
  String get powerLineOff => 'Your line is disconnected';

  @override
  String get payFirst => 'See your collector or the office to reconnect.';

  @override
  String readProgress(int done, int all) {
    return '$done of $all';
  }

  @override
  String get date => 'Date';

  @override
  String get tomorrow => 'tomorrow';

  @override
  String get subscriberNo => 'Account no.';

  @override
  String get subscription => 'Subscription';

  @override
  String get state => 'Status';

  @override
  String get source => 'Source';

  @override
  String get lastPaymentTitle => 'Last payment';

  @override
  String get syncProblemsNone => 'Everything you recorded was sent';

  @override
  String get listSeparator => ', ';

  @override
  String get owes => 'Owes';

  @override
  String get inCredit => 'In credit';

  @override
  String get settled => 'Settled';

  @override
  String get showPassword => 'Show password';

  @override
  String get hidePassword => 'Hide password';

  @override
  String get receiptSent => 'The payment reached the server';

  @override
  String get scheduleFailed => 'The electricity schedule did not load';

  @override
  String outageUntil(String t) {
    return 'Announced outage until $t';
  }

  @override
  String get outageOpen => 'Announced outage, no end time given';

  @override
  String bandHours(String hours) {
    return 'Running hours today: $hours.';
  }

  @override
  String bandSpan(String from, String to) {
    return '$from to $to';
  }

  @override
  String get bandNone => 'No running hours today.';

  @override
  String get bandOn => 'Electricity is on now.';

  @override
  String get bandOff => 'Electricity is off now.';
}
