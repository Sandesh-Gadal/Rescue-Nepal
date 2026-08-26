<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/bs_date.php';
require_admin();

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if (in_array($statusFilter, ['missing', 'found', 'deceased'], true)) {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(r.full_name LIKE ? OR r.case_id LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare(
    "SELECT r.*, p.name_en AS province_en, d.name_en AS district_en, m.name_en AS municipality_en
     FROM reports r
     LEFT JOIN provinces p ON p.id = r.province_id
     LEFT JOIN districts d ON d.id = r.district_id
     LEFT JOIN municipalities m ON m.id = r.municipality_id
     $whereSql
     ORDER BY r.created_at DESC"
);
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hexa-rescue-reports-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel renders Nepali script correctly

fputcsv($out, [
    'Case ID', 'Full Name', 'Age', 'Gender', 'Identity', 'Province', 'District', 'Municipality', 'Ward',
    'Landmark', 'Purpose', 'Vehicle Number', 'Last Contacted (AD)', 'Last Contacted (BS)',
    'Contact Name', 'Contact Phone', 'Status', 'Status Note', 'Reported At',
]);

while ($r = $stmt->fetch()) {
    fputcsv($out, [
        $r['case_id'],
        $r['full_name'],
        $r['age'],
        $r['gender'],
        identity_label($r['identity_type'])['en'],
        $r['province_en'],
        $r['district_en'],
        $r['municipality_en'],
        $r['ward_no'],
        $r['address_detail'],
        $r['purpose'],
        $r['vehicle_number'],
        date('Y-m-d H:i', strtotime($r['last_contacted_ad'])),
        BsDate::formatBilingual($r['last_contacted_ad']),
        $r['contact_name'],
        $r['contact_phone'],
        status_label($r['status'])['en'],
        $r['status_note'],
        $r['created_at'],
    ]);
}

fclose($out);
