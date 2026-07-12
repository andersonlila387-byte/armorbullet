<?php
/**
 * Copy to config.php and fill in values for local or aaPanel.
 */
return [
    'app_name'   => 'ArmorBullet Host',
    'app_url'    => 'https://armorbullet.host', // local: http://localhost/hosting/public
    'env'        => 'production', // local | production

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'armorbullet_host',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    // Brand colors (also in CSS)
    'brand' => [
        'navy'  => '#0B1C2C',
        'navy_mid' => '#132A40',
        'slate' => '#64748B',
        'slate_dark' => '#334155',
        'accent' => '#94A3B8',
        'white' => '#F8FAFC',
    ],

    'aapanel' => [
        'url'  => 'https://YOUR_SERVER_IP:7800',
        'api_key' => '',
        'verify_ssl' => false,
        'timeout' => 30,
        'note' => 'aaPanel for site/DB/SSL automation',
        'sites_root' => '/www/wwwroot',
        'php_version' => '74',
        'default_domain_suffix' => 'yourdomain.com',
        'create_ftp' => true,
        'create_db' => true,
        'auto_ssl' => true,
        'server_ip' => '', // public IPv4 for customer DNS A records
    ],

    'mail' => [
        'from' => 'noreply@yourdomain.com',
        'from_name' => 'ArmorBullet Host',
        'reply_to' => 'support@yourdomain.com',
        // PHPMailer SMTP — required for production delivery
        'smtp_host' => '', // e.g. mail.yourdomain.com | smtp.gmail.com
        'smtp_port' => 587,
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_secure' => 'tls', // tls | ssl | none
        'login_alerts' => true,
        'debug' => false,
    ],

    // Gemini AI — first-line support chat replies (falls back to human on request/error)
    'gemini' => [
        'api_key' => '', // https://aistudio.google.com/apikey
        'model' => 'gemini-2.5-flash',
    ],

    // Real-time chat push — chat-ws/server.js (Node, run via PM2). Leave
    // enabled=false until that process is deployed; chat works fine via
    // polling either way, this just makes it instant when it's running.
    'chat_ws' => [
        'enabled' => false,
        'broadcast_url' => 'http://127.0.0.1:3099/broadcast', // internal only, never public
        'public_url' => 'ws://localhost:3099', // local dev; production: wss://ws.yourdomain.com/
        'secret' => '', // must match chat-ws/.env's BROADCAST_SECRET exactly
        'token_max_age' => 14400, // seconds a page's token stays valid (4 hours)
    ],

    // NameSilo domain registrar — leave api_key empty to use mock search
    'namesilo' => [
        'api_key' => '',
        'base_url' => 'https://www.namesilo.com/api',
        'sandbox' => false,
        'contact' => [
            'fn' => 'Support',
            'ln' => 'Armorbullet',
            'ad' => '123 Host Street',
            'cy' => 'Wilmington',
            'st' => 'DE',
            'zp' => '19801',
            'ct' => 'US',
            'em' => 'support@armorbullet.host',
            'ph' => '3025550100',
        ],
    ],

    // Payment gateway secrets — SERVER ONLY (never expose to customers in HTML/JS).
    // Also enable the row in payment_gateways table when going live.
    'payments' => [
        'nowpayments' => [
            'enabled' => false,
            'api_key' => '',
            'ipn_secret' => '',
            'sandbox' => true,
        ],
        'paymento' => [
            'enabled' => false,
            'api_key' => '',
            'secret_key' => '',
            'speed' => 1,
        ],
        'flowwithlit' => [
            'enabled' => false,
            'api_key' => '',
            'webhook_secret' => '',
            'base_url' => 'https://your-flowwithlit-api.example',
            'checkout_path' => '/v1/checkout',
            'sandbox' => true,
        ],
        'paystack' => [
            'enabled' => false,
            'public_key' => '',
            'secret_key' => '',
        ],
        'flutterwave' => [
            'enabled' => false,
            'public_key' => '',
            'secret_key' => '',
        ],
        'stripe' => [
            'enabled' => false,
            'public_key' => '',
            'secret_key' => '',
            'webhook_secret' => '',
        ],
        'manual' => [
            'enabled' => true,
            'instructions' => 'Transfer to ArmorBullet Host bank account and email proof to billing@armorbullet.host with your invoice number.',
        ],
    ],

    'fm' => [
        'absolute_ttl' => 3600,
        'idle_ttl' => 900,
    ],

    'session_name' => 'ab_host_sess',
    'csrf_key'     => 'change-this-to-a-long-random-string',
];
