<?php
declare(strict_types=1);
foreach (['https://api.ipify.org', 'https://ifconfig.me/ip', 'https://icanhazip.com'] as $u) {
    $ch = curl_init($u);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $r = trim((string) curl_exec($ch));
    $e = curl_error($ch);
    curl_close($ch);
    if ($r !== '' && $e === '') {
        echo $r . PHP_EOL;
        exit(0);
    }
}
fwrite(STDERR, "Could not detect public IP\n");
exit(1);
