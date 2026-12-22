// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Siyanati';

  @override
  String get tagline => 'Your device in safe hands, its status in plain sight';

  @override
  String get login => 'Sign in';

  @override
  String get loginHint =>
      'Technician accounts are created by the shop owner in the dashboard.';

  @override
  String get phone => 'Phone number';

  @override
  String get phoneHint => '05XXXXXXXX';

  @override
  String get password => 'Password';

  @override
  String get showPassword => 'Show password';

  @override
  String get requiredField => 'This field is required';

  @override
  String get invalidPhone => 'Invalid phone number';

  @override
  String get logout => 'Sign out';

  @override
  String get profile => 'Account';

  @override
  String get roleTechnician => 'Repair technician';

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
  String get about => 'About';

  @override
  String get attribution =>
      'Siyanati — technician app. Font: IBM Plex Sans Arabic (OFL).';

  @override
  String get retry => 'Retry';

  @override
  String get cancel => 'Cancel';

  @override
  String get confirm => 'Confirm';

  @override
  String get close => 'Close';

  @override
  String get save => 'Save';

  @override
  String get add => 'Add';

  @override
  String get remove => 'Remove';

  @override
  String get show => 'Show';

  @override
  String get hide => 'Hide';

  @override
  String get errorGeneric => 'Something went wrong';

  @override
  String get errorNetwork => 'Cannot reach the server. Check the internet.';

  @override
  String get errorUnauthorized => 'Session expired, please sign in again';

  @override
  String get errorForbidden => 'You have no access to this ticket';

  @override
  String get useDashboard =>
      'This is a reception/owner account; please use the web dashboard. The app is for technicians.';

  @override
  String get offlineBanner => 'Offline — showing the last saved copy';

  @override
  String get staleData => 'Saved copy on this device — may be out of date';

  @override
  String get myTickets => 'My tickets';

  @override
  String benchCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n devices with you',
      one: '1 device with you',
      zero: 'No devices with you',
    );
    return '$_temp0';
  }

  @override
  String lateCount(int n) {
    return '$n overdue';
  }

  @override
  String get deviceFacts => 'Device';

  @override
  String get serial => 'Serial number';

  @override
  String get fits => 'Fits';

  @override
  String get openTickets => 'Open';

  @override
  String get allTickets => 'All';

  @override
  String get noTickets => 'No tickets are assigned to you right now.';

  @override
  String get ticket => 'Ticket';

  @override
  String get scanQr => 'Scan receipt code';

  @override
  String get scanHint =>
      'Point the camera at the QR code on the intake receipt';

  @override
  String get notATicketQr => 'This is not a Siyanati ticket code';

  @override
  String get cameraUnavailable =>
      'Cannot start the camera. Allow camera access in settings.';

  @override
  String get underWarranty => 'Under warranty';

  @override
  String get hasLock => 'Locked with a code';

  @override
  String get customer => 'Customer';

  @override
  String get priority => 'Priority';

  @override
  String get dueAt => 'Due';

  @override
  String get problem => 'Problem';

  @override
  String get changeStatus => 'Change status';

  @override
  String get statusChanged => 'Status changed';

  @override
  String get note => 'Note';

  @override
  String get noteVisibleToCustomer =>
      'Visible to the customer on the tracking page';

  @override
  String get internalNote => 'Internal note';

  @override
  String get whatsappReady => 'A WhatsApp message is ready for the customer';

  @override
  String get openWhatsapp => 'Open WhatsApp';

  @override
  String get sendQuote => 'Send quote';

  @override
  String get reviseQuote => 'Revise quote';

  @override
  String get quoteSent => 'Quote sent to the customer';

  @override
  String get quote => 'Quote';

  @override
  String get item => 'Item';

  @override
  String get qty => 'Qty';

  @override
  String get priceShekel => 'Price ₪';

  @override
  String get invalidAmount => 'Invalid amount';

  @override
  String get addLine => 'Add line';

  @override
  String get sendToCustomer => 'Send to customer';

  @override
  String get total => 'Total';

  @override
  String get intakeCheck => 'Intake inspection';

  @override
  String get accessories => 'Received with the device';

  @override
  String get parts => 'Spare parts';

  @override
  String get noParts => 'No parts used yet';

  @override
  String get addPart => 'Add part';

  @override
  String get partAdded => 'Part added and taken from stock';

  @override
  String removePartConfirm(String name) {
    return 'Remove \"$name\" and return it to stock?';
  }

  @override
  String get searchParts => 'Search by name or model';

  @override
  String get noPartsFound => 'No parts in stock for this search';

  @override
  String inStock(int n) {
    return '$n in stock';
  }

  @override
  String get compatible => 'Fits this model';

  @override
  String get photos => 'Photos';

  @override
  String get noPhotos => 'No photos yet';

  @override
  String get photoBefore => 'Photo before';

  @override
  String get photoAfter => 'Photo after';

  @override
  String get photoAdded => 'Photo uploaded';

  @override
  String get timeline => 'Timeline';

  @override
  String get lockCode => 'Lock code';

  @override
  String get revealLock => 'Show lock code';

  @override
  String get revealLockWarning =>
      'This reveal is logged under your name. Do not write the code down anywhere.';

  @override
  String lockHidesIn(int n) {
    return 'Hides in $n s';
  }
}
