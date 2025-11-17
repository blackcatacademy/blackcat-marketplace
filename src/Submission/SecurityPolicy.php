<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Submission;

use BlackCat\Marketplace\Catalog\ComponentManifest;
use RuntimeException;

final class SecurityPolicy
{
    /** @var array<string,mixed> */
    private array $rules;

    public function __construct(?string $policyFile)
    {
        $this->rules = $this->loadRules($policyFile);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $checks
     */
    public function enforce(ComponentManifest $manifest, array $context, array $checks): void
    {
        $license = (string) ($manifest->toArray()['license'] ?? '');
        $allowedLicenses = $this->rules['allowed_licenses'] ?? [];
        if ($allowedLicenses !== [] && !in_array($license, $allowedLicenses, true)) {
            throw new RuntimeException("License '{$license}' not allowed by security policy.");
        }

        $bannedTags = $this->rules['banned_tags'] ?? [];
        foreach ($manifest->tags() as $tag) {
            if (in_array($tag, $bannedTags, true)) {
                throw new RuntimeException("Tag '{$tag}' is banned in security policy.");
            }
        }

        $maxBundle = (int) ($this->rules['max_bundle_size_kb'] ?? 0);
        if ($maxBundle > 0 && ($context['bundle_size_kb'] ?? 0) > $maxBundle) {
            throw new RuntimeException('Submission bundle too large.');
        }

        $requiredChecks = $this->rules['required_checks'] ?? [];
        foreach ($requiredChecks as $check) {
            if (!($checks[$check] ?? false)) {
                throw new RuntimeException("Required check '{$check}' failed.");
            }
        }
    }

    private function loadRules(?string $file): array
    {
        if ($file === null || !is_file($file)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($file), true);
        return is_array($decoded) ? $decoded : [];
    }
}
