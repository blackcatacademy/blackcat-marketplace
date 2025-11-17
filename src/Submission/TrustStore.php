<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Submission;

use RuntimeException;

final class TrustStore
{
    /** @var array<int,array<string,mixed>> */
    private array $entries;

    public function __construct(?string $file)
    {
        $this->entries = $this->loadEntries($file);
    }

    public function assertAuthorized(string $email, string $scope, ?string $tenant): void
    {
        foreach ($this->entries as $entry) {
            $emails = $entry['emails'] ?? [];
            $scopes = $entry['scopes'] ?? [];
            $tenantId = $entry['tenant'] ?? null;

            if (!in_array($email, $emails, true)) {
                continue;
            }

            if ($scope !== '' && $scopes !== [] && !in_array($scope, $scopes, true)) {
                continue;
            }

            if ($tenant !== null && $tenantId !== null && $tenantId !== $tenant) {
                continue;
            }

            return;
        }

        throw new RuntimeException("Developer '{$email}' missing required trust scopes.");
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadEntries(?string $file): array
    {
        if ($file === null || !is_file($file)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($file), true);
        return is_array($decoded) ? $decoded : [];
    }
}
