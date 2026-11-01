<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminGuideRepository extends BaseRepository
{
    /**
     * @var array<string, mixed>|null Cached config fallback.
     */
    private ?array $rawConfig = null;

    /**
     * Check whether Guide CMS tables currently exist in the database and contain records.
     */
    public function isCmsMigrated(): bool
    {
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'guide_contents'");
            $hasTable = (bool)$stmt->fetchColumn();
            if ($hasTable) {
                $count = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents")->fetchColumn();
                if ($count > 0) {
                    return true;
                }
            }
            // Attempt auto-migration on demand
            $this->ensureCmsMigrated();
            $countAfter = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents")->fetchColumn();
            return $countAfter > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Ensure CMS tables and initial records are migrated safely into the database.
     */
    public function ensureCmsMigrated(): void
    {
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'guide_contents'");
            $hasTable = (bool)$stmt->fetchColumn();
            if (!$hasTable) {
                $migrationSqlFile = dirname(__DIR__, 2) . '/database/migrations/2026_10_26_create_guide_cms.sql';
                if (file_exists($migrationSqlFile)) {
                    $sql = file_get_contents($migrationSqlFile);
                    $this->db->exec($sql);
                }
            }

            $count = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents")->fetchColumn();
            if ($count === 0) {
                $this->seedGuideContentsFromConfig();
            }
        } catch (Throwable) {
            // non-blocking
        }
    }

    /**
     * Seed initial Guide CMS content from authoritative config baseline.
     */
    public function seedGuideContentsFromConfig(): void
    {
        $config = $this->loadRawConfig();
        if (empty($config)) {
            return;
        }

        try {
            $this->db->beginTransaction();

            // 1. Sections
            $secStmt = $this->db->prepare("
                INSERT INTO guide_sections (slug, title_ar, title_en, description_ar, description_en, icon, sort_order, status, created_at, updated_at)
                VALUES (:slug, :title_ar, :title_en, :desc_ar, :desc_en, :icon, :sort_order, 'active', NOW(), NOW())
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), title_ar = VALUES(title_ar), title_en = VALUES(title_en)
            ");

            $sectionMap = [];
            foreach ($config['categories'] ?? [] as $idx => $cat) {
                $slug = (string)($cat['id'] ?? 'sec-' . ($idx + 1));
                $secStmt->execute([
                    ':slug'        => $slug,
                    ':title_ar'    => (string)($cat['title_ar'] ?? ''),
                    ':title_en'    => (string)($cat['title_en'] ?? ''),
                    ':desc_ar'     => (string)($cat['badge_ar'] ?? null),
                    ':desc_en'     => (string)($cat['badge_en'] ?? null),
                    ':icon'        => (string)($cat['icon'] ?? 'book'),
                    ':sort_order'  => ($idx + 1) * 10,
                ]);
                $secId = (int)$this->db->lastInsertId();
                if ($secId === 0) {
                    $q = $this->db->prepare("SELECT id FROM guide_sections WHERE slug = :s");
                    $q->execute([':s' => $slug]);
                    $secId = (int)$q->fetchColumn();
                }
                $sectionMap[$slug] = $secId;
            }

            // 2. Contents
            $cntStmt = $this->db->prepare("
                INSERT INTO guide_contents (
                    guide_section_id, slug, content_type, title_ar, title_en, 
                    summary_ar, summary_en, body_ar, body_en, notice_ar, notice_en, 
                    sort_order, publication_status, published_at, created_at, updated_at
                ) VALUES (
                    :guide_section_id, :slug, :content_type, :title_ar, :title_en,
                    :summary_ar, :summary_en, :body_ar, :body_en, :notice_ar, :notice_en,
                    :sort_order, 'published', NOW(), NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
            ");

            // Stages
            $stagesSec = $sectionMap['stages'] ?? array_values($sectionMap)[0];
            foreach ($config['stages'] ?? [] as $sIdx => $stage) {
                $cntStmt->execute([
                    ':guide_section_id'  => $stagesSec,
                    ':slug'              => (string)($stage['id'] ?? 'stage-' . ($sIdx + 1)),
                    ':content_type'      => 'ritual_stage',
                    ':title_ar'          => (string)($stage['title_ar'] ?? ''),
                    ':title_en'          => (string)($stage['title_en'] ?? ''),
                    ':summary_ar'        => (string)($stage['summary_ar'] ?? null),
                    ':summary_en'        => (string)($stage['summary_en'] ?? null),
                    ':body_ar'           => !empty($stage['key_points_ar']) ? implode("\n", $stage['key_points_ar']) : (string)($stage['summary_ar'] ?? ''),
                    ':body_en'           => !empty($stage['key_points_en']) ? implode("\n", $stage['key_points_en']) : (string)($stage['summary_en'] ?? ''),
                    ':notice_ar'         => (string)($stage['notice_ar'] ?? null),
                    ':notice_en'         => (string)($stage['notice_en'] ?? null),
                    ':sort_order'        => (int)($stage['sort_order'] ?? ($sIdx + 1)),
                ]);
            }

            // Health
            $healthSec = $sectionMap['health'] ?? $stagesSec;
            foreach ($config['health'] ?? [] as $hIdx => $h) {
                $pointsAr = !empty($h['points_ar']) ? implode("\n", $h['points_ar']) : '';
                $pointsEn = !empty($h['points_en']) ? implode("\n", $h['points_en']) : '';
                $cntStmt->execute([
                    ':guide_section_id'  => $healthSec,
                    ':slug'              => (string)($h['id'] ?? 'health-' . ($hIdx + 1)),
                    ':content_type'      => 'health_guidance',
                    ':title_ar'          => (string)($h['title_ar'] ?? ''),
                    ':title_en'          => (string)($h['title_en'] ?? ''),
                    ':summary_ar'        => !empty($h['points_ar']) ? implode(' • ', array_slice($h['points_ar'], 0, 2)) : null,
                    ':summary_en'        => !empty($h['points_en']) ? implode(' • ', array_slice($h['points_en'], 0, 2)) : null,
                    ':body_ar'           => $pointsAr,
                    ':body_en'           => $pointsEn,
                    ':notice_ar'         => null,
                    ':notice_en'         => null,
                    ':sort_order'        => ($hIdx + 1),
                ]);
            }

            // Safety
            $safetySec = $sectionMap['safety'] ?? $stagesSec;
            foreach ($config['safety'] ?? [] as $sfIdx => $s) {
                $pointsAr = !empty($s['points_ar']) ? implode("\n", $s['points_ar']) : '';
                $pointsEn = !empty($s['points_en']) ? implode("\n", $s['points_en']) : '';
                $cntStmt->execute([
                    ':guide_section_id'  => $safetySec,
                    ':slug'              => (string)($s['id'] ?? 'safety-' . ($sfIdx + 1)),
                    ':content_type'      => 'safety_notice',
                    ':title_ar'          => (string)($s['title_ar'] ?? ''),
                    ':title_en'          => (string)($s['title_en'] ?? ''),
                    ':summary_ar'        => !empty($s['points_ar']) ? implode(' • ', array_slice($s['points_ar'], 0, 2)) : null,
                    ':summary_en'        => !empty($s['points_en']) ? implode(' • ', array_slice($s['points_en'], 0, 2)) : null,
                    ':body_ar'           => $pointsAr,
                    ':body_en'           => $pointsEn,
                    ':notice_ar'         => null,
                    ':notice_en'         => null,
                    ':sort_order'        => ($sfIdx + 1),
                ]);
            }

            // Preparation
            $prepSec = $sectionMap['preparation'] ?? $stagesSec;
            foreach ($config['checklist'] ?? [] as $cIdx => $c) {
                $cntStmt->execute([
                    ':guide_section_id'  => $prepSec,
                    ':slug'              => (string)($c['id'] ?? 'chk-' . ($cIdx + 1)),
                    ':content_type'      => 'preparation',
                    ':title_ar'          => (string)($c['title_ar'] ?? ''),
                    ':title_en'          => (string)($c['title_en'] ?? ''),
                    ':summary_ar'        => 'عنصر أساسي من تجهيزات ومستلزمات رحلة الحاج النظامية.',
                    ':summary_en'        => 'Essential necessity for the pilgrim’s official journey preparation.',
                    ':body_ar'           => (string)($c['title_ar'] ?? ''),
                    ':body_en'           => (string)($c['title_en'] ?? ''),
                    ':notice_ar'         => null,
                    ':notice_en'         => null,
                    ':sort_order'        => ($cIdx + 1),
                ]);
            }

            // Notices
            $noticesSec = $sectionMap['notices'] ?? $stagesSec;
            foreach ($config['notices'] ?? [] as $nIdx => $n) {
                $cntStmt->execute([
                    ':guide_section_id'  => $noticesSec,
                    ':slug'              => (string)($n['id'] ?? 'notice-' . ($nIdx + 1)),
                    ':content_type'      => 'safety_notice',
                    ':title_ar'          => (string)($n['title_ar'] ?? ''),
                    ':title_en'          => (string)($n['title_en'] ?? ''),
                    ':summary_ar'        => (string)($n['text_ar'] ?? ''),
                    ':summary_en'        => (string)($n['text_en'] ?? ''),
                    ':body_ar'           => (string)($n['text_ar'] ?? ''),
                    ':body_en'           => (string)($n['text_en'] ?? ''),
                    ':notice_ar'         => (string)($n['text_ar'] ?? ''),
                    ':notice_en'         => (string)($n['text_en'] ?? ''),
                    ':sort_order'        => ($nIdx + 1),
                ]);
            }

            // 3. FAQs
            $faqSec = $sectionMap['faq'] ?? null;
            $faqStmt = $this->db->prepare("
                INSERT INTO guide_faqs (
                    guide_section_id, question_ar, question_en, answer_ar, answer_en, 
                    sort_order, publication_status, published_at, created_at, updated_at
                ) VALUES (
                    :guide_section_id, :q_ar, :q_en, :a_ar, :a_en,
                    :sort_order, 'published', NOW(), NOW(), NOW()
                )
            ");
            foreach ($config['faqs'] ?? [] as $fIdx => $f) {
                $faqStmt->execute([
                    ':guide_section_id'  => $faqSec,
                    ':q_ar'              => (string)($f['question_ar'] ?? ''),
                    ':q_en'              => (string)($f['question_en'] ?? ''),
                    ':a_ar'              => (string)($f['answer_ar'] ?? ''),
                    ':a_en'              => (string)($f['answer_en'] ?? ''),
                    ':sort_order'        => (int)($f['sort_order'] ?? ($fIdx + 1)),
                ]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    /**
     * Retrieve authentic KPI counts for the Admin Guide dashboard.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        if ($this->isCmsMigrated()) {
            try {
                $totalContents = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents")->fetchColumn();
                $published     = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents WHERE publication_status = 'published'")->fetchColumn();
                $drafts        = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents WHERE publication_status = 'draft'")->fetchColumn();
                $sectionsCount = (int)$this->db->query("SELECT COUNT(*) FROM guide_sections WHERE status = 'active'")->fetchColumn();
                $publishedFaqs = (int)$this->db->query("SELECT COUNT(*) FROM guide_faqs WHERE publication_status = 'published'")->fetchColumn();
                $archived      = (int)$this->db->query("SELECT COUNT(*) FROM guide_contents WHERE publication_status = 'archived'")->fetchColumn();

                return [
                    'total_items'      => $totalContents,
                    'published'        => $published,
                    'drafts'           => $drafts,
                    'active_sections'  => $sectionsCount,
                    'published_faqs'   => $publishedFaqs,
                    'archived'         => $archived,
                ];
            } catch (Throwable) {
                // fallback
            }
        }

        // Fallback to config counts if DB migration not yet executed
        $config = $this->loadRawConfig();
        $stagesCount = count($config['stages'] ?? []);
        $healthCount = count($config['health'] ?? []);
        $safetyCount = count($config['safety'] ?? []);
        $checklistCount = count($config['checklist'] ?? []);
        $noticesCount = count($config['notices'] ?? []);
        $faqsCount = count($config['faqs'] ?? []);
        $sectionsCount = count($config['categories'] ?? []);
        $total = $stagesCount + $healthCount + $safetyCount + $checklistCount + $noticesCount;

        return [
            'total_items'     => $total,
            'published'       => $total,
            'drafts'          => 0,
            'active_sections' => $sectionsCount,
            'published_faqs'  => $faqsCount,
            'archived'        => 0,
        ];
    }

    /**
     * Retrieve all Guide sections.
     *
     * @param bool $activeOnly
     * @return array<int, array<string, mixed>>
     */
    public function getSections(bool $activeOnly = false): array
    {
        if ($this->isCmsMigrated()) {
            try {
                $sql = "
                    SELECT s.*, 
                           (SELECT COUNT(*) FROM guide_contents c WHERE c.guide_section_id = s.id AND c.publication_status != 'archived') AS items_count
                    FROM guide_sections s
                ";
                if ($activeOnly) {
                    $sql .= " WHERE s.status = 'active'";
                }
                $sql .= " ORDER BY s.sort_order ASC, s.id ASC";
                return $this->db->query($sql)->fetchAll();
            } catch (Throwable) {
                // fallback
            }
        }

        // Fallback from config
        $config = $this->loadRawConfig();
        $cats = [];
        foreach ($config['categories'] ?? [] as $idx => $c) {
            $cats[] = [
                'id'             => $idx + 1,
                'slug'           => $c['id'] ?? '',
                'title_ar'       => $c['title_ar'] ?? '',
                'title_en'       => $c['title_en'] ?? '',
                'description_ar' => $c['badge_ar'] ?? null,
                'description_en' => $c['badge_en'] ?? null,
                'icon'           => $c['icon'] ?? 'book',
                'sort_order'     => ($idx + 1) * 10,
                'status'         => 'active',
                'items_count'    => 0,
            ];
        }
        return $cats;
    }

    /**
     * Find a Guide section by its ID.
     */
    public function findSectionById(int $id): ?array
    {
        if ($this->isCmsMigrated()) {
            $stmt = $this->db->prepare("SELECT * FROM guide_sections WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $res = $stmt->fetch();
            return $res ?: null;
        }
        return null;
    }

    /**
     * Create a new Guide section.
     */
    public function createSection(array $data, ?int $userId = null): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO guide_sections (slug, title_ar, title_en, description_ar, description_en, icon, sort_order, status, created_at, updated_at)
            VALUES (:slug, :title_ar, :title_en, :desc_ar, :desc_en, :icon, :sort_order, :status, NOW(), NOW())
        ");
        $stmt->execute([
            ':slug'        => $data['slug'],
            ':title_ar'    => $data['title_ar'],
            ':title_en'    => $data['title_en'],
            ':desc_ar'     => $data['description_ar'] ?? null,
            ':desc_en'     => $data['description_en'] ?? null,
            ':icon'        => $data['icon'] ?? 'book',
            ':sort_order'  => (int)($data['sort_order'] ?? 0),
            ':status'      => $data['status'] ?? 'active',
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->logAudit('guide_section_created', 'guide_section', $id, $data, null, $userId);
        return $id;
    }

    /**
     * Update an existing Guide section.
     */
    public function updateSection(int $id, array $data, ?int $userId = null): bool
    {
        $old = $this->findSectionById($id);
        $stmt = $this->db->prepare("
            UPDATE guide_sections 
            SET slug = :slug, title_ar = :title_ar, title_en = :title_en,
                description_ar = :desc_ar, description_en = :desc_en,
                icon = :icon, sort_order = :sort_order, status = :status,
                updated_at = NOW()
            WHERE id = :id
        ");
        $ok = $stmt->execute([
            ':id'          => $id,
            ':slug'        => $data['slug'],
            ':title_ar'    => $data['title_ar'],
            ':title_en'    => $data['title_en'],
            ':desc_ar'     => $data['description_ar'] ?? null,
            ':desc_en'     => $data['description_en'] ?? null,
            ':icon'        => $data['icon'] ?? 'book',
            ':sort_order'  => (int)($data['sort_order'] ?? 0),
            ':status'      => $data['status'] ?? 'active',
        ]);
        if ($ok) {
            $this->logAudit('guide_section_updated', 'guide_section', $id, $data, $old, $userId);
        }
        return $ok;
    }

    /**
     * Paginated guide content with search and filters.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array<int, array<string, mixed>>, total: int, totalPages: int}
     */
    public function getFilteredContents(array $filters, int $page = 1, int $perPage = 15): array
    {
        if ($this->isCmsMigrated()) {
            try {
                $where = [];
                $params = [];

                if (!empty($filters['search'])) {
                    $where[] = "(c.title_ar LIKE :q OR c.title_en LIKE :q OR c.summary_ar LIKE :q OR c.summary_en LIKE :q OR s.title_ar LIKE :q)";
                    $params[':q'] = '%' . trim((string)$filters['search']) . '%';
                }

                if (!empty($filters['section']) && $filters['section'] !== 'all') {
                    if (is_numeric($filters['section'])) {
                        $where[] = "c.guide_section_id = :sec_id";
                        $params[':sec_id'] = (int)$filters['section'];
                    } else {
                        $where[] = "s.slug = :sec_slug";
                        $params[':sec_slug'] = (string)$filters['section'];
                    }
                }

                if (!empty($filters['type']) && $filters['type'] !== 'all') {
                    $where[] = "c.content_type = :content_type";
                    $params[':content_type'] = (string)$filters['type'];
                }

                if (!empty($filters['status']) && $filters['status'] !== 'all') {
                    $where[] = "c.publication_status = :pub_status";
                    $params[':pub_status'] = (string)$filters['status'];
                }

                $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

                // Total count
                $countSql = "
                    SELECT COUNT(*)
                    FROM guide_contents c
                    JOIN guide_sections s ON c.guide_section_id = s.id
                    {$whereSql}
                ";
                $countStmt = $this->db->prepare($countSql);
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();
                $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;

                // Paginated items
                $offset = ($page - 1) * $perPage;
                $sql = "
                    SELECT c.*, s.slug AS section_slug, s.title_ar AS section_title_ar, s.title_en AS section_title_en, s.icon AS section_icon
                    FROM guide_contents c
                    JOIN guide_sections s ON c.guide_section_id = s.id
                    {$whereSql}
                    ORDER BY c.sort_order ASC, c.id DESC
                    LIMIT :limit OFFSET :offset
                ";
                $stmt = $this->db->prepare($sql);
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();

                return [
                    'items'      => $stmt->fetchAll(),
                    'total'      => $total,
                    'totalPages' => $totalPages,
                ];
            } catch (Throwable) {
                // fallback
            }
        }

        // Fallback to config reading
        return $this->getFilteredContentFromConfig($filters, $page, $perPage);
    }

    /**
     * Find Guide content by ID.
     */
    public function findContentById(int $id): ?array
    {
        if ($this->isCmsMigrated()) {
            try {
                $stmt = $this->db->prepare("
                    SELECT c.*, s.slug AS section_slug, s.title_ar AS section_title_ar, s.title_en AS section_title_en
                    FROM guide_contents c
                    JOIN guide_sections s ON c.guide_section_id = s.id
                    WHERE c.id = :id
                ");
                $stmt->execute([':id' => $id]);
                $res = $stmt->fetch();
                if ($res) {
                    return $res;
                }
            } catch (Throwable) {}
        }

        // Fallback to config reading by ID
        $allItems = $this->getFilteredContentFromConfig([], 1, 100);
        foreach ($allItems['items'] as $item) {
            if ((int)$item['id'] === $id) {
                return [
                    'id'                 => $item['id'],
                    'guide_section_id'   => $item['section_slug'] ?? 'stages',
                    'section_slug'       => $item['section_slug'] ?? 'stages',
                    'section_title_ar'   => $item['section_title_ar'] ?? '',
                    'section_title_en'   => $item['section_title_en'] ?? '',
                    'slug'               => $item['slug'] ?? ('item-' . $id),
                    'content_type'       => $item['content_type'] ?? 'guidance',
                    'title_ar'           => $item['title_ar'] ?? '',
                    'title_en'           => $item['title_en'] ?? '',
                    'summary_ar'         => $item['summary_ar'] ?? '',
                    'summary_en'         => $item['summary_en'] ?? '',
                    'body_ar'            => $item['body_ar'] ?? '',
                    'body_en'            => $item['body_en'] ?? '',
                    'notice_ar'          => $item['notice_ar'] ?? '',
                    'notice_en'          => $item['notice_en'] ?? '',
                    'sort_order'         => $item['sort_order'] ?? 1,
                    'publication_status' => $item['publication_status'] ?? 'published',
                    'published_at'       => '2026-02-15 12:00:00',
                    'updated_at'         => '2026-02-15 12:00:00',
                ];
            }
        }
        return null;
    }

    /**
     * Create a new Guide content item.
     */
    public function createContent(array $data, ?int $userId = null): int
    {
        $publishedAt = ($data['publication_status'] ?? 'draft') === 'published' ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare("
            INSERT INTO guide_contents (
                guide_section_id, slug, content_type, title_ar, title_en,
                summary_ar, summary_en, body_ar, body_en, notice_ar, notice_en,
                sort_order, publication_status, published_at, created_by, updated_by,
                created_at, updated_at
            ) VALUES (
                :guide_section_id, :slug, :content_type, :title_ar, :title_en,
                :summary_ar, :summary_en, :body_ar, :body_en, :notice_ar, :notice_en,
                :sort_order, :publication_status, :published_at, :created_by, :updated_by,
                NOW(), NOW()
            )
        ");
        $stmt->execute([
            ':guide_section_id'  => (int)$data['guide_section_id'],
            ':slug'              => $data['slug'],
            ':content_type'      => $data['content_type'] ?? 'guidance',
            ':title_ar'          => $data['title_ar'],
            ':title_en'          => $data['title_en'],
            ':summary_ar'        => $data['summary_ar'] ?? null,
            ':summary_en'        => $data['summary_en'] ?? null,
            ':body_ar'           => $data['body_ar'],
            ':body_en'           => $data['body_en'],
            ':notice_ar'         => $data['notice_ar'] ?? null,
            ':notice_en'         => $data['notice_en'] ?? null,
            ':sort_order'        => (int)($data['sort_order'] ?? 0),
            ':publication_status'=> $data['publication_status'] ?? 'published',
            ':published_at'      => $publishedAt,
            ':created_by'        => $userId,
            ':updated_by'        => $userId,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->logAudit('guide_content_created', 'guide_content', $id, $data, null, $userId);
        return $id;
    }

    /**
     * Update an existing Guide content item.
     */
    public function updateContent(int $id, array $data, ?int $userId = null): bool
    {
        $old = $this->findContentById($id);
        if (!$old) {
            return false;
        }

        $newStatus = $data['publication_status'] ?? $old['publication_status'];
        $publishedAt = $old['published_at'];
        if ($newStatus === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare("
            UPDATE guide_contents 
            SET guide_section_id = :sec_id, slug = :slug, content_type = :content_type,
                title_ar = :title_ar, title_en = :title_en,
                summary_ar = :summary_ar, summary_en = :summary_en,
                body_ar = :body_ar, body_en = :body_en,
                notice_ar = :notice_ar, notice_en = :notice_en,
                sort_order = :sort_order, publication_status = :status,
                published_at = :published_at, updated_by = :user_id,
                updated_at = NOW()
            WHERE id = :id
        ");
        $ok = $stmt->execute([
            ':id'           => $id,
            ':sec_id'       => (int)$data['guide_section_id'],
            ':slug'         => $data['slug'],
            ':content_type' => $data['content_type'],
            ':title_ar'     => $data['title_ar'],
            ':title_en'     => $data['title_en'],
            ':summary_ar'   => $data['summary_ar'] ?? null,
            ':summary_en'   => $data['summary_en'] ?? null,
            ':body_ar'      => $data['body_ar'],
            ':body_en'      => $data['body_en'],
            ':notice_ar'    => $data['notice_ar'] ?? null,
            ':notice_en'    => $data['notice_en'] ?? null,
            ':sort_order'   => (int)($data['sort_order'] ?? 0),
            ':status'       => $newStatus,
            ':published_at' => $publishedAt,
            ':user_id'      => $userId,
        ]);

        if ($ok) {
            $action = 'guide_content_updated';
            if ($old['publication_status'] !== 'published' && $newStatus === 'published') {
                $action = 'guide_content_published';
            } elseif ($newStatus === 'archived') {
                $action = 'guide_content_archived';
            }
            $this->logAudit($action, 'guide_content', $id, $data, $old, $userId);
        }
        return $ok;
    }

    /**
     * Archive a Guide content item (Soft delete).
     */
    public function archiveContent(int $id, ?int $userId = null): bool
    {
        $old = $this->findContentById($id);
        if (!$old) return false;

        $stmt = $this->db->prepare("
            UPDATE guide_contents 
            SET publication_status = 'archived', updated_by = :user_id, updated_at = NOW() 
            WHERE id = :id
        ");
        $ok = $stmt->execute([':id' => $id, ':user_id' => $userId]);
        if ($ok) {
            $this->logAudit('guide_content_archived', 'guide_content', $id, ['publication_status' => 'archived'], $old, $userId);
        }
        return $ok;
    }

    /**
     * Retrieve all FAQs.
     */
    public function getFaqs(bool $publishedOnly = false): array
    {
        if ($this->isCmsMigrated()) {
            try {
                $sql = "SELECT * FROM guide_faqs";
                if ($publishedOnly) {
                    $sql .= " WHERE publication_status = 'published'";
                }
                $sql .= " ORDER BY sort_order ASC, id ASC";
                return $this->db->query($sql)->fetchAll();
            } catch (Throwable) {
                // fallback
            }
        }

        // Config fallback
        $config = $this->loadRawConfig();
        return $config['faqs'] ?? [];
    }

    /**
     * Find a FAQ by ID.
     */
    public function findFaqById(int $id): ?array
    {
        if ($this->isCmsMigrated()) {
            $stmt = $this->db->prepare("SELECT * FROM guide_faqs WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $res = $stmt->fetch();
            return $res ?: null;
        }
        return null;
    }

    /**
     * Create a new FAQ item.
     */
    public function createFaq(array $data, ?int $userId = null): int
    {
        $publishedAt = ($data['publication_status'] ?? 'published') === 'published' ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare("
            INSERT INTO guide_faqs (
                guide_section_id, question_ar, question_en, answer_ar, answer_en,
                sort_order, publication_status, published_at, created_by, updated_by,
                created_at, updated_at
            ) VALUES (
                :sec_id, :q_ar, :q_en, :a_ar, :a_en,
                :sort_order, :status, :published_at, :created_by, :updated_by,
                NOW(), NOW()
            )
        ");
        $stmt->execute([
            ':sec_id'       => !empty($data['guide_section_id']) ? (int)$data['guide_section_id'] : null,
            ':q_ar'         => $data['question_ar'],
            ':q_en'         => $data['question_en'],
            ':a_ar'         => $data['answer_ar'],
            ':a_en'         => $data['answer_en'],
            ':sort_order'   => (int)($data['sort_order'] ?? 0),
            ':status'       => $data['publication_status'] ?? 'published',
            ':published_at' => $publishedAt,
            ':created_by'   => $userId,
            ':updated_by'   => $userId,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->logAudit('guide_faq_created', 'guide_faq', $id, $data, null, $userId);
        return $id;
    }

    /**
     * Update an existing FAQ item.
     */
    public function updateFaq(int $id, array $data, ?int $userId = null): bool
    {
        $old = $this->findFaqById($id);
        if (!$old) return false;

        $newStatus = $data['publication_status'] ?? $old['publication_status'];
        $publishedAt = $old['published_at'];
        if ($newStatus === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare("
            UPDATE guide_faqs 
            SET guide_section_id = :sec_id, question_ar = :q_ar, question_en = :q_en,
                answer_ar = :a_ar, answer_en = :a_en, sort_order = :sort_order,
                publication_status = :status, published_at = :published_at,
                updated_by = :user_id, updated_at = NOW()
            WHERE id = :id
        ");
        $ok = $stmt->execute([
            ':id'           => $id,
            ':sec_id'       => !empty($data['guide_section_id']) ? (int)$data['guide_section_id'] : null,
            ':q_ar'         => $data['question_ar'],
            ':q_en'         => $data['question_en'],
            ':a_ar'         => $data['answer_ar'],
            ':a_en'         => $data['answer_en'],
            ':sort_order'   => (int)($data['sort_order'] ?? 0),
            ':status'       => $newStatus,
            ':published_at' => $publishedAt,
            ':user_id'      => $userId,
        ]);
        if ($ok) {
            $this->logAudit('guide_faq_updated', 'guide_faq', $id, $data, $old, $userId);
        }
        return $ok;
    }

    /**
     * Archive FAQ (Soft delete).
     */
    public function archiveFaq(int $id, ?int $userId = null): bool
    {
        $old = $this->findFaqById($id);
        if (!$old) return false;

        $stmt = $this->db->prepare("
            UPDATE guide_faqs 
            SET publication_status = 'archived', updated_by = :user_id, updated_at = NOW() 
            WHERE id = :id
        ");
        $ok = $stmt->execute([':id' => $id, ':user_id' => $userId]);
        if ($ok) {
            $this->logAudit('guide_faq_archived', 'guide_faq', $id, ['publication_status' => 'archived'], $old, $userId);
        }
        return $ok;
    }

    /**
     * Immutable administrative audit trail logger.
     */
    public function logAudit(string $action, string $entityType, int $entityId, ?array $newValues = null, ?array $oldValues = null, ?int $userId = null): void
    {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI/System'), 0, 255);

            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
                VALUES (:actor, :action, :type, :id, :old, :new, :ip, :ua, NOW())
            ");
            $stmt->execute([
                ':actor'  => $userId,
                ':action' => $action,
                ':type'   => $entityType,
                ':id'     => $entityId,
                ':old'    => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                ':new'    => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                ':ip'     => $ip,
                ':ua'     => $ua,
            ]);
        } catch (Throwable) {
            // non-blocking
        }
    }

    /**
     * Load raw guide configuration file for fallback.
     */
    public function loadRawConfig(): array
    {
        if ($this->rawConfig !== null) {
            return $this->rawConfig;
        }

        $configFile = dirname(__DIR__) . '/config/guide.php';
        if (file_exists($configFile)) {
            $this->rawConfig = require $configFile;
        } else {
            $this->rawConfig = [];
        }

        return $this->rawConfig;
    }

    /**
     * Config-backed filtered content fallback.
     */
    private function getFilteredContentFromConfig(array $filters, int $page = 1, int $perPage = 15): array
    {
        $config = $this->loadRawConfig();
        $allItems = [];

        // Stages
        foreach ($config['stages'] ?? [] as $index => $stage) {
            $allItems[] = [
                'id'                 => $index + 1,
                'slug'               => (string)($stage['id'] ?? 'stage-' . ($index + 1)),
                'section_slug'       => 'stages',
                'section_title_ar'   => 'مناسك الحج خطوة بخطوة',
                'section_title_en'   => 'Step-by-Step Hajj Rituals',
                'section_icon'       => 'kaaba',
                'content_type'       => 'ritual_stage',
                'title_ar'           => (string)($stage['title_ar'] ?? ''),
                'title_en'           => (string)($stage['title_en'] ?? ''),
                'summary_ar'         => (string)($stage['summary_ar'] ?? ''),
                'summary_en'         => (string)($stage['summary_en'] ?? ''),
                'body_ar'            => implode("\n", $stage['key_points_ar'] ?? []),
                'body_en'            => implode("\n", $stage['key_points_en'] ?? []),
                'notice_ar'          => (string)($stage['notice_ar'] ?? ''),
                'notice_en'          => (string)($stage['notice_en'] ?? ''),
                'sort_order'         => (int)($stage['sort_order'] ?? ($index + 1)),
                'publication_status' => 'published',
                'updated_at'         => '2026-02-15 12:00:00',
            ];
        }

        // Health
        foreach ($config['health'] ?? [] as $index => $h) {
            $allItems[] = [
                'id'                 => 10 + $index + 1,
                'slug'               => (string)($h['id'] ?? 'health-' . ($index + 1)),
                'section_slug'       => 'health',
                'section_title_ar'   => 'الإرشادات الصحية',
                'section_title_en'   => 'Health Guidance',
                'section_icon'       => 'heart',
                'content_type'       => 'health_guidance',
                'title_ar'           => (string)($h['title_ar'] ?? ''),
                'title_en'           => (string)($h['title_en'] ?? ''),
                'summary_ar'         => implode(' • ', array_slice($h['points_ar'] ?? [], 0, 2)),
                'summary_en'         => implode(' • ', array_slice($h['points_en'] ?? [], 0, 2)),
                'body_ar'            => implode("\n", $h['points_ar'] ?? []),
                'body_en'            => implode("\n", $h['points_en'] ?? []),
                'notice_ar'          => '',
                'notice_en'          => '',
                'sort_order'         => $index + 1,
                'publication_status' => 'published',
                'updated_at'         => '2026-02-15 12:00:00',
            ];
        }

        // Safety
        foreach ($config['safety'] ?? [] as $index => $s) {
            $allItems[] = [
                'id'                 => 20 + $index + 1,
                'slug'               => (string)($s['id'] ?? 'safety-' . ($index + 1)),
                'section_slug'       => 'safety',
                'section_title_ar'   => 'السلامة والتنقل',
                'section_title_en'   => 'Safety & Transit',
                'section_icon'       => 'alert-triangle',
                'content_type'       => 'safety_notice',
                'title_ar'           => (string)($s['title_ar'] ?? ''),
                'title_en'           => (string)($s['title_en'] ?? ''),
                'summary_ar'         => implode(' • ', array_slice($s['points_ar'] ?? [], 0, 2)),
                'summary_en'         => implode(' • ', array_slice($s['points_en'] ?? [], 0, 2)),
                'body_ar'            => implode("\n", $s['points_ar'] ?? []),
                'body_en'            => implode("\n", $s['points_en'] ?? []),
                'notice_ar'          => '',
                'notice_en'          => '',
                'sort_order'         => $index + 1,
                'publication_status' => 'published',
                'updated_at'         => '2026-02-15 12:00:00',
            ];
        }

        // Checklist
        foreach ($config['checklist'] ?? [] as $index => $c) {
            $allItems[] = [
                'id'                 => 30 + $index + 1,
                'slug'               => (string)($c['id'] ?? 'chk-' . ($index + 1)),
                'section_slug'       => 'preparation',
                'section_title_ar'   => 'تجهيزات الحاج',
                'section_title_en'   => 'Pilgrim Preparation',
                'section_icon'       => 'clipboard',
                'content_type'       => 'preparation',
                'title_ar'           => (string)($c['title_ar'] ?? ''),
                'title_en'           => (string)($c['title_en'] ?? ''),
                'summary_ar'         => 'عنصر أساسي من تجهيزات ومستلزمات رحلة الحاج النظامية.',
                'summary_en'         => 'Essential necessity for the pilgrim’s official journey preparation.',
                'body_ar'            => (string)($c['title_ar'] ?? ''),
                'body_en'            => (string)($c['title_en'] ?? ''),
                'notice_ar'          => '',
                'notice_en'          => '',
                'sort_order'         => $index + 1,
                'publication_status' => 'published',
                'updated_at'         => '2026-02-15 12:00:00',
            ];
        }

        // Notices
        foreach ($config['notices'] ?? [] as $index => $n) {
            $allItems[] = [
                'id'                 => 40 + $index + 1,
                'slug'               => (string)($n['id'] ?? 'notice-' . ($index + 1)),
                'section_slug'       => 'notices',
                'section_title_ar'   => 'تنبيهات هامة',
                'section_title_en'   => 'Important Notices',
                'section_icon'       => 'info',
                'content_type'       => 'safety_notice',
                'title_ar'           => (string)($n['title_ar'] ?? ''),
                'title_en'           => (string)($n['title_en'] ?? ''),
                'summary_ar'         => (string)($n['text_ar'] ?? ''),
                'summary_en'         => (string)($n['text_en'] ?? ''),
                'body_ar'            => (string)($n['text_ar'] ?? ''),
                'body_en'            => (string)($n['text_en'] ?? ''),
                'notice_ar'          => (string)($n['text_ar'] ?? ''),
                'notice_en'          => (string)($n['text_en'] ?? ''),
                'sort_order'         => $index + 1,
                'publication_status' => 'published',
                'updated_at'         => '2026-02-15 12:00:00',
            ];
        }

        $search = mb_strtolower(trim((string)($filters['search'] ?? '')));
        $section = trim((string)($filters['section'] ?? 'all'));
        $type = trim((string)($filters['type'] ?? 'all'));
        $status = trim((string)($filters['status'] ?? 'all'));

        $filtered = array_filter($allItems, function (array $item) use ($search, $section, $type, $status) {
            if ($section !== '' && $section !== 'all' && $item['section_slug'] !== $section) {
                return false;
            }
            if ($type !== '' && $type !== 'all' && $item['content_type'] !== $type) {
                return false;
            }
            if ($status !== '' && $status !== 'all' && $item['publication_status'] !== $status) {
                return false;
            }
            if ($search !== '') {
                $searchable = mb_strtolower($item['title_ar'] . ' ' . $item['title_en'] . ' ' . $item['summary_ar'] . ' ' . $item['summary_en']);
                if (!str_contains($searchable, $search)) {
                    return false;
                }
            }
            return true;
        });

        $filtered = array_values($filtered);
        $total = count($filtered);
        $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;
        $offset = ($page - 1) * $perPage;

        return [
            'items'      => array_slice($filtered, $offset, $perPage),
            'total'      => $total,
            'totalPages' => $totalPages,
        ];
    }
}
