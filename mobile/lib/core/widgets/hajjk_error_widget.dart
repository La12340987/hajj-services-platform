import 'package:flutter/material.dart';
import '../../app/localization/app_localization.dart';
import '../../app/theme/app_colors.dart';

/// Standardized error widget with localized retry capability
class HajjkErrorWidget extends StatelessWidget {
  final String? message;
  final VoidCallback? onRetry;

  const HajjkErrorWidget({
    super.key,
    this.message,
    this.onRetry,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final defaultErrorMessage = context.tr('common.error') != 'common.error'
        ? context.tr('common.error')
        : (context.isRtl ? 'حدث خطأ أثناء معالجة الطلب' : 'An error occurred while processing your request');

    final retryLabel = context.tr('common.retry') != 'common.retry'
        ? context.tr('common.retry')
        : (context.isRtl ? 'إعادة المحاولة' : 'Try Again');

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: const BoxDecoration(
                color: AppColors.errorSurface,
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.error_outline_rounded,
                size: 32,
                color: AppColors.error,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              message ?? defaultErrorMessage,
              style: theme.textTheme.titleMedium?.copyWith(
                color: AppColors.error,
                fontFamily: 'Cairo',
              ),
              textAlign: TextAlign.center,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 20),
              ElevatedButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh, size: 18),
                label: Text(
                  retryLabel,
                  style: const TextStyle(
                    fontFamily: 'Cairo',
                    fontWeight: FontWeight.w700,
                  ),
                ),
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size(160, 44),
                  backgroundColor: AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

