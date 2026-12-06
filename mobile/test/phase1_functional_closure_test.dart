import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/core/errors/app_exception.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/auth/presentation/screens/forgot_password_screen.dart';
import 'package:hajjk_mobile/features/campaigns/data/campaign_review_repository.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_review_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/company_model.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/widgets/details_reviews_section.dart';
import 'package:hajjk_mobile/features/representative/data/representative_repository.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_participations_section.dart';

const Map<String, String> _phase1Ar = {
  'common.loading': 'جاري التحميل...',
  'common.back': 'رجوع',
  'common.delete': 'حذف',
  'errors.unknown': 'حدث خطأ غير متوقع.',
  'auth.forgot_password_title': 'استعادة كلمة المرور',
  'auth.forgot_password_subtitle': 'أدخل بريدك الإلكتروني لإرسال رابط الاستعادة',
  'auth.email': 'البريد الإلكتروني',
  'auth.email_hint': 'name@example.com',
  'auth.err_email_required': 'البريد الإلكتروني مطلوب',
  'auth.err_email_invalid': 'بريد إلكتروني غير صالح',
  'auth.err_token_invalid_or_expired': 'رمز الاستعادة غير صالح أو منتهي',
  'auth.err_password_min': 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
  'auth.err_password_complexity': 'يجب أن تحتوي كلمة المرور على أحرف وأرقام',
  'auth.err_password_mismatch': 'كلمتا المرور غير متطابقتين',
  'auth.recovery_continue': 'إرسال رابط الاستعادة',
  'auth.back_to_login': 'العودة لتسجيل الدخول',
  'auth.security_notice': 'اتصال آمن ومشفر',
  'password_recovery.request_sent': 'إذا كان البريد الإلكتروني مسجلاً لدينا، فقد تم إرسال تعليمات الاستعادة.',
  'password_recovery.reset_success': 'تم تحديث كلمة المرور بنجاح.',
  'password_recovery.open_web_reset': 'إكمال إعادة التعيين عبر صفحة الويب الآمنة',
  'password_recovery.have_token_btn': 'لدي رمز استعادة — تعيين كلمة المرور الآن',
  'password_recovery.token_label': 'رمز الاستعادة',
  'password_recovery.new_password_label': 'كلمة المرور الجديدة',
  'password_recovery.confirm_password_label': 'تأكيد كلمة المرور الجديدة',
  'password_recovery.submit_reset_btn': 'تحديث كلمة المرور',
  'password_recovery.email_delivery_notice': 'تحقق من بريدك الإلكتروني.',
  'reviews.section_title': 'التقييمات والآراء المعتمدة',
  'reviews.total_reviews': 'تقييم معتمد',
  'reviews.average_rating': 'متوسط التقييم',
  'reviews.empty_title': 'لا توجد تقييمات معتمدة بعد',
  'reviews.empty_desc': 'تخضع جميع التقييمات للمراجعة الإدارية.',
  'reviews.write_review': 'أضف تقييمك للحملة',
  'reviews.edit_review': 'تعديل تقييمك',
  'reviews.your_review': 'تقييمك لهذه الحملة',
  'reviews.rating_label': 'التقييم (من 1 إلى 5 نجوم)',
  'reviews.title_label': 'عنوان موجز (اختياري)',
  'reviews.comment_label': 'نص التقييم',
  'reviews.submit_btn': 'إرسال التقييم للمراجعة',
  'reviews.update_btn': 'حفظ التعديل وإعادة الإرسال للمراجعة',
  'reviews.delete_btn': 'حذف التقييم',
  'reviews.moderation_notice': 'تخضع التقييمات للمراجعة الإدارية.',
  'reviews.status_pending_moderation': 'قيد المراجعة الإدارية',
  'reviews.status_approved': 'معتمد ومنشور',
  'reviews.submitted_pending': 'تم إرسال تقييمك للمراجعة الإدارية.',
  'reviews.updated_pending': 'تم تحديث تقييمك وإعادته للمراجعة.',
  'reviews.deleted_ok': 'تم حذف تقييمك بنجاح.',
  'reviews.err_text_length': 'يجب أن يكون نص التقييم 10 أحرف على الأقل.',
  'historical.participations_title': 'سجل مشاركات مواسم الحج السابقة',
  'historical.participations_add': 'إضافة مشاركة موسم سابق',
  'historical.participations_edit': 'تعديل سجل المشاركة',
  'historical.participations_submit': 'إرسال للمراجعة الإدارية',
  'historical.participations_document': 'مستند إثبات داعم (PDF / صورة)',
  'historical.participations_document_attached': 'تم إرفاق مستند داعم',
  'historical.participations_document_preview': 'معاينة / تنزيل المستند',
  'historical.participations_document_remove': 'إزالة المستند',
  'historical.participations_document_invalid_type': 'صيغة الملف غير مدعومة (PDF أو JPG أو PNG فقط).',
  'historical.participations_document_too_large': 'حجم الملف يتجاوز 5 ميجابايت.',
  'historical.status_draft': 'مسودة',
  'historical.status_verified': 'موثق رسمياً',
};

