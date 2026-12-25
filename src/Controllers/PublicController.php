<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\BundlePricingService;
use App\Commerce\CatalogService;
use App\Commerce\EntitlementService;
use App\Core\App;
use App\Core\Cache;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Engine\AnswerRepository;
use App\Models\Test;
use App\Services\AnalyticsService;
use App\Services\AuthService;

final class PublicController
{
    public function home(Request $request): void
    {
        $app = App::getInstance();
        $i18n = I18n::getInstance();
        $lang = $request->lang();
        $tests = Test::listPublished($lang);
        $user = AuthService::currentUser();
        $userId = $user !== null ? (int)$user['id'] : null;

        $jsonLd = [[
            '@context'    => 'https://schema.org',
            '@type'       => 'WebSite',
            'name'        => (string)$app->config('app.name', 'SelfDiscovery'),
            'url'         => $app->url('/', $lang),
            'inLanguage'  => $lang,
            'description' => $i18n->t('home_hero_desc'),
        ]];

        Response::view('public/home', [
            'request'         => $request,
            'pageTitle'       => $i18n->t('site_tagline'),
            'metaDescription' => $i18n->t('home_hero_desc'),
            'jsonLd'          => $jsonLd,
            'tests'           => $tests,
            'completedMap'    => AnswerRepository::completedTestMap($userId),
            'user'            => $user,
        ]);
    }

