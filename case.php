<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/bs_date.php';

$caseId = trim($_GET['id'] ?? '');
$case = null;
$kind = null;

if ($caseId !== '') {
    if (str_starts_with(strtoupper($caseId), 'HX-RS-')) {
        $stmt = $pdo->prepare('SELECT * FROM rescue_requests WHERE case_id = ?');
        $stmt->execute([$caseId]);
        $case = $stmt->fetch();
        $kind = 'rescue';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM reports WHERE case_id = ?');
        $stmt->execute([$caseId]);
        $case = $stmt->fetch();
        $kind = 'missing';
    }
}

if ($case && $kind === 'missing') {
    $address = compose_address_bilingual(
        $pdo,
        $case['province_id'],
        $case['district_id'],
        $case['municipality_id'],
        $case['ward_no'],
        $case['address_detail']
    );
    $label = status_label($case['status']);
    $lastContactedAd = date('d M Y, h:i A', strtotime($case['last_contacted_ad']));
    $lastContactedBs = BsDate::formatBilingual($case['last_contacted_ad']);
} elseif ($case && $kind === 'rescue') {
    $label = $case['status'] === 'rescued'
        ? ['en' => 'Rescued', 'np' => 'उद्धार भयो']
        : ['en' => 'Waiting', 'np' => 'प्रतीक्षामा'];
}