Widget _wrap(Widget child) {
  AppLocalization.setTranslationsForLocale('ar', _phase1Ar);
  return MaterialApp(
    locale: const Locale('ar'),
    supportedLocales: const [Locale('ar'), Locale('en')],
    localizationsDelegates: const [
      AppLocalization.delegate,
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      GlobalCupertinoLocalizations.delegate,
    ],
    home: child,
  );
}

class _FakeReviewRepository extends CampaignReviewRepository {
  List<CampaignReviewModel> approved;
  CampaignReviewModel? ownReview;

  _FakeReviewRepository({
    this.approved = const [],
  });

  @override
  Future<CampaignReviewsPayload> getCampaignReviews(int campaignId, {int page = 1}) async {
    final avg = approved.isEmpty
        ? null
        : approved.map((e) => e.rating).reduce((a, b) => a + b) / approved.length;
    return CampaignReviewsPayload(
      campaignId: campaignId,
      reviewsEnabled: true,
      summary: CampaignReviewsSummaryModel(
        averageRating: avg,
        approvedCount: approved.length,
        distribution: const [
          RatingDistributionBucket(stars: 5, count: 1, percentage: 100),
          RatingDistributionBucket(stars: 4, count: 0, percentage: 0),
          RatingDistributionBucket(stars: 3, count: 0, percentage: 0),
          RatingDistributionBucket(stars: 2, count: 0, percentage: 0),
          RatingDistributionBucket(stars: 1, count: 0, percentage: 0),
        ],
      ),
      items: List.of(approved),
      myReview: ownReview,
      canSubmit: ownReview == null,
    );
  }

  @override
  Future<({CampaignReviewModel? review, String message})> submitReview({
    required int campaignId,
    required int rating,
    String? title,
    required String comment,
  }) async {
    ownReview = CampaignReviewModel(
      id: 501,
      campaignId: campaignId,
      reviewerName: 'أحمد ع.',
      rating: rating,
      reviewTitle: title,
      reviewText: comment,
      status: 'pending_moderation',
      canEdit: true,
      canDelete: true,
    );
    return (review: ownReview, message: 'تم إرسال تقييمك للمراجعة الإدارية.');
  }

  @override
  Future<({CampaignReviewModel? review, String message})> updateReview({
    required int reviewId,
    required int rating,
    String? title,
    required String comment,
  }) async {
    ownReview = CampaignReviewModel(
      id: reviewId,
      campaignId: ownReview?.campaignId ?? 1,
      reviewerName: 'أحمد ع.',
      rating: rating,
      reviewTitle: title,
      reviewText: comment,
      status: 'pending_moderation',
      canEdit: true,
      canDelete: true,
    );
    return (review: ownReview, message: 'تم تحديث تقييمك وإعادته للمراجعة.');
  }

  @override
  Future<String> deleteReview(int reviewId) async {
    ownReview = null;
    return 'تم حذف تقييمك بنجاح.';
  }
}

class _FakeAuthRepository extends AuthRepository {
  bool shouldRateLimit = false;
  int requestCalls = 0;
  int resetCalls = 0;

  @override
  Future<Map<String, dynamic>> requestPasswordReset({required String email}) async {
    requestCalls++;
    if (shouldRateLimit) {
      throw UnknownException(
        technicalMessage: 'تم تجاوز الحد المسموح به لطلبات استعادة كلمة المرور.',
      );
    }
    return {
      'message': 'إذا كان البريد الإلكتروني مسجلاً لدينا، فقد تم إرسال تعليمات الاستعادة.',
      'web_reset_url': 'https://hajjk.online/auth/reset-password.php',
      'expires_in_minutes': 120,
    };
  }

  @override
  Future<String> resetPassword({
    required String email,
    required String token,
    required String password,
    required String passwordConfirmation,
  }) async {
    resetCalls++;
    return 'تم تحديث كلمة المرور بنجاح.';
  }
}

class _FakeParticipationRepo extends RepresentativeRepository {
  List<CompanySeasonParticipationModel> records;
  final List<String> uploadedFilenames = [];
  int previewCalls = 0;
  int removeCalls = 0;
  bool failNextUpload = false;

  _FakeParticipationRepo(this.records);

