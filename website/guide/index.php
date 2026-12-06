<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$pageTitle = __('nav.guide');
require_once dirname(__DIR__) . '/includes/header.php';

use HajjPlatform\Core\Database;

// Check if database CMS tables exist and have published records
$isDbCmsActive = false;
$categories = [];
$stages = [];
$health = [];
$safety = [];
$checklist = [];
$notices = [];
$faqs = [];

try {
    $pdo = Database::getConnection();
    $hasTables = (bool)$pdo->query("SHOW TABLES LIKE 'guide_contents'")->fetchColumn();
    if ($hasTables) {
        $publishedCount = (int)$pdo->query("SELECT COUNT(*) FROM guide_contents WHERE publication_status = 'published'")->fetchColumn();
        if ($publishedCount > 0) {
            $isDbCmsActive = true;

            // Load Active Sections
            $secRows = $pdo->query("SELECT * FROM guide_sections WHERE status = 'active' ORDER BY sort_order ASC, id ASC")->fetchAll();
            foreach ($secRows as $sr) {
                $categories[] = [
                    'id'       => $sr['slug'],
                    'icon'     => $sr['icon'] ?: 'book',
                    'title_ar' => $sr['title_ar'],
                    'title_en' => $sr['title_en'],
                    'badge_ar' => $sr['description_ar'],
                    'badge_en' => $sr['description_en'],
                ];
            }

            // Load Published Contents
            $contents = $pdo->query("
                SELECT c.*, s.slug AS section_slug, s.icon AS section_icon 
                FROM guide_contents c 
                JOIN guide_sections s ON c.guide_section_id = s.id 
                WHERE c.publication_status = 'published' AND s.status = 'active' 
                ORDER BY c.sort_order ASC, c.id ASC
            ")->fetchAll();

            foreach ($contents as $c) {
                $sec = $c['section_slug'];
                $cType = $c['content_type'];

                if ($sec === 'stages' || $cType === 'ritual_stage') {
                    $keyPointsAr = array_filter(array_map('trim', explode("\n", (string)$c['body_ar'])));
                    $keyPointsEn = array_filter(array_map('trim', explode("\n", (string)$c['body_en'])));
                    $stages[] = [
                        'id'            => $c['slug'],
                        'anchor'        => $c['slug'],
                        'icon'          => $c['section_icon'] ?: 'kaaba',
                        'title_ar'      => $c['title_ar'],
                        'title_en'      => $c['title_en'],
                        'badge_ar'      => $c['summary_ar'] ? mb_substr((string)$c['summary_ar'], 0, 20) : 'نسك',
                        'badge_en'      => $c['summary_en'] ? mb_substr((string)$c['summary_en'], 0, 20) : 'Stage',
                        'summary_ar'    => $c['summary_ar'] ?: $c['title_ar'],
                        'summary_en'    => $c['summary_en'] ?: $c['title_en'],
                        'key_points_ar' => $keyPointsAr,
                        'key_points_en' => $keyPointsEn,
                        'notice_ar'     => $c['notice_ar'],
                        'notice_en'     => $c['notice_en'],
                        'notice_type'   => 'info',
                        'source_name'   => null,
                        'last_reviewed' => substr((string)$c['updated_at'], 0, 10),
                    ];
                } elseif ($sec === 'health' || $cType === 'health_guidance') {
                    $health[] = [
                        'id'        => $c['slug'],
                        'icon'      => 'heart',
                        'title_ar'  => $c['title_ar'],
                        'title_en'  => $c['title_en'],
                        'points_ar' => array_filter(array_map('trim', explode("\n", (string)$c['body_ar']))),
                        'points_en' => array_filter(array_map('trim', explode("\n", (string)$c['body_en']))),
                    ];
                } elseif ($sec === 'safety' || $cType === 'safety_notice') {
                    if ($sec === 'notices') {
                        $notices[] = [
                            'id'       => $c['slug'],
                            'type'     => 'important',
                            'icon'     => 'alert-triangle',
                            'title_ar' => $c['title_ar'],
                            'title_en' => $c['title_en'],
                            'text_ar'  => $c['body_ar'],
                            'text_en'  => $c['body_en'],
                        ];
                    } else {
                        $safety[] = [
                            'id'        => $c['slug'],
                            'icon'      => 'alert-triangle',
                            'title_ar'  => $c['title_ar'],
                            'title_en'  => $c['title_en'],
                            'points_ar' => array_filter(array_map('trim', explode("\n", (string)$c['body_ar']))),
                            'points_en' => array_filter(array_map('trim', explode("\n", (string)$c['body_en']))),
                        ];
                    }
                } elseif ($sec === 'preparation' || $cType === 'preparation') {
                    $checklist[] = [
                        'id'       => $c['slug'],
                        'icon'     => 'clipboard',
                        'title_ar' => $c['title_ar'],
                        'title_en' => $c['title_en'],
                    ];
                } elseif ($sec === 'notices') {
                    $notices[] = [
                        'id'       => $c['slug'],
                        'type'     => 'info',
                        'icon'     => 'info',
                        'title_ar' => $c['title_ar'],
                        'title_en' => $c['title_en'],
                        'text_ar'  => $c['body_ar'],
                        'text_en'  => $c['body_en'],
                    ];
                }
            }

            // Load Published FAQs
            $faqRows = $pdo->query("SELECT * FROM guide_faqs WHERE publication_status = 'published' ORDER BY sort_order ASC, id ASC")->fetchAll();
            foreach ($faqRows as $f) {
                $faqs[] = [
                    'id'          => 'faq-' . $f['id'],
                    'question_ar' => $f['question_ar'],
                    'question_en' => $f['question_en'],
                    'answer_ar'   => $f['answer_ar'],
                    'answer_en'   => $f['answer_en'],
                ];
            }
        }
    }
} catch (Throwable $e) {
    $isDbCmsActive = false;
}

// Fallback to legacy config if CMS tables not yet populated
if (!$isDbCmsActive) {
    $guideConfigFile = dirname(__DIR__, 2) . '/backend/config/guide.php';
    $guideConfig = file_exists($guideConfigFile) ? require $guideConfigFile : [];

    $categories = $guideConfig['categories'] ?? [];
    $stages = array_filter($guideConfig['stages'] ?? [], fn($s) => !empty($s['enabled']));
    $health = $guideConfig['health'] ?? [];
    $safety = $guideConfig['safety'] ?? [];
    $checklist = $guideConfig['checklist'] ?? [];
    $notices = $guideConfig['notices'] ?? [];
    $faqs = array_filter($guideConfig['faqs'] ?? [], fn($f) => !empty($f['enabled']));
}
?>

<div class="container container-wide guide-page-container">
    <!-- Category Quick Jump Bar -->
    <nav class="guide-category-bar" aria-label="<?= $isRtl ? 'تصنيفات الدليل' : 'Guide Categories' ?>">
        <?php foreach ($categories as $cat): ?>
            <a href="#<?= e($cat['id']) ?>" class="guide-category-pill">
                <?= icon($cat['icon'], 'icon-xs') ?>
                <span><?= e($isRtl ? $cat['title_ar'] : $cat['title_en']) ?></span>
                <?php if (!empty($cat['badge_ar'])): ?>
                    <span class="badge-count"><?= e($isRtl ? $cat['badge_ar'] : $cat['badge_en']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Main Guide Layout -->
    <div class="guide-layout">
        <!-- Desktop Sticky Navigation Sidebar -->
        <aside class="guide-sidebar" aria-label="<?= $isRtl ? 'فهرس مناسك الحج' : 'Hajj Stages Index' ?>">
            <div class="guide-sidebar-title"><?= $isRtl ? 'مراحل الحج' : 'Rituals Index' ?></div>
            <ul class="guide-sidebar-nav">
                <?php foreach ($stages as $stage): ?>
                    <li class="guide-nav-item">
                        <a href="#<?= e($stage['anchor']) ?>" data-target="<?= e($stage['anchor']) ?>">
                            <span class="guide-nav-link-content">
                                <?= icon($stage['icon'], 'icon-xs') ?>
                                <span><?= e($isRtl ? $stage['title_ar'] : $stage['title_en']) ?></span>
                            </span>
                            <span class="stage-badge"><?= e($isRtl ? $stage['badge_ar'] : $stage['badge_en']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- Main Guide Content Area -->
        <main class="guide-content-area">
            <!-- 1. Hajj Stages Section -->
            <section id="stages" class="guide-section-block" aria-labelledby="stages-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('kaaba', 'icon-sm') ?>
                    </div>
                    <h2 id="stages-heading"><?= $isRtl ? 'مناسك الحج خطوة بخطوة' : 'Step-by-Step Hajj Rituals' ?></h2>
                </div>

                <div class="guide-stages-wrap">
                    <?php foreach ($stages as $index => $stage): 
                        $isOpen = ($index === 0);
                    ?>
                        <article id="<?= e($stage['anchor']) ?>" class="guide-stage-card <?= $isOpen ? 'is-open' : 'is-collapsed' ?>">
                            <div class="guide-stage-header" role="button" tabindex="0" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-label="<?= e($isRtl ? $stage['title_ar'] : $stage['title_en']) ?>">
                                <div class="stage-header-main">
                                    <div class="stage-header-icon">
                                        <?= icon($stage['icon'], 'icon-sm') ?>
                                    </div>
                                    <div class="stage-title-wrap">
                                        <h3><?= e($isRtl ? $stage['title_ar'] : $stage['title_en']) ?></h3>
                                        <p class="stage-summary-text"><?= e($isRtl ? $stage['summary_ar'] : $stage['summary_en']) ?></p>
                                    </div>
                                </div>
                                <span class="stage-header-badge"><?= e($isRtl ? $stage['badge_ar'] : $stage['badge_en']) ?></span>
                                <div class="stage-chevron-btn" aria-hidden="true">
                                    <?= icon('chevron-down', 'icon-sm') ?>
                                </div>
                            </div>

                            <div class="guide-stage-body">
                                <?php 
                                    $points = $isRtl ? ($stage['key_points_ar'] ?? []) : ($stage['key_points_en'] ?? []);
                                ?>
                                <?php if (!empty($points)): ?>
                                    <ul class="guide-points-list">
                                        <?php foreach ($points as $pt): ?>
                                            <li><?= e($pt) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <?php 
                                    $noticeText = $isRtl ? ($stage['notice_ar'] ?? null) : ($stage['notice_en'] ?? null);
                                    $noticeType = $stage['notice_type'] ?? 'info';
                                ?>
                                <?php if ($noticeText): ?>
                                    <div class="guide-notice-box notice-<?= e($noticeType) ?>">
                                        <div class="notice-icon">
                                            <?= icon($noticeType === 'warning' ? 'alert-triangle' : ($noticeType === 'important' ? 'shield-check' : 'info'), 'icon-xs') ?>
                                        </div>
                                        <div class="notice-text">
                                            <?= e($noticeText) ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($stage['last_reviewed']) || !empty($stage['source_name'])): ?>
                                    <div class="guide-meta-bar">
                                        <?php if (!empty($stage['source_name'])): ?>
                                            <span>
                                                <?= $isRtl ? 'المصدر:' : 'Source:' ?> <?= e($stage['source_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($stage['last_reviewed'])): ?>
                                            <span>
                                                <?= $isRtl ? 'تاريخ المراجعة:' : 'Reviewed:' ?> <?= e($stage['last_reviewed']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 2. Health Guidance Section -->
            <section id="health" class="guide-section-block" aria-labelledby="health-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('heart', 'icon-sm') ?>
                    </div>
                    <h2 id="health-heading"><?= $isRtl ? 'الإرشادات الصحية والوقائية' : 'Health Guidance & Prevention' ?></h2>
                </div>

                <div class="guide-grid-cards cols-3">
                    <?php foreach ($health as $hItem): ?>
                        <div class="guide-grid-card">
                            <div class="grid-card-head">
                                <div class="grid-card-icon">
                                    <?= icon($hItem['icon'], 'icon-xs') ?>
                                </div>
                                <h3><?= e($isRtl ? $hItem['title_ar'] : $hItem['title_en']) ?></h3>
                            </div>
                            <?php 
                                $hPoints = $isRtl ? ($hItem['points_ar'] ?? []) : ($hItem['points_en'] ?? []);
                            ?>
                            <?php if (!empty($hPoints)): ?>
                                <ul class="guide-points-list">
                                    <?php foreach ($hPoints as $hp): ?>
                                        <li><?= e($hp) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 3. Safety & Transit Section -->
            <section id="safety" class="guide-section-block" aria-labelledby="safety-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('alert-triangle', 'icon-sm') ?>
                    </div>
                    <h2 id="safety-heading"><?= $isRtl ? 'السلامة وإدارة الحشود' : 'Safety & Crowd Flow' ?></h2>
                </div>

                <div class="guide-grid-cards cols-2">
                    <?php foreach ($safety as $sItem): ?>
                        <div class="guide-grid-card">
                            <div class="grid-card-head">
                                <div class="grid-card-icon">
                                    <?= icon($sItem['icon'], 'icon-xs') ?>
                                </div>
                                <h3><?= e($isRtl ? $sItem['title_ar'] : $sItem['title_en']) ?></h3>
                            </div>
                            <?php 
                                $sPoints = $isRtl ? ($sItem['points_ar'] ?? []) : ($sItem['points_en'] ?? []);
                            ?>
                            <?php if (!empty($sPoints)): ?>
                                <ul class="guide-points-list">
                                    <?php foreach ($sPoints as $sp): ?>
                                        <li><?= e($sp) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 4. Pilgrim Preparation Checklist Section -->
            <section id="preparation" class="guide-section-block" aria-labelledby="prep-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('briefcase', 'icon-sm') ?>
                    </div>
                    <h2 id="prep-heading"><?= $isRtl ? 'قائمة تجهيزات الحاج' : 'Pilgrim Preparation Checklist' ?></h2>
                </div>

                <div class="guide-checklist-wrap">
                    <div class="guide-checklist-grid cols-3">
                        <?php foreach ($checklist as $chk): ?>
                            <div class="checklist-item" role="checkbox" aria-checked="false" tabindex="0">
                                <div class="checklist-icon">
                                    <?= icon($chk['icon'], 'icon-xs') ?>
                                </div>
                                <span class="checklist-title"><?= e($isRtl ? $chk['title_ar'] : $chk['title_en']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- 5. Important Notices Section -->
            <section id="notices" class="guide-section-block" aria-labelledby="notices-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('info', 'icon-sm') ?>
                    </div>
                    <h2 id="notices-heading"><?= $isRtl ? 'تنبيهات هامة للمعتمرين والحجاج' : 'Important Pilgrim Notices' ?></h2>
                </div>

                <div class="guide-notices-list cols-2">
                    <?php foreach ($notices as $notice): ?>
                        <div class="guide-notice-box notice-<?= e($notice['type']) ?>">
                            <div class="notice-icon">
                                <?= icon($notice['icon'] ?? 'info', 'icon-sm') ?>
                            </div>
                            <div class="notice-content">
                                <strong style="display: block; margin-bottom: 0.35rem; font-size: 0.95rem;"><?= e($isRtl ? $notice['title_ar'] : $notice['title_en']) ?></strong>
                                <div><?= e($isRtl ? $notice['text_ar'] : $notice['text_en']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 6. Frequently Asked Questions Section -->
            <section id="faq" class="guide-section-block" aria-labelledby="faq-heading">
                <div class="guide-block-header">
                    <div class="block-icon">
                        <?= icon('help-circle', 'icon-sm') ?>
                    </div>
                    <h2 id="faq-heading"><?= $isRtl ? 'الأسئلة الشائعة حول المناسك' : 'Frequently Asked Questions' ?></h2>
                </div>

                <div class="guide-faq-list">
                    <?php foreach ($faqs as $idx => $faq): ?>
                        <div class="guide-faq-item <?= $idx === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="faq-trigger" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>" aria-controls="faq-content-<?= $idx ?>">
                                <span><?= e($isRtl ? $faq['question_ar'] : $faq['question_en']) ?></span>
                                <span class="faq-chevron"><?= icon('chevron-down', 'icon-xs') ?></span>
                            </button>
                            <div id="faq-content-<?= $idx ?>" class="faq-content">
                                <?= e($isRtl ? $faq['answer_ar'] : $faq['answer_en']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Stage Card Accordion Toggle
    function toggleStage(card, forceOpen) {
        if (!card) return;
        var willOpen = typeof forceOpen === 'boolean' ? forceOpen : card.classList.contains('is-collapsed');
        card.classList.toggle('is-open', willOpen);
        card.classList.toggle('is-collapsed', !willOpen);
        var header = card.querySelector('.guide-stage-header');
        if (header) {
            header.setAttribute('aria-expanded', String(willOpen));
        }
    }

    document.querySelectorAll('.guide-stage-header').forEach(function(header) {
        header.addEventListener('click', function(e) {
            if (e.target.closest('a')) return;
            var card = header.closest('.guide-stage-card');
            toggleStage(card);
        });

        header.addEventListener('keydown', function(e) {
            if (e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                var card = header.closest('.guide-stage-card');
                toggleStage(card);
            }
        });
    });

    // 2. Sidebar Navigation Click Handling: expand if collapsed & scroll with header offset
    document.querySelectorAll('.guide-sidebar-nav a').forEach(function(link) {
        link.addEventListener('click', function(e) {
            var targetId = link.getAttribute('data-target') || (link.getAttribute('href') || '').replace('#', '');
            var targetCard = document.getElementById(targetId);
            if (targetCard) {
                e.preventDefault();
                toggleStage(targetCard, true);
                
                var headerOffset = 96;
                var elementPosition = targetCard.getBoundingClientRect().top;
                var offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                
                window.scrollTo({
                    top: offsetPosition,
                    behavior: prefersReducedMotion ? 'auto' : 'smooth'
                });

                document.querySelectorAll('.guide-sidebar-nav a').forEach(function(l) { l.classList.remove('active'); });
                link.classList.add('active');

                if (window.history && window.history.pushState) {
                    window.history.pushState(null, null, '#' + targetId);
                }
            }
        });
    });

    // 3. FAQ Accordion toggles
    document.querySelectorAll('.faq-trigger').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var item = btn.closest('.guide-faq-item');
            var isExpanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', String(!isExpanded));
            if (item) {
                item.classList.toggle('is-open', !isExpanded);
            }
        });
    });

    // 4. Interactive Checklist toggles
    document.querySelectorAll('.checklist-item').forEach(function(item) {
        var toggleCheck = function() {
            var isChecked = item.classList.contains('checked');
            item.classList.toggle('checked', !isChecked);
            item.setAttribute('aria-checked', String(!isChecked));
        };
        item.addEventListener('click', toggleCheck);
        item.addEventListener('keydown', function(e) {
            if (e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                toggleCheck();
            }
        });
    });

    // 5. Sidebar Active Scroll Spy
    var stageCards = document.querySelectorAll('.guide-stage-card');
    var navLinks = document.querySelectorAll('.guide-sidebar-nav a');

    if ('IntersectionObserver' in window && stageCards.length > 0) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    var id = entry.target.getAttribute('id');
                    navLinks.forEach(function(link) {
                        if (link.getAttribute('data-target') === id) {
                            link.classList.add('active');
                        } else {
                            link.classList.remove('active');
                        }
                    });
                }
            });
        }, {
            rootMargin: '-15% 0px -65% 0px'
        });

        stageCards.forEach(function(card) {
            observer.observe(card);
        });
    }
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

