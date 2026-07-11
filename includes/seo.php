<?php
/**
 * Open Graph / Twitter Card / BreadcrumbList JSON-LD — shared so every public
 * page renders a real preview (title, description, image) when its link is
 * pasted into WhatsApp, Telegram, Slack, iMessage, or an email client.
 */
declare(strict_types=1);

const AB_SEO_SITE_URL = 'https://armorbullet.host';
const AB_SEO_DEFAULT_IMAGE = 'https://armorbullet.host/logo/logo.png';

/**
 * @param array{
 *   title: string,
 *   description: string,
 *   path?: string,
 *   image?: string,
 *   type?: string,
 *   breadcrumb?: list<array{name:string,path?:string}>
 * } $opts
 */
function ab_seo_meta(array $opts): void
{
    $title = (string) ($opts['title'] ?? 'Armorbullet Host');
    $description = (string) ($opts['description'] ?? '');
    $path = ltrim((string) ($opts['path'] ?? ''), '/');
    $image = (string) ($opts['image'] ?? AB_SEO_DEFAULT_IMAGE);
    $type = (string) ($opts['type'] ?? 'website');
    $url = rtrim(AB_SEO_SITE_URL, '/') . '/' . $path;
    $h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

    echo "\n    <!-- Open Graph -->\n";
    echo '    <meta property="og:type" content="' . $h($type) . '">' . "\n";
    echo '    <meta property="og:site_name" content="Armorbullet Host">' . "\n";
    echo '    <meta property="og:title" content="' . $h($title) . '">' . "\n";
    echo '    <meta property="og:description" content="' . $h($description) . '">' . "\n";
    echo '    <meta property="og:url" content="' . $h($url) . '">' . "\n";
    echo '    <meta property="og:image" content="' . $h($image) . '">' . "\n";
    echo '    <meta property="og:locale" content="en_US">' . "\n";

    echo "\n    <!-- Twitter -->\n";
    echo '    <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '    <meta name="twitter:title" content="' . $h($title) . '">' . "\n";
    echo '    <meta name="twitter:description" content="' . $h($description) . '">' . "\n";
    echo '    <meta name="twitter:image" content="' . $h($image) . '">' . "\n";

    $breadcrumb = $opts['breadcrumb'] ?? [];
    if ($breadcrumb) {
        $items = [];
        $pos = 1;
        foreach ($breadcrumb as $b) {
            $item = ['@type' => 'ListItem', 'position' => $pos, 'name' => (string) ($b['name'] ?? '')];
            if (isset($b['path'])) {
                $item['item'] = rtrim(AB_SEO_SITE_URL, '/') . '/' . ltrim((string) $b['path'], '/');
            }
            $items[] = $item;
            $pos++;
        }
        $json = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        echo "\n    <!-- Structured data: breadcrumb (Google rich result) -->\n";
        echo '    <script type="application/ld+json">' . $json . '</script>' . "\n";
    }
}

/** Share-intent URLs for a page — WhatsApp, Telegram, email, and a copy-link target. */
function ab_share_links(string $url, string $text): array
{
    return [
        'whatsapp' => 'https://wa.me/?text=' . rawurlencode($text . ' ' . $url),
        'telegram' => 'https://t.me/share/url?url=' . rawurlencode($url) . '&text=' . rawurlencode($text),
        'email' => 'mailto:?subject=' . rawurlencode($text) . '&body=' . rawurlencode($text . "\n\n" . $url),
        'url' => $url,
    ];
}
