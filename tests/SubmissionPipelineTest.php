<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Marketplace\Config\MarketplaceConfig;
use BlackCat\Marketplace\Submission\SubmissionPipeline;
use BlackCat\Marketplace\Telemetry\MarketplaceMetrics;

$tmp = sys_get_temp_dir() . '/blackcat-marketplace-' . bin2hex(random_bytes(4));
mkdir($tmp, 0777, true);
mkdir("{$tmp}/components", 0777, true);

$policyFile = "{$tmp}/policy.json";
$trustFile = "{$tmp}/trust.json";
$keyFile = "{$tmp}/signing.key";
$manifestFile = "{$tmp}/component.json";

file_put_contents($policyFile, json_encode([
    'allowed_licenses' => ['MIT'],
    'banned_tags' => ['root-access'],
    'required_checks' => ['schema', 'lint', 'sandbox'],
    'max_bundle_size_kb' => 1024,
]));

file_put_contents($trustFile, json_encode([
    [
        'emails' => ['dev@example.com'],
        'scopes' => ['marketplace:submit'],
        'tenant' => 'demo',
    ],
]));

file_put_contents($keyFile, 'demo-marketplace-key');

$config = MarketplaceConfig::fromArray([
    'components_dir' => "{$tmp}/components",
    'submissions_dir' => "{$tmp}/submissions",
    'telemetry' => ['prometheus_file' => "{$tmp}/metrics.prom"],
    'integrations' => [
        'security_policy' => $policyFile,
        'auth_trust_store' => $trustFile,
        'crypto_key_file' => $keyFile,
        'database_buffer' => "{$tmp}/db.ndjson",
        'orchestrator_queue' => "{$tmp}/queue.ndjson",
        'payout_ledger' => "{$tmp}/ledger.ndjson",
    ],
]);

$manifest = [
    'name' => 'Demo Component',
    'version' => '1.0.0',
    'author' => 'ACME',
    'license' => 'MIT',
    'description' => 'Demo component manifest long description for testing.',
    'tags' => ['identity', 'demo'],
    'repo' => 'https://example.com/demo',
    'entry' => 'src/index.tsx',
];
file_put_contents($manifestFile, json_encode($manifest));

$pipeline = new SubmissionPipeline($config, new MarketplaceMetrics("{$tmp}/metrics.prom"));
$record = $pipeline->submit($manifestFile, 'dev@example.com', 'demo');
assert($record->status() === 'pending');

$processed = $pipeline->run();
assert($processed !== []);
assert($processed[0]->status() === 'approved');

assert(is_file("{$tmp}/submissions/approved/{$record->componentId()}.json"));
assert(is_file("{$tmp}/db.ndjson"));
assert(is_file("{$tmp}/queue.ndjson"));
assert(is_file("{$tmp}/ledger.ndjson"));

echo "Marketplace submission smoke test OK\n";
