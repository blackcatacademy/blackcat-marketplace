<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Integration;

use BlackCat\Marketplace\Config\MarketplaceConfig;

final class IntegrationBridge
{
    public function __construct(private readonly MarketplaceConfig $config)
    {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function dispatch(array $payload): void
    {
        $this->append($this->config->databaseBufferPath(), $payload + [
            'target' => 'blackcat-database',
        ]);

        $this->append($this->config->orchestratorQueuePath(), $payload + [
            'target' => 'blackcat-orchestrator',
        ]);

        $this->append($this->config->payoutLedgerPath(), $payload + [
            'target' => 'blackcat-payout',
        ]);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function append(?string $path, array $payload): void
    {
        if ($path === null) {
            return;
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        file_put_contents($path, $encoded . PHP_EOL, FILE_APPEND);
    }
}
