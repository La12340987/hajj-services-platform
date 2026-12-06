import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hajjk_mobile/features/representative/data/models/campaign_wizard_model.dart';
import 'package:hajjk_mobile/features/representative/data/models/representative_dashboard_model.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_campaign_card.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_review_card.dart';

void main() {
  group('Representative Category Flow & Presentation Tests', () {
    test('RepresentativeCampaignItemModel parses category fields and localizedCategory correctly', () {
      final json = {
        'submission_id': 101,
        'representative_id': 13,
        'company_id': 99992,
        'campaign_id': 500,
        'submission_status': 'submitted',
        'current_step': 7,
        'campaign_name_ar': 'حملة النور الاقتصادية',
        'campaign_name_en': 'Al-Noor Economy Campaign',
        'season_year': 2027,
        'price': 12500,
        'category_id': 8,
        'category_name_ar': 'باقة اقتصادية',
        'category_name_en': 'Economy Package',
      };

      final item = RepresentativeCampaignItemModel.fromJson(json);

      expect(item.categoryNameAr, equals('باقة اقتصادية'));
      expect(item.categoryNameEn, equals('Economy Package'));
      expect(item.localizedCategory(true), equals('باقة اقتصادية'));
      expect(item.localizedCategory(false), equals('Economy Package'));
    });

    test('CampaignWizardModel parses persisted category fields', () {
      final json = {
        'campaign_id': 500,
        'submission_id': 101,
        'company_id': 99992,
        'category_id': 8,
        'category_name_ar': 'باقة اقتصادية',
        'category_name_en': 'Economy Package',
        'campaign_name_ar': 'حملة النور',
        'season_year': 2027,
        'submission_status': 'draft',
        'categories': [
          {'id': 8, 'name_ar': 'باقة اقتصادية', 'name_en': 'Economy Package', 'is_active': true},
          {'id': 9, 'name_ar': 'باقة متميزة', 'name_en': 'VIP Package', 'is_active': true},
        ],
      };

      final wizard = CampaignWizardModel.fromJson(json);

      expect(wizard.categoryId, equals(8));
      expect(wizard.categoryNameAr, equals('باقة اقتصادية'));
      expect(wizard.categoryNameEn, equals('Economy Package'));
      expect(wizard.categories.length, equals(2));
      expect(wizard.categories.first.id, equals(8));
    });

    testWidgets('RepresentativeReviewCard displays persisted category label', (tester) async {
      final campaign = RepresentativeCampaignItemModel.fromJson({
        'submission_id': 101,
        'campaign_id': 500,
        'submission_status': 'submitted',
        'campaign_name_ar': 'حملة النور',
        'season_year': 2027,
        'price': 15000,
        'category_name_ar': 'باقة اقتصادية',
        'category_name_en': 'Economy Package',
      });

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: SizedBox(
              height: 400,
              width: 300,
              child: RepresentativeReviewCard(
                campaign: campaign,
              ),
            ),
          ),
        ),
      );

      expect(find.text('باقة اقتصادية'), findsOneWidget);
    });

    testWidgets('RepresentativeCampaignCard displays persisted category label', (tester) async {
      final campaign = RepresentativeCampaignItemModel.fromJson({
        'submission_id': 101,
        'campaign_id': 500,
        'submission_status': 'draft',
        'campaign_name_ar': 'حملة النور',
        'season_year': 2027,
        'price': 15000,
        'category_name_ar': 'باقة اقتصادية',
        'category_name_en': 'Economy Package',
      });

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: SizedBox(
              height: 400,
              width: 300,
              child: RepresentativeCampaignCard(
                campaign: campaign,
              ),
            ),
          ),
        ),
      );

      expect(find.text('باقة اقتصادية'), findsOneWidget);
    });
  });
}
