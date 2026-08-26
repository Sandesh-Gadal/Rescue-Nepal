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
$reports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Nepal Rescue — Case Report</title>
<link rel="stylesheet" href="../assets/style.css">
<style>
  body{background:#fff}
  .wrap{max-width:100%;padding:20px}
  table{font-size:11px}
  th,td{white-space:normal}
</style>
</head>
<body>
<div class="wrap wide">
  <div class="toolbar no-print">
    <button onclick="window.print()">Print / प्रिन्ट गर्नुहोस्</button>
  </div>
  <h2>Nepal Rescue — Missing Person Case Report</h2>
  <p>Generated: <?= h(date('d M Y, h:i A')) ?><?= $statusFilter ? ' — Status: ' . h($statusFilter) : '' ?><?= $search ? ' — Search: ' . h($search) : '' ?></p>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Case ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Address</th>
          <th>Last Contacted (AD)</th><th>Last Contacted (BS)</th>
          <th>Contact Name</th><th>Contact Phone</th><th>Status</th><th>Note</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td><?= h($r['case_id']) ?></td>
            <td><?= h($r['full_name']) ?></td>
            <td><?= h($r['age']) ?></td>
            <td><?= h($r['gender']) ?></td>
            <td><?= h(trim(($r['address_detail'] ? $r['address_detail'] . ', ' : '') . implode(', ', array_filter([$r['municipality_en'], $r['district_en'], $r['province_en']])))) ?></td>
            <td><?= h(date('d M Y, h:i A', strtotime($r['last_contacted_ad']))) ?></td>
            <td><?= h(BsDate::formatBilingual($r['last_contacted_ad'])) ?></td>
            <td><?= h($r['contact_name']) ?></td>
            <td><?= h($r['contact_phone']) ?></td>
            <td><?= h(status_label($r['status'])['en']) ?></td>
            <td><?= h($r['status_note']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
