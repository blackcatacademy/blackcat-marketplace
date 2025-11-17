<?php
declare(strict_types=1);

namespace BlackCat\Marketplace\Catalog;

final class CatalogService
{
    private string $componentsDir;
    /** @var array<string, ComponentManifest> */
    private array $cache = [];

    public function __construct(string $componentsDir)
    {
        if (!is_dir($componentsDir)) {
            throw new \InvalidArgumentException("Components directory not found: {$componentsDir}");
        }

        $this->componentsDir = rtrim($componentsDir, DIRECTORY_SEPARATOR);
    }

    /**
     * @return ComponentManifest[]
     */
    public function all(): array
    {
        $this->ensureLoaded();
        return array_values($this->cache);
    }

    /**
     * @param list<string>|null $tags
     * @return ComponentManifest[]
     */
    public function filter(?array $tags = null, ?string $pricingModel = null, ?string $search = null): array
    {
        $this->ensureLoaded();

        return array_values(array_filter(
            $this->cache,
            static function (ComponentManifest $manifest) use ($tags, $pricingModel, $search): bool {
                return $manifest->matchesTags($tags)
                    && $manifest->matchesPricing($pricingModel)
                    && $manifest->matchesSearch($search);
            }
        ));
    }

    public function find(string $idOrName): ?ComponentManifest
    {
        $needle = mb_strtolower($idOrName);
        foreach ($this->all() as $manifest) {
            $haystack = mb_strtolower($manifest->id());
            if ($haystack === $needle || mb_strtolower((string) ($manifest->toArray()['name'] ?? '')) === $needle) {
                return $manifest;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function exportArray(?array $tags = null, ?string $pricingModel = null, ?string $search = null): array
    {
        return array_map(
            static fn (ComponentManifest $manifest): array => $manifest->toArray(),
            $this->filter($tags, $pricingModel, $search)
        );
    }

    private function ensureLoaded(): void
    {
        if ($this->cache !== []) {
            return;
        }

        $files = glob($this->componentsDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        foreach ($files as $file) {
            $manifest = ComponentManifest::fromFile($file);
            $this->cache[$manifest->id()] = $manifest;
        }
    }
}
