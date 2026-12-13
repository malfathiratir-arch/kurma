import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kurma_mobile/core/app_theme.dart';
import 'package:kurma_mobile/core/app_updater.dart';
import 'package:kurma_mobile/core/kurma_api.dart';
import 'package:kurma_mobile/core/prefs_store.dart';
import 'package:kurma_mobile/main.dart';
import 'package:kurma_mobile/screens/akun_tab.dart';

void main() {
  test('Cloud Render is default API server URL', () {
    expect(PrefsStore.defaultServerUrl, 'https://kurma-sistem-api.onrender.com');
    final api = KurmaApi(baseUrl: PrefsStore.defaultServerUrl);
    expect(api.inferWebUrl(), 'https://kurma-sistem.onrender.com');
  });

  test('AppUpdater detects newer build and semver versions', () {
    const local = LocalVersionInfo(version: '1.1.0', buildNumber: 2);
    expect(AppUpdater.isNewerVersion(local, '1.1.0', 2), isFalse);
    expect(AppUpdater.isNewerVersion(local, '1.1.0', 3), isTrue);
    expect(AppUpdater.isNewerVersion(local, '1.2.0', 2), isTrue);
    expect(AppUpdater.isNewerVersion(local, '1.0.0', 1), isFalse);
  });

  testWidgets('KurmaApp renders navigation bar cleanly', (WidgetTester tester) async {
    await tester.pumpWidget(const KurmaApp());
    for (int i = 0; i < 10; i++) {
      await tester.pump(const Duration(milliseconds: 50));
    }

    expect(find.text('Beranda'), findsOneWidget);
    expect(find.text('Pengajian'), findsOneWidget);
    expect(find.text('Layanan'), findsOneWidget);
    expect(find.text('Akun'), findsOneWidget);
  });

  testWidgets('AkunTab renders Cloud Render login, updater, and server presets', (WidgetTester tester) async {
    final api = KurmaApi(baseUrl: PrefsStore.cloudServerUrl);
    await tester.pumpWidget(
      MaterialApp(
        theme: buildKurmaTheme(),
        home: Scaffold(
          body: AkunTab(
            api: api,
            user: null,
            serverUrl: PrefsStore.cloudServerUrl,
            onSignedIn: (_, _) async {},
            onSignedOut: () async {},
            onUpdateServer: (_) async {},
          ),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('Masuk Pengurus / Admin / Ketua'), findsOneWidget);
    expect(find.text('Username (contoh: admin)'), findsOneWidget);
    final listScroll = find.byType(Scrollable).first;
    await tester.scrollUntilVisible(find.text('PEMBARUAN APLIKASI'), 200, scrollable: listScroll);
    expect(find.text('PEMBARUAN APLIKASI'), findsOneWidget);
    expect(find.text('Cek Pembaruan'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Cloud Render'), 200, scrollable: listScroll);
    expect(find.text('Cloud Render'), findsOneWidget);
  });
}
