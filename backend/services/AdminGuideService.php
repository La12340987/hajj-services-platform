<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminGuideRepository;
use InvalidArgumentException;

class AdminGuideService
{
    private AdminGuideRepository $repository;

    public const ALLOWED_TYPES = [
        'ritual_stage'    => ['ar' => 'مرحلة نسك', 'en' => 'Ritual Stage'],
        'guidance'        => ['ar' => 'إرشاد عام', 'en' => 'General Guidance'],
        'health_guidance' => ['ar' => 'إرشاد صحي', 'en' => 'Health Guidance'],
        'safety_notice'   => ['ar' => 'تنبيه سلامة', 'en' => 'Safety Notice'],
        'preparation'     => ['ar' => 'قائمة تجهيز', 'en' => 'Checklist Preparation'],
        'informational'   => ['ar' => 'معلومات توعوية', 'en' => 'Educational Info'],
    ];

    public const ALLOWED_STATUSES = [
        'published' => ['ar' => 'منشور معتمد', 'en' => 'Published', 'class' => 'status-published'],
        'draft'     => ['ar' => 'مسودة', 'en' => 'Draft', 'class' => 'status-draft'],
        'archived'  => ['ar' => 'مؤرشف', 'en' => 'Archived', 'class' => 'status-archived'],
    ];

    public function __construct(?AdminGuideRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminGuideRepository();
    }

    public function getRepository(): AdminGuideRepository
    {
        return $this->repository;
    }

    /**
     * Compile authentic guide management dataset for the Admin interface.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @param string $lang
     * @return array<string, mixed>
     */
    public function getGuideManagementData(array $filters, int $page = 1, int $perPage = 15, string $lang = 'ar'): array
    {
        $isRtl = ($lang === 'ar');
        $counts = $this->repository->getCounts();
        $sections = $this->repository->getSections();
        $filtered = $this->repository->getFilteredContents($filters, $page, $perPage);
        $faqs = $this->repository->getFaqs();

        // 1. Structure 6 Real Database-Driven KPI Cards
        $kpiCards = [
            [
                'id'         => 'total_items',
                'icon'       => 'book',
                'color'      => 'emerald',
                'value'      => $counts['total_items'] ?? 0,
                'label_ar'   => 'إجمالي المحتويات',
                'label_en'   => 'Total Contents',
            ],
            [
                'id'         => 'published',
                'icon'       => 'check-circle',
                'color'      => 'emerald',
                'value'      => $counts['published'] ?? 0,
                'label_ar'   => 'المحتويات المنشورة',
                'label_en'   => 'Published',
            ],
            [
                'id'         => 'drafts',
                'icon'       => 'edit',
                'color'      => 'gold',
                'value'      => $counts['drafts'] ?? 0,
                'label_ar'   => 'المسودات',
                'label_en'   => 'Drafts',
            ],
            [
                'id'         => 'active_sections',
                'icon'       => 'grid',
                'color'      => 'emerald',
                'value'      => $counts['active_sections'] ?? 0,
                'label_ar'   => 'أقسام الدليل النشطة',
                'label_en'   => 'Active Sections',
            ],
            [
                'id'         => 'published_faqs',
                'icon'       => 'help-circle',
                'color'      => 'blue',
                'value'      => $counts['published_faqs'] ?? 0,
                'label_ar'   => 'الأسئلة الشائعة المنشورة',
                'label_en'   => 'Published FAQs',
            ],
            [
                'id'         => 'archived',
                'icon'       => 'archive',
                'color'      => 'gold',
                'value'      => $counts['archived'] ?? 0,
                'label_ar'   => 'المحتويات المؤرشفة',
                'label_en'   => 'Archived Contents',
            ],
        ];

        // 2. Format Content Items for presentation
        $formattedItems = [];
        foreach ($filtered['items'] as $item) {
            $typeKey = $item['content_type'] ?? 'guidance';
            $typeMeta = self::ALLOWED_TYPES[$typeKey] ?? ['ar' => $typeKey, 'en' => $typeKey];

            $statusKey = $item['publication_status'] ?? 'published';
            $statusMeta = self::ALLOWED_STATUSES[$statusKey] ?? ['ar' => $statusKey, 'en' => $statusKey, 'class' => 'status-draft'];

            $sectionSlug = $item['section_slug'] ?? 'stages';

            $formattedItems[] = array_merge($item, [
                'title'       => $isRtl ? ($item['title_ar'] ?: $item['title_en']) : ($item['title_en'] ?: $item['title_ar']),
                'summary'     => $isRtl ? ($item['summary_ar'] ?: $item['summary_en']) : ($item['summary_en'] ?: $item['summary_ar']),
                'section_lbl' => $isRtl ? ($item['section_title_ar'] ?? '') : ($item['section_title_en'] ?? ''),
                'type_lbl'    => $isRtl ? $typeMeta['ar'] : $typeMeta['en'],
                'status_lbl'  => $isRtl ? $statusMeta['ar'] : $statusMeta['en'],
                'status_cls'  => $statusMeta['class'],
                'preview_url' => base_url('website/guide/index.php#' . ($item['slug'] ?? $sectionSlug)),
                'edit_url'    => base_url('website/admin/guide/edit.php?id=' . $item['id']),
            ]);
        }

        return [
            'counts'        => $counts,
            'kpis'          => $kpiCards,
            'sections'      => $sections,
            'items'         => $formattedItems,
            'total'         => $filtered['total'],
            'totalPages'    => $filtered['totalPages'],
            'faqs'          => $faqs,
            'is_migrated'   => $this->repository->isCmsMigrated(),
        ];
    }

