import 'package:geolocator/geolocator.dart';

/// Optional, coarse location for matching (the server rounds it to ~1 km). Returns null when the donor
/// declines or the service is off — matching then falls back to the city.
abstract class LocationService {
  Future<({double lat, double lng})?> approximate();
}

class GeolocatorLocationService implements LocationService {
  @override
  Future<({double lat, double lng})?> approximate() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) return null;
      var p = await Geolocator.checkPermission();
      if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
      if (p == LocationPermission.denied || p == LocationPermission.deniedForever) return null;
      final pos = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.low));
      double round(double v) => (v * 100).roundToDouble() / 100;
      return (lat: round(pos.latitude), lng: round(pos.longitude));
    } catch (_) {
      return null;
    }
  }
}