  @override
  Future<List<CompanySeasonParticipationModel>> uploadParticipationDocument({
    required int participationId,
    required List<int> fileBytes,
    required String filename,
  }) async {
    if (failNextUpload) {
      failNextUpload = false;
      throw ValidationException(
        errors: const {},
        technicalMessage: 'نوع الملف الفعلي غير مطابق للصيغ المسموحة.',
      );
    }
    uploadedFilenames.add(filename);
    records = records.map((r) {
      if (r.id != participationId) return r;
      return CompanySeasonParticipationModel(
        id: r.id,
        companyId: r.companyId,
        seasonYear: r.seasonYear,
        verificationStatus: r.verificationStatus,
        reviewStatus: r.reviewStatus,
        hasDocument: true,
        canEdit: r.canEdit,
        canSubmit: r.canSubmit,
        canDelete: r.canDelete,
      );
    }).toList();
    return List.of(records);
  }

  @override
  Future<({List<int> bytes, String contentType, String? filename})> downloadParticipationDocument(
    int participationId,
  ) async {
    previewCalls++;
    return (
      bytes: '%PDF-1.4\n%%EOF'.codeUnits,
      contentType: 'application/pdf',
      filename: 'participation_2024_$participationId.pdf',
    );
  }

  @override
  Future<List<CompanySeasonParticipationModel>> removeParticipationDocument(
    int participationId,
  ) async {
    removeCalls++;
    records = records.map((r) {
      if (r.id != participationId) return r;
      return CompanySeasonParticipationModel(
        id: r.id,
        companyId: r.companyId,
        seasonYear: r.seasonYear,
        verificationStatus: r.verificationStatus,
        reviewStatus: r.reviewStatus,
        hasDocument: false,
        canEdit: r.canEdit,
        canSubmit: r.canSubmit,
        canDelete: r.canDelete,
      );
    }).toList();
    return List.of(records);
  }
}

