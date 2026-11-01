<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\LanguageRepository;
use HajjPlatform\Lang\I18n;

class LanguageApiController
{
    private LanguageRepository $languageRepo;

    public function __construct()
    {
        $this->languageRepo = new LanguageRepository();
    }

    public function index(Request $request): Response
    {
        $languages = $this->languageRepo->getEnabledLanguages();
        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => $languages,
            'meta' => [
                'count' => count($languages),
                'locale' => I18n::getLocale(),
                'timestamp' => date('c')
            ]
        ]);
    }
}