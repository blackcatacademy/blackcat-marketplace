<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Config;

use InvalidArgumentException;

final class MarketplaceConfig
{
    /** @var array<string,mixed> */
    private array $payload;

    private function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Marketplace config missing: {$path}");
        }

        $payload = require $path;
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Marketplace config must return array');
        }

        $profileEnv = self::loadProfileEnv($payload);
        return new self(self::resolve($payload, $profileEnv));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(self::resolve($payload, []));
    }

    public function componentsDir(): string
    {
        return (string) ($this->payload['components_dir'] ?? (__DIR__ . '/../../components'));
    }

    public function submissionsDir(): string
    {
        return (string) ($this->payload['submissions_dir'] ?? (__DIR__ . '/../../var/submissions'));
    }

    public function telemetryFile(): ?string
    {
        $file = $this->payload['telemetry']['prometheus_file'] ?? null;
        return $file ? (string) $file : null;
    }

    public function securityPolicyFile(): ?string
    {
        return $this->integrationPath('security_policy');
    }

    public function authTrustStore(): ?string
    {
        return $this->integrationPath('auth_trust_store');
    }

    public function cryptoKeyFile(): ?string
    {
        return $this->integrationPath('crypto_key_file');
    }

    public function databaseBufferPath(): ?string
    {
        return $this->integrationPath('database_buffer');
    }

    public function orchestratorQueuePath(): ?string
    {
        return $this->integrationPath('orchestrator_queue');
    }

    public function payoutLedgerPath(): ?string
    {
        return $this->integrationPath('payout_ledger');
    }

    private function integrationPath(string $key): ?string
    {
        $value = $this->payload['integrations'][$key] ?? null;
        return $value ? (string) $value : null;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $matches)) {
                $envKey = $matches[1];
                return $profileEnv[$envKey] ?? getenv($envKey) ?: '';
            }

            if (preg_match('/^\$\{file:([^}]+)}/', $value, $matches)) {
                $file = $matches[1];
                return is_file($file) ? trim((string) file_get_contents($file)) : '';
            }

            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $innerValue) {
                $resolved[$key] = self::resolve($innerValue, $profileEnv);
            }

            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $environment = $profile['environment'] ?? null;
        $name = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $candidate) {
                $matches = ($name && $candidate->name() === $name)
                    || ($environment && $candidate->environment() === $environment);
                if ($matches) {
                    return $candidate->env();
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            $matches = ($name && ($candidate['name'] ?? null) === $name)
                || ($environment && ($candidate['environment'] ?? null) === $environment);
            if ($matches) {
                return is_array($candidate['env'] ?? null) ? $candidate['env'] : [];
            }
        }

        return [];
    }
}
