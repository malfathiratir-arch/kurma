import 'dart:math' as math;

class CityPreset {
  final String name;
  final double lat;
  final double lng;
  final double tzHours;

  const CityPreset(this.name, this.lat, this.lng, this.tzHours);
}

const kIndonesiaCities = [
  CityPreset('Bogor (SMK Wikrama)', -6.6435, 106.8427, 7),
  CityPreset('Jakarta', -6.2088, 106.8456, 7),
  CityPreset('Depok / Bekasi', -6.4025, 106.7942, 7),
  CityPreset('Bandung', -6.9175, 107.6191, 7),
  CityPreset('Semarang', -6.9667, 110.4167, 7),
  CityPreset('Yogyakarta', -7.7956, 110.3695, 7),
  CityPreset('Surabaya', -7.2575, 112.7521, 7),
  CityPreset('Medan', 3.5952, 98.6722, 7),
  CityPreset('Makassar', -5.1477, 119.4327, 8),
  CityPreset('Denpasar', -8.6705, 115.2126, 8),
  CityPreset('Jayapura', -2.5916, 140.6690, 9),
  CityPreset('Makkah', 21.4225, 39.8262, 3),
  CityPreset('Madinah', 24.4672, 39.6112, 3),
];

class PrayerSlot {
  final String key;
  final String label;
  final DateTime time;
  final bool hasAdzan;

  const PrayerSlot({
    required this.key,
    required this.label,
    required this.time,
    required this.hasAdzan,
  });
}

class DailyPrayerSchedule {
  final DateTime date;
  final List<PrayerSlot> slots;

  const DailyPrayerSchedule({required this.date, required this.slots});

  PrayerSlot byKey(String k) => slots.firstWhere((s) => s.key == k, orElse: () => slots.first);
}

class NextPrayerInfo {
  final PrayerSlot current;
  final PrayerSlot next;
  final Duration remaining;

  const NextPrayerInfo({
    required this.current,
    required this.next,
    required this.remaining,
  });
}

class QiblaInfo {
  final double bearingDeg;
  final double distanceKm;

  const QiblaInfo({required this.bearingDeg, required this.distanceKm});
}

/// Astronomical prayer calculation matching Kemenag RI standards
/// (Fajr 20°, Isha 18°, Ashar Shafi'i 1x, +2m ihtiyat on mandatory prayers).
class PrayerCalculator {
  static const double _kaabaLat = 21.422487;
  static const double _kaabaLng = 39.826206;
  static const double _deg2rad = math.pi / 180.0;
  static const double _rad2deg = 180.0 / math.pi;

  static double _sin(double d) => math.sin(d * _deg2rad);
  static double _cos(double d) => math.cos(d * _deg2rad);
  static double _tan(double d) => math.tan(d * _deg2rad);
  static double _arcsin(double v) => math.asin(v.clamp(-1.0, 1.0)) * _rad2deg;
  static double _arccos(double v) => math.acos(v.clamp(-1.0, 1.0)) * _rad2deg;
  static double _arctan2(double y, double x) => math.atan2(y, x) * _rad2deg;
  static double _arccot(double x) => math.atan(1.0 / x) * _rad2deg;

  static double _fixAngle(double a) {
    var r = a % 360.0;
    if (r < 0) r += 360.0;
    return r;
  }

  static double _fixHour(double h) {
    var r = h % 24.0;
    if (r < 0) r += 24.0;
    return r;
  }

  static double _julianDay(int year, int month, int day) {
    var y = year;
    var m = month;
    if (m <= 2) {
      y -= 1;
      m += 12;
    }
    final a = (y / 100.0).floor();
    final b = 2 - a + (a / 4.0).floor();
    return (365.25 * (y + 4716)).floor() + (30.6001 * (m + 1)).floor() + day + b - 1524.5;
  }

  static ({double decl, double eqt}) _sunPosition(double jd) {
    final d = jd - 2451545.0;
    final g = _fixAngle(357.529 + 0.98560028 * d);
    final q = _fixAngle(280.459 + 0.98564736 * d);
    final l = _fixAngle(q + 1.915 * _sin(g) + 0.020 * _sin(2 * g));
    final e = 23.439 - 0.00000036 * d;
    final ra = _fixHour(_arctan2(_cos(e) * _sin(l), _cos(l)) / 15.0);
    final decl = _arcsin(_sin(e) * _sin(l));
    final eqt = q / 15.0 - ra;
    return (decl: decl, eqt: eqt);
  }

  static double _sunAngleTime(double jd, double lat, double angle, {required bool isMorning}) {
    final sun = _sunPosition(jd);
    final noon = _fixHour(12.0 - sun.eqt);
    final num = -_sin(angle) - _sin(lat) * _sin(sun.decl);
    final den = _cos(lat) * _cos(sun.decl);
    final ratio = (den.abs() < 1e-9) ? 0.0 : (num / den).clamp(-0.999999, 0.999999);
    final t = _arccos(ratio) / 15.0;
    return noon + (isMorning ? -t : t);
  }

  static double _asrTime(double jd, double lat) {
    final sun = _sunPosition(jd);
    final noon = _fixHour(12.0 - sun.eqt);
    final angle = -_arccot(1.0 + _tan((lat - sun.decl).abs()));
    final num = -_sin(angle) - _sin(lat) * _sin(sun.decl);
    final den = _cos(lat) * _cos(sun.decl);
    final ratio = (den.abs() < 1e-9) ? 0.0 : (num / den).clamp(-0.999999, 0.999999);
    return noon + _arccos(ratio) / 15.0;
  }

