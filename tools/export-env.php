#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Marketplace\Catalog\CatalogService;

$service = new CatalogService(__DIR__ . '/../components');
$argv = $_SERVER['argv'] ?? [];
$id = $argv[1] ?? null;
if ($id === null) {
    fwrite(STDERR, "Usage: export-env <component-id> [--installer]" . PHP_EOL);
    exit(1);
}
$installer = in_array('--installer', $argv, true);
$manifest = $service->find($id);
if ($manifest === null) {
    fwrite(STDERR, "Component {$id} not found." . PHP_EOL);
    exit(1);
}
$env = $manifest->toArray()['env'] ?? [];
foreach ($env as $key => $value) {
    if ($installer) {
        echo sprintf("%%ENV%% %s=%s", $key, $value) . PHP_EOL;
    } else {
        echo sprintf("%s=%s", $key, $value) . PHP_EOL;
    }
}
