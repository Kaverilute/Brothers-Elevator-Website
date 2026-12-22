<?php
declare(strict_types=1);

class Seo
{
    public static function renderHeadTags(array $meta = []): string
    {
        $companyName = Settings::get('company_name', 'Brothers Elevator');
        $title = !empty($meta['title']) ? $meta['title'] : Settings::seo('default_meta_title', $companyName);
        $description = !empty($meta['description']) ? $meta['description'] : Settings::seo('default_meta_description', '');
        $canonical = !empty($meta['canonical']) ? $meta['canonical'] : self::currentCanonicalUrl();
        $ogType = $meta['og_type'] ?? 'website';
        $ogImage = !empty($meta['image']) ? Helpers::asset($meta['image']) : Helpers::asset('assets/images/og-default.svg');
        $robotsIndex = Settings::seo('robots_index', '1') === '1';
        $robots = $meta['robots'] ?? ($robotsIndex ? 'index, follow' : 'noindex, nofollow');

        $out = [];
        $out[] = '<title>' . Helpers::e($title) . '</title>';
        if ($description !== '') {
            $out[] = '<meta name="description" content="' . Helpers::e($description) . '">';
        }
        $out[] = '<meta name="robots" content="' . Helpers::e($robots) . '">';
        $out[] = '<link rel="canonical" href="' . Helpers::e($canonical) . '">';

        // Open Graph
        $out[] = '<meta property="og:site_name" content="' . Helpers::e($companyName) . '">';
        $out[] = '<meta property="og:type" content="' . Helpers::e($ogType) . '">';
        $out[] = '<meta property="og:title" content="' . Helpers::e($title) . '">';
        if ($description !== '') {
            $out[] = '<meta property="og:description" content="' . Helpers::e($description) . '">';
        }
        $out[] = '<meta property="og:url" content="' . Helpers::e($canonical) . '">';
        $out[] = '<meta property="og:image" content="' . Helpers::e($ogImage) . '">';

        // Twitter Card
        $out[] = '<meta name="twitter:card" content="summary_large_image">';
        $out[] = '<meta name="twitter:title" content="' . Helpers::e($title) . '">';
        if ($description !== '') {
            $out[] = '<meta name="twitter:description" content="' . Helpers::e($description) . '">';
        }
        $out[] = '<meta name="twitter:image" content="' . Helpers::e($ogImage) . '">';

        // Search Console Verification
        $gsc = trim(Settings::seo('google_search_console_code', ''));
        if ($gsc !== '') {
            $out[] = '<meta name="google-site-verification" content="' . Helpers::e($gsc) . '">';
        }

        // Google Analytics GA4
        $gaId = trim(Settings::seo('google_analytics_id', ''));
        if ($gaId !== '' && preg_match('/^[A-Z0-9-]+$/i', $gaId)) {
            $safeGa = Helpers::e($gaId);
            $out[] = "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$safeGa}\"></script>";
            $out[] = "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$safeGa}');</script>";
        }

        return implode("\n    ", $out);
    }

    public static function currentCanonicalUrl(): string
    {
        $uri = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'brotherselevator.com';
        return $scheme . '://' . $host . $uri;
    }

    public static function organizationSchema(): array
    {
        $siteUrl = rtrim(Settings::get('website_url', 'https://brotherselevator.com'), '/');
        $sameAs = array_values(array_filter([
            Settings::get('social_facebook'),
            Settings::get('social_instagram'),
            Settings::get('social_linkedin'),
            Settings::get('social_youtube'),
        ]));

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => Settings::get('company_name', 'Brothers Elevator'),
            'url'      => $siteUrl,
            'logo'     => Helpers::asset(Settings::get('company_logo', 'assets/images/logo-brothers-elevator.svg')),
            'email'    => Settings::get('contact_email', 'contact@brotherselevator.com'),
            'address'  => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Nashik',
                'addressRegion'   => 'Maharashtra',
                'addressCountry'  => 'IN',
            ],
        ];

        if (!Settings::isDemo('contact_phone') && Settings::get('contact_phone') !== '') {
            $schema['telephone'] = Settings::get('contact_phone');
        }
        if (!empty($sameAs)) {
            $schema['sameAs'] = $sameAs;
        }
        return $schema;
    }

    public static function breadcrumbSchema(array $crumbs): array
    {
        $items = [];
        foreach ($crumbs as $idx => $crumb) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $idx + 1,
                'name'     => $crumb['label'],
                'item'     => $crumb['url'],
            ];
        }
        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    public static function faqSchema(array $faqs): ?array
    {
        if (Settings::seo('enable_faq_schema', '1') !== '1' || empty($faqs)) {
            return null;
        }
        $entities = [];
        foreach ($faqs as $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name'  => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => strip_tags((string) $faq['answer']),
                ],
            ];
        }
        if (empty($entities)) {
            return null;
        }
        return [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    public static function renderJsonLd(array $schemas): string
    {
        $out = '';
        foreach ($schemas as $schema) {
            if (empty($schema)) {
                continue;
            }
            $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
            if ($json !== false) {
                $out .= '<script type="application/ld+json">' . $json . "</script>\n";
            }
        }
        return $out;
    }
}