    public function testsIndex(Request $request): void
    {
        $app = App::getInstance();
        $i18n = I18n::getInstance();
        $lang = $request->lang();
        $tests = Test::listPublished($lang);
        $user = AuthService::currentUser();
        $userId = $user !== null ? (int)$user['id'] : null;

        $jsonLd = [[
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $i18n->t('nav_home'), 'item' => $app->url('/', $lang)],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $i18n->t('nav_tests'), 'item' => $app->url('/tests', $lang)],
            ],
        ]];

        Response::view('public/tests-index', [
            'request'         => $request,
            'pageTitle'       => $i18n->t('nav_tests'),
            'metaDescription' => $lang === 'es'
                ? 'Explora evaluaciones de autoconocimiento, personalidad y relaciones con resultado gratuito inmediato e informes completos permanentes.'
                : 'Explore self-discovery, personality, and relationship assessments with instant free insights and permanent full reports.',
            'jsonLd'          => $jsonLd,
            'tests'           => $tests,
            'completedMap'    => AnswerRepository::completedTestMap($userId),
            'user'            => $user,
        ]);
    }

    public function testLanding(Request $request): void
    {
        $slug = (string)$request->param('slug', '');
        $lang = $request->lang();
        $test = Test::findPublishedBySlug($slug, $lang);
        if ($test === null) {
            Response::abort(404);
        }

        $user = AuthService::currentUser();
        $userId = $user !== null ? (int)$user['id'] : null;
        $variants = Test::getActiveVariants((int)$test['active_version_id']);
        $recommendations = Test::getRecommendations((int)$test['id'], $lang);
        $singleProd = CatalogService::findSingleProductForTest((int)$test['id']);
        $fullPricingUsd = $singleProd !== null ? BundlePricingService::calculate($singleProd, $userId, 'USD') : null;
        $fullPricingLocal = ($singleProd !== null && !empty($singleProd['price_local']))
            ? BundlePricingService::calculate($singleProd, $userId, (string)$singleProd['local_currency'])
            : null;
        $hasFullAccess = EntitlementService::canAccessFullReport($userId, (int)$test['id']);
        $completedMap = AnswerRepository::completedTestMap($userId);
        $completedResult = $completedMap[(int)$test['id']] ?? null;

        AnalyticsService::track('test_viewed', [
            'user_id' => $userId,
            'test_id' => (int)$test['id'],
            'lang'    => $lang,
        ]);

        $app = App::getInstance();
        $i18n = I18n::getInstance();
        $jsonLd = [[
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $i18n->t('nav_home'), 'item' => $app->url('/', $lang)],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $i18n->t('nav_tests'), 'item' => $app->url('/tests', $lang)],
                ['@type' => 'ListItem', 'position' => 3, 'name' => (string)$test['title'], 'item' => $app->url('/tests/' . $test['slug'], $lang)],
            ],
        ]];
        if (!empty($test['faqs']) && is_array($test['faqs'])) {
            $faqEntities = [];
            foreach ($test['faqs'] as $faq) {
                $qText = trim((string)($faq['q'] ?? ''));
                $aText = trim((string)($faq['a'] ?? ''));
                if ($qText !== '' && $aText !== '') {
                    $faqEntities[] = [
                        '@type'          => 'Question',
                        'name'           => $qText,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $aText],
                    ];
                }
            }
            if (!empty($faqEntities)) {
                $jsonLd[] = [
                    '@context'   => 'https://schema.org',
                    '@type'      => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ];
            }
        }

        Response::view('public/test-landing', [
            'request'          => $request,
            'pageTitle'        => (string)($test['seo_title'] ?: $test['title']),
            'metaDescription'  => (string)$test['seo_description'],
            'jsonLd'           => $jsonLd,
            'test'             => $test,
            'variants'         => $variants,
            'fullPricingUsd'   => $fullPricingUsd,
            'fullPricingLocal' => $fullPricingLocal,
            'hasFullAccess'    => $hasFullAccess,
            'completedResult'  => $completedResult,
            'recommendations'  => $recommendations,
            'user'             => $user,
        ]);
    }

    public function terms(Request $request): void
    {
        $i18n = I18n::getInstance();
        Response::view('public/legal', [
            'request'   => $request,
            'pageTitle' => $i18n->t('legal_terms_title'),
            'legalType' => 'terms',
            'user'      => AuthService::currentUser(),
        ]);
    }

    public function privacy(Request $request): void
    {
        $i18n = I18n::getInstance();
        Response::view('public/legal', [
            'request'   => $request,
            'pageTitle' => $i18n->t('legal_privacy_title'),
            'legalType' => 'privacy',
            'user'      => AuthService::currentUser(),
        ]);
    }

    public function sitemap(Request $request): void
    {
        Response::sendSecurityHeaders();
        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: public, max-age=3600, stale-while-revalidate=3600');

        $xml = Cache::getFile('sitemap_xml');
        if (!is_string($xml) || $xml === '') {
            $app = App::getInstance();
            $testsEn = Test::listPublished('en');
            $buf = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $buf .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

            $staticPaths = ['/', '/tests'];
            foreach ($staticPaths as $p) {
                $uEn = htmlspecialchars($app->url($p, null), ENT_XML1, 'UTF-8');
                $uEs = htmlspecialchars($app->url($p, 'es'), ENT_XML1, 'UTF-8');
                $buf .= "  <url><loc>{$uEn}</loc><xhtml:link rel=\"alternate\" hreflang=\"es\" href=\"{$uEs}\"/></url>\n";
                $buf .= "  <url><loc>{$uEs}</loc><xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"{$uEn}\"/></url>\n";
            }
            foreach ($testsEn as $t) {
                $p = '/tests/' . $t['slug'];
                $uEn = htmlspecialchars($app->url($p, null), ENT_XML1, 'UTF-8');
                $uEs = htmlspecialchars($app->url($p, 'es'), ENT_XML1, 'UTF-8');
                $buf .= "  <url><loc>{$uEn}</loc><xhtml:link rel=\"alternate\" hreflang=\"es\" href=\"{$uEs}\"/></url>\n";
                $buf .= "  <url><loc>{$uEs}</loc><xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"{$uEn}\"/></url>\n";
            }
            $buf .= "</urlset>\n";
            $xml = $buf;
            Cache::setFile('sitemap_xml', $xml, 3600);
        }

        echo $xml;
        exit;
    }
}
