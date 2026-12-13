import 'package:flutter_test/flutter_test.dart';
import 'package:kurma_mobile/main.dart';

void main() {
  testWidgets('KurmaApp renders navigation bar', (WidgetTester tester) async {
    await tester.pumpWidget(const KurmaApp());
    await tester.pump(const Duration(milliseconds: 200));

    expect(find.text('Beranda'), findsOneWidget);
    expect(find.text('Pengajian'), findsOneWidget);
    expect(find.text('Layanan'), findsOneWidget);
    expect(find.text('Akun'), findsOneWidget);
  });
}