    /**
     * Validate and save (create or update) a Guide content item.
     *
     * @param array<string, mixed> $postData
     * @param int|null $id
     * @param int|null $userId
     * @return array{success: bool, id?: int, errors?: array<string, string>}
     */
    public function saveContent(array $postData, ?int $id = null, ?int $userId = null): array
    {
        $errors = [];

        $titleAr = trim((string)($postData['title_ar'] ?? ''));
        $titleEn = trim((string)($postData['title_en'] ?? ''));
        $bodyAr  = trim((string)($postData['body_ar'] ?? ''));
        $bodyEn  = trim((string)($postData['body_en'] ?? ''));
        $rawSection = trim((string)($postData['guide_section_id'] ?? ''));
        $sectionId = is_numeric($rawSection) ? (int)$rawSection : 0;
        if ($sectionId <= 0 && $rawSection !== '') {
            $sections = $this->repository->getSections();
            foreach ($sections as $s) {
                if (($s['slug'] ?? '') === $rawSection) {
                    $sectionId = (int)$s['id'];
                    break;
                }
            }
        }

        $contentType = trim((string)($postData['content_type'] ?? 'guidance'));
        $typeMapping = [
            'stage'     => 'ritual_stage',
            'health'    => 'health_guidance',
            'safety'    => 'safety_notice',
            'checklist' => 'preparation',
            'notice'    => 'safety_notice',
        ];
        if (isset($typeMapping[$contentType])) {
            $contentType = $typeMapping[$contentType];
        }

        $status = trim((string)($postData['publication_status'] ?? 'published'));
        $sortOrder = (int)($postData['sort_order'] ?? 0);
        $slug = trim((string)($postData['slug'] ?? ''));

        if ($titleAr === '') {
            $errors['title_ar'] = 'عنوان المحتوى باللغة العربية مطلوب.';
        }
        if ($titleEn === '') {
            $errors['title_en'] = 'English title is required.';
        }
        if ($bodyAr === '') {
            $errors['body_ar'] = 'نص المحتوى باللغة العربية مطلوب.';
        }
        if ($bodyEn === '') {
            $errors['body_en'] = 'English body content is required.';
        }
        if ($sectionId <= 0) {
            $errors['guide_section_id'] = 'يجب اختيار قسم دليل صالح.';
        }
        if (!array_key_exists($contentType, self::ALLOWED_TYPES)) {
            $errors['content_type'] = 'نوع المحتوى غير صالح.';
        }
        if (!array_key_exists($status, self::ALLOWED_STATUSES)) {
            $errors['publication_status'] = 'حالة النشر غير صالحة.';
        }

        // Generate slug if empty
        if ($slug === '') {
            $slugBase = $titleEn !== '' ? $titleEn : $titleAr;
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slugBase), '-'));
            if ($slug === '') {
                $slug = 'content-' . time();
            }
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug), '-'));
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Sanitize body content against harmful scripts
        $cleanBodyAr = $this->sanitizeHtml($bodyAr);
        $cleanBodyEn = $this->sanitizeHtml($bodyEn);

        $data = [
            'guide_section_id'   => $sectionId,
            'slug'               => $slug,
            'content_type'       => $contentType,
            'title_ar'           => $titleAr,
            'title_en'           => $titleEn,
            'summary_ar'         => trim((string)($postData['summary_ar'] ?? '')) ?: null,
            'summary_en'         => trim((string)($postData['summary_en'] ?? '')) ?: null,
            'body_ar'            => $cleanBodyAr,
            'body_en'            => $cleanBodyEn,
            'notice_ar'          => trim((string)($postData['notice_ar'] ?? '')) ?: null,
            'notice_en'          => trim((string)($postData['notice_en'] ?? '')) ?: null,
            'sort_order'         => $sortOrder,
            'publication_status' => $status,
        ];

        if ($id !== null && $id > 0) {
            $ok = $this->repository->updateContent($id, $data, $userId);
            return $ok ? ['success' => true, 'id' => $id] : ['success' => false, 'errors' => ['general' => 'فشل تحديث المحتوى.']];
        }

        $newId = $this->repository->createContent($data, $userId);
        return ['success' => true, 'id' => $newId];
    }

    /**
     * Archive content item (Soft delete).
     */
    public function archiveContent(int $id, ?int $userId = null): bool
    {
        return $this->repository->archiveContent($id, $userId);
    }

    /**
     * Validate and save (create or update) a Guide section.
     */
    public function saveSection(array $postData, ?int $id = null, ?int $userId = null): array
    {
        $errors = [];
        $titleAr = trim((string)($postData['title_ar'] ?? ''));
        $titleEn = trim((string)($postData['title_en'] ?? ''));
        $slug    = trim((string)($postData['slug'] ?? ''));
        $icon    = trim((string)($postData['icon'] ?? 'book'));
        $status  = trim((string)($postData['status'] ?? 'active'));
        $sortOrder = (int)($postData['sort_order'] ?? 0);

        if ($titleAr === '') $errors['title_ar'] = 'عنوان القسم بالعربية مطلوب.';
        if ($titleEn === '') $errors['title_en'] = 'English section title is required.';
        if ($slug === '') {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $titleEn ?: $titleAr), '-'));
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $data = [
            'slug'           => $slug,
            'title_ar'       => $titleAr,
            'title_en'       => $titleEn,
            'description_ar' => trim((string)($postData['description_ar'] ?? '')) ?: null,
            'description_en' => trim((string)($postData['description_en'] ?? '')) ?: null,
            'icon'           => $icon ?: 'book',
            'sort_order'     => $sortOrder,
            'status'         => in_array($status, ['active', 'hidden'], true) ? $status : 'active',
        ];

        if ($id !== null && $id > 0) {
            $ok = $this->repository->updateSection($id, $data, $userId);
            return $ok ? ['success' => true, 'id' => $id] : ['success' => false, 'errors' => ['general' => 'فشل تحديث القسم.']];
        }

        $newId = $this->repository->createSection($data, $userId);
        return ['success' => true, 'id' => $newId];
    }

    /**
     * Validate and save (create or update) a Guide FAQ.
     */
    public function saveFaq(array $postData, ?int $id = null, ?int $userId = null): array
    {
        $errors = [];
        $qAr = trim((string)($postData['question_ar'] ?? ''));
        $qEn = trim((string)($postData['question_en'] ?? ''));
        $aAr = trim((string)($postData['answer_ar'] ?? ''));
        $aEn = trim((string)($postData['answer_en'] ?? ''));
        $status = trim((string)($postData['publication_status'] ?? 'published'));
        $sortOrder = (int)($postData['sort_order'] ?? 0);
        $sectionId = !empty($postData['guide_section_id']) ? (int)$postData['guide_section_id'] : null;

        if ($qAr === '') $errors['question_ar'] = 'نص السؤال بالعربية مطلوب.';
        if ($qEn === '') $errors['question_en'] = 'English question is required.';
        if ($aAr === '') $errors['answer_ar'] = 'نص الإجابة بالعربية مطلوب.';
        if ($aEn === '') $errors['answer_en'] = 'English answer is required.';

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $data = [
            'guide_section_id'   => $sectionId,
            'question_ar'        => $qAr,
            'question_en'        => $qEn,
            'answer_ar'          => $this->sanitizeHtml($aAr),
            'answer_en'          => $this->sanitizeHtml($aEn),
            'sort_order'         => $sortOrder,
            'publication_status' => in_array($status, ['published', 'draft', 'archived'], true) ? $status : 'published',
        ];

        if ($id !== null && $id > 0) {
            $ok = $this->repository->updateFaq($id, $data, $userId);
            return $ok ? ['success' => true, 'id' => $id] : ['success' => false, 'errors' => ['general' => 'فشل تحديث السؤال.']];
        }

        $newId = $this->repository->createFaq($data, $userId);
        return ['success' => true, 'id' => $newId];
    }

    /**
     * Archive FAQ (Soft delete).
     */
    public function archiveFaq(int $id, ?int $userId = null): bool
    {
        return $this->repository->archiveFaq($id, $userId);
    }

    /**
     * Strict HTML sanitization ensuring no dangerous tags or attributes are stored.
     */
    private function sanitizeHtml(string $input): string
    {
        // Strip script, iframe, and dangerous event handlers
        $clean = strip_tags($input, '<p><br><strong><em><ul><ol><li><h3><h4><a>');
        $clean = preg_replace('/on[a-z]+\s*=\s*[\'"][^\'"]*[\'"]/i', '', $clean);
        $clean = preg_replace('/javascript\s*:/i', '', $clean);
        return trim((string)$clean);
    }
}
