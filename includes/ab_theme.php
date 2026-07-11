<?php
/**
 * Theme persistence helpers — localStorage key ab_theme.
 */
declare(strict_types=1);

if (!function_exists('ab_theme_boot')) {
    /**
     * Inline script in <head> BEFORE paint — applies saved theme, prevents flash.
     */
    function ab_theme_boot(): void
    {
        echo <<<'HTML'
<script>
(function () {
  try {
    var t = localStorage.getItem('ab_theme');
    var dark;
    if (t === 'light') dark = false;
    else if (t === 'dark') dark = true;
    else dark = !(window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches);
    document.documentElement.classList.toggle('dark', dark);
  } catch (e) {
    document.documentElement.classList.add('dark');
  }
})();
</script>
HTML;
    }
}

if (!function_exists('ab_theme_assets')) {
    /**
     * Full theme script (toggle + icons + cross-tab sync).
     */
    function ab_theme_assets(string $base = ''): void
    {
        $src = 'assets/js/ab-theme.js';
        if (function_exists('ab_base_path')) {
            $src = rtrim(ab_base_path(), '/') . '/assets/js/ab-theme.js';
        } elseif ($base !== '') {
            $src = rtrim($base, '/') . '/assets/js/ab-theme.js';
        }
        echo '<script src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
    }
}
