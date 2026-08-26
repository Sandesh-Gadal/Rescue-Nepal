<?php
// JSON AJAX endpoint for cascading Province -> District -> Municipality -> Ward dropdowns.
require __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

$type = $_GET['type'] ?? '';

try {
    switch ($type) {
        case 'districts':
            $provinceId = (int) ($_GET['province_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, name_en, name_np FROM districts WHERE province_id = ? ORDER BY name_en');
            $stmt->execute([$provinceId]);
            break;

        case 'municipalities':
            $districtId = (int) ($_GET['district_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, name_en, name_np FROM municipalities WHERE district_id = ? ORDER BY name_en');
            $stmt->execute([$districtId]);
            break;

        case 'wards':
            $municipalityId = (int) ($_GET['municipality_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, ward_no FROM wards WHERE municipality_id = ? AND is_active = 1 ORDER BY ward_no');
            $stmt->execute([$municipalityId]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid type']);
            exit;
    }

    echo json_encode($stmt->fetchAll());
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
