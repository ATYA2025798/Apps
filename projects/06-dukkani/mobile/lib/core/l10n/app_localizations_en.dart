// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Dukkani';

  @override
  String get tagline => 'Your sales and your credit book, in your pocket';

  @override
  String get login => 'Sign in';

  @override
  String get phone => 'Phone';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get phoneOptional => 'Phone (optional)';

  @override
  String get password => 'Password';

  @override
  String get requiredField => 'Required';

  @override
  String get invalidPhone => 'Invalid phone number';

  @override
  String get logout => 'Sign out';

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
  String get errorNetwork => 'Cannot reach the server.';

  @override
  String get errorUnauthorized => 'Session expired, sign in again.';

  @override
  String get errorForbidden => 'This account has no access here.';

  @override
  String get errorGeneric => 'Something went wrong.';

  @override
  String get offlineBanner =>
      'You are offline. Sales and payments are saved on the phone and uploaded automatically.';

  @override
  String get syncNow => 'Sync now';

  @override
  String get tabSell => 'Sell';

  @override
  String get debts => 'Debts';

  @override
  String get stock => 'Stock';

  @override
  String get tabReport => 'Report';

  @override
  String get more => 'More';

  @override
  String get scanBarcode => 'Scan barcode';

  @override
  String get searchProducts => 'Search by name or barcode';

  @override
  String get all => 'All';

  @override
  String get emptyCatalog => 'No products yet. Sync to download the catalogue.';

  @override
  String get noResults => 'No results.';

  @override
  String get byWeight => 'By weight';

  @override
  String get cart => 'Cart';

  @override
  String get cartEmpty => 'The cart is empty';

  @override
  String get clearCart => 'Clear';

  @override
  String get subtotal => 'Subtotal';

  @override
  String get discount => 'Discount';

  @override
  String get pay => 'Pay';

  @override
  String get decrease => 'Decrease';

  @override
  String get increase => 'Increase';

  @override
  String get remove => 'Remove';

  @override
  String get weightKg => 'Weight';

  @override
  String get kg => 'kg';

  @override
  String get cancel => 'Cancel';

  @override
  String get add => 'Add';

  @override
  String get save => 'Save';

  @override
  String get confirm => 'Confirm';

  @override
  String get ok => 'OK';

  @override
  String get done => 'Done';

  @override
  String get saved => 'Saved';

  @override
  String get checkout => 'Checkout';

  @override
  String get total => 'Total';

  @override
  String get payCash => 'Cash';

  @override
  String get payDebt => 'Credit';

  @override
  String get payMixed => 'Mixed';

  @override
  String get payApp => 'App';

  @override
  String get chooseCustomerRequired =>
      'Choose the customer (required for credit)';

  @override
  String get chooseCustomerOptional => 'Customer (optional)';

  @override
  String get balance => 'Balance';

  @override
  String get limit => 'Limit';

  @override
  String get cashPart => 'Cash';

  @override
  String get appPart => 'App';

  @override
  String get debtPart => 'On account';

  @override
  String get payInUsd => 'Pay in dollars';

  @override
  String get usdTendered => 'Dollars received';

  @override
  String get changeDue => 'Change';

  @override
  String get notEnough => 'Not enough';

  @override
  String get confirmSale => 'Complete sale';

  @override
  String get badSplit => 'Cash + app exceeds the total.';

  @override
  String get debtNeedsCustomer => 'A credit sale needs a customer.';

  @override
  String get overLimitTitle => 'Credit limit exceeded';

  @override
  String get ownerPin => 'Owner PIN';

  @override
  String get wrongPin => 'Wrong PIN';

  @override
  String get pinOfflineNote =>
      'You are offline: the server checks the PIN at sync; a wrong PIN flags the sale for review.';

  @override
  String get receipt => 'Receipt';

  @override
  String get receiptNo => 'No.';

  @override
  String get pendingNumber => 'numbered after sync';

  @override
  String get shareReceipt => 'Share receipt as image';

  @override
  String get newSale => 'New sale';

  @override
  String get thanks => 'Thank you for your visit';

  @override
  String get receiptShareText => 'Purchase receipt';

  @override
  String get notFound => 'Not found';

  @override
  String get torch => 'Torch';

  @override
  String get cameraError =>
      'Cannot start the camera. Allow camera access or search by name.';

  @override
  String get searchCustomers => 'Search by name or phone';

  @override
  String get newCustomer => 'New customer';

  @override
  String get name => 'Name';

  @override
  String get newCustomerLimitNote =>
      'New customers get the default credit limit; the owner can change it in the dashboard.';

  @override
  String get inDebtOnly => 'In debt';

  @override
  String get noDebts => 'Nobody owes you anything.';

  @override
  String get noCustomers => 'No customers yet.';

  @override
  String get notSyncedYet => 'Not uploaded yet';

  @override
  String get overLimit => 'Over limit';

  @override
  String get customer => 'Customer';

  @override
  String get owes => 'owes';

  @override
  String get inCredit => 'in credit';

  @override
  String get settled => 'No balance';

  @override
  String get recordPayment => 'Payment';

  @override
  String get whatsapp => 'WhatsApp';

  @override
  String get noPhoneForWhatsapp => 'No phone number to send the statement to.';

  @override
  String get whatsappAfterSync =>
      'WhatsApp works after the customer is synced.';

  @override
  String get statement => 'Statement';

  @override
  String get statementOffline =>
      'The statement needs a connection. The balance above includes what is on this phone.';

  @override
  String get noEntries => 'No entries yet.';

  @override
  String get reversal => 'Reversal';

  @override
  String get typeDebt => 'Debt';

  @override
  String get typePayment => 'Payment';

  @override
  String get typeAdjustment => 'Adjustment';

  @override
  String get shekel => 'Shekel';

  @override
  String get dollar => 'Dollar';

  @override
  String get amount => 'Amount';

  @override
  String get paymentSaved => 'Payment recorded';

  @override
  String get lowStockOnly => 'Low stock';

  @override
  String get noLowStock => 'Nothing is running low.';

  @override
  String get costLabel => 'Cost: ';

  @override
  String get damage => 'Damaged';

  @override
  String get countFix => 'Count fix';

  @override
  String get countFixHelp => 'Positive adds, negative removes';

  @override
  String get quantity => 'Quantity';

  @override
  String get note => 'Note';

  @override
  String get todayReport => 'Today\'s report';

  @override
  String get cachedReport => 'Last saved report (offline)';

  @override
  String get sales => 'Sales';

  @override
  String get profit => 'Profit';

  @override
  String get newDebt => 'New debt';

  @override
  String get collected => 'Debt collected';

  @override
  String get outstandingDebts => 'Total outstanding debt';

  @override
  String get topProducts => 'Best sellers';

  @override
  String get noSalesYet => 'No sales yet.';

  @override
  String get lowStock => 'Low stock';

  @override
  String get cashSession => 'Cash drawer';

  @override
  String get noOpenSession => 'No open session.';

  @override
  String get openSession => 'Open session';

  @override
  String get closeSession => 'Close session';

  @override
  String get openingFloat => 'Opening float';

  @override
  String get countedCash => 'Counted cash';

  @override
  String get openedAt => 'Opened';

  @override
  String get salesInSession => 'Receipts';

  @override
  String get expectedCash => 'Expected cash';

  @override
  String get expectedNote =>
      'Expected = opening float + cash from sales + cash debt payments (after sync).';

  @override
  String get sessionClosed => 'Session closed';

  @override
  String get difference => 'Difference';

  @override
  String get sync => 'Sync';

  @override
  String get pendingItems => 'Waiting to upload';

  @override
  String get lastSync => 'Last sync';

  @override
  String get syncProblems => 'Sync alerts';

  @override
  String get noSyncProblems => 'Everything is uploaded.';

  @override
  String get needsReviewNote =>
      'Over-limit sale without a valid owner PIN, waiting for the owner\'s review.';

  @override
  String get kindSale => 'Receipt';

  @override
  String get kindPayment => 'Payment';

  @override
  String get kindCustomer => 'Customer';

  @override
  String get roleOwner => 'Owner';

  @override
  String get roleCashier => 'Cashier';

  @override
  String pendingSync(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items waiting',
      one: '1 item waiting',
      zero: 'Nothing waiting',
    );
    return '$_temp0';
  }

  @override
  String receiptsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count receipts',
      one: '1 receipt',
    );
    return '$_temp0';
  }

  @override
  String get logoutStay => 'Stay until uploaded';

  @override
  String get logoutAnyway => 'Sign out and delete';

  @override
  String get closeAnyway => 'Close now';

  @override
  String get whatsappNeedsSync =>
      'This customer\'s last entry is not uploaded yet, so the message would carry the old balance. Try again when you are online.';

  @override
  String paymentOverDebt(String debt, String credit) {
    return 'More than the debt of $debt. The customer will have $credit in credit.';
  }

  @override
  String closeWithUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count records are',
      one: '1 record is',
    );
    return '$_temp0 not uploaded yet. Their cash is not in the expected amount, so the difference may look bigger than it is until they are uploaded.';
  }

  @override
  String logoutUnsent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count records are',
      one: '1 record is',
    );
    return '$_temp0 not uploaded yet. If you sign out now they are deleted from this phone and cannot be recovered.';
  }

  @override
  String barcodeUnknown(String code) {
    return 'Unknown barcode: $code';
  }

  @override
  String overLimitBody(String limit) {
    return 'This sale exceeds the customer\'s credit limit ($limit). Enter the owner PIN to approve.';
  }

  @override
  String syncResult(String state) {
    String _temp0 = intl.Intl.selectLogic(state, {
      'idle': 'Synced',
      'running': 'Sync running…',
      'offline': 'Offline, will retry',
      'error': 'The server refused some data',
      'other': '-',
    });
    return '$_temp0';
  }

  @override
  String left(String count) {
    return '$count left';
  }

  @override
  String get outOfStock => 'Sold out';

  @override
  String get debtBook => 'Debt book';

  @override
  String creditLeft(String left, String limit) {
    return '$left left of a $limit limit';
  }

  @override
  String overLimitBy(String amount) {
    return 'Over the limit by $amount';
  }

  @override
  String get owedByAll => 'Customers owe you';

  @override
  String debtorsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count customers owe you',
      one: '1 customer owes you',
      zero: 'Nobody owes you',
    );
    return '$_temp0';
  }

  @override
  String overLimitCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count over the limit',
      zero: 'Nobody over the limit',
    );
    return '$_temp0';
  }

  @override
  String lowCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count products are running out',
      one: '1 product is running out',
      zero: 'Everything is in stock',
    );
    return '$_temp0';
  }

  @override
  String itemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count products',
      one: '1 product',
      zero: 'No products',
    );
    return '$_temp0';
  }

  @override
  String get salesByHour => 'Receipts by hour';

  @override
  String busiestHour(String hour) {
    return 'Busiest: $hour';
  }

  @override
  String get paidHow => 'How customers paid';

  @override
  String get settings => 'Settings';

  @override
  String get howToPay => 'Payment method';

  @override
  String dollarRate(String rate, String amount) {
    return 'Rate $rate, to collect $amount';
  }

  @override
  String balanceAfter(String amount) {
    return 'Balance after $amount';
  }

  @override
  String soldQty(String count) {
    return '$count sold';
  }

  @override
  String get drawerNow => 'Should be in the drawer now';
}
