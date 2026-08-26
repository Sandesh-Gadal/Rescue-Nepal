<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/bs_date.php';
require_admin();

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;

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

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM reports r $whereSql");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT r.*, p.name_en AS province_en, d.name_en AS district_en, m.name_en AS municipality_en
     FROM reports r
     LEFT JOIN provinces p ON p.id = r.province_id
     LEFT JOIN districts d ON d.id = r.district_id
     LEFT JOIN municipalities m ON m.id = r.municipality_id
     $whereSql
     ORDER BY r.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$counts = ['total' => 0, 'missing' => 0, 'found' => 0, 'deceased' => 0];
$counts['total'] = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
foreach (['missing', 'found', 'deceased'] as $s) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE status = ?');
    $st->execute([$s]);
    $counts[$s] = (int) $st->fetchColumn();
}

$queryString = http_build_query(['status' => $statusFilter, 'q' => $search]);

$rescueRequests = $pdo->query('SELECT * FROM rescue_requests ORDER BY created_at DESC')->fetchAll();
$rescueCounts = ['waiting' => 0, 'rescued' => 0, 'people_waiting' => 0];
$rescueCounts['waiting'] = (int) $pdo->query("SELECT COUNT(*) FROM rescue_requests WHERE status = 'waiting'")->fetchColumn();
$rescueCounts['rescued'] = (int) $pdo->query("SELECT COUNT(*) FROM rescue_requests WHERE status = 'rescued'")->fetchColumn();
$rescueCounts['people_waiting'] = (int) $pdo->query("SELECT COALESCE(SUM(total_persons),0) FROM rescue_requests WHERE status = 'waiting'")->fetchColumn();

