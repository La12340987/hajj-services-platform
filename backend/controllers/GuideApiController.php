<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\GuideRepository;

class GuideApiController
{
    private GuideRepository $guideRepo;

    public function __construct(?GuideRepository $guideRepo = null)
    {
        $this->guideRepo = $guideRepo ?? new GuideRepository();
    }

    /**
     * GET /api/v1/guide/categories
     */
    public function categories(Request $request): Response
    {
        $sections = $this->guideRepo->getActiveSections();
        return json_success([
            'count'      => count($sections),
            'categories' => $sections,
        ], 'Guide categories retrieved successfully');
    }

    /**
     * GET /api/v1/guide/articles
     */
    public function articles(Request $request): Response
    {
        $category = $request->getQuery('category');
        $type = $request->getQuery('type');
        $search = $request->getQuery('q') ?? $request->getQuery('search');

        $articles = $this->guideRepo->getPublishedArticles(
            $category ? (string)$category : null,
            $type ? (string)$type : null,
            $search ? (string)$search : null
        );

        return json_success([
            'count'    => count($articles),
            'articles' => $articles,
        ], 'Guide articles retrieved successfully');
    }

    /**
     * GET /api/v1/guide/faqs
     */
    public function faqs(Request $request): Response
    {
        $section = $request->getQuery('section') ?? $request->getQuery('category');

        $faqs = $this->guideRepo->getPublishedFaqs(
            $section ? (string)$section : null
        );

        return json_success([
            'count' => count($faqs),
            'faqs'  => $faqs,
        ], 'Guide FAQs retrieved successfully');
    }

    /**
     * GET /api/v1/guide/articles/{slug}
     */
    public function show(Request $request, array $params): Response
    {
        $slug = trim((string)($params['slug'] ?? ''));
        if ($slug === '') {
            return json_error('Article identifier is required', 400);
        }

        $article = $this->guideRepo->findPublishedArticle($slug);
        if (!$article) {
            return json_error('Guide article not found or not published', 404);
        }

        return json_success($article, 'Guide article retrieved successfully');
    }
}

