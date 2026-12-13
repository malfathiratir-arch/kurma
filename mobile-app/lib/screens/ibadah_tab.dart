import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../core/app_theme.dart';
import '../core/ibadah_service.dart';
import '../core/prayer_times.dart';

class IbadahTab extends StatefulWidget {
  final IbadahSettings settings;
  final ValueChanged<IbadahSettings> onSettingsChanged;

  const IbadahTab({
    super.key,
    required this.settings,
    required this.onSettingsChanged,
  });

  @override
  State<IbadahTab> createState() => _IbadahTabState();
}

class _IbadahTabState extends State<IbadahTab> {
  int _subTab = 0; // 0 = Jadwal & Adzan, 1 = Kompas Kiblat
  DateTime _now = DateTime.now();
  Timer? _clockTimer;

  StreamSubscription<CompassSample>? _compassSub;
  double _azimuth = 0.0;
  int _accuracy = 2;
  bool _compassAvailable = true;
  bool _wasAligned = false;
  bool _adzanPlaying = false;
  bool _notifPerm = true;
  bool _exactAlarmPerm = true;
  bool _gpsBusy = false;
  int _scheduledCount = 0;
  String? _statusMsg;

  @override
  void initState() {
    super.initState();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() => _now = DateTime.now());
    });
    _checkSystemState();
    _startCompass();
  }

  Future<void> _checkSystemState() async {
    final exact = await IbadahService.canScheduleExactAlarms();
    final playing = await IbadahService.isAdzanPlaying();
    final scheduled = await IbadahService.syncAlarms(widget.settings);
    if (!mounted) return;
    setState(() {
      _exactAlarmPerm = exact;
      _adzanPlaying = playing;
      _scheduledCount = scheduled;
    });
  }

  void _startCompass() {
    _compassSub?.cancel();
    _compassSub = IbadahService.compassStream().listen(
      (sample) {
        if (!mounted) return;
        final qibla = PrayerCalculator.computeQibla(widget.settings.lat, widget.settings.lng);
        final diff = _shortestAngleDiff(qibla.bearingDeg, sample.azimuthDeg).abs();
        final alignedNow = diff <= 3.0;
        if (alignedNow && !_wasAligned && _subTab == 1) {
          HapticFeedback.lightImpact();
        }
        _wasAligned = alignedNow;
        setState(() {
          _azimuth = sample.azimuthDeg;
          _accuracy = sample.accuracy;
          _compassAvailable = true;
        });
      },
      onError: (_) {
        if (mounted) setState(() => _compassAvailable = false);
      },
    );
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    _compassSub?.cancel();
    super.dispose();
  }

  double _shortestAngleDiff(double target, double current) {
    var diff = target - current;
    while (diff > 180) {
      diff -= 360;
    }
    while (diff < -180) {
      diff += 360;
    }
    return diff;
  }

  Future<void> _updateSettings(IbadahSettings next) async {
    await IbadahService.saveSettings(next);
    widget.onSettingsChanged(next);
    final scheduled = await IbadahService.syncAlarms(next);
    if (!mounted) return;
    setState(() {
      _scheduledCount = scheduled;
      _statusMsg = next.autoAdzan
          ? '$scheduled alarm adzan berikutnya dijadwalkan (${next.cityName})'
          : 'Adzan otomatis dinonaktifkan';
    });
  }

  Future<void> _detectGps() async {
    setState(() {
      _gpsBusy = true;
      _statusMsg = 'Mengambil koordinat GPS perangkat...';
    });
    final res = await IbadahService.getGpsLocation(requestIfMissing: true);
    if (!mounted) return;
    setState(() => _gpsBusy = false);

    final lat = (res['lat'] as num?)?.toDouble();
    final lng = (res['lng'] as num?)?.toDouble();
    if (lat != null && lng != null) {
      final tz = PrayerCalculator.inferTzHours(lng);
      await _updateSettings(
        widget.settings.copyWith(
          cityName: 'GPS (${lat.toStringAsFixed(3)}, ${lng.toStringAsFixed(3)})',
          lat: lat,
          lng: lng,
          tzHours: tz,
        ),
      );
    } else if (res['hasPermission'] == false) {
      setState(() => _statusMsg = 'Izin lokasi ditolak. Pilih kota secara manual atau aktifkan izin lokasi.');
    } else {
      setState(() => _statusMsg = 'Lokasi GPS belum tersedia (pastikan GPS aktif). Gunakan preset kota jika di dalam ruangan.');
    }
  }

  void _openCityPicker() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(12),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 460),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Pilih Kota / Wilayah Jadwal Sholat', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                Flexible(
                  child: ListView(
                    shrinkWrap: true,
                    children: [
                      for (final c in kIndonesiaCities)
                        ListTile(
                          dense: true,
                          contentPadding: const EdgeInsets.symmetric(horizontal: 8),
                          title: Text(c.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                          subtitle: Text(
                            'Lat ${c.lat.toStringAsFixed(3)}, Lng ${c.lng.toStringAsFixed(3)} · UTC+${c.tzHours.toInt()}',
                            style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                          ),
                          trailing: widget.settings.cityName == c.name
                              ? const Icon(Icons.check_circle_rounded, color: KurmaColors.amberPrimary)
                              : null,
                          onTap: () {
                            Navigator.pop(ctx);
                            _updateSettings(
                              widget.settings.copyWith(
                                cityName: c.name,
                                lat: c.lat,
                                lng: c.lng,
                                tzHours: c.tzHours,
                              ),
                            );
                          },
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  String _fmtHm(DateTime dt) =>
      '${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';

  String _fmtDuration(Duration d) {
    final s = d.inSeconds < 0 ? 0 : d.inSeconds;
    final hh = (s ~/ 3600).toString().padLeft(2, '0');
    final mm = ((s % 3600) ~/ 60).toString().padLeft(2, '0');
    final ss = (s % 60).toString().padLeft(2, '0');
    return '$hh:$mm:$ss';
  }

  String _cardinalLabel(double deg) {
    const dirs = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];
    return dirs[((deg + 22.5) % 360) ~/ 45];
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.settings;
    final schedule = PrayerCalculator.computeDay(_now, s.lat, s.lng, s.tzHours);
    final nextInfo = PrayerCalculator.nextPrayer(_now, s.lat, s.lng, s.tzHours);
    final qibla = PrayerCalculator.computeQibla(s.lat, s.lng);

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
      children: [
        // Hero Countdown & Location Card
        ClipRRect(
          borderRadius: BorderRadius.circular(28),
          child: Stack(
            children: [
              Positioned.fill(child: Image.asset('assets/images/makkah-night.jpg', fit: BoxFit.cover)),
              Positioned.fill(
                child: Container(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                      colors: [
                        const Color(0xFF0E0804).withValues(alpha: 0.88),
                        const Color(0xFF1A0F08).withValues(alpha: 0.78),
                      ],
                    ),
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(28),
                  border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: KurmaColors.amberPrimary.withValues(alpha: 0.25),
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.5)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.location_on_rounded, size: 13, color: KurmaColors.goldKiswah),
                              const SizedBox(width: 4),
                              Text(
                                s.cityName,
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                              ),
                            ],
                          ),
                        ),
                        const Spacer(),
                        Text(
                          'Kiblat ${qibla.bearingDeg.toStringAsFixed(1)}° ${_cardinalLabel(qibla.bearingDeg)}',
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white70),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Text(
                      'Menuju Adzan ${nextInfo.next.label}',
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.baseline,
                      textBaseline: TextBaseline.alphabetic,
                      children: [
                        Text(
                          _fmtHm(nextInfo.next.time),
                          style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w800, color: Colors.white),
                        ),
                        const SizedBox(width: 12),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            '-${_fmtDuration(nextInfo.remaining)}',
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                              color: KurmaColors.goldKiswah,
                              fontFeatures: [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        AmberCapsuleButton(
                          label: _gpsBusy ? 'Mencari GPS...' : 'Deteksi GPS Saya',
                          icon: Icons.my_location_rounded,
                          compact: true,
                          onPressed: _gpsBusy ? null : _detectGps,
                        ),
                        OutlinedButton.icon(
                          onPressed: _openCityPicker,
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                            side: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                            shape: const StadiumBorder(),
                          ),
                          icon: const Icon(Icons.location_city_rounded, size: 15),
                          label: const Text('Pilih Kota'),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // Sub-tab Switcher (Jadwal & Adzan vs Kompas Kiblat)
        LiquidGlassCard(
          borderRadius: 999,
          padding: const EdgeInsets.all(5),
          child: Row(
            children: [
              _subTabBtn(0, 'Jadwal Sholat & Adzan', Icons.notifications_active_rounded),
              _subTabBtn(1, 'Kompas Kiblat', Icons.explore_rounded),
            ],
          ),
        ),
        const SizedBox(height: 12),

        if (_statusMsg != null) ...[
          LiquidGlassCard(
            borderRadius: 16,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            child: Text(_statusMsg!, style: const TextStyle(fontSize: 11.5, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w600)),
          ),
          const SizedBox(height: 12),
        ],

        if (_subTab == 0) ..._buildPrayerSection(s, schedule, nextInfo) else ..._buildQiblaSection(s, qibla),
      ],
    );
  }

  Widget _subTabBtn(int idx, String label, IconData icon) {
    final active = _subTab == idx;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _subTab = idx),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: active ? KurmaColors.amberPrimary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 16, color: active ? Colors.white : KurmaColors.textMuted),
              const SizedBox(width: 6),
              Flexible(
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: active ? Colors.white : KurmaColors.textMuted,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  List<Widget> _buildPrayerSection(
    IbadahSettings s,
    DailyPrayerSchedule schedule,
    NextPrayerInfo nextInfo,
  ) {
    return [
      // Prayer Schedule Table with per-prayer Adzan toggles
      LiquidGlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'JADWAL SHOLAT HARI INI (KEMENAG)',
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.3, color: KurmaColors.goldKiswah),
                ),
                Text(
                  '${_now.day.toString().padLeft(2, '0')}/${_now.month.toString().padLeft(2, '0')}/${_now.year}',
                  style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                ),
              ],
            ),
            const SizedBox(height: 10),
            for (final slot in schedule.slots)
              Builder(
                builder: (_) {
                  final isNext = slot.key == nextInfo.next.key && slot.time.day == nextInfo.next.time.day;
                  final enabled = s.enabledPrayers[slot.key] ?? false;
                  return Container(
                    margin: const EdgeInsets.only(bottom: 7),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                    decoration: BoxDecoration(
                      color: isNext ? KurmaColors.amberPrimary.withValues(alpha: 0.22) : Colors.white.withValues(alpha: 0.05),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: isNext ? KurmaColors.goldKiswah.withValues(alpha: 0.65) : Colors.white.withValues(alpha: 0.08),
                      ),
                    ),
                    child: Row(
                      children: [
                        SizedBox(
                          width: 78,
                          child: Text(
                            slot.label,
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 13.5,
                              color: isNext ? KurmaColors.goldKiswah : Colors.white,
                            ),
                          ),
                        ),
                        if (isNext)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            decoration: BoxDecoration(
                              color: KurmaColors.amberPrimary,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: const Text('BERIKUTNYA', style: TextStyle(fontSize: 9, fontWeight: FontWeight.w800)),
                          ),
                        const Spacer(),
                        Text(
                          _fmtHm(slot.time),
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                            fontFeatures: [FontFeature.tabularFigures()],
                          ),
                        ),
                        if (slot.hasAdzan) ...[
                          const SizedBox(width: 10),
                          GestureDetector(
                            onTap: () {
                              final updated = Map<String, bool>.from(s.enabledPrayers);
                              updated[slot.key] = !enabled;
                              _updateSettings(s.copyWith(enabledPrayers: updated));
                            },
                            child: Icon(
                              enabled && s.autoAdzan ? Icons.notifications_active_rounded : Icons.notifications_off_outlined,
                              size: 20,
                              color: enabled && s.autoAdzan ? KurmaColors.goldKiswah : KurmaColors.textMuted,
                            ),
                          ),
                        ] else
                          const SizedBox(width: 30),
                      ],
                    ),
                  );
                },
              ),
          ],
        ),
      ),
      const SizedBox(height: 12),

      // Auto Adzan Controls
      LiquidGlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'ADZAN OTOMATIS & ALARM SHOLAT',
                        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.3, color: KurmaColors.goldKiswah),
                      ),
                      SizedBox(height: 3),
                      Text(
                        'Memutar audio Adzan Makkah otomatis saat waktu sholat masuk meski layar mati.',
                        style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
                      ),
                    ],
                  ),
                ),
                Switch(
                  value: s.autoAdzan,
                  activeThumbColor: KurmaColors.amberPrimary,
                  onChanged: (v) async {
                    if (v) {
                      final perm = await IbadahService.requestNotificationPermission();
                      if (mounted) setState(() => _notifPerm = perm);
                    }
                    await _updateSettings(s.copyWith(autoAdzan: v));
                  },
                ),
              ],
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                _modeChip(s, 'full', 'Suara Adzan Penuh'),
                _modeChip(s, 'chime', 'Nada Notifikasi'),
                _modeChip(s, 'vibrate', 'Getar Saja'),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              'Status Jadwal: $_scheduledCount alarm sholat aktif · Notifikasi ${_notifPerm ? "Siap" : "Belum diizinkan"}${!_exactAlarmPerm ? " · Izin Alarm Presisi disarankan" : ""}',
              style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                AmberCapsuleButton(
                  label: 'Tes Suara Adzan',
                  icon: Icons.volume_up_rounded,
                  compact: true,
                  onPressed: () async {
                    await IbadahService.requestNotificationPermission();
                    await IbadahService.testAdzan(s.soundMode, title: 'Uji Adzan (${s.cityName})');
                    if (mounted) {
                      setState(() {
                        _adzanPlaying = true;
                        _statusMsg = 'Memutar suara adzan uji coba. Tekan "Matikan Adzan" untuk berhenti.';
                      });
                    }
                  },
                ),
                OutlinedButton.icon(
                  onPressed: () async {
                    await IbadahService.stopAdzan();
                    if (mounted) {
                      setState(() {
                        _adzanPlaying = false;
                        _statusMsg = 'Audio adzan dihentikan.';
                      });
                    }
                  },
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _adzanPlaying ? const Color(0xFFFCA5A5) : Colors.white70,
                    side: BorderSide(color: (_adzanPlaying ? Colors.redAccent : Colors.white30).withValues(alpha: 0.6)),
                    shape: const StadiumBorder(),
                  ),
                  icon: const Icon(Icons.stop_circle_rounded, size: 17),
                  label: const Text('Matikan Adzan'),
                ),
                if (!_exactAlarmPerm)
                  OutlinedButton.icon(
                    onPressed: () => IbadahService.openExactAlarmSettings(),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: KurmaColors.goldKiswah,
                      side: BorderSide(color: KurmaColors.goldKiswah.withValues(alpha: 0.5)),
                      shape: const StadiumBorder(),
                    ),
                    icon: const Icon(Icons.alarm_on_rounded, size: 16),
                    label: const Text('Izinkan Alarm Presisi'),
                  ),
              ],
            ),
          ],
        ),
      ),
    ];
  }

  Widget _modeChip(IbadahSettings s, String mode, String label) {
    final active = s.soundMode == mode;
    return GestureDetector(
      onTap: () => _updateSettings(s.copyWith(soundMode: mode)),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
        decoration: BoxDecoration(
          color: active ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: active ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.14)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: active ? Colors.white : KurmaColors.textMuted),
        ),
      ),
    );
  }

  List<Widget> _buildQiblaSection(IbadahSettings s, QiblaInfo qibla) {
    final diff = _shortestAngleDiff(qibla.bearingDeg, _azimuth);
    final aligned = _compassAvailable && diff.abs() <= 3.0;
    final turnHint = !_compassAvailable
        ? 'Sensor magnetik tidak terdeteksi di perangkat ini. Arah Kiblat: ${qibla.bearingDeg.toStringAsFixed(1)}° dari Utara.'
        : aligned
            ? 'Alhamdulillah, HP tepat menghadap Kiblat!'
            : (diff > 0
                ? 'Putar HP ke kanan ${diff.abs().round()}° menuju Ka\'bah'
                : 'Putar HP ke kiri ${diff.abs().round()}° menuju Ka\'bah');

    return [
      LiquidGlassCard(
        child: Column(
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'KOMPAS ARAH KIBLAT REAL-TIME',
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.3, color: KurmaColors.goldKiswah),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: aligned
                        ? KurmaColors.emeraldActive.withValues(alpha: 0.25)
                        : Colors.white.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: aligned ? KurmaColors.emeraldActive : Colors.white.withValues(alpha: 0.16),
                    ),
                  ),
                  child: Text(
                    aligned ? 'TEPAT KIBLAT' : (_compassAvailable ? 'SENSOR AKTIF' : 'OFFLINE MATH'),
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: aligned ? const Color(0xFF6EE7B7) : KurmaColors.goldKiswah,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            SizedBox(
              width: 260,
              height: 260,
              child: CustomPaint(
                painter: _QiblaCompassPainter(
                  azimuthDeg: _azimuth,
                  qiblaDeg: qibla.bearingDeg,
                  aligned: aligned,
                ),
              ),
            ),
            const SizedBox(height: 16),
            Text(
              turnHint,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: aligned ? const Color(0xFF6EE7B7) : KurmaColors.goldKiswah,
              ),
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                _qiblaStat('Arah Kiblat', '${qibla.bearingDeg.toStringAsFixed(1)}°'),
                const SizedBox(width: 8),
                _qiblaStat('Arah HP', _compassAvailable ? '${_azimuth.toStringAsFixed(0)}°' : 'N/A'),
                const SizedBox(width: 8),
                _qiblaStat('Jarak Ka\'bah', '${qibla.distanceKm.round()} km'),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              _accuracy <= 1
                  ? 'Akurasi sensor rendah — gerakkan HP membentuk pola angka 8 menjauhi logam untuk kalibrasi.'
                  : 'Letakkan HP mendatar sejajar lantai untuk pembacaan sensor magnetik paling akurat.',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
            ),
          ],
        ),
      ),
    ];
  }

  Widget _qiblaStat(String label, String val) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.06),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: Colors.white.withValues(alpha: 0.1)),
        ),
        child: Column(
          children: [
            Text(label, style: const TextStyle(fontSize: 10, color: KurmaColors.textMuted, fontWeight: FontWeight.w600)),
            const SizedBox(height: 3),
            Text(val, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white)),
          ],
        ),
      ),
    );
  }
}

