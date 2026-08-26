<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$counts = ['total' => 0, 'missing' => 0, 'found' => 0, 'deceased' => 0];
$counts['total'] = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
foreach (['missing', 'found', 'deceased'] as $status) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE status = ?');
    $stmt->execute([$status]);
    $counts[$status] = (int) $stmt->fetchColumn();
}

$rescueCounts = ['waiting' => 0, 'rescued' => 0, 'people_waiting' => 0];
$stmt = $pdo->query("SELECT COUNT(*) FROM rescue_requests WHERE status = 'waiting'");
$rescueCounts['waiting'] = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM rescue_requests WHERE status = 'rescued'");
$rescueCounts['rescued'] = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COALESCE(SUM(total_persons), 0) FROM rescue_requests WHERE status = 'waiting'");
$rescueCounts['people_waiting'] = (int) $stmt->fetchColumn();

$lookupError = '';
if (isset($_GET['case_id']) && trim($_GET['case_id']) !== '') {
    $caseId = trim($_GET['case_id']);
    if (str_starts_with(strtoupper($caseId), 'HX-RS-')) {
        $stmt = $pdo->prepare('SELECT id FROM rescue_requests WHERE case_id = ?');
        $stmt->execute([$caseId]);
        $found = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare('SELECT id FROM reports WHERE case_id = ?');
        $stmt->execute([$caseId]);
        $found = $stmt->fetch();
    }
    if ($found) {
        redirect('case.php?id=' . urlencode($caseId));
    }
    $lookupError = 'No case found with that ID. Please check and try again. / यो आईडीको कुनै केस भेटिएन। कृपया जाँच गरी पुनः प्रयास गर्नुहोस्।';
}

$pageTitle = 'Dashboard / ड्यासबोर्ड | Nepal Rescue';
$navCurrent = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

    <section class="hero">
      <h2>Case Status Dashboard / केस स्थिति ड्यासबोर्ड</h2>
      <p>Live totals for all reports submitted so far.<br><strong>अहिलेसम्म पेश गरिएका सबै विवरणहरूको जम्मा संख्या।</strong></p>
    </section>

    <div class="counters">
      <div class="counter">
        <div class="num"><?= $counts['total'] ?></div>
        <div class="lbl">Total Reports<br>कुल विवरण</div>
      </div>
      <div class="counter missing">
        <div class="num"><?= $counts['missing'] ?></div>
        <div class="lbl">Missing<br>बेपत्ता</div>
      </div>
      <div class="counter found">
        <div class="num"><?= $counts['found'] ?></div>
        <div class="lbl">Found<br>भेटियो</div>
      </div>
      <div class="counter">
        <div class="num"><?= $counts['deceased'] ?></div>
        <div class="lbl">Deceased<br>मृत्यु भएको</div>
      </div>
    </div>

    <section class="hero">
      <h2 style="font-size:18px">Waiting for Rescue <span class="np-title" style="font-size:14px">उद्धारको प्रतीक्षामा</span></h2>
    </section>

    <div class="counters">
      <div class="counter missing">
        <div class="num"><?= $rescueCounts['waiting'] ?></div>
        <div class="lbl">Requests Waiting<br>प्रतीक्षामा रहेका अनुरोध</div>
      </div>
      <div class="counter missing">
        <div class="num"><?= $rescueCounts['people_waiting'] ?></div>
        <div class="lbl">People Waiting<br>प्रतीक्षामा रहेका व्यक्ति</div>
      </div>
      <div class="counter found">
        <div class="num"><?= $rescueCounts['rescued'] ?></div>
        <div class="lbl">Rescued<br>उद्धार भएका</div>
      </div>
    </div>

    <section class="hero">
      <p class="section-title" style="margin-bottom:10px">Check Your Case Status / आफ्नो केस स्थिति जाँच गर्नुहोस्</p>
      <p style="margin-bottom:14px">Enter the Case ID you received when you submitted the report.<br><strong>विवरण पेश गर्दा प्राप्त गरेको केस आईडी लेख्नुहोस्।</strong></p>
      <?php if ($lookupError): ?>
        <div class="status error" style="display:block;margin-bottom:14px"><?= h($lookupError) ?></div>
      <?php endif; ?>
      <form method="get" class="lookup" style="background:none;border:0;box-shadow:none;padding:0">
        <input type="text" name="case_id" placeholder="e.g. HX-MP-2026-0000001" value="<?= h($_GET['case_id'] ?? '') ?>" required />
        <button type="submit" class="primary">Check Status / स्थिति जाँच गर्नुहोस्</button>
      </form>
    </section>

    <div class="notice">
      For privacy, individual case details (name, photo, contact information) are shown only when you provide the exact Case ID, and are not publicly browsable.<br>
      गोपनीयताका लागि, व्यक्तिगत केस विवरण (नाम, फोटो, सम्पर्क जानकारी) सही केस आईडी दिएमा मात्र देखाइन्छ र सार्वजनिक रूपमा हेर्न मिल्दैन।
    </div>

    <div class="hero">
      <p class="section-title" style="margin-bottom:6px">Trapped or need rescue? / फसिनुभएको छ वा उद्धार चाहिन्छ?</p>
      <p style="margin-bottom:14px">Submit a <a href="rescue.php">Waiting for Rescue</a> request with your location so teams can find you.<br>
      स्थानसहित <a href="rescue.php">उद्धारको प्रतीक्षामा</a> अनुरोध पेश गर्नुहोस्।</p>
      <a href="rescue.php" class="primary" style="display:inline-block;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:700">Request Rescue / उद्धार अनुरोध</a>
    </div>

    <div class="hero">
      <p class="section-title" style="margin-bottom:6px">Found someone, or have news about a case? / कसैलाई भेट्नुभयो वा केसको बारे जानकारी छ?</p>
      <p style="margin-bottom:14px">Use <a href="update.php">Update Status</a> to record what happened, with location, time, and a photo.<br>
      स्थान, समय र फोटोसहित विवरण अपडेट गर्न <a href="update.php">अपडेट स्थिति</a> प्रयोग गर्नुहोस्।</p>
      <a href="update.php" class="primary" style="display:inline-block;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:700">Update a Case / केस अपडेट गर्नुहोस्</a>
    </div>

<?php
require __DIR__ . '/includes/footer.php';
?>
