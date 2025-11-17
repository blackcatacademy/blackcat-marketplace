<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Submission;

final class SubmissionStore
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    /**
     * @return SubmissionRecord[]
     */
    public function all(): array
    {
        $records = [];
        $files = glob($this->directory . '/*.json') ?: [];
        foreach ($files as $file) {
            $payload = json_decode((string) file_get_contents($file), true);
            if (!is_array($payload)) {
                continue;
            }
            $records[] = SubmissionRecord::fromArray($payload);
        }

        usort($records, static fn (SubmissionRecord $a, SubmissionRecord $b): int => strcmp($a->id(), $b->id()));
        return $records;
    }

    public function find(string $id): ?SubmissionRecord
    {
        $file = $this->filePath($id);
        if (!is_file($file)) {
            return null;
        }

        $payload = json_decode((string) file_get_contents($file), true);
        return is_array($payload) ? SubmissionRecord::fromArray($payload) : null;
    }

    public function save(SubmissionRecord $record): void
    {
        $file = $this->filePath($record->id());
        file_put_contents($file, json_encode($record->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function nextId(): string
    {
        return 'sub_' . bin2hex(random_bytes(4));
    }

    private function filePath(string $id): string
    {
        return $this->directory . '/' . $id . '.json';
    }
}
