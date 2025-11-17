<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Submission;

use BlackCat\Marketplace\Catalog\ComponentManifest;
use BlackCat\Marketplace\Config\MarketplaceConfig;
use BlackCat\Marketplace\Crypto\CryptoSigner;
use BlackCat\Marketplace\Integration\IntegrationBridge;
use BlackCat\Marketplace\Telemetry\MarketplaceMetrics;
use RuntimeException;

final class SubmissionPipeline
{
    private SecurityPolicy $policy;
    private TrustStore $trustStore;
    private SubmissionStore $store;
    private CryptoSigner $signer;
    private IntegrationBridge $bridge;

    public function __construct(
        private readonly MarketplaceConfig $config,
        private readonly MarketplaceMetrics $metrics
    ) {
        $this->policy = new SecurityPolicy($config->securityPolicyFile());
        $this->trustStore = new TrustStore($config->authTrustStore());
        $this->store = new SubmissionStore($config->submissionsDir());
        $this->signer = new CryptoSigner($config->cryptoKeyFile());
        $this->bridge = new IntegrationBridge($config);
    }

    public function submit(string $manifestPath, string $developerEmail, ?string $tenant = null): SubmissionRecord
    {
        if (!is_file($manifestPath)) {
            throw new RuntimeException("Manifest file not found: {$manifestPath}");
        }

        $decoded = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid manifest JSON.');
        }

        $componentId = (string) ($decoded['id'] ?? pathinfo($manifestPath, PATHINFO_FILENAME));
        $manifest = ComponentManifest::fromArray($componentId, $decoded);

        $this->trustStore->assertAuthorized($developerEmail, 'marketplace:submit', $tenant);
        $checks = [
            'schema' => $this->validateSchema($decoded),
            'lint' => $this->lintManifest($decoded),
            'sandbox' => $this->simulateSandbox($decoded),
        ];
        $context = [
            'bundle_size_kb' => $this->bundleSizeKb($manifestPath),
        ];
        $this->policy->enforce($manifest, $context, $checks);

        $record = SubmissionRecord::create(
            $this->store->nextId(),
            $manifest->toArray(),
            $checks,
            [
                'developer_email' => $developerEmail,
                'tenant' => $tenant,
                'incoming_path' => realpath($manifestPath) ?: $manifestPath,
                'bundle_size_kb' => $context['bundle_size_kb'],
            ],
        );

        $this->store->save($record);
        $this->metrics->increment('blackcat_marketplace_submissions_total', ['status' => 'pending']);
        $this->metrics->gauge('blackcat_marketplace_submissions_inflight', [], $this->countPending());

        return $record;
    }

    /**
     * @return SubmissionRecord[]
     */
    public function all(): array
    {
        return $this->store->all();
    }

    public function find(string $id): SubmissionRecord
    {
        $record = $this->store->find($id);
        if ($record === null) {
            throw new RuntimeException("Submission '{$id}' not found.");
        }

        return $record;
    }

    /**
     * Process pending submissions and dispatch integration events.
     *
     * @return SubmissionRecord[]
     */
    public function run(): array
    {
        $processed = [];
        foreach ($this->store->all() as $record) {
            if ($record->status() !== 'pending') {
                continue;
            }

            try {
                $approved = $this->approve($record);
                $this->store->save($approved);
                $this->metrics->increment('blackcat_marketplace_submissions_total', ['status' => 'approved']);
                $processed[] = $approved;
            } catch (\Throwable $e) {
                $failed = $record->withStatus('failed', ['error' => $e->getMessage()]);
                $this->store->save($failed);
                $this->metrics->increment('blackcat_marketplace_submissions_total', ['status' => 'failed']);
                $processed[] = $failed;
            }
        }

        $this->metrics->gauge('blackcat_marketplace_submissions_inflight', [], $this->countPending());
        return $processed;
    }

    private function approve(SubmissionRecord $record): SubmissionRecord
    {
        $manifest = ComponentManifest::fromArray($record->componentId(), $record->manifest());
        $context = [
            'bundle_size_kb' => $record->metadata()['bundle_size_kb'] ?? 0,
        ];
        $this->policy->enforce($manifest, $context, $record->checks());

        $event = [
            'submission_id' => $record->id(),
            'component_id' => $record->componentId(),
            'developer_email' => $record->developerEmail(),
            'tenant' => $record->tenant(),
            'manifest' => $record->manifest(),
            'checks' => $record->checks(),
            'approved_at' => date(DATE_ATOM),
        ];

        $signed = $this->signer->sign($event);
        $this->bridge->dispatch($signed);
        $this->writeApprovedManifest($record);

        return $record->withStatus('approved', ['approved_at' => $event['approved_at']]);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function validateSchema(array $data): bool
    {
        $required = ['name', 'version', 'author', 'license', 'description', 'tags', 'repo', 'entry'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $data)) {
                return false;
            }
        }

        return is_array($data['tags']) && $data['tags'] !== [];
    }

    /**
     * @param array<string,mixed> $data
     */
    private function lintManifest(array $data): bool
    {
        $description = (string) ($data['description'] ?? '');
        if (strlen($description) < 24) {
            return false;
        }

        foreach ($data['tags'] ?? [] as $tag) {
            if (strlen((string) $tag) > 40) {
                return false;
            }
        }

        return (bool) filter_var($data['repo'] ?? '', FILTER_VALIDATE_URL);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function simulateSandbox(array $data): bool
    {
        $entry = (string) ($data['entry'] ?? '');
        if ($entry === '' || str_contains($entry, '..')) {
            return false;
        }

        return !str_contains($entry, '://');
    }

    private function bundleSizeKb(string $file): float
    {
        $size = filesize($file);
        return $size ? round($size / 1024, 2) : 0.0;
    }

    private function writeApprovedManifest(SubmissionRecord $record): void
    {
        $dir = $this->config->submissionsDir() . '/approved';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir . '/' . $record->componentId() . '.json';
        file_put_contents($path, json_encode($record->manifest(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function countPending(): float
    {
        $count = 0;
        foreach ($this->store->all() as $record) {
            if ($record->status() === 'pending') {
                $count++;
            }
        }

        return (float) $count;
    }
}
