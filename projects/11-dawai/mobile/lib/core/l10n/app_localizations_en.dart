// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Dawai';

  @override
  String get tagline => 'Your medicine is closer than you think';

  @override
  String get actAccept => 'Accept & reserve';

  @override
  String get actCancel => 'Cancel request';

  @override
  String get actReceive => 'Received';

  @override
  String get actReject => 'Reject';

  @override
  String get actShip => 'Shipped';

  @override
  String get alertCreated => 'We will notify you when it is available near you';

  @override
  String get alternatives => 'Alternatives';

  @override
  String get alternativesHint =>
      'Same active ingredient and strength. Ask the pharmacist before switching.';

  @override
  String get anywhere => 'Any pharmacy';

  @override
  String get arabic => 'العربية';

  @override
  String get english => 'English';

  @override
  String get available => 'Available';

  @override
  String get limited => 'Limited quantity';

  @override
  String get notAvailable => 'Not available';

  @override
  String get back => 'Back';

  @override
  String barcodeUnknown(String code) {
    return 'Barcode $code is not in the catalogue';
  }

  @override
  String get batch => 'Batch';

  @override
  String get batchNo => 'Batch number';

  @override
  String batchesCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n batches',
      one: '1 batch',
    );
    return '$_temp0';
  }

  @override
  String get board => 'Board';

  @override
  String get myOffers => 'My offers';

  @override
  String get requests => 'Requests';

  @override
  String get call => 'Call';

  @override
  String get map => 'Map';

  @override
  String get cameraError =>
      'Cannot open the camera. Allow camera access in settings.';

  @override
  String get cancel => 'Cancel';

  @override
  String get checkout => 'Checkout';

  @override
  String get chooseMedicine => 'Choose the medicine';

  @override
  String get clear => 'Clear';

  @override
  String get closeOffer => 'Close offer';

  @override
  String get confirmDispense => 'Confirm dispense';

  @override
  String get conflictNotice =>
      'Accepted with a stock conflict. The owner reviews it.';

  @override
  String get createAccount => 'Create account';

  @override
  String get createPatientAccount => 'Create a patient account';

  @override
  String get delete => 'Delete';

  @override
  String get discard => 'Discard';

  @override
  String get dispenseSaved => 'Dispense saved';

  @override
  String get errorForbidden => 'You are not allowed to do this';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork => 'Cannot reach the server. Try again.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String expiredAgo(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'expired $n days ago',
      one: 'expired yesterday',
    );
    return '$_temp0';
  }

  @override
  String expiresIn(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'in $n days',
      one: 'expires tomorrow',
      zero: 'expires today',
    );
    return '$_temp0';
  }

  @override
  String get expiryDate => 'Expiry date';

  @override
  String get fefoNote => 'What expires first goes out first, automatically.';

  @override
  String get forPatients => 'For patients';

  @override
  String foundAt(String name) {
    return 'Found at $name';
  }

  @override
  String fromPharmacy(String name) {
    return 'From: $name';
  }

  @override
  String toPharmacy(String name) {
    return 'To: $name';
  }

  @override
  String get fullName => 'Name';

  @override
  String get guest => 'Guest';

  @override
  String get guestHint =>
      'Searching without an account. Sign up to use “notify me”.';

  @override
  String inPharmacies(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'In $n pharmacies',
      one: 'In 1 pharmacy',
    );
    return '$_temp0';
  }

  @override
  String inStockN(int n) {
    return 'In stock: $n';
  }

  @override
  String get invalidAmount => 'Invalid amount';

  @override
  String get invalidPhone => 'Phone must be 05XXXXXXXX or +970…';

  @override
  String get invalidQuantity => 'Invalid quantity';

  @override
  String get kindDispense => 'Dispense';

  @override
  String get kindReceipt => 'Receipt';

  @override
  String km(String v) {
    return '$v km';
  }

  @override
  String get language => 'Language';

  @override
  String get lastSync => 'Last sync';

  @override
  String get less => 'Less';

  @override
  String get locationOff =>
      'Location is off: the list is not sorted by distance.';

  @override
  String get login => 'Sign in';

  @override
  String get loginForAlerts =>
      'Sign in to be notified when your medicine is available';

  @override
  String get logout => 'Sign out';

  @override
  String get logoutStay => 'Stay until sent';

  @override
  String get logoutAnyway => 'Sign out and delete';

  @override
  String logoutUnsent(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n records are',
      one: '1 record is',
    );
    return '$_temp0 not sent yet. If you sign out now they are deleted from this device and cannot be recovered.';
  }

  @override
  String get markAllRead => 'Mark all read';

  @override
  String maxN(int n) {
    return 'Max $n';
  }

  @override
  String get more => 'More';

  @override
  String get newDispense => 'New dispense';

  @override
  String get nightShift => 'Night shift';

  @override
  String get noAlerts => 'No alerts. Search a medicine and tap “notify me”.';

  @override
  String get noLocalCatalog =>
      'No medicines on this device yet. Connect once to sync.';

  @override
  String get noNotifications => 'No notifications';

  @override
  String get noOffers => 'No offers';

  @override
  String get noRequests => 'No requests';

  @override
  String get noResults =>
      'No results. Try the active ingredient or scan the barcode.';

  @override
  String get notAvailableNearby =>
      'Not available right now in nearby listed pharmacies';

  @override
  String notEnoughLocal(int n) {
    return 'Only $n available on this device';
  }

  @override
  String get nothingExpiring => 'Nothing expires in this period';

  @override
  String get notifyAnyBrand => 'Notify me for any brand of this ingredient';

  @override
  String get notifyMe => 'Notify me when available';

  @override
  String get offerForExchange => 'Offer for exchange';

  @override
  String get offerPrice => 'Offer price per pack';

  @override
  String get offerPublished => 'Offer published';

  @override
  String get offlineBanner =>
      'You are offline. Dispenses are saved here and sent later.';

  @override
  String get otherForm => 'different form';

  @override
  String packsN(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n packs',
      one: '1 pack',
    );
    return '$_temp0';
  }

  @override
  String get password => 'Password';

  @override
  String get passwordRule => 'At least 8 characters';

  @override
  String get payApp => 'App';

  @override
  String get payCash => 'Cash';

  @override
  String get payInsurance => 'Insurance';

  @override
  String get paymentMethod => 'Payment method';

  @override
  String get pendingItems => 'Waiting to send';

  @override
  String pendingSync(int n) {
    return '$n waiting to sync';
  }

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get prescriptionOnly => 'Prescription only';

  @override
  String get prescriptionRequired =>
      'The cart has a prescription-only medicine';

  @override
  String get privacyNote =>
      'We show availability only — no quantities, no prices.';

  @override
  String get publish => 'Publish';

  @override
  String get purchasePrice => 'Purchase price';

  @override
  String get salePrice => 'Sale price';

  @override
  String get quantityPacks => 'Quantity (packs)';

  @override
  String get queueEmpty => 'Everything has been sent';

  @override
  String get reason => 'Reason';

  @override
  String get reasonNearExpiry => 'Near expiry';

  @override
  String get reasonSurplus => 'Surplus';

  @override
  String get receipt => 'Receipt';

  @override
  String get receiptQueuedOffline =>
      'Receipt saved; it will be sent when online';

  @override
  String get receiptQueuedOnline =>
      'Receipt sent; it appears in stock after sync';

  @override
  String get registerHint =>
      'Patient accounts are for search and availability alerts. Pharmacy accounts are created from the dashboard.';

  @override
  String get rejected => 'Rejected';

  @override
  String get remove => 'Remove';

  @override
  String get requestSent => 'Transfer request sent';

  @override
  String get requestTransfer => 'Request transfer';

  @override
  String get requiredField => 'This field is required';

  @override
  String get retry => 'Retry';

  @override
  String get roleOwner => 'Pharmacy owner';

  @override
  String get rolePatient => 'Patient';

  @override
  String get rolePharmacist => 'Pharmacist';

  @override
  String get saveReceipt => 'Save receipt';

  @override
  String get scanBarcode => 'Scan barcode';

  @override
  String get searchIntro =>
      'Type a medicine or active ingredient, or scan the box barcode';

  @override
  String get searchMedicineHint => 'Medicine / ingredient / barcode';

  @override
  String get searchWithoutAccount => 'Search for a medicine without an account';

  @override
  String get send => 'Send';

  @override
  String shortfallWarning(int n) {
    return '$n packs missing from local stock';
  }

  @override
  String get supplier => 'Supplier';

  @override
  String get syncNow => 'Sync now';

  @override
  String get syncQueue => 'Sync queue';

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'Synced',
      'running': 'Running…',
      'offline': 'Offline',
      'other': 'Sync failed',
    });
    return '$_temp0';
  }

  @override
  String get tabAlerts => 'My alerts';

  @override
  String get tabDispense => 'Dispense';

  @override
  String get tabExchange => 'Exchange';

  @override
  String get tabExpiry => 'Expiry';

  @override
  String get tabInbox => 'Notifications';

  @override
  String get tabReceive => 'Receive';

  @override
  String get tabSearch => 'Search';

  @override
  String get theme => 'Theme';

  @override
  String get themeDark => 'Dark';

  @override
  String get themeLight => 'Light';

  @override
  String get themeSystem => 'System';

  @override
  String get torch => 'Torch';

  @override
  String get total => 'Total';

  @override
  String transferStatus(String s) {
    String _temp0 = intl.Intl.selectLogic(s, {
      'requested': 'Requested',
      'accepted': 'Accepted',
      'rejected': 'Rejected',
      'shipped': 'Shipped',
      'received': 'Received',
      'cancelled': 'Cancelled',
      'other': '$s',
    });
    return '$_temp0';
  }

  @override
  String get valueAtRisk => 'Value at risk (purchase price)';

  @override
  String get waitingForSync => 'Waiting for sync to get the invoice number';

  @override
  String get whereToFind => 'Where can I find it?';

  @override
  String get withPrescription => 'With prescription';

  @override
  String withinDays(int n) {
    return '$n days';
  }

  @override
  String withinKm(int n) {
    return 'Within $n km';
  }

  @override
  String get adminUseDashboard =>
      'The network admin account works from the web dashboard.';

  @override
  String get cartHint =>
      'Tap a medicine or scan its box, and it drops into the pack.';

  @override
  String get packHint =>
      'Each pocket is a week. The bigger the capsule, the more it cost.';

  @override
  String get valueAtRiskShort => 'Value about to expire';

  @override
  String get before30 => 'Expire within 30 days';

  @override
  String get expiredHeld => 'Expired, still on the shelf';

  @override
  String get showPassword => 'Show password';

  @override
  String get settings => 'Settings';

  @override
  String availableN(int n) {
    return '$n in stock';
  }

  @override
  String reservedN(int n) {
    return '$n reserved';
  }

  @override
  String get pharmaciesHaving => 'Pharmacies that have it';

  @override
  String get neverSynced => 'Not yet';
}
