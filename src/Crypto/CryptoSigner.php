<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Crypto;

final class CryptoSigner
{
    public function __construct(private readonly ?string $keyFile)
    {
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function sign(array $payload): array
    {
        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = $this->createSignature($encoded);

        $payload['signature'] = [
            'algorithm' => 'HMAC-SHA256',
            'value' => $signature,
            'issued_at' => date(DATE_ATOM),
        ];

        return $payload;
    }

    private function createSignature(string $message): string
    {
        $keyMaterial = $this->loadKeyMaterial();

        $this->bootstrapCrypto();
        if (class_exists('\\BlackCat\\Crypto\\CryptoManager') && class_exists('\\BlackCat\\Crypto\\Config\\CryptoConfig')) {
            try {
                $config = \BlackCat\Crypto\Config\CryptoConfig::fromEnv([
                    'BLACKCAT_KEYS_DIR' => $keyMaterial['dir'],
                ]);
                $manager = \BlackCat\Crypto\CryptoManager::boot($config);
                return $manager->hmac('marketplace.submission', $message);
            } catch (\Throwable $e) {
                // Fallback below.
            }
        }

        return base64_encode(hash_hmac('sha256', $message, $keyMaterial['key'], true));
    }

    /**
     * @return array{key:string,dir:string}
     */
    private function loadKeyMaterial(): array
    {
        $default = [
            'key' => 'blackcat-marketplace-dev-key',
            'dir' => sys_get_temp_dir(),
        ];

        if ($this->keyFile === null || !is_file($this->keyFile)) {
            return $default;
        }

        $key = trim((string) file_get_contents($this->keyFile));
        if ($key === '') {
            return $default;
        }

        return [
            'key' => $key,
            'dir' => dirname($this->keyFile),
        ];
    }

    private function bootstrapCrypto(): void
    {
        static $bootstrapped = false;
        if ($bootstrapped) {
            return;
        }

        $root = dirname(__DIR__, 3);
        $paths = [
            $root . '/blackcat-crypto/vendor/autoload.php',
            $root . '/blackcat-crypto/src/autoload.php',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                require_once $path;
                $bootstrapped = true;
                return;
            }
        }

        $bootstrapped = true;
    }
}
