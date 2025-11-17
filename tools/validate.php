<?php
declare(strict_types=1);

$componentsDir = __DIR__ . '/../components';
$files = glob($componentsDir . '/*.json');
if ($files === false || $files === []) {
    fwrite(STDERR, "No component files found\n");
    exit(1);
}

$required = ["name","version","author","license","description","tags","repo","entry","preview","pricing"];
$ok = true;
foreach ($files as $file) {
    $json = json_decode(file_get_contents($file) ?: '', true);
    if (!is_array($json)) {
        fwrite(STDERR, "Invalid JSON: {$file}\n");
        $ok = false;
        continue;
    }
    foreach ($required as $field) {
        if (!array_key_exists($field, $json)) {
            fwrite(STDERR, "Missing field '{$field}' in {$file}\n");
            $ok = false;
        }
    }
    if (!isset($json['env']) || !is_array($json['env'])) {
        fwrite(STDERR, "Warning: component {$file} has no env hints.\n");
    }
}

if (!$ok) {
    exit(1);
}

echo "All component manifests look valid.\n";
