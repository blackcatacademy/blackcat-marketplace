<?php
declare(strict_types=1);

namespace BlackCat\Marketplace\Catalog;

/**
 * Value object describing one marketplace component manifest.
 */
final class ComponentManifest
{
    private string $id;
    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(string $id, array $data)
    {
        $this->id = $id;
        $this->data = $data;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(string $id, array $payload): self
    {
        $payload['id'] = $id;
        return new self($id, $payload);
    }

    public static function fromFile(string $filePath): self
    {
        $contents = file_get_contents($filePath);
        if ($contents === false) {
            throw new \RuntimeException("Unable to read manifest: {$filePath}");
        }

        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Invalid JSON structure: {$filePath}");
        }

        $filename = pathinfo($filePath, PATHINFO_FILENAME);
        return self::fromArray($filename, $decoded);
    }

    public function id(): string
    {
        return $this->id;
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return array_values(array_map('strval', $this->data['tags'] ?? []));
    }

    public function pricingModel(): ?string
    {
        return isset($this->data['pricing']['model'])
            ? (string) $this->data['pricing']['model']
            : null;
    }

    public function matchesSearch(?string $needle): bool
    {
        if ($needle === null || $needle === '') {
            return true;
        }

        $needle = mb_strtolower($needle);
        $haystacks = [
            (string) ($this->data['name'] ?? ''),
            (string) ($this->data['description'] ?? ''),
            implode(' ', $this->tags()),
        ];

        foreach ($haystacks as $text) {
            if ($text !== '' && str_contains(mb_strtolower($text), $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string>|null $tags
     */
    public function matchesTags(?array $tags): bool
    {
        if ($tags === null || $tags === []) {
            return true;
        }

        $manifestTags = $this->tags();
        foreach ($tags as $tag) {
            if (\in_array($tag, $manifestTags, true)) {
                return true;
            }
        }

        return false;
    }

    public function matchesPricing(?string $model): bool
    {
        if ($model === null || $model === '') {
            return true;
        }

        return $this->pricingModel() === $model;
    }

    public function env(): array
    {
        return is_array($this->data['env'] ?? null) ? $this->data['env'] : [];
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