  static DateTime _toLocalDateTime(DateTime date, double decimalHours) {
    final totalMin = (decimalHours * 60.0).round();
    final base = DateTime(date.year, date.month, date.day);
    return base.add(Duration(minutes: totalMin));
  }

  static DailyPrayerSchedule computeDay(DateTime date, double lat, double lng, double tzHours) {
    final jd = _julianDay(date.year, date.month, date.day) - lng / (15.0 * 24.0);
    final shift = tzHours - lng / 15.0;

    final sunNoon = _sunPosition(jd + 0.5);
    final midDay = _fixHour(12.0 - sunNoon.eqt) + shift;
    final subuhH = _sunAngleTime(jd + 5 / 24.0, lat, 20.0, isMorning: true) + shift + 2.0 / 60.0;
    final terbitH = _sunAngleTime(jd + 6 / 24.0, lat, 0.833, isMorning: true) + shift;
    final dhuhaH = _sunAngleTime(jd + 6.5 / 24.0, lat, -4.5, isMorning: true) + shift;
    final dzuhurH = midDay + 2.0 / 60.0;
    final asharH = _asrTime(jd + 15 / 24.0, lat) + shift + 2.0 / 60.0;
    final maghribH = _sunAngleTime(jd + 18 / 24.0, lat, 0.833, isMorning: false) + shift + 2.0 / 60.0;
    final isyaH = _sunAngleTime(jd + 19.5 / 24.0, lat, 18.0, isMorning: false) + shift + 2.0 / 60.0;

    final subuhDt = _toLocalDateTime(date, subuhH);
    final imsakDt = subuhDt.subtract(const Duration(minutes: 10));

    return DailyPrayerSchedule(
      date: DateTime(date.year, date.month, date.day),
      slots: [
        PrayerSlot(key: 'imsak', label: 'Imsak', time: imsakDt, hasAdzan: false),
        PrayerSlot(key: 'subuh', label: 'Subuh', time: subuhDt, hasAdzan: true),
        PrayerSlot(key: 'terbit', label: 'Terbit', time: _toLocalDateTime(date, terbitH), hasAdzan: false),
        PrayerSlot(key: 'dhuha', label: 'Dhuha', time: _toLocalDateTime(date, dhuhaH), hasAdzan: false),
        PrayerSlot(key: 'dzuhur', label: 'Dzuhur', time: _toLocalDateTime(date, dzuhurH), hasAdzan: true),
        PrayerSlot(key: 'ashar', label: 'Ashar', time: _toLocalDateTime(date, asharH), hasAdzan: true),
        PrayerSlot(key: 'maghrib', label: 'Maghrib', time: _toLocalDateTime(date, maghribH), hasAdzan: true),
        PrayerSlot(key: 'isya', label: 'Isya', time: _toLocalDateTime(date, isyaH), hasAdzan: true),
      ],
    );
  }

  static NextPrayerInfo nextPrayer(DateTime now, double lat, double lng, double tzHours) {
    final today = computeDay(now, lat, lng, tzHours);
    final adzanToday = today.slots.where((s) => s.hasAdzan).toList();

    for (int i = 0; i < adzanToday.length; i++) {
      if (adzanToday[i].time.isAfter(now)) {
        final prev = i == 0
            ? computeDay(now.subtract(const Duration(days: 1)), lat, lng, tzHours).byKey('isya')
            : adzanToday[i - 1];
        return NextPrayerInfo(
          current: prev,
          next: adzanToday[i],
          remaining: adzanToday[i].time.difference(now),
        );
      }
    }

    final tomorrowSubuh = computeDay(now.add(const Duration(days: 1)), lat, lng, tzHours).byKey('subuh');
    return NextPrayerInfo(
      current: adzanToday.last,
      next: tomorrowSubuh,
      remaining: tomorrowSubuh.time.difference(now),
    );
  }

  static double inferTzHours(double lng) {
    if (lng >= 95 && lng < 115) return 7;
    if (lng >= 115 && lng < 127) return 8;
    if (lng >= 127 && lng <= 142) return 9;
    if (lng >= 34 && lng <= 55) return 3;
    return DateTime.now().timeZoneOffset.inMinutes / 60.0;
  }

  static QiblaInfo computeQibla(double lat, double lng) {
    final phi1 = lat * _deg2rad;
    final phi2 = _kaabaLat * _deg2rad;
    final dLambda = (_kaabaLng - lng) * _deg2rad;

    final y = math.sin(dLambda) * math.cos(phi2);
    final x = math.cos(phi1) * math.sin(phi2) - math.sin(phi1) * math.cos(phi2) * math.cos(dLambda);
    final bearing = _fixAngle(math.atan2(y, x) * _rad2deg);

    // Haversine distance to Ka'bah (km)
    const r = 6371.0;
    final dPhi = (_kaabaLat - lat) * _deg2rad;
    final a = math.sin(dPhi / 2) * math.sin(dPhi / 2) +
        math.cos(phi1) * math.cos(phi2) * math.sin(dLambda / 2) * math.sin(dLambda / 2);
    final c = 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a));

    return QiblaInfo(bearingDeg: bearing, distanceKm: r * c);
  }
}
