import 'package:geolocator/geolocator.dart';

/// Approximate position for "nearest pharmacies first". Optional: returns null when the patient declines
/// the permission or location is off — the list is then shown without distances.
class LocationService {
  Future<(double, double)?> current() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) return null;
      var p = await Geolocator.checkPermission();
      if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
      if (p == LocationPermission.denied || p == LocationPermission.deniedForever) return null;
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.low, timeLimit: Duration(seconds: 10)),
      );
      return (pos.latitude, pos.longitude);
    } catch (_) {
      return null;
    }
  }
}