void main() {
  group('Task 01 — Flutter Campaign Reviews & Ratings', () {
    testWidgets('Displays approved reviews, submits, edits, and deletes own review cleanly', (tester) async {
      final repo = _FakeReviewRepository(
        approved: const [
          CampaignReviewModel(
            id: 10,
            campaignId: 1,
            reviewerName: 'خالد م.',
            rating: 5,
            reviewTitle: 'خدمة متميزة',
            reviewText: 'تنظيم ممتاز في منى وعرفات ووجبات طازجة.',
            status: 'approved',
          ),
        ],
      );

      await tester.pumpWidget(
        _wrap(
          Scaffold(
            body: SingleChildScrollView(
              child: DetailsReviewsSection(campaignId: 1, repository: repo),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('5.0'), findsOneWidget);
      expect(find.text('خالد م.'), findsOneWidget);
      expect(find.byKey(const Key('write_review_btn')), findsOneWidget);

      // Submit new review
      await tester.tap(find.byKey(const Key('write_review_btn')));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('review_title_field')), 'تجربة طيبة');
      await tester.enterText(
        find.byKey(const Key('review_comment_field')),
        'الخدمات كانت جيدة جداً والتنقل منظم ومريح.',
      );
      await tester.tap(find.byKey(const Key('submit_review_btn')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('my_review_card')), findsOneWidget);
      expect(find.text('قيد المراجعة الإدارية'), findsOneWidget);

      // Edit own review
      await tester.tap(find.byKey(const Key('edit_own_review_btn')));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('review_comment_field')),
        'تم تعديل نص التقييم بعد مراجعة تفاصيل الإعاشة.',
      );
      await tester.tap(find.byKey(const Key('submit_review_btn')));
      await tester.pumpAndSettle();
      expect(repo.ownReview?.status, 'pending_moderation');

      // Delete own review
      await tester.tap(find.byKey(const Key('delete_own_review_btn')));
      await tester.pumpAndSettle();
      expect(repo.ownReview, isNull);
    });
  });

  group('Task 02 — Flutter Functional Password Recovery', () {
    testWidgets('Submits recovery request, handles rate-limit errors, and completes token reset', (tester) async {
      final authRepo = _FakeAuthRepository();

      await tester.pumpWidget(_wrap(ForgotPasswordScreen(repository: authRepo)));
      await tester.pumpAndSettle();

      // 1. Valid request -> shows confirmation & web reset button
      await tester.enterText(find.byKey(const Key('forgot_password_email_field')), 'pilgrim@example.com');
      await tester.tap(find.byKey(const Key('forgot_password_submit_btn')));
      await tester.pumpAndSettle();

      expect(authRepo.requestCalls, 1);
      expect(find.byKey(const Key('open_web_reset_btn')), findsOneWidget);

      // 2. Complete reset with token inside app
      await tester.ensureVisible(find.byKey(const Key('toggle_token_reset_btn')));
      await tester.tap(find.byKey(const Key('toggle_token_reset_btn')));
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.byKey(const Key('reset_token_field')));
      await tester.enterText(find.byKey(const Key('reset_token_field')), 'tok_123456');
      await tester.enterText(find.byKey(const Key('reset_new_password_field')), 'SecurePass99');
      await tester.enterText(find.byKey(const Key('reset_confirm_password_field')), 'SecurePass99');
      await tester.ensureVisible(find.byKey(const Key('complete_password_reset_btn')));
      await tester.tap(find.byKey(const Key('complete_password_reset_btn')));
      await tester.pumpAndSettle();

      expect(authRepo.resetCalls, 1);
      expect(find.text('تم تحديث كلمة المرور بنجاح.'), findsOneWidget);

      // 3. Rate-limit error handled cleanly
      authRepo.shouldRateLimit = true;
      await tester.ensureVisible(find.byKey(const Key('forgot_password_submit_btn')));
      await tester.tap(find.byKey(const Key('forgot_password_submit_btn')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('forgot_password_error_banner')), findsOneWidget);
    });
  });

  group('Tasks 03 & 04 — Flutter PDF/Image Upload, Validation, Preview & Locked Records', () {
    testWidgets('Uploads PDF and PNG, rejects unsupported/oversized files, handles cancel/error, previews & respects lock', (tester) async {
      final editable = CompanySeasonParticipationModel(
        id: 1,
        companyId: 10,
        seasonYear: 2024,
        verificationStatus: 'unverified',
        reviewStatus: 'draft',
        hasDocument: false,
        canEdit: true,
        canSubmit: true,
        canDelete: true,
      );
      final locked = CompanySeasonParticipationModel(
        id: 2,
        companyId: 10,
        seasonYear: 2023,
        verificationStatus: 'verified',
        reviewStatus: 'approved',
        hasDocument: true,
        canEdit: false,
        canSubmit: false,
        canDelete: false,
      );

      final repo = _FakeParticipationRepo([editable, locked]);
      PickedParticipationFile? nextPickedFile;

      await tester.pumpWidget(
        _wrap(
          Scaffold(
            body: SingleChildScrollView(
              child: RepresentativeParticipationsSection(
                repository: repo,
                initialParticipations: repo.records,
                isFixtureMode: true,
                filePickerOverride: () async => nextPickedFile,
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Locked record has NO upload/remove buttons, but HAS authenticated preview button
      expect(find.byKey(const Key('doc_participation_btn_2')), findsNothing);
      expect(find.byKey(const Key('remove_doc_btn_2')), findsNothing);
      expect(find.byKey(const Key('preview_doc_btn_2')), findsOneWidget);

      // 1. Cancellation safely does nothing
      nextPickedFile = null;
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.uploadedFilenames, isEmpty);

      // 2. Unsupported extension rejected client-side
      nextPickedFile = const PickedParticipationFile(filename: 'script.exe', bytes: [1, 2, 3]);
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.uploadedFilenames, isEmpty);
      expect(find.text('صيغة الملف غير مدعومة (PDF أو JPG أو PNG فقط).'), findsOneWidget);

      // 3. Oversized file (> 5 MB) rejected client-side
      nextPickedFile = PickedParticipationFile(
        filename: 'huge.pdf',
        bytes: List<int>.filled((5 * 1024 * 1024) + 10, 65),
      );
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.uploadedFilenames, isEmpty);
      expect(find.text('حجم الملف يتجاوز 5 ميجابايت.'), findsOneWidget);

      // 4. Valid PDF upload succeeds, displays filename & allows authenticated preview
      nextPickedFile = PickedParticipationFile(
        filename: 'license_proof_2024.pdf',
        bytes: '%PDF-1.4\n%%EOF'.codeUnits,
      );
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.uploadedFilenames, contains('license_proof_2024.pdf'));
      expect(find.text('license_proof_2024.pdf'), findsOneWidget);

      // 5. Authenticated preview dialog opens via Bearer repository method
      await tester.tap(find.byKey(const Key('preview_doc_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.previewCalls, 1);
      expect(find.byKey(const Key('participation_doc_preview_dialog_1')), findsOneWidget);
      await tester.tap(find.text('رجوع'));
      await tester.pumpAndSettle();

      // 6. Image (PNG) upload regression succeeds
      nextPickedFile = const PickedParticipationFile(filename: 'cert_scan.png', bytes: [137, 80, 78, 71]);
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.uploadedFilenames, contains('cert_scan.png'));

      // 7. API validation error handled gracefully via SnackBar
      repo.failNextUpload = true;
      nextPickedFile = const PickedParticipationFile(filename: 'bad_mime.pdf', bytes: [1, 2, 3, 4]);
      await tester.tap(find.byKey(const Key('doc_participation_btn_1')));
      await tester.pumpAndSettle();
      expect(find.text('نوع الملف الفعلي غير مطابق للصيغ المسموحة.'), findsOneWidget);

      // 8. Editable document removal works cleanly
      await tester.tap(find.byKey(const Key('remove_doc_btn_1')));
      await tester.pumpAndSettle();
      expect(repo.removeCalls, 1);
    });
  });
}
