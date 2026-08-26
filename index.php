<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/image.php';
require __DIR__ . '/includes/bs_date.php';

$errors = [];
$old = [];
$bsToday = BsDate::fromAd(new DateTime());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'age' => trim($_POST['age'] ?? ''),
        'gender' => trim($_POST['gender'] ?? ''),
        'identity_type' => trim($_POST['identity_type'] ?? ''),
        'province_id' => trim($_POST['province_id'] ?? ''),
        'district_id' => trim($_POST['district_id'] ?? ''),
        'municipality_id' => trim($_POST['municipality_id'] ?? ''),
        'ward_no' => trim($_POST['ward_no'] ?? ''),
        'address_detail' => trim($_POST['address_detail'] ?? ''),
        'purpose' => trim($_POST['purpose'] ?? ''),
        'vehicle_number' => trim($_POST['vehicle_number'] ?? ''),
        'bs_year' => trim($_POST['bs_year'] ?? ''),
        'bs_month' => trim($_POST['bs_month'] ?? ''),
        'bs_day' => trim($_POST['bs_day'] ?? ''),
        'last_contacted_time' => trim($_POST['last_contacted_time'] ?? ''),
        'contact_name' => trim($_POST['contact_name'] ?? ''),
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
    ];

    if ($old['full_name'] === '') {
        $errors[] = 'Full name is required. / पूरा नाम आवश्यक छ।';
    }
    if ($old['age'] === '' || !ctype_digit($old['age']) || (int) $old['age'] < 0 || (int) $old['age'] > 120) {
        $errors[] = 'Please enter a valid age (0-120). / मान्य उमेर लेख्नुहोस् (०-१२०)।';
    }
    if (!in_array($old['gender'], ['Male', 'Female', 'Other / Not specified'], true)) {
        $errors[] = 'Please select a gender. / लिङ्ग छान्नुहोस्।';
    }
    if (!in_array($old['identity_type'], ['tourist', 'local_resident', 'domestic_visitor', 'other'], true)) {
        $errors[] = 'Please select the person\'s identity. / व्यक्तिको पहिचान छान्नुहोस्।';
    }
    if ($old['province_id'] === '' || $old['district_id'] === '' || $old['municipality_id'] === '') {
        $errors[] = 'Please select province, district, and municipality. / प्रदेश, जिल्ला र पालिका छान्नुहोस्।';
    }

    $bsYear = (int) $old['bs_year'];
    $bsMonth = (int) $old['bs_month'];
    $bsDay = (int) $old['bs_day'];
    $lastContactedAd = null;

    if ($bsYear < BsDate::minYear() || $bsYear > BsDate::maxYear() || $bsMonth < 1 || $bsMonth > 12) {
        $errors[] = 'Please select a valid last contacted date (BS). / मान्य अन्तिम सम्पर्क मिति (वि.सं.) छान्नुहोस्।';
    } elseif ($bsDay < 1 || $bsDay > BsDate::daysInMonth($bsYear, $bsMonth)) {
        $errors[] = 'Please select a valid day for the chosen BS month. / छानिएको महिनाको लागि मान्य गते छान्नुहोस्।';
    }

    $timeParts = DateTime::createFromFormat('H:i', $old['last_contacted_time']);
    if (!$timeParts) {
        $errors[] = 'Please provide the time last contacted. / अन्तिम सम्पर्क भएको समय दिनुहोस्।';
    }

    if (!$errors) {
        $lastContactedAd = BsDate::toAd($bsYear, $bsMonth, $bsDay);
        $lastContactedAd->setTime((int) $timeParts->format('H'), (int) $timeParts->format('i'));
    }

    if ($old['contact_name'] === '') {
        $errors[] = 'Family / contact person name is required. / सम्पर्क व्यक्तिको नाम आवश्यक छ।';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['contact_phone'])) {
        $errors[] = 'Please provide a valid contact phone number. / मान्य सम्पर्क फोन नम्बर दिनुहोस्।';
    }
    if (empty($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'A recent photo is required. / हालसालैको फोटो आवश्यक छ।';
    }

    if (!$errors) {
        $caseId = generate_case_id();
        [$photoOk, $photoResult] = compress_and_save_photo($_FILES['photo'], bin2hex(random_bytes(8)));

        if (!$photoOk) {
            $errors[] = $photoResult;
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO reports
                        (case_id, full_name, age, gender, identity_type, province_id, district_id, municipality_id, ward_no,
                         address_detail, purpose, vehicle_number, last_contacted_ad, photo_path,
                         contact_name, contact_phone)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $caseId,
                    $old['full_name'],
                    (int) $old['age'],
                    $old['gender'],
                    $old['identity_type'],
                    (int) $old['province_id'],
                    (int) $old['district_id'],
                    (int) $old['municipality_id'],
                    $old['ward_no'] !== '' ? (int) $old['ward_no'] : null,
                    $old['address_detail'] ?: null,
                    $old['purpose'] ?: null,
                    $old['vehicle_number'] ?: null,
                    $lastContactedAd->format('Y-m-d H:i:s'),
                    $photoResult,
                    $old['contact_name'],
                    $old['contact_phone'],
                ]);

                redirect('index.php?success=' . urlencode($caseId));
            } catch (Throwable $e) {
                // A random-collision on the (extremely unlikely) unique case_id,
                // or any other DB error — ask the reporter to just resubmit,
                // which generates a fresh random case_id on the next attempt.
                $errors[] = 'Something went wrong while saving your report. Please try again. / विवरण सुरक्षित गर्दा समस्या भयो। कृपया पुनः प्रयास गर्नुहोस्।';
            }
        }
    }
}