$pageTitle = 'Admin Dashboard | Nepal Rescue';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

    <div class="brand" style="margin-top:-6px">
      <div></div>
      <div class="nav">
        <a href="logout.php">Logout / लगआउट</a>
      </div>
    </div>

    <div class="counters">
      <div class="counter"><div class="num"><?= $counts['total'] ?></div><div class="lbl">Total / कुल</div></div>
      <div class="counter missing"><div class="num"><?= $counts['missing'] ?></div><div class="lbl">Missing / बेपत्ता</div></div>
      <div class="counter found"><div class="num"><?= $counts['found'] ?></div><div class="lbl">Found / भेटियो</div></div>
      <div class="counter"><div class="num"><?= $counts['deceased'] ?></div><div class="lbl">Deceased / मृत्यु</div></div>
    </div>

    <div class="toolbar">
      <a href="export_csv.php?<?= h($queryString) ?>">Export to Excel / CSV (एक्सेल निर्यात)</a>
      <a href="print_report.php?<?= h($queryString) ?>" target="_blank">Print Report / रिपोर्ट प्रिन्ट</a>
    </div>

    <form method="get" class="filters">
      <div class="field">
        <label for="status">Status / स्थिति</label>
        <select id="status" name="status">
          <option value="">All / सबै</option>
          <option value="missing" <?= $statusFilter === 'missing' ? 'selected' : '' ?>>Missing / बेपत्ता</option>
          <option value="found" <?= $statusFilter === 'found' ? 'selected' : '' ?>>Found / भेटियो</option>
          <option value="deceased" <?= $statusFilter === 'deceased' ? 'selected' : '' ?>>Deceased / मृत्यु भएको</option>
        </select>
      </div>
      <div class="field">
        <label for="q">Search name / Case ID / नाम वा केस आईडी खोज्नुहोस्</label>
        <input id="q" name="q" type="text" value="<?= h($search) ?>" placeholder="Search... / खोज्नुहोस्..." />
      </div>
      <div class="field">
        <button type="submit" class="primary" style="padding:13px 22px">Filter / फिल्टर</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Photo</th>
            <th>Case ID</th>
            <th>Name</th>
            <th>Age</th>
            <th>Gender</th>
            <th>Identity</th>
            <th>Address</th>
            <th>Last Contacted (AD)</th>
            <th>Last Contacted (BS)</th>
            <th>Contact Person</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Resolution</th>
            <th>Note</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td><img src="<?= h(UPLOAD_URL . $r['photo_path']) ?>" alt=""></td>
              <!-- <td><a href="../case.php?id=<?= urlencode($r['case_id']) ?>" target="_blank"><?= h($r['case_id']) ?></a></td> -->
 <td><a href="../case.php?id=<?= urlencode($r['case_id']) ?>">
        <?= h($r['case_id']) ?>
    </a></td>
              <td><?= h($r['full_name']) ?></td>
              <td><?= h($r['age']) ?></td>
              <td><?= h($r['gender']) ?></td>
              <td><?= h(identity_label($r['identity_type'])['en']) ?></td>
              <td><?= h(trim(($r['address_detail'] ? $r['address_detail'] . ', ' : '') . implode(', ', array_filter([$r['municipality_en'], $r['district_en'], $r['province_en']])))) ?></td>
              <td><?= h(date('d M Y, h:i A', strtotime($r['last_contacted_ad']))) ?></td>
              <td><?= h(BsDate::formatBilingual($r['last_contacted_ad'])) ?></td>
              <td><?= h($r['contact_name']) ?></td>
              <td><?= h($r['contact_phone']) ?></td>
              <td><span class="badge <?= h($r['status']) ?>"><?= h(status_label($r['status'])['en']) ?></span></td>
              <td>
                <?php if ($r['resolved_location'] || $r['resolved_at'] || $r['resolution_photo_path']): ?>
                  <?php if ($r['resolution_photo_path']): ?><img src="<?= h(UPLOAD_URL . $r['resolution_photo_path']) ?>" alt=""><?php endif; ?>
                  <?php if ($r['resolved_location']): ?><div><?= h($r['resolved_location']) ?></div><?php endif; ?>
                  <?php if ($r['resolved_at']): ?><div style="color:var(--muted)"><?= h(date('d M Y, h:i A', strtotime($r['resolved_at']))) ?></div><?php endif; ?>
                <?php else: ?>
                  <span style="color:var(--muted-2)">—</span>
                <?php endif; ?>
              </td>
              <td><?= h($r['status_note']) ?></td>
              <td>
                <form class="inline-form" method="post" action="update_status.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="redirect_qs" value="<?= h($queryString) ?>">
                  <select name="status" class="status-select">
                    <option value="missing" <?= $r['status'] === 'missing' ? 'selected' : '' ?>>Missing</option>
                    <option value="found" <?= $r['status'] === 'found' ? 'selected' : '' ?>>Found</option>
                    <option value="deceased" <?= $r['status'] === 'deceased' ? 'selected' : '' ?>>Deceased</option>
                  </select>
                  <input type="text" name="status_note" value="<?= h($r['status_note']) ?>" placeholder="Note" style="width:120px;padding:8px" />
                  <button type="submit" class="small-btn">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$reports): ?>
            <tr><td colspan="15" style="text-align:center;color:var(--muted)">No reports found. / कुनै विवरण भेटिएन।</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div class="toolbar" style="margin-top:16px">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?<?= h($queryString) ?>&page=<?= $i ?>" style="<?= $i === $page ? 'background:var(--accent);color:#fff' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>

    <h2 id="rescue" style="margin:32px 0 12px;font-size:18px">Waiting for Rescue / उद्धारको प्रतीक्षामा</h2>

    <div class="counters">
      <div class="counter missing"><div class="num"><?= $rescueCounts['waiting'] ?></div><div class="lbl">Requests Waiting / प्रतीक्षामा</div></div>
      <div class="counter missing"><div class="num"><?= $rescueCounts['people_waiting'] ?></div><div class="lbl">People Waiting / व्यक्ति प्रतीक्षामा</div></div>
      <div class="counter found"><div class="num"><?= $rescueCounts['rescued'] ?></div><div class="lbl">Rescued / उद्धार भएका</div></div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Photo</th>
            <th>Case ID</th>
            <th>Name</th>
            <th>Address</th>
            <th>Phone</th>
            <th>Persons</th>
            <th>Situation</th>
            <th>Location</th>
            <th>Status</th>
            <th>Note</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rescueRequests as $r): ?>
            <tr>
              <td><?php if ($r['photo_path']): ?><img src="<?= h(UPLOAD_URL . $r['photo_path']) ?>" alt=""><?php endif; ?></td>
              <td><a href="../case.php?id=<?= urlencode($r['case_id']) ?>" target="_blank"><?= h($r['case_id']) ?></a></td>
              <td><?= h($r['full_name']) ?></td>
              <td><?= h($r['address']) ?></td>
              <td><?= h($r['contact_phone']) ?></td>
              <td><?= h($r['total_persons']) ?></td>
              <td><?= h($r['situation']) ?></td>
              <td><?php if ($r['latitude'] && $r['longitude']): ?>
                <a href="https://www.google.com/maps?q=<?= h($r['latitude']) ?>,<?= h($r['longitude']) ?>" target="_blank"><?= h($r['latitude']) ?>, <?= h($r['longitude']) ?></a>
              <?php else: ?>—<?php endif; ?></td>
              <td><span class="badge <?= $r['status'] === 'rescued' ? 'found' : 'missing' ?>"><?= $r['status'] === 'rescued' ? 'Rescued' : 'Waiting' ?></span></td>
              <td><?= h($r['status_note']) ?></td>
              <td>
                <form class="inline-form" method="post" action="update_rescue_status.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="redirect_qs" value="<?= h($queryString) ?>">
                  <select name="status" class="status-select">
                    <option value="waiting" <?= $r['status'] === 'waiting' ? 'selected' : '' ?>>Waiting</option>
                    <option value="rescued" <?= $r['status'] === 'rescued' ? 'selected' : '' ?>>Rescued</option>
                  </select>
                  <input type="text" name="status_note" value="<?= h($r['status_note']) ?>" placeholder="Note" style="width:120px;padding:8px" />
                  <button type="submit" class="small-btn">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rescueRequests): ?>
            <tr><td colspan="11" style="text-align:center;color:var(--muted)">No rescue requests. / कुनै उद्धार अनुरोध छैन।</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

<?php
require __DIR__ . '/../includes/footer.php';
?>
