<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

use HajjPlatform\Repositories\LanguageRepository;
use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;

$langRepo = new LanguageRepository();
$enabledLanguages = $langRepo->getEnabledLanguages();

/*
|--------------------------------------------------------------------------
| Enabled language codes
|--------------------------------------------------------------------------
|
| Use the canonical enabled languages from the database instead of
| maintaining another hardcoded list in this page.
|
*/
$enabledLanguageCodes = array_values(
    array_filter(
        array_map(
            static fn(array $language): string => (string)($language['code'] ?? ''),
            $enabledLanguages
        )
    )
);

/*
|--------------------------------------------------------------------------
| Quick language switch
|--------------------------------------------------------------------------
|
| Used by links that switch the language directly.
|
*/
if (isset($_GET['switch'])) {
    $targetCode = trim((string)$_GET['switch']);

    if (in_array($targetCode, $enabledLanguageCodes, true)) {
        Session::set('locale', $targetCode);

        setcookie('hajj_lang', $targetCode, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'samesite' => 'Lax',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
        ]);

        I18n::setLocale($targetCode);

        $destination = getSafeRedirectUrl(
            $_GET['redirect'] ?? null,
            'website/index.php'
        );

        redirect($destination);
    }
}

/*
|--------------------------------------------------------------------------
| Language selection form
|--------------------------------------------------------------------------
|
| Canonical CSRF implementation:
|
| csrf_field()
| verify_csrf($_POST['_csrf_token'] ?? null)
|
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid CSRF token.');
    }

    $selectedCode = trim((string)($_POST['lang'] ?? ''));

    $matchedLang = null;

    foreach ($enabledLanguages as $language) {
        if (($language['code'] ?? null) === $selectedCode) {
            $matchedLang = $language;
            break;
        }
    }

    if ($matchedLang !== null) {
        $locale = (string)$matchedLang['code'];

        Session::set('locale', $locale);

        setcookie('hajj_lang', $locale, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'samesite' => 'Lax',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
        ]);

        I18n::setLocale($locale);

        $destination = getSafeRedirectUrl(
            $_POST['redirect'] ?? null,
            'website/index.php'
        );

        redirect($destination);
    }
}

/*
|--------------------------------------------------------------------------
| Page state
|--------------------------------------------------------------------------
*/

$rawRedirect = $_GET['redirect'] ?? '';
$safeRedirect = getSafeRedirectUrl(
    $rawRedirect,
    'website/index.php'
);

$currentLocale = I18n::getLocale();
$isRtl = I18n::isRtl();

?>
<!DOCTYPE html>
<html
    lang="<?= e($currentLocale) ?>"
    dir="<?= $isRtl ? 'rtl' : 'ltr' ?>"