$provinces = $pdo->query('SELECT id, name_en, name_np FROM provinces ORDER BY id')->fetchAll();

$selYear = isset($old['bs_year']) && $old['bs_year'] !== '' ? (int) $old['bs_year'] : $bsToday['year'];
$selMonth = isset($old['bs_month']) && $old['bs_month'] !== '' ? (int) $old['bs_month'] : $bsToday['month'];
$selDay = isset($old['bs_day']) && $old['bs_day'] !== '' ? (int) $old['bs_day'] : $bsToday['day'];
if ($selYear < BsDate::minYear() || $selYear > BsDate::maxYear()) {
    $selYear = $bsToday['year'];
}
if ($selMonth < 1 || $selMonth > 12) {
    $selMonth = $bsToday['month'];
}
$daysInSelMonth = BsDate::daysInMonth($selYear, $selMonth);
if ($selDay < 1 || $selDay > $daysInSelMonth) {
    $selDay = min($selDay, $daysInSelMonth);
    if ($selDay < 1) {
        $selDay = 1;
    }
}

$successCase = null;
if (isset($_GET['success'])) {
    $stmt = $pdo->prepare(
        'SELECT r.*, p.name_en AS province_en, p.name_np AS province_np,
                d.name_en AS district_en, d.name_np AS district_np,
                m.name_en AS municipality_en, m.name_np AS municipality_np
         FROM reports r
         LEFT JOIN provinces p ON p.id = r.province_id
         LEFT JOIN districts d ON d.id = r.district_id
         LEFT JOIN municipalities m ON m.id = r.municipality_id
         WHERE r.case_id = ?'
    );
    $stmt->execute([$_GET['success']]);
    $successCase = $stmt->fetch();
}

