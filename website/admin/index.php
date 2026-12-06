<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminDashboardRepository.php';
require_once $projectRoot . '/backend/services/AdminDashboardService.php';

use HajjPlatform\Services\AdminDashboardService;

// Fetch authentic dashboard payload via repository & service
$dashboardService = new AdminDashboardService();
$dashboardData = $dashboardService->getDashboardData();

$counts = $dashboardData['counts'] ?? [];
$reviewQueue = $dashboardData['review_queue'] ?? [];
$recentActivity = $dashboardData['recent_activity'] ?? [];
$campaignBreakdown = $dashboardData['campaign_breakdown'] ?? [];
$verificationBreakdown = $dashboardData['verification_breakdown'] ?? [];
$userRoleBreakdown = $dashboardData['user_role_breakdown'] ?? [];
$season = $dashboardData['season'] ?? '2026';

$activeAdminPage = 'dashboard';
$siteTitle = $isRtl ? 'لوحة تحكم حجك | الإدارة العامة' : 'Hajjk Admin Dashboard';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. KPI / Metric Strip (Real Database Counts Only) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'المؤشرات الرئيسية' : 'Key Performance Indicators' ?>">
        <!-- Metric 1: Total Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total_campaigns']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الحملات' : 'Total Campaigns' ?></span>
            </div>
        </div>

        <!-- Metric 2: Published Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['published_campaigns']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات المنشورة' : 'Published Campaigns' ?></span>
            </div>
        </div>

        <!-- Metric 3: Pending Submissions -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['pending_submissions']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'قيد المراجعة والتدقيق' : 'Pending Review' ?></span>
            </div>
        </div>

        <!-- Metric 4: Data Sources -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('database', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['data_sources']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></span>
            </div>
        </div>

        <!-- Metric 5: Total Users -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('users', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total_users']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي المستخدمين' : 'Total Users' ?></span>
            </div>
        </div>

        <!-- Metric 6: Campaign Representatives -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('user', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['representatives']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'ممثلو الحملات' : 'Campaign Reps' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Primary Review Queue & Recent Activity Split Grid -->
    <div class="admin-split-grid">
        <!-- 3.1 Primary Review Queue (قائمة المراجعة) -->
        <div class="admin-card">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('clipboard', 'icon-sm') ?>
                    </div>
                    <h2 class="card-heading"><?= $isRtl ? 'قائمة المراجعة والتدقيق' : 'Primary Review Queue' ?></h2>
                </div>
                <span class="status-pill status-submitted">
                    <?= number_format(count($reviewQueue)) ?> <?= $isRtl ? 'طلبات' : 'requests' ?>
                </span>
            </div>

            <div class="admin-card-body" style="padding: 0;">
                <?php if (!empty($reviewQueue)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th><?= $isRtl ? 'الحملة / الطلب' : 'Campaign / Submission' ?></th>
                                    <th><?= $isRtl ? 'الشركة / الممثل' : 'Company / Rep' ?></th>
                                    <th><?= $isRtl ? 'تاريخ التقديم' : 'Submitted Date' ?></th>
                                    <th><?= $isRtl ? 'حالة المراجعة' : 'Review State' ?></th>
                                    <th><?= $isRtl ? 'التوثيق' : 'Verification' ?></th>
                                    <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reviewQueue as $item): ?>
                                    <?php 
                                        $isRepType = (($item['queue_type'] ?? '') === 'representative_account');
                                        $typeBadgeAr = $isRepType ? 'طلب حساب ممثل' : 'طلب نشر حملة';
                                        $typeBadgeEn = $isRepType ? 'Representative Account' : 'Campaign Publication';
                                        $typeBadgeClass = $isRepType ? 'badge-gold' : 'badge-emerald';
                                        $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en'] ?: ('طلب رقم #' . $item['id'])) : ($item['campaign_name_en'] ?: $item['campaign_name_ar'] ?: ('Submission #' . $item['id']));
                                        $compName = $isRtl ? ($item['company_name_ar'] ?: $item['representative_name']) : ($item['company_name_en'] ?: $item['representative_name']);
                                        $subDate = !empty($item['submitted_at']) ? date('Y-m-d', strtotime($item['submitted_at'])) : date('Y-m-d', strtotime($item['created_at']));
                                        $revStatus = $item['submission_status'] ?? 'submitted';
                                        $verStatus = $item['verification_summary'] ?? 'unverified';
                                        $actionUrl = !empty($item['action_url']) ? base_url($item['action_url']) : '#';
                                    ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.25rem;">
                                                <span class="badge <?= $typeBadgeClass ?>" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">
                                                    <?= $isRtl ? $typeBadgeAr : $typeBadgeEn ?>
                                                </span>
                                            </div>
                                            <strong style="display: block; color: var(--admin-text-title);"><?= e($campName) ?></strong>
                                            <span style="font-size: 0.76rem; color: var(--admin-text-muted);">ID: #<?= (int)$item['id'] ?></span>
                                        </td>
                                        <td>
                                            <div><?= e($compName) ?></div>
                                            <div style="font-size: 0.74rem; color: var(--admin-text-muted);"><?= e($item['representative_email'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.82rem; font-variant-numeric: tabular-nums;"><?= e($subDate) ?></span>
                                        </td>
                                        <td>
                                            <span class="status-pill status-<?= e($revStatus) ?>">
                                                <?= e($revStatus) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-pill status-<?= e($verStatus) ?>">
                                                <?= e($verStatus) ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="admin-table-actions">
                                                <a href="<?= e($actionUrl) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'عرض ملف المراجعة' : 'View Submission Details' ?>" aria-label="<?= $isRtl ? 'عرض ملف المراجعة' : 'View Submission Details' ?>">
                                                    <?= icon('eye', 'icon-xs') ?>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="admin-empty-state">
                        <div class="empty-icon-wrap">
                            <?= icon('shield-check', 'icon-md') ?>
                        </div>
                        <h3 class="empty-title"><?= $isRtl ? 'لا توجد طلبات معلقة بانتظار المراجعة' : 'No Pending Review Submissions' ?></h3>
                        <p class="empty-desc">
                            <?= $isRtl ? 'تظهر هنا طلبات الحملات المرفوعة من ممثلي الشركات المعتمدة للمراجعة والتدقيق الإداري.' : 'All campaign submission packages and audit requests will appear here for administrative verification.' ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3.2 Recent Activity (النشاط الإداري الأخير) -->
        <div class="admin-card">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('activity', 'icon-sm') ?>
                    </div>
                    <h2 class="card-heading"><?= $isRtl ? 'النشاط الإداري الأخير' : 'Recent Activity' ?></h2>
                </div>
            </div>

            <div class="admin-card-body">
                <?php if (!empty($recentActivity)): ?>
                    <div class="activity-list">
                        <?php foreach ($recentActivity as $act): ?>
                            <?php 
                                $actTime = !empty($act['created_at']) ? date('Y-m-d H:i', strtotime($act['created_at'])) : '';
                                $actor = !empty($act['actor_name']) ? $act['actor_name'] : ($isRtl ? 'النظام' : 'System');
                            ?>
                            <div class="activity-item">
                                <div class="activity-icon-bullet">
                                    <?= icon('activity', 'icon-xs') ?>
                                </div>
                                <div class="activity-detail">
                                    <div class="activity-header">
                                        <strong><?= e($actor) ?></strong>: <?= e($act['action'] ?? '') ?>
                                    </div>
                                    <span class="activity-time"><?= e($actTime) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="admin-empty-state">
                        <div class="empty-icon-wrap">
                            <?= icon('clock', 'icon-md') ?>
                        </div>
                        <h3 class="empty-title"><?= $isRtl ? 'لا توجد أنشطة إدارية حديثة' : 'No Recent Administrative Activities' ?></h3>
                        <p class="empty-desc">
                            <?= $isRtl ? 'تُسجل هنا جميع العمليات الإدارية وسجلات التدقيق فور حدوثها بالمنظومة.' : 'Audit logs, provenance verifications, and administrative actions will be logged here.' ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 4. Authentic Real-Data Analytics Area -->
    <section class="admin-card" id="analytics" aria-labelledby="analytics-heading">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('bar-chart', 'icon-sm') ?>
                </div>
                <h2 id="analytics-heading" class="card-heading"><?= $isRtl ? 'تحليلات وحالة بيانات المنظومة' : 'Platform Data & Analytics Overview' ?></h2>
            </div>
            <span class="nav-badge-soon"><?= $isRtl ? 'بيانات حقيقية' : 'Authentic Data' ?></span>
        </div>

        <div class="admin-card-body">
            <div class="analytics-cards-grid">
                <!-- Analytics Card 1: Campaign Visibility Breakdown -->
                <div style="background: var(--admin-bg-muted); padding: 1.25rem; border-radius: 12px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 0.92rem; margin: 0 0 1rem; color: var(--admin-text-title); font-weight: 700;">
                        <?= $isRtl ? 'حالات الحملات بالمنظومة' : 'Campaigns by Status' ?>
                    </h3>
                    <?php if (!empty($campaignBreakdown)): ?>
                        <?php 
                            $totalCamp = max(1, array_sum(array_column($campaignBreakdown, 'count')));
                        ?>
                        <?php foreach ($campaignBreakdown as $bItem): ?>
                            <?php 
                                $pct = round(($bItem['count'] / $totalCamp) * 100);
                            ?>
                            <div class="analytics-metric-row">
                                <div class="analytics-row-header">
                                    <span><?= e($bItem['visibility_status']) ?></span>
                                    <span><?= (int)$bItem['count'] ?> (<?= (int)$pct ?>%)</span>
                                </div>
                                <div class="analytics-progress-bar">
                                    <div class="analytics-progress-fill" style="width: <?= (int)$pct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1rem;">
                            <p class="empty-desc" style="font-size: 0.8rem;"><?= $isRtl ? 'لا توجد حملات مسجلة حالياً.' : 'No campaigns registered yet.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Analytics Card 2: Verification Breakdown -->
                <div style="background: var(--admin-bg-muted); padding: 1.25rem; border-radius: 12px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 0.92rem; margin: 0 0 1rem; color: var(--admin-text-title); font-weight: 700;">
                        <?= $isRtl ? 'مستويات التوثيق والموثوقية' : 'Verification Breakdown' ?>
                    </h3>
                    <?php if (!empty($verificationBreakdown)): ?>
                        <?php 
                            $totalVer = max(1, array_sum(array_column($verificationBreakdown, 'count')));
                        ?>
                        <?php foreach ($verificationBreakdown as $vItem): ?>
                            <?php 
                                $vPct = round(($vItem['count'] / $totalVer) * 100);
                            ?>
                            <div class="analytics-metric-row">
                                <div class="analytics-row-header">
                                    <span><?= e($vItem['verification_summary']) ?></span>
                                    <span><?= (int)$vItem['count'] ?> (<?= (int)$vPct ?>%)</span>
                                </div>
                                <div class="analytics-progress-bar">
                                    <div class="analytics-progress-fill" style="width: <?= (int)$vPct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1rem;">
                            <p class="empty-desc" style="font-size: 0.8rem;"><?= $isRtl ? 'لا توجد بيانات توثيق مسجلة حالياً.' : 'No verification records found.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Analytics Card 3: Logistics Services Distribution -->
                <div style="background: var(--admin-bg-muted); padding: 1.25rem; border-radius: 12px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 0.92rem; margin: 0 0 1rem; color: var(--admin-text-title); font-weight: 700;">
                        <?= $isRtl ? 'سجلات الخدمات اللوجستية' : 'Logistics Records Distribution' ?>
                    </h3>
                    <?php 
                        $totalLogistics = max(1, $counts['housing_records'] + $counts['transport_records'] + $counts['meal_records']);
                        $hPct = round(($counts['housing_records'] / $totalLogistics) * 100);
                        $tPct = round(($counts['transport_records'] / $totalLogistics) * 100);
                        $mPct = round(($counts['meal_records'] / $totalLogistics) * 100);
                    ?>
                    <?php if ($totalLogistics > 1 || ($counts['housing_records'] + $counts['transport_records'] + $counts['meal_records']) > 0): ?>
                        <div class="analytics-metric-row">
                            <div class="analytics-row-header">
                                <span><?= $isRtl ? 'السكن والإقامة' : 'Housing' ?></span>
                                <span><?= (int)$counts['housing_records'] ?> (<?= (int)$hPct ?>%)</span>
                            </div>
                            <div class="analytics-progress-bar">
                                <div class="analytics-progress-fill" style="width: <?= (int)$hPct ?>%;"></div>
                            </div>
                        </div>

                        <div class="analytics-metric-row">
                            <div class="analytics-row-header">
                                <span><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
                                <span><?= (int)$counts['transport_records'] ?> (<?= (int)$tPct ?>%)</span>
                            </div>
                            <div class="analytics-progress-bar">
                                <div class="analytics-progress-fill" style="width: <?= (int)$tPct ?>%;"></div>
                            </div>
                        </div>

                        <div class="analytics-metric-row">
                            <div class="analytics-row-header">
                                <span><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals' ?></span>
                                <span><?= (int)$counts['meal_records'] ?> (<?= (int)$mPct ?>%)</span>
                            </div>
                            <div class="analytics-progress-bar">
                                <div class="analytics-progress-fill" style="width: <?= (int)$mPct ?>%;"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1rem;">
                            <p class="empty-desc" style="font-size: 0.8rem;"><?= $isRtl ? 'لا توجد سجلات لوجستية بعد.' : 'No logistics records yet.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Quick Actions Panel -->
    <section class="admin-card" id="quick-actions" aria-labelledby="quick-actions-heading">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('sliders', 'icon-sm') ?>
                </div>
                <h2 id="quick-actions-heading" class="card-heading"><?= $isRtl ? 'إجراءات الإدارة السريعة' : 'Quick Actions' ?></h2>
            </div>
        </div>

        <div class="admin-card-body">
            <div class="quick-actions-grid">
                <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('campaigns', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'استعراض الحملات' : 'Campaigns Directory' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'متابعة الحملات المنشورة' : 'Browse published offers' ?></span>
                </a>

                <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('building', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'مواقع مكة والمشاعر' : 'Hotels & Camps' ?></span>
                </a>

                <a href="<?= base_url('website/admin/transport/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('bus', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'مسارات الحافلات والقطار' : 'Transit corridors' ?></span>
                </a>

                <a href="<?= base_url('website/admin/meals/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('utensils', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'البوفيهات والوجبات المعبأة' : 'Catering options' ?></span>
                </a>

                <a href="<?= base_url('website/admin/compare/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('scale', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'مقارنة الحملات' : 'Campaign Compare' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'تحليل ومقارنة المواصفات' : 'Cross-offer analysis' ?></span>
                </a>

                <a href="<?= base_url('website/admin/guide/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('book', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'دليل الحج' : 'Hajj Guide' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'المناسك والإرشادات' : 'Pilgrim education' ?></span>
                </a>

                <a href="<?= base_url('website/admin/sources/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('database', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'المصادر والوثائق المعتمدة' : 'Official references' ?></span>
                </a>

                <a href="<?= base_url('website/admin/settings/index.php') ?>" class="quick-action-card">
                    <div class="quick-action-icon">
                        <?= icon('user', 'icon-sm') ?>
                    </div>
                    <span class="quick-action-name"><?= $isRtl ? 'الملف والحساب' : 'Account Settings' ?></span>
                    <span class="quick-action-desc"><?= $isRtl ? 'بيانات مدير النظام' : 'Admin credentials' ?></span>
                </a>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>