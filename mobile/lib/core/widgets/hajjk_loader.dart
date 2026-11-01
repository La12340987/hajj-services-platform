import 'package:flutter/material.dart';
import '../../app/theme/app_colors.dart';

/// Centralized Hajjk Brand Loading Spinner
class HajjkLoader extends StatelessWidget {
  final double size;
  final Color? color;

  const HajjkLoader({
    super.key,
    this.size = 32.0,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SizedBox(
        width: size,
        height: size,
        child: CircularProgressIndicator(
          strokeWidth: 2.8,
          valueColor: AlwaysStoppedAnimation<Color>(
            color ?? AppColors.deepEmerald,
          ),
        ),
      ),
    );
  }
}