$pageTitle = 'Report a Missing Person / बेपत्ता व्यक्ति विवरण | Nepal Rescue';
$navCurrent = 'report';
require __DIR__ . '/includes/header.php';
?>

    <section class="hero">
      <h2>Report a Missing Person<span class="np-title">बेपत्ता व्यक्तिको विवरण दिनुहोस्</span></h2>
      <p>Please provide the most accurate and recent information available. Clear details and a recent photograph can help rescue and identification teams work faster.
      <span class="np">कृपया सकेसम्म सही र पछिल्लो जानकारी दिनुहोस्। स्पष्ट विवरण र हालसालैको फोटोले खोजी, उद्धार तथा पहिचान कार्यलाई छिटो बनाउन मद्दत गर्छ।</span></p>
      <div class="notice">
        Use this form only for verified family or authorized reports. Sensitive information and photographs should be shared only with authorized rescue, police, hospital, or disaster-response personnel.
        <span class="np">यो फाराम परिवारका सदस्य वा अधिकृत व्यक्तिले प्रमाणित विवरण दिनका लागि मात्र प्रयोग गर्नुहोस्। संवेदनशील जानकारी र फोटो अधिकृत उद्धार टोली, प्रहरी, अस्पताल वा विपद् व्यवस्थापन निकायसँग मात्र साझा गर्नुहोस्।</span>
      </div>
    </section>

    <?php if ($successCase): ?>
      <section class="summary">
        <h3 style="margin:0 0 4px">Report Submitted <span class="np" style="display:inline">/ विवरण पेश भयो</span></h3>
        <p style="color:var(--muted);font-size:14px;margin:0 0 16px">Save this Case ID — you'll need it to check status or update this case later.
        <span class="np">यो केस आईडी सुरक्षित राख्नुहोस् — पछि स्थिति जाँच वा अपडेट गर्न यो चाहिन्छ।</span></p>

        <div class="case-id-box">
          <span class="case-id-value" id="caseIdValue"><?= h($successCase['case_id']) ?></span>
          <button type="button" class="secondary" id="copyCaseIdBtn" data-case-id="<?= h($successCase['case_id']) ?>">Copy / प्रतिलिपि</button>
        </div>

        <div class="summary-grid" style="margin-top:20px">
          <div class="summary-item"><b>Name · नाम</b><?= h($successCase['full_name']) ?></div>
          <div class="summary-item"><b>Age · उमेर</b><?= h($successCase['age']) ?></div>
          <div class="summary-item"><b>Gender · लिङ्ग</b><?= h($successCase['gender']) ?></div>
          <div class="summary-item"><b>Last Contacted · अन्तिम सम्पर्क</b><?= h(date('d M Y, h:i A', strtotime($successCase['last_contacted_ad']))) ?></div>
        </div>
        <div class="summary-photo" style="margin-top:14px">
          <img src="<?= h(UPLOAD_URL . $successCase['photo_path']) ?>" alt="Recent photo">
        </div>
      </section>
    <?php else: ?>

    <?php if ($errors): ?>
      <div class="status error">
        <?php foreach ($errors as $err): ?><div><?= h($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form id="missingForm" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="form-section">
        <div class="form-section-head">
          <span class="step">Step 1 of 5</span>
          <h3>Missing Person <span class="np" style="display:inline;font-weight:400">/ बेपत्ता व्यक्तिको विवरण</span></h3>
        </div>
        <div class="grid">
          <div class="field full">
            <label>Full Name <span class="np" style="display:inline;font-weight:400">/ पूरा नाम</span> <span class="req">*</span></label>
            <input id="full_name" name="full_name" type="text" value="<?= h($old['full_name'] ?? '') ?>" placeholder="Enter full name" required />
          </div>
          <div class="field">
            <label>Age <span class="np" style="display:inline;font-weight:400">/ उमेर</span> <span class="req">*</span></label>
            <input id="age" name="age" type="number" min="0" max="120" value="<?= h($old['age'] ?? '') ?>" placeholder="e.g. 34" required />
          </div>
          <div class="field">
            <label>Gender <span class="np" style="display:inline;font-weight:400">/ लिङ्ग</span> <span class="req">*</span></label>
            <select id="gender" name="gender" required>
              <option value="">Select gender / लिङ्ग छान्नुहोस्</option>
              <?php foreach (['Male' => 'पुरुष', 'Female' => 'महिला', 'Other / Not specified' => 'अन्य / उल्लेख नभएको'] as $val => $np): ?>
                <option value="<?= h($val) ?>" <?= ($old['gender'] ?? '') === $val ? 'selected' : '' ?>><?= h($val) ?> / <?= h($np) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label>Person Identity <span class="np" style="display:inline;font-weight:400">/ व्यक्तिको पहिचान</span> <span class="req">*</span></label>
            <select id="identity_type" name="identity_type" required>
              <option value="">Select / छान्नुहोस्</option>
              <?php foreach ([
                  'tourist' => ['Tourist', 'पर्यटक'],
                  'local_resident' => ['Local Resident', 'स्थानीय बासिन्दा'],
                  'domestic_visitor' => ['Domestic Visitor', 'स्वदेशी भ्रमणकर्ता'],
                  'other' => ['Other', 'अन्य'],
              ] as $val => $lbl): ?>
                <option value="<?= h($val) ?>" <?= ($old['identity_type'] ?? '') === $val ? 'selected' : '' ?>><?= h($lbl[0]) ?> / <?= h($lbl[1]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="form-section">
        <div class="form-section-head">
          <span class="step">Step 2 of 5</span>
          <h3>Home Address <span class="np" style="display:inline;font-weight:400">/ ठेगाना</span></h3>
        </div>
        <div class="grid cols-4">
          <div class="field">
            <select id="province_id" name="province_id" data-api-url="includes/address_api.php" required>
              <option value="">Province / प्रदेश</option>
              <?php foreach ($provinces as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= (string) ($old['province_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>><?= h($p['name_en']) ?> / <?= h($p['name_np']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <select id="district_id" name="district_id" disabled required>
              <option value="">District / जिल्ला</option>
            </select>
          </div>
          <div class="field">
            <select id="municipality_id" name="municipality_id" disabled required>
              <option value="">Municipality / पालिका</option>
            </select>
          </div>
          <div class="field">
            <select id="ward_no" name="ward_no" disabled>
              <option value="">Ward / वडा</option>
            </select>
          </div>
        </div>
        <div class="field full" style="margin-top:16px">
          <label>Landmark / Tole <span class="np" style="display:inline;font-weight:400">/ टोल वा नजिकको ठाउँ (वैकल्पिक)</span></label>
          <input id="address_detail" name="address_detail" type="text" value="<?= h($old['address_detail'] ?? '') ?>" placeholder="e.g. near the school" />
        </div>
      </div>

      <div class="form-section">
        <div class="form-section-head">
          <span class="step">Step 3 of 5</span>
          <h3>Last Known Contact <span class="np" style="display:inline;font-weight:400">/ अन्तिम सम्पर्क</span></h3>
        </div>
        <div class="grid">
          <div class="field full">
            <label>Purpose of Going <span class="np" style="display:inline;font-weight:400">/ जाने उद्देश्य</span></label>
            <textarea id="purpose" name="purpose" placeholder="Where were they going and for what purpose?"><?= h($old['purpose'] ?? '') ?></textarea>
            <p class="field-hint">के काम/उद्देश्यले त्यहाँ जानुभएको थियो? — helps rescue teams narrow the search.</p>
          </div>
          <div class="field full">
            <label>Vehicle Number <span class="np" style="display:inline;font-weight:400">/ सवारी साधन नम्बर</span></label>
            <input id="vehicle_number" name="vehicle_number" type="text" value="<?= h($old['vehicle_number'] ?? '') ?>" placeholder="e.g. BA 2 CHA 1234, or leave blank" />
          </div>
          <div class="field full">
            <label>Last Contacted Date &amp; Time (BS) <span class="np" style="display:inline;font-weight:400">/ अन्तिम सम्पर्क मिति र समय (वि.सं.)</span> <span class="req">*</span></label>
            <div class="grid cols-4 bs-datepicker">
              <select id="bs_year" name="bs_year" required>
                <?php for ($y = BsDate::minYear(); $y <= BsDate::maxYear(); $y++): ?>
                  <option value="<?= $y ?>" <?= $y === $selYear ? 'selected' : '' ?>><?= $y ?> BS</option>
                <?php endfor; ?>
              </select>
              <select id="bs_month" name="bs_month" required>
                <?php foreach (BsDate::MONTHS_EN as $i => $en): ?>
                  <option value="<?= $i + 1 ?>" <?= ($i + 1) === $selMonth ? 'selected' : '' ?>><?= h($en) ?> / <?= h(BsDate::MONTHS_NP[$i]) ?></option>
                <?php endforeach; ?>
              </select>
              <select id="bs_day" name="bs_day" required>
                <?php for ($d = 1; $d <= $daysInSelMonth; $d++): ?>
                  <option value="<?= $d ?>" <?= $d === $selDay ? 'selected' : '' ?>><?= $d ?></option>
                <?php endfor; ?>
              </select>
              <input id="last_contacted_time" name="last_contacted_time" type="time" value="<?= h($old['last_contacted_time'] ?? '') ?>" required />
            </div>
            <p class="field-hint">Pick the Nepali (BS) date — the Gregorian date is stored automatically. / नेपाली मिति छान्नुहोस्, ग्रेगोरियन मिति स्वतः राखिन्छ।</p>
          </div>
        </div>
      </div>

      <div class="form-section">
        <div class="form-section-head">
          <span class="step">Step 4 of 5</span>
          <h3>Recent Photo <span class="np" style="display:inline;font-weight:400">/ हालसालैको फोटो</span></h3>
        </div>
        <div class="field full">
          <label style="display:none">Photo</label>
          <div class="photo-box">
            <div class="photo-preview" id="photoPreview">Preview<br>पूर्वावलोकन</div>
            <div class="photo-copy">
              <strong>Upload a clear recent photo <span class="np" style="display:inline;font-weight:400">/ स्पष्ट हालसालैको फोटो अपलोड गर्नुहोस्</span></strong>
              <small>Prefer a front-facing photo where the person's face is clearly visible.<br><span class="np">अनुहार स्पष्ट देखिने अगाडिबाट खिचिएको फोटो प्रयोग गर्नु उत्तम हुन्छ।</span></small>
              <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required />
            </div>
          </div>
        </div>
      </div>

      <div class="form-section">
        <div class="form-section-head">
          <span class="step">Step 5 of 5</span>
          <h3>Contact Person <span class="np" style="display:inline;font-weight:400">/ सम्पर्क व्यक्ति</span></h3>
        </div>
        <div class="grid">
          <div class="field full">
            <label>Family / Contact Person Name <span class="np" style="display:inline;font-weight:400">/ परिवार वा सम्पर्क व्यक्तिको नाम</span> <span class="req">*</span></label>
            <input id="contact_name" name="contact_name" type="text" value="<?= h($old['contact_name'] ?? '') ?>" placeholder="Enter contact person's name" required />
          </div>
          <div class="field full">
            <label>Contact Phone Number <span class="np" style="display:inline;font-weight:400">/ सम्पर्क फोन नम्बर</span> <span class="req">*</span></label>
            <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" value="<?= h($old['contact_phone'] ?? '') ?>" placeholder="e.g. 98XXXXXXXX" pattern="[0-9+\-\s]{7,20}" required />
          </div>
        </div>
      </div>

      <div class="actions">
        <button type="reset" class="secondary">Clear Form / फाराम खाली गर्नुहोस्</button>
        <button type="submit" class="primary">Submit Report / विवरण पेश गर्नुहोस्</button>
      </div>
    </form>

    <?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';
?>
<script>
  window.HEXA_BS_DAYS = <?= json_encode(BsDate::daysTable()) ?>;
</script>
<script src="assets/app.js"></script>
