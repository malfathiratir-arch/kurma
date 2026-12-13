import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kurma_mobile/core/app_theme.dart';
import 'package:kurma_mobile/core/app_updater.dart';
import 'package:kurma_mobile/core/ibadah_service.dart';
import 'package:kurma_mobile/core/kurma_api.dart';
import 'package:kurma_mobile/core/prayer_times.dart';
import 'package:kurma_mobile/core/prefs_store.dart';
import 'package:kurma_mobile/main.dart';
import 'package:kurma_mobile/screens/akun_tab.dart';
import 'package:kurma_mobile/screens/ibadah_tab.dart';

void main() {
  test('Cloud Render is default API server URL with Murottal asset URL', () {
    expect(PrefsStore.defaultServerUrl, 'https://kurma-sistem-api.onrender.com');
    final api = KurmaApi(baseUrl: PrefsStore.defaultServerUrl);
    expect(api.inferWebUrl(), 'https://kurma-sistem.onrender.com');
    expect(api.murottalUrl, 'https://kurma-sistem.onrender.com/media/music/murottal.mp3');
  });

  test('PrayerCalculator computes ordered Kemenag prayer times & Qibla for Bogor', () {
    final day = PrayerCalculator.computeDay(DateTime(2026, 12, 13), -6.6435, 106.8427, 7);
    final subuh = day.byKey('subuh').time;
    final dzuhur = day.byKey('dzuhur').time;
    final ashar = day.byKey('ashar').time;
    final maghrib = day.byKey('maghrib').time;
    final isya = day.byKey('isya').time;

    expect(subuh.isBefore(dzuhur), isTrue);
    expect(dzuhur.isBefore(ashar), isTrue);
    expect(ashar.isBefore(maghrib), isTrue);
    expect(maghrib.isBefore(isya), isTrue);

    final qibla = PrayerCalculator.computeQibla(-6.6435, 106.8427);
    expect(qibla.bearingDeg, closeTo(295.1, 1.5));
    expect(qibla.distanceKm, closeTo(7960, 200));
  });

  test('AppUpdater detects newer build and semver versions', () {
    const local = LocalVersionInfo(version: '2.0.0', buildNumber: 3);
    expect(AppUpdater.isNewerVersion(local, '2.0.0', 3), isFalse);
    expect(AppUpdater.isNewerVersion(local, '2.0.0', 4), isTrue);
    expect(AppUpdater.isNewerVersion(local, '2.1.0', 3), isTrue);
    expect(AppUpdater.isNewerVersion(local, '1.1.0', 2), isFalse);
  });

  testWidgets('KurmaApp renders 5-tab navigation bar cleanly', (WidgetTester tester) async {
    await tester.pumpWidget(const KurmaApp());
    for (int i = 0; i < 10; i++) {
      await tester.pump(const Duration(milliseconds: 50));
    }

    expect(find.text('Beranda'), findsOneWidget);
    expect(find.text('Pengajian'), findsOneWidget);
    expect(find.text('Ibadah'), findsOneWidget);
    expect(find.text('Layanan'), findsOneWidget);
    expect(find.text('Akun'), findsOneWidget);
  });

  testWidgets('IbadahTab shows Prayer Schedule, Adzan test button & Qibla Compass', (WidgetTester tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: buildKurmaTheme(),
        home: Scaffold(
          body: IbadahTab(
            settings: IbadahSettings.defaults(),
            onSettingsChanged: (_) {},
          ),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('JADWAL SHOLAT HARI INI (KEMENAG)'), findsOneWidget);
    expect(find.text('Subuh'), findsOneWidget);
    expect(find.text('Dzuhur'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Tes Suara Adzan'), 200, scrollable: find.byType(Scrollable).first);
    expect(find.text('Tes Suara Adzan'), findsOneWidget);

    await tester.scrollUntilVisible(find.text('Kompas Kiblat'), -200, scrollable: find.byType(Scrollable).first);
    await tester.tap(find.text('Kompas Kiblat'));
    await tester.pump();
    expect(find.text('KOMPAS ARAH KIBLAT REAL-TIME'), findsOneWidget);
  });

  testWidgets('AkunTab renders Admin Work Panel when signed in as admin', (WidgetTester tester) async {
    final api = KurmaApi(baseUrl: PrefsStore.cloudServerUrl);
    await tester.pumpWidget(
      MaterialApp(
        theme: buildKurmaTheme(),
        home: Scaffold(
          body: AkunTab(
            api: api,
            user: const {'id': 1, 'nama': 'Super Admin', 'role': 'admin'},
            serverUrl: PrefsStore.cloudServerUrl,
            dashboard: const {},
            pengurusList: const [],
            absensiList: const [],
            absensiTanggal: const [],
            sumbanganList: const [],
            dakwahList: const [],
            terpalList: const [],
            piketList: const [],
            onSignedIn: (_, _) async {},
            onSignedOut: () async {},
            onUpdateServer: (_) async {},
            onRefresh: () async {},
          ),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('PANEL KERJA PENGURUS & ADMIN'), findsOneWidget);
    expect(find.text('Kelola Pengguna'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('PEMBARUAN APLIKASI'), 200, scrollable: find.byType(Scrollable).first);
    expect(find.text('PEMBARUAN APLIKASI'), findsOneWidget);
  });
}
