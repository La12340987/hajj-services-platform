<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class GuideRepository extends BaseRepository
{
    /**
     * Get all active guide sections (categories)
     */
    public function getActiveSections(): array
    {
        $stmt = $this->db->query("
            SELECT id, slug, title_ar, title_en, description_ar, description_en, icon, sort_order
            FROM guide_sections
            WHERE status = 'active'
            ORDER BY sort_order ASC, id ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get published guide articles with optional category, content_type, and search filtering
     */
    public function getPublishedArticles(?string $categorySlug = null, ?string $contentType = null, ?string $search = null): array
    {
        $sql = "
            SELECT 
                c.id, c.slug, c.content_type, 
                c.title_ar, c.title_en, 
                c.summary_ar, c.summary_en, 
                c.sort_order, c.published_at, c.updated_at,
                s.slug AS category_slug, 
                s.title_ar AS category_title_ar, 
                s.title_en AS category_title_en, 
                s.icon AS category_icon
            FROM guide_contents c
            JOIN guide_sections s ON c.guide_section_id = s.id
            WHERE c.publication_status = 'published'
              AND s.status = 'active'
        ";

        $params = [];
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= " AND s.slug = :cat_slug";
            $params[':cat_slug'] = $categorySlug;
        }

        if ($contentType !== null && $contentType !== '') {
            $sql .= " AND c.content_type = :content_type";
            $params[':content_type'] = $contentType;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (
                c.title_ar LIKE :s1 OR c.title_en LIKE :s2 OR 
                c.summary_ar LIKE :s3 OR c.summary_en LIKE :s4 OR 
                c.body_ar LIKE :s5 OR c.body_en LIKE :s6
            )";
            $term = '%' . trim($search) . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
            $params[':s6'] = $term;
        }

        $sql .= " ORDER BY c.sort_order ASC, c.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get published FAQs with optional section filtering
     */
    public function getPublishedFaqs(?string $sectionSlug = null): array
    {
        $sql = "
            SELECT 
                f.id, f.guide_section_id, f.question_ar, f.question_en, 
                f.answer_ar, f.answer_en, f.sort_order,
                s.slug AS section_slug, s.title_ar AS section_title_ar, s.title_en AS section_title_en
            FROM guide_faqs f
            JOIN guide_sections s ON f.guide_section_id = s.id
            WHERE f.publication_status = 'published'
              AND s.status = 'active'
        ";

        $params = [];
        if ($sectionSlug !== null && $sectionSlug !== '') {
            $sql .= " AND s.slug = :sec_slug";
            $params[':sec_slug'] = $sectionSlug;
        }

        $sql .= " ORDER BY f.sort_order ASC, f.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find single published article by slug or ID with section and FAQs
     */
    public function findPublishedArticle(string $slugOrId): ?array
    {
        $isNumeric = is_numeric($slugOrId);
        $sql = "
            SELECT 
                c.id, c.guide_section_id, c.slug, c.content_type,
                c.title_ar, c.title_en, 
                c.summary_ar, c.summary_en, 
                c.body_ar, c.body_en,
                c.notice_ar, c.notice_en,
                c.sort_order, c.published_at, c.updated_at,
                s.slug AS category_slug, 
                s.title_ar AS category_title_ar, 
                s.title_en AS category_title_en, 
                s.icon AS category_icon
            FROM guide_contents c
            JOIN guide_sections s ON c.guide_section_id = s.id
            WHERE (" . ($isNumeric ? "c.id = :id OR " : "") . "c.slug = :slug)
              AND c.publication_status = 'published'
              AND s.status = 'active'
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $params = [':slug' => $slugOrId];
        if ($isNumeric) {
            $params[':id'] = (int)$slugOrId;
        }
        $stmt->execute($params);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$article) {
            return null;
        }

        // Fetch section FAQs if applicable
        $faqStmt = $this->db->prepare("
            SELECT id, question_ar, question_en, answer_ar, answer_en, sort_order
            FROM guide_faqs
            WHERE guide_section_id = :sec_id
              AND publication_status = 'published'
            ORDER BY sort_order ASC, id ASC
        ");
        $faqStmt->execute([':sec_id' => $article['guide_section_id']]);
        $article['faqs'] = $faqStmt->fetchAll(PDO::FETCH_ASSOC);

        return $article;
    }
}

