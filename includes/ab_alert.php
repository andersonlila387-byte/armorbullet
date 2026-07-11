<?php
/**
 * Custom SweetAlert-style popup includes for PHP pages.
 */
declare(strict_types=1);

if (!function_exists('ab_alert_assets')) {
    /**
     * Echo CSS + JS tags. $base is path prefix to /assets (e.g. '' or '../').
     */
    function ab_alert_assets(string $base = ''): void
    {
        $base = rtrim($base, '/');
        $css = ($base === '' ? '' : $base . '/') . 'assets/css/ab-alert.css';
        $js = ($base === '' ? '' : $base . '/') . 'assets/js/ab-alert.js';
        // Prefer absolute hosting base when available
        if (function_exists('ab_base_path')) {
            $root = rtrim(ab_base_path(), '/');
            $css = $root . '/assets/css/ab-alert.css';
            $js = $root . '/assets/js/ab-alert.js';
        }
        echo '<link rel="stylesheet" href="' . htmlspecialchars($css, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '<script src="' . htmlspecialchars($js, ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
    }
}

if (!function_exists('ab_alert_boot')) {
    /**
     * Emit inline script to open popup after load.
     *
     * @param 'error'|'success'|'warning'|'info' $type
     * @param string|list<string> $messages
     */
    function ab_alert_boot(string $type, string|array $messages, string $title = ''): void
    {
        if (is_array($messages)) {
            $list = [];
            foreach ($messages as $m) {
                $m = trim((string) $m);
                if ($m !== '') {
                    $list[] = $m;
                }
            }
        } else {
            $list = [trim((string) $messages)];
            if ($list[0] === '') {
                $list = [];
            }
        }
        if ($list === []) {
            return;
        }
        $payload = [
            'type' => $type,
            'title' => $title,
            'messages' => $list,
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        echo '<script>
document.addEventListener("DOMContentLoaded", function () {
  function run() {
    if (window.AbAlert) { AbAlert.fromServer(' . $json . '); }
    else { setTimeout(run, 30); }
  }
  run();
});
</script>' . "\n";
    }
}

if (!function_exists('ab_alert_errors')) {
    /** @param list<string> $errors */
    function ab_alert_errors(array $errors, string $title = 'Error'): void
    {
        if ($errors) {
            ab_alert_boot('error', $errors, $title);
        }
    }
}

if (!function_exists('ab_alert_flash')) {
    /** @param array{type?:string,message?:string}|null $flash */
    function ab_alert_flash(?array $flash): void
    {
        if (!$flash || empty($flash['message'])) {
            return;
        }
        $type = ($flash['type'] ?? 'info') === 'success' ? 'success' : (($flash['type'] ?? '') === 'error' ? 'error' : 'info');
        ab_alert_boot($type, (string) $flash['message']);
    }
}
