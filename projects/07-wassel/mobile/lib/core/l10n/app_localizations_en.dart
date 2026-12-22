// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Wassel';

  @override
  String get tagline => 'Driver app, delivered on time, cash that adds up';

  @override
  String get login => 'Sign in';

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
  String get logout => 'Sign out';

  @override
  String logoutUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count changes have',
      one: '1 change has',
    );
    return '$_temp0 not reached the company yet. If you sign out now they are deleted from this device and cannot be recovered.';
  }

  @override
  String get logoutStay => 'Stay until sent';

  @override
  String get logoutAnyway => 'Sign out and delete';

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
  String get errorNetwork => 'Cannot reach the server. Check your connection.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden => 'You are not allowed to do this';

  @override
  String get onlyDrivers =>
      'This app is for drivers. Merchants and dispatchers use the web dashboard.';

  @override
  String get offlineBanner =>
      'Offline, your changes are saved on the device and sent automatically';

  @override
  String pendingSync(int count) {
    return '$count waiting to be sent';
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
  String get tabOrders => 'My orders';

  @override
  String get tabCustody => 'My cash';

  @override
  String get tabHistory => 'History';

  @override
  String get available => 'I\'m available';

  @override
  String get availableOn => 'Available for orders';

  @override
  String get availableOff => 'Offline, no new orders';

  @override
  String get trackingOn => 'Sharing location, an order is on the way';

  @override
  String get trackingOffHint =>
      'Your location is shared only while delivering an order';

  @override
  String get locationDenied =>
      'Turn on location so the customer can see where you are';

  @override
  String get noOrders => 'No orders with you right now';

  @override
  String get noOrdersHint =>
      'Orders the dispatcher assigns to you appear here.';

  @override
  String get toCollect => 'Collect from customer';

  @override
  String get prepaid => 'Prepaid, nothing to collect';

  @override
  String feeIncluded(String fee) {
    return 'includes delivery fee $fee';
  }

  @override
  String get statusNew => 'New';

  @override
  String get statusAssigned => 'Assigned to you';

  @override
  String get statusPickedUp => 'Picked up';

  @override
  String get statusOnTheWay => 'On the way';

  @override
  String get statusDelivered => 'Delivered';

  @override
  String get statusFailed => 'Failed';

  @override
  String get statusReturned => 'Returned';

  @override
  String get actionPickUp => 'I picked it up from the store';

  @override
  String get actionStart => 'I\'m heading to the customer';

  @override
  String get actionDeliver => 'Delivered';

  @override
  String get actionFail => 'Could not deliver';

  @override
  String get callCustomer => 'Call customer';

  @override
  String get callMerchant => 'Call store';

  @override
  String get openMaps => 'Open the pin in maps';

  @override
  String get noPin => 'No pin, follow the description';

  @override
  String get pickupFrom => 'Pick up from';

  @override
  String get deliverTo => 'Deliver to';

  @override
  String get notes => 'Notes';

  @override
  String get customer => 'Customer';

  @override
  String get address => 'Address';

  @override
  String previousAttempts(int n) {
    return 'Previous failed attempts: $n';
  }

  @override
  String get timeline => 'Order history';

  @override
  String get waitingSync => 'Waiting to send';

  @override
  String get proofTitle => 'Proof of delivery';

  @override
  String get takePhoto => 'Take a photo at delivery';

  @override
  String get retakePhoto => 'Retake';

  @override
  String get photoHint =>
      'The photo is optional if the camera is not available';

  @override
  String get recipientName => 'Received by';

  @override
  String get collectedAmount => 'Cash collected (₪)';

  @override
  String expectedAmount(String amount) {
    return 'Expected: $amount';
  }

  @override
  String get differentAmountNote =>
      'The amount differs from the expected one, explain why';

  @override
  String get note => 'Note';

  @override
  String get confirmDelivery => 'Confirm delivery';

  @override
  String get invalidAmount => 'Invalid amount';

  @override
  String get failTitle => 'Why couldn\'t you deliver?';

  @override
  String get reason_no_answer => 'Customer not answering';

  @override
  String get reason_wrong_address => 'Wrong address';

  @override
  String get reason_refused => 'Customer refused';

  @override
  String get reason_postponed => 'Asked to postpone';

  @override
  String get reason_not_enough_cash => 'Not enough cash';

  @override
  String get reason_other => 'Other reason';

  @override
  String get failNoteRequired => 'Write the reason';

  @override
  String get secondAttemptWarning =>
      'This is the second attempt, the order will go back to the store automatically.';

  @override
  String get confirmFail => 'Record failure';

  @override
  String get savedOffline =>
      'Saved on the device, will be sent when you are back online';

  @override
  String get done => 'Done';

  @override
  String get custodyTitle => 'My cash today';

  @override
  String get cashOnHand => 'Cash with you';

  @override
  String get commission => 'Your commission';

  @override
  String get toHandOver => 'Hand over';

  @override
  String get toHandOverHint => 'Cash collected minus your commission';

  @override
  String get companyPaysYou => 'The company pays you';

  @override
  String get companyPaysYouHint =>
      'Your commission is more than the cash you hold';

  @override
  String unsentCash(String amount) {
    return 'You also hold $amount from deliveries not sent yet. Send them before handing the cash over.';
  }

  @override
  String openSince(String date) {
    return 'Open since $date';
  }

  @override
  String get custodyOrders => 'Orders in this custody';

  @override
  String get closedToday => 'Handed over today';

  @override
  String get received => 'Received';

  @override
  String get difference => 'Difference';

  @override
  String get noCustody => 'No cash in your custody right now';

  @override
  String get custodyCachedNote => 'Last known numbers, go online to refresh';

  @override
  String get settlementsTab => 'Settlements';

  @override
  String get ordersTab => 'Finished orders';

  @override
  String get noHistory => 'No history yet';

  @override
  String ordersCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n orders',
      one: '1 order',
    );
    return '$_temp0';
  }

  @override
  String get problemsTitle => 'Changes the server refused';

  @override
  String get problemsHint =>
      'Check them with the dispatcher, then you can hide them.';

  @override
  String ordersWithYou(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n orders with you',
      one: '1 order with you',
    );
    return '$_temp0';
  }

  @override
  String collectTotal(String amount) {
    return 'Collect $amount from customers';
  }

  @override
  String get openMapsShort => 'Map';

  @override
  String get matched => 'Matches';

  @override
  String get account => 'Account';

  @override
  String get dismiss => 'Hide';

  @override
  String get trackingNotificationTitle => 'Wassel';

  @override
  String get trackingNotificationText =>
      'Sharing your location only while delivering an order';
}