>
<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= e(__('lang_selection.page_title')) ?>
    </title>

    <meta
        name="description"
        content="<?= e(__('meta.description')) ?>"
    >

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= asset_url('css/main.css') ?>"
    >

    <link
        rel="stylesheet"
        href="<?= asset_url($isRtl ? 'css/rtl.css' : 'css/ltr.css') ?>"
    >

    <script src="<?= asset_url('js/theme.js') ?>"></script>

    <style>
        .lang-screen-container {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(
                    circle at 50% 30%,
                    var(--surface-bg) 0%,
                    var(--color-primary-dark) 180%
                );
            padding: 2rem 1.25rem;
        }

        .lang-card-box {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-xl);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.16);
            max-width: 620px;
            width: 100%;
            padding: 3rem 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .lang-card-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background:
                linear-gradient(
                    90deg,
                    var(--color-primary) 0%,
                    var(--color-gold) 50%,
                    var(--color-primary) 100%
                );
        }

        .lang-brand-icon {
            width: 58px;
            height: 58px;
            border-radius: var(--radius-lg);
            background:
                linear-gradient(
                    135deg,
                    var(--color-primary-dark) 0%,
                    var(--color-primary) 100%
                );
            color: var(--color-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-gold);
        }

        .lang-options-grid {
            display: grid;
            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(220px, 1fr)
                );
            gap: 1.25rem;
            margin: 2.25rem 0 1.5rem;
        }

        .lang-option-btn {
            background: var(--surface-bg);
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 1.75rem 1.25rem;
            cursor: pointer;
            transition: all var(--transition-normal);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            width: 100%;
            color: var(--text-primary);
            text-decoration: none;
            outline: none;
        }

        .lang-option-btn:hover,
        .lang-option-btn:focus-visible {
            border-color: var(--color-primary);
            transform: translateY(-3px);
            box-shadow:
                0 12px 28px rgba(10, 77, 60, 0.12);
        }

        .lang-option-btn.active {
            border-color: var(--color-gold);
            background: rgba(212, 175, 55, 0.08);
        }

        .lang-title-native {
            font-size: 1.45rem;
            font-weight: 800;
        }

        .lang-title-sub {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        @media (max-width: 640px) {
            .lang-screen-container {
                padding: 1.25rem 1rem;
            }

            .lang-card-box {
                padding: 2.25rem 1.25rem;
            }

            .lang-options-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                margin-top: 1.75rem;
            }

            .lang-option-btn {
                padding: 1.35rem 1rem;
            }
        }
    </style>
</head>

<body>

<main class="lang-screen-container">

    <div class="lang-card-box">

        <div class="lang-brand-icon">
            <?= icon('kaaba', 'icon-lg') ?>
        </div>

        <h1
            style="
                font-size: 1.85rem;
                margin-bottom: 0.5rem;
                color: var(--color-primary);
                font-weight: 800;
            "
        >
            <?= e(__('lang_selection.heading')) ?>
        </h1>

        <p
            style="
                color: var(--text-muted);
                font-size: 0.95rem;
                line-height: 1.65;
                max-width: 500px;
                margin: 0 auto;
            "
        >
            <?= e(__('lang_selection.subheading')) ?>
        </p>

        <form
            method="POST"
            action="<?= base_url('website/lang.php') ?>"
            id="lang-select-form"
        >

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="redirect"
                value="<?= e($safeRedirect) ?>"
            >

            <input
                type="hidden"
                name="lang"
                id="selected-lang-input"
                value=""
            >

            <div class="lang-options-grid">

                <?php foreach ($enabledLanguages as $langItem): ?>

                    <?php
                    $langCode = (string)($langItem['code'] ?? '');
                    $langDirection = (string)($langItem['direction'] ?? 'ltr');
                    $langNameNative = (string)($langItem['name_native'] ?? $langCode);
                    $langNameEnglish = (string)($langItem['name_en'] ?? $langCode);
                    ?>

                    <button
                        type="submit"
                        class="lang-option-btn <?= $currentLocale === $langCode ? 'active' : '' ?>"
                        onclick="document.getElementById('selected-lang-input').value = '<?= e($langCode) ?>';"
                    >

                        <span
                            class="lang-title-native"
                            style="<?= $langCode === 'ar'
                                ? "font-family: 'Cairo', sans-serif;"
                                : "font-family: 'Inter', sans-serif;" ?>"
                        >
                            <?= e($langNameNative) ?>
                        </span>

                        <span class="lang-title-sub">
                            <?= e($langNameEnglish) ?>
                            (<?= strtoupper(e($langDirection)) ?>)
                        </span>

                    </button>

                <?php endforeach; ?>

            </div>

        </form>

        <div
            style="
                font-size: 0.82rem;
                color: var(--text-muted);
                border-top: 1px solid var(--border-color);
                padding-top: 1.25rem;
                margin-top: 1rem;
                line-height: 1.5;
            "
        >
            <?= e(__('footer.disclaimer')) ?>
        </div>

    </div>

</main>

</body>
</html>