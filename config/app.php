<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'CRM Comercial · Grupo Mirante'),
    'env' => env('APP_ENV', 'production'),          // production | staging | local | testing
    'debug' => (bool) env('APP_DEBUG', false),        // nunca true em produção
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),
    'locale' => 'pt_BR',
    'trust_proxy' => (bool) env('APP_TRUST_PROXY', false),
    // Proxies/CDN cujo X-Forwarded-For é aceito para descobrir o IP real (bloqueio por IP, auditoria, sessões).
    // Padrão: faixas publicadas pela GoCache em https://gocache.com.br/ips (conferidas em 03/12/2026).
    // APP_TRUSTED_PROXIES substitui a lista (separe por vírgula); deixe "none" para não confiar em nenhum.
    'trusted_proxies' => env('APP_TRUSTED_PROXIES', '') === 'none' ? [] : (trim((string) env('APP_TRUSTED_PROXIES', '')) !== ''
        ? explode(',', (string) env('APP_TRUSTED_PROXIES'))
        : [
            '52.67.255.165/32', '170.82.175.0/24', '187.16.245.192/29', '200.189.173.48/28', '200.98.28.70/32',
            '187.85.159.176/29', '170.84.29.208/29', '34.95.168.58/32', '140.82.27.226/32', '45.77.97.241/32',
            '207.246.123.237/32', '207.148.26.195/32', '186.211.161.0/29', '34.95.213.225/32', '34.95.209.169/32',
            '35.247.222.78/32', '34.95.253.129/32', '34.95.148.131/32', '34.95.164.249/32', '129.159.48.87/32',
            '186.211.188.192/28', '150.230.84.126/32', '144.22.216.139/32', '38.224.134.0/24', '208.89.72.56/29',
        ]),
    'session' => [
        'cookie' => env('SESSION_COOKIE', 'crm_mirante'),
        'idle_minutes' => (int) env('SESSION_IDLE_MINUTES', 120),
        'absolute_minutes' => (int) env('SESSION_ABSOLUTE_MINUTES', 720), // RN-77: no máximo 12 horas
    ],
    'uploads' => [
        'max_mb' => (int) env('UPLOAD_MAX_MB', 10),
        'tipos' => ['application/pdf', 'image/jpeg', 'image/png', 'message/rfc822', 'application/vnd.ms-outlook',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'],
    ],
    'backup' => [
        'dir' => env('BACKUP_DIR', dirname(__DIR__) . '/storage/backups'),
        'retencao_dias' => (int) env('BACKUP_RETENCAO_DIAS', 30),
        'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
        'mysql' => env('MYSQL_PATH', 'mysql'),
    ],
];
