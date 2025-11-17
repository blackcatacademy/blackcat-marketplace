<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__, 2) . '/blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'components_dir' => __DIR__ . '/../components',
    'submissions_dir' => __DIR__ . '/../var/submissions',
    'telemetry' => [
        'prometheus_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'integrations' => [
        'security_policy' => __DIR__ . '/security.policy.json',
        'auth_trust_store' => __DIR__ . '/trust-store.example.json',
        'crypto_key_file' => __DIR__ . '/../var/secrets/marketplace-signing.key',
        'database_buffer' => __DIR__ . '/../var/integration/database/submissions.ndjson',
        'orchestrator_queue' => __DIR__ . '/../var/integration/orchestrator/queue.ndjson',
        'payout_ledger' => dirname(__DIR__) . '/../blackcat-payout/var/marketplace-feed.ndjson',
    ],
];