class _QiblaCompassPainter extends CustomPainter {
  final double azimuthDeg;
  final double qiblaDeg;
  final bool aligned;

  const _QiblaCompassPainter({
    required this.azimuthDeg,
    required this.qiblaDeg,
    required this.aligned,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2 - 8;

    // Outer glass ring
    canvas.drawCircle(
      center,
      radius,
      Paint()
        ..color = Colors.white.withValues(alpha: 0.05)
        ..style = PaintingStyle.fill,
    );
    canvas.drawCircle(
      center,
      radius,
      Paint()
        ..color = aligned ? KurmaColors.emeraldActive : KurmaColors.goldKiswah.withValues(alpha: 0.45)
        ..strokeWidth = aligned ? 3.0 : 1.8
        ..style = PaintingStyle.stroke,
    );

    // Fixed device-forward marker at top
    canvas.drawLine(
      Offset(center.dx, center.dy - radius - 4),
      Offset(center.dx, center.dy - radius + 12),
      Paint()
        ..color = Colors.white
        ..strokeWidth = 3
        ..strokeCap = StrokeCap.round,
    );

    // Rotate compass rose by -azimuthDeg
    canvas.save();
    canvas.translate(center.dx, center.dy);
    canvas.rotate(-azimuthDeg * math.pi / 180.0);

    for (int deg = 0; deg < 360; deg += 15) {
      final rad = (deg - 90) * math.pi / 180.0;
      final isMajor = deg % 90 == 0;
      final r1 = radius - (isMajor ? 16 : 9);
      final r2 = radius - 3;
      canvas.drawLine(
        Offset(math.cos(rad) * r1, math.sin(rad) * r1),
        Offset(math.cos(rad) * r2, math.sin(rad) * r2),
        Paint()
          ..color = deg == 0 ? Colors.redAccent : Colors.white.withValues(alpha: isMajor ? 0.75 : 0.25)
          ..strokeWidth = isMajor ? 2.2 : 1.1,
      );
    }

    // Cardinal letters U/T/S/B
    final cardinals = [(0, 'U', Colors.redAccent), (90, 'T', Colors.white70), (180, 'S', Colors.white70), (270, 'B', Colors.white70)];
    for (final c in cardinals) {
      final rad = (c.$1 - 90) * math.pi / 180.0;
      final pt = Offset(math.cos(rad) * (radius - 30), math.sin(rad) * (radius - 30));
      final tp = TextPainter(
        text: TextSpan(text: c.$2, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: c.$3)),
        textDirection: TextDirection.ltr,
      )..layout();
      tp.paint(canvas, pt - Offset(tp.width / 2, tp.height / 2));
    }

    // Qibla needle inside rotating frame
    final qRad = (qiblaDeg - 90) * math.pi / 180.0;
    final needleTip = Offset(math.cos(qRad) * (radius - 42), math.sin(qRad) * (radius - 42));
    final needlePaint = Paint()
      ..color = aligned ? const Color(0xFF34D399) : KurmaColors.goldKiswah
      ..strokeWidth = 4
      ..strokeCap = StrokeCap.round;
    canvas.drawLine(Offset.zero, needleTip, needlePaint);

    // Ka'bah golden square icon at tip
    canvas.save();
    canvas.translate(needleTip.dx, needleTip.dy);
    canvas.rotate(qRad + math.pi / 2);
    final kaabaRect = Rect.fromCenter(center: Offset.zero, width: 22, height: 22);
    canvas.drawRRect(
      RRect.fromRectAndRadius(kaabaRect, const Radius.circular(5)),
      Paint()..color = const Color(0xFF14100C),
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(kaabaRect, const Radius.circular(5)),
      Paint()
        ..color = aligned ? const Color(0xFF34D399) : KurmaColors.goldKiswah
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2,
    );
    canvas.drawLine(
      const Offset(-10, -4),
      const Offset(10, -4),
      Paint()
        ..color = KurmaColors.goldKiswah
        ..strokeWidth = 2.5,
    );
    canvas.restore();
    canvas.restore();

    // Center pivot
    canvas.drawCircle(center, 7, Paint()..color = aligned ? const Color(0xFF34D399) : KurmaColors.amberPrimary);
    canvas.drawCircle(center, 3, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant _QiblaCompassPainter old) =>
      old.azimuthDeg != azimuthDeg || old.qiblaDeg != qiblaDeg || old.aligned != aligned;
}
