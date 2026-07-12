<?php
/**
 * Site-wide Violet Sans loader + Tailwind font map.
 */
declare(strict_types=1);

if (!function_exists('ab_fonts_href')) {
    function ab_fonts_href(): string
    {
        if (function_exists('ab_base_path')) {
            return rtrim(ab_base_path(), '/') . '/assets/css/fonts.css';
        }
        // Last-resort fallback if ab_base_path() somehow isn't loaded yet —
        // root-relative, matching a standard production deploy (no subfolder).
        return '/assets/css/fonts.css';
    }
}

if (!function_exists('ab_fonts_link')) {
    function ab_fonts_link(): void
    {
        $href = ab_fonts_href();
        echo '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }
}

if (!function_exists('ab_fonts_tailwind_snippet')) {
    /** Tailwind config fragment string for fontFamily */
    function ab_fonts_tailwind_snippet(): string
    {
        return "fontFamily:{fancy:['Violet Sans','system-ui','sans-serif'],sans:['Violet Sans','system-ui','sans-serif']}";
    }
}
