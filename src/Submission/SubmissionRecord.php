<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Submission;

final class SubmissionRecord
{
    /** @param array<string,mixed> $payload */
    private function __construct(private array $payload)
    {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self($payload);
    }

    /**
     * @param array<string,mixed> $manifest
     * @param array<string,mixed> $checks
     * @param array<string,mixed> $metadata
     */
    public static function create(string $id, array $manifest, array $checks, array $metadata): self
    {
        $now = date(DATE_ATOM);
        return new self([
            'id' => $id,
            'component_id' => (string) ($manifest['id'] ?? $id),
            'status' => 'pending',
            'manifest' => $manifest,
            'checks' => $checks,
            'metadata' => $metadata,
            'created_at' => $metadata['created_at'] ?? $now,
            'updated_at' => $metadata['updated_at'] ?? $now,
        ]);
    }

    public function id(): string
    {
        return (string) $this->payload['id'];
    }

    public function status(): string
    {
        return (string) $this->payload['status'];
    }

    public function componentId(): string
    {
        return (string) $this->payload['component_id'];
    }

    public function manifest(): array
    {
        return $this->payload['manifest'];
    }

    public function checks(): array
    {
        return $this->payload['checks'];
    }

    public function metadata(): array
    {
        return $this->payload['metadata'];
    }

    public function developerEmail(): string
    {
        return (string) ($this->payload['metadata']['developer_email'] ?? '');
    }

    public function tenant(): ?string
    {
        $tenant = $this->payload['metadata']['tenant'] ?? null;
        return $tenant ? (string) $tenant : null;
    }

    public function withStatus(string $status, array $extraMetadata = []): self
    {
        $clone = clone $this;
        $clone->payload['status'] = $status;
        $clone->payload['metadata'] = array_merge($clone->payload['metadata'], $extraMetadata);
        $clone->payload['updated_at'] = date(DATE_ATOM);
        return $clone;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return $this->payload;
    }
}
