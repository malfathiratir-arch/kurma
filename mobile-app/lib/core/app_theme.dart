import 'dart:ui';
import 'package:flutter/material.dart';

class KurmaColors {
  static const canvas = Color(0xFF090706);
  static const surfaceDark = Color(0xFF140E0A);
  static const amberPrimary = Color(0xFFE07A16);
  static const amberBright = Color(0xFFF59E0B);
  static const goldKiswah = Color(0xFFF3B34C);
  static const textPrimary = Color(0xFFF7F2EA);
  static const textMuted = Color(0xFFC2B5A6);
  static const emeraldActive = Color(0xFF34D399);
}

ThemeData buildKurmaTheme() {
  return ThemeData(
    useMaterial3: true,
    brightness: Brightness.dark,
    scaffoldBackgroundColor: KurmaColors.canvas,
    colorScheme: const ColorScheme.dark(
      primary: KurmaColors.amberPrimary,
      secondary: KurmaColors.goldKiswah,
      surface: KurmaColors.surfaceDark,
      onPrimary: Colors.white,
      onSurface: KurmaColors.textPrimary,
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.black.withValues(alpha: 0.45),
      hintStyle: const TextStyle(color: Color(0xFF8C7E70), fontSize: 13),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(18),
        borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.16)),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(18),
        borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.16)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(18),
        borderSide: const BorderSide(color: KurmaColors.goldKiswah, width: 1.5),
      ),
    ),
  );
}

/// Frosted Liquid Glass card with soft Apple iOS squircle curve and top specular highlight.
class LiquidGlassCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;
  final double borderRadius;
  final Color? tint;
  final Color? borderColor;
  final VoidCallback? onTap;

  const LiquidGlassCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
    this.borderRadius = 26,
    this.tint,
    this.borderColor,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final radius = BorderRadius.circular(borderRadius);
    final base = Container(
      decoration: BoxDecoration(
        borderRadius: radius,
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            (tint ?? const Color(0xFFFFF0DA)).withValues(alpha: 0.13),
            const Color(0xFF18100B).withValues(alpha: 0.46),
            const Color(0xFF0A0705).withValues(alpha: 0.62),
          ],
        ),
        border: Border.all(
          color: borderColor ?? const Color(0xFFFFE0B2).withValues(alpha: 0.24),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.48),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Padding(padding: padding, child: child),
    );

    return ClipRRect(
      borderRadius: radius,
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 18, sigmaY: 18),
        child: onTap != null
            ? Material(
                color: Colors.transparent,
                child: InkWell(
                  borderRadius: radius,
                  onTap: onTap,
                  child: base,
                ),
              )
            : base,
      ),
    );
  }
}

class AmberCapsuleButton extends StatelessWidget {
  final String label;
  final IconData? icon;
  final VoidCallback? onPressed;
  final bool gold;
  final bool compact;

  const AmberCapsuleButton({
    super.key,
    required this.label,
    this.icon,
    this.onPressed,
    this.gold = false,
    this.compact = false,
  });

  @override
  Widget build(BuildContext context) {
    final bgTop = gold ? const Color(0xFFF6C26B) : const Color(0xFFEA8A28);
    final bgBottom = gold ? const Color(0xFFE9A538) : KurmaColors.amberPrimary;
    final fg = gold ? const Color(0xFF160E07) : Colors.white;

    return GestureDetector(
      onTap: onPressed,
      child: Container(
        padding: EdgeInsets.symmetric(
          horizontal: compact ? 14 : 18,
          vertical: compact ? 9 : 12,
        ),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(999),
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [bgTop, bgBottom],
          ),
          border: Border.all(
            color: const Color(0xFFFFECD0).withValues(alpha: 0.45),
          ),
          boxShadow: [
            BoxShadow(
              color: KurmaColors.amberPrimary.withValues(alpha: 0.32),
              blurRadius: 14,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (icon != null) ...[
              Icon(icon, size: compact ? 15 : 17, color: fg),
              const SizedBox(width: 7),
            ],
            Text(
              label,
              style: TextStyle(
                color: fg,
                fontWeight: FontWeight.w700,
                fontSize: compact ? 12 : 13,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

String formatRupiah(num value) {
  final str = value.round().toString();
  final buf = StringBuffer();
  for (int i = 0; i < str.length; i++) {
    final revIdx = str.length - i;
    buf.write(str[i]);
    if (revIdx > 1 && revIdx % 3 == 1) {
      buf.write('.');
    }
  }
  return 'Rp $buf';
}

const _monthsId = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];

const _daysId = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

String formatTanggalId(String? iso) {
  if (iso == null || iso.isEmpty) return '-';
  final parsed = DateTime.tryParse(iso.split('T').first);
  if (parsed == null) return iso;
  final day = _daysId[parsed.weekday - 1];
  final month = _monthsId[parsed.month - 1];
  return '$day, ${parsed.day} $month ${parsed.year}';
}