$pageTitle = 'Case ' . ($case ? h($case['case_id']) : 'Not Found') . ' | Nepal Rescue';
$navCurrent = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

    <?php if (!$case): ?>
      <section class="hero">
        <h2>Case Not Found / केस भेटिएन</h2>
        <p>We couldn't find a case with that ID. Please check the Case ID and try again from the <a href="dashboard.php">Dashboard</a>.<br><strong>यो आईडीको केस भेटिएन। कृपया केस आईडी जाँच गरी <a href="dashboard.php">ड्यासबोर्ड</a>बाट पुनः प्रयास गर्नुहोस्।</strong></p>
      </section>
    <?php elseif ($kind === 'rescue'): ?>
      <section class="hero">
        <div class="case-id">Case ID / केस आईडी: <?= h($case['case_id']) ?></div>
        <h2 style="margin-top:6px"><?= h($case['full_name']) ?></h2>
        <span class="badge <?= $case['status'] === 'rescued' ? 'found' : 'missing' ?>"><?= h($label['en']) ?> / <?= h($label['np']) ?></span>
      </section>

      <section class="summary">
        <?php if ($case['photo_path']): ?>
          <div class="summary-photo" style="margin-top:0;margin-bottom:16px">
            <img src="<?= h(UPLOAD_URL . $case['photo_path']) ?>" alt="Photo">
          </div>
        <?php endif; ?>
        <div class="summary-grid">
          <div class="summary-item full" style="grid-column:1/-1"><b>Address / ठेगाना</b><?= h($case['address']) ?></div>
          <div class="summary-item"><b>Total Persons / जम्मा व्यक्ति</b><?= h($case['total_persons']) ?></div>
          <div class="summary-item"><b>Situation / अवस्था</b><?= h($case['situation']) ?></div>
          <div class="summary-item"><b>Contact Phone / सम्पर्क फोन</b><?= h(mask_phone($case['contact_phone'])) ?></div>
          <?php if ($case['latitude'] && $case['longitude']): ?>
            <div class="summary-item"><b>Reported Location / रिपोर्ट गरिएको स्थान</b><?= h($case['latitude']) ?>, <?= h($case['longitude']) ?></div>
          <?php endif; ?>
          <?php if ($case['additional_notes']): ?>
            <div class="summary-item full" style="grid-column:1/-1"><b>Notes / थप विवरण</b><?= h($case['additional_notes']) ?></div>
          <?php endif; ?>
          <?php if ($case['resolved_at']): ?>
            <div class="summary-item"><b>Rescued At / उद्धार भएको समय</b><?= h(date('d M Y, h:i A', strtotime($case['resolved_at']))) ?></div>
          <?php endif; ?>
          <?php if ($case['resolved_latitude'] && $case['resolved_longitude']): ?>
            <div class="summary-item"><b>Rescue Location / उद्धार स्थान</b><?= h($case['resolved_latitude']) ?>, <?= h($case['resolved_longitude']) ?></div>
          <?php endif; ?>
          <?php if ($case['status_note']): ?>
            <div class="summary-item full" style="grid-column:1/-1"><b>Status Note / स्थिति टिप्पणी</b><?= h($case['status_note']) ?></div>
          <?php endif; ?>
        </div>
        <?php if ($case['resolution_photo_path']): ?>
          <div class="summary-photo" style="margin-top:16px">
            <img src="<?= h(UPLOAD_URL . $case['resolution_photo_path']) ?>" alt="Update photo">
          </div>
        <?php endif; ?>
      </section>

      <div class="notice">
        The contact phone number is partially hidden here for privacy.<br>
        गोपनीयताका लागि सम्पर्क फोन नम्बर आंशिक रूपमा लुकाइएको छ।
      </div>
    <?php else: ?>
                            <a href="javascript:history.back()">← Back to Cases</a>
      <section class="hero">
        <div class="case-id">Case ID / केस आईडी: <?= h($case['case_id']) ?></div>
        <h2 style="margin-top:6px"><?= h($case['full_name']) ?></h2>
        <span class="badge <?= h($case['status']) ?>"><?= h($label['en']) ?> / <?= h($label['np']) ?></span>
      </section>

      <section class="summary">
        <div class="summary-photo" style="margin-top:0;margin-bottom:16px">
          <img src="<?= h(UPLOAD_URL . $case['photo_path']) ?>" alt="Photo of <?= h($case['full_name']) ?>">
        </div>
        <div class="summary-grid">
          <div class="summary-item"><b>Age / उमेर</b><?= h($case['age']) ?></div>
          <div class="summary-item"><b>Gender / लिङ्ग</b><?= h($case['gender']) ?></div>
          <?php $identity = identity_label($case['identity_type']); ?>
          <div class="summary-item"><b>Identity / पहिचान</b><?= h($identity['en']) ?> / <?= h($identity['np']) ?></div>
          <div class="summary-item full" style="grid-column:1/-1"><b>Address / ठेगाना</b><?= h($address['en']) ?> / <?= h($address['np']) ?></div>
          <div class="summary-item"><b>Last Contacted (AD) / अन्तिम सम्पर्क (ई.)</b><?= h($lastContactedAd) ?></div>
          <div class="summary-item"><b>Last Contacted (BS) / अन्तिम सम्पर्क (वि.सं.)</b><?= h($lastContactedBs) ?></div>
          <?php if ($case['purpose']): ?>
            <div class="summary-item full" style="grid-column:1/-1"><b>Purpose of Going / जाने उद्देश्य</b><?= h($case['purpose']) ?></div>
          <?php endif; ?>
          <?php if ($case['vehicle_number']): ?>
            <div class="summary-item"><b>Vehicle Number / सवारी नम्बर</b><?= h($case['vehicle_number']) ?></div>
          <?php endif; ?>
          <div class="summary-item"><b>Contact Phone / सम्पर्क फोन</b><?= h(mask_phone($case['contact_phone'])) ?></div>
          <?php if ($case['resolved_location']): ?>
            <div class="summary-item"><b>Resolved Location / भेटिएको स्थान</b><?= h($case['resolved_location']) ?></div>
          <?php endif; ?>
          <?php if ($case['resolved_at']): ?>
            <div class="summary-item"><b>Resolved At / भेटिएको समय</b><?= h(date('d M Y, h:i A', strtotime($case['resolved_at']))) ?></div>
          <?php endif; ?>
          <?php if ($case['status_note']): ?>
            <div class="summary-item full" style="grid-column:1/-1"><b>Status Note / स्थिति टिप्पणी</b><?= h($case['status_note']) ?></div>
          <?php endif; ?>
        </div>
        <?php if ($case['resolution_photo_path']): ?>
          <div class="summary-photo" style="margin-top:16px">
            <img src="<?= h(UPLOAD_URL . $case['resolution_photo_path']) ?>" alt="Update photo">
          </div>
        <?php endif; ?>
      </section>

      <div class="notice">
        The contact phone number is partially hidden here for privacy. Authorized rescue/police/hospital personnel can get full details from the admin.<br>
        गोपनीयताका लागि सम्पर्क फोन नम्बर आंशिक रूपमा लुकाइएको छ। अधिकृत उद्धार/प्रहरी/अस्पताल कर्मचारीले प्रशासकबाट पूर्ण विवरण प्राप्त गर्न सक्नुहुन्छ।
      </div>
    <?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';
?>
