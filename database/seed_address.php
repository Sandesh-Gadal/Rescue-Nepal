<?php
// One-time importer: loads provinces.json / districts.json / municipalities.json /
// wards.json from the project root into the DB tables. Run once from the CLI:
//   php database/seed_address.php
// Safe to re-run: skips any table that already has rows.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require __DIR__ . '/../config.php';

function load_json(string $path): array
{
    $data = json_decode(file_get_contents($path), true);
    if (!is_array($data)) {
        throw new RuntimeException("Could not read/parse $path");
    }
    return $data;
}

function seed(PDO $pdo, string $table, array $rows, string $sql, callable $bindFn): void
{
    $count = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    if ($count > 0) {
        echo "Skipping $table (already has $count rows)\n";
        return;
    }
    $stmt = $pdo->prepare($sql);
    $pdo->beginTransaction();
    foreach ($rows as $row) {
        $stmt->execute($bindFn($row));
    }
    $pdo->commit();
    echo 'Inserted ' . count($rows) . " rows into $table\n";
}

$root = __DIR__ . '/..';

seed(
    $pdo,
    'provinces',
    load_json("$root/provinces.json"),
    'INSERT INTO provinces (id, name_en, name_np) VALUES (?, ?, ?)',
    fn($r) => [$r['id'], $r['name_en'], $r['name_np']]
);

seed(
    $pdo,
    'districts',
    load_json("$root/districts.json"),
    'INSERT INTO districts (id, province_id, name_en, name_np) VALUES (?, ?, ?, ?)',
    fn($r) => [$r['id'], $r['province_id'], $r['name_en'], $r['name_np']]
);

seed(
    $pdo,
    'municipalities',
    load_json("$root/municipalities.json"),
    'INSERT INTO municipalities (id, district_id, name_en, name_np) VALUES (?, ?, ?, ?)',
    fn($r) => [$r['id'], $r['district_id'], $r['name_en'], $r['name_np']]
);

seed(
    $pdo,
    'wards',
    load_json("$root/wards.json"),
    'INSERT INTO wards (id, municipality_id, ward_no, is_active) VALUES (?, ?, ?, ?)',
    fn($r) => [$r['id'], $r['municipality_id'], $r['ward_no'], !empty($r['is_active']) ? 1 : 0]
);

echo "Done.\n";
