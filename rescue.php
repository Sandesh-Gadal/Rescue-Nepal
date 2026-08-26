<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/image.php';

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
        'total_persons' => trim($_POST['total_persons'] ?? ''),
        'situation' => trim($_POST['situation'] ?? ''),
        'latitude' => trim($_POST['latitude'] ?? ''),
        'longitude' => trim($_POST['longitude'] ?? ''),
        'additional_notes' => trim($_POST['additional_notes'] ?? ''),
    ];

    $situations = ['Flood', 'Landslide', 'Trapped', 'Injured', 'River crossing impossible',
        'House surrounded by water', 'Road blocked', 'Medical emergency', 'Other'];

    if ($old['full_name'] === '') {
        $errors[] = 'Name is required. / नाम आवश्यक छ।';
    }
    if ($old['address'] === '') {
        $errors[] = 'Address is required. / ठेगाना आवश्यक छ।';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['contact_phone'])) {
        $errors[] = 'Please provide a valid phone number. / मान्य फोन नम्बर दिनुहोस्।';
    }
    if ($old['total_persons'] === '' || !ctype_digit($old['total_persons']) || (int) $old['total_persons'] < 1) {
        $errors[] = 'Please enter a valid number of persons. / मान्य व्यक्ति संख्या लेख्नुहोस्।';
    }
    if (!in_array($old['situation'], $situations, true)) {
        $errors[] = 'Please select the situation. / अवस्था छान्नुहोस्।';
    }
    if ($old['latitude'] === '' || $old['longitude'] === '' || !is_numeric($old['latitude']) || !is_numeric($old['longitude'])) {
        $errors[] = 'Please share your location (use the button or enter manually). / कृपया स्थान दिनुहोस् (बटन प्रयोग गर्नुहोस् वा आफै लेख्नुहोस्)।';
    }

    $photoPath = null;
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$photoOk, $photoResult] = compress_and_save_photo($_FILES['photo'], bin2hex(random_bytes(8)));
        if (!$photoOk) {
            $errors[] = $photoResult;
        } else {
            $photoPath = $photoResult;
        }
    }

    if (!$errors) {
        $caseId = generate_case_id('RS');
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO rescue_requests
                    (case_id, full_name, address, contact_phone, total_persons, situation,
                     photo_path, latitude, longitude, additional_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $caseId,
                $old['full_name'],
                $old['address'],
                $old['contact_phone'],
                (int) $old['total_persons'],
                $old['situation'],
                $photoPath,
                $old['latitude'],
                $old['longitude'],
                $old['additional_notes'] ?: null,
            ]);
            redirect('rescue.php?success=' . urlencode($caseId));
        } catch (Throwable $e) {
            $errors[] = 'Something went wrong while saving your request. Please try again. / अनुरोध सुरक्षित गर्दा समस्या भयो। कृपया पुनः प्रयास गर्नुहोस्।';
        }
    }
}

$successCase = null;
if (isset($_GET['success'])) {
    $stmt = $pdo->prepare('SELECT * FROM rescue_requests WHERE case_id = ?');
    $stmt->execute([$_GET['success']]);
    $successCase = $stmt->fetch();
}

$pageTitle = 'Waiting for Rescue / उद्धारको प्रतीक्षामा | Nepal Rescue';
$navCurrent = 'rescue';
require __DIR__ . '/includes/header.php';
?>

    <section class="hero">
      <h2>Waiting for Rescue<span class="np-title">उद्धारको प्रतीक्षामा</span></h2>
      <p>Short request form — share your location so rescue teams can find you.
      <span class="np">छोटो अनुरोध फारम — उद्धार टोलीले भेट्टाउन सक्ने गरी आफ्नो स्थान दिनुहोस्।</span></p>
    </section>

    <?php if ($successCase): ?>
      <section class="summary">
        <h3 style="margin:0 0 4px">Request Submitted <span class="np" style="display:inline">/ अनुरोध पेश भयो</span></h3>
        <p style="color:var(--muted);font-size:14px;margin:0 0 16px">Save this Case ID so you or rescuers can check/update this request later.
        <span class="np">यो केस आईडी सुरक्षित राख्नुहोस्।</span></p>
        <div class="case-id-box">
          <span class="case-id-value" id="caseIdValue"><?= h($successCase['case_id']) ?></span>
          <button type="button" class="secondary" id="copyCaseIdBtn" data-case-id="<?= h($successCase['case_id']) ?>">Copy / प्रतिलिपि</button>
        </div>
      </section>
    <?php else: ?>

    <?php if ($errors): ?>
      <div class="status error">
        <?php foreach ($errors as $err): ?><div><?= h($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-section" style="border-top:none;padding-top:0">
        <div class="grid">
          <div class="field full">
            <label>Name <span class="np" style="display:inline;font-weight:400">/ नाम</span> <span class="req">*</span></label>
            <input type="text" name="full_name" value="<?= h($old['full_name'] ?? '') ?>" required />
          </div>
          <div class="field full">
            <label>Address <span class="np" style="display:inline;font-weight:400">/ ठेगाना</span> <span class="req">*</span></label>
            <textarea name="address" placeholder="Village/ward, landmark, road…" required><?= h($old['address'] ?? '') ?></textarea>
          </div>
          <div class="field">
            <label>Mobile No. <span class="np" style="display:inline;font-weight:400">/ मोबाइल नम्बर</span> <span class="req">*</span></label>
            <input type="tel" name="contact_phone" value="<?= h($old['contact_phone'] ?? '') ?>" placeholder="98XXXXXXXX" required />
          </div>
          <div class="field">
            <label>Total Persons <span class="np" style="display:inline;font-weight:400">/ जम्मा व्यक्ति</span> <span class="req">*</span></label>
            <input type="number" name="total_persons" min="1" max="500" value="<?= h($old['total_persons'] ?? '') ?>" required />
          </div>
          <div class="field full">
            <label>Situation <span class="np" style="display:inline;font-weight:400">/ अवस्था</span> <span class="req">*</span></label>
            <select name="situation" required>
              <option value="">Select / छान्नुहोस्</option>
              <?php foreach ([
                  'Flood' => 'बाढी', 'Landslide' => 'पहिरो', 'Trapped' => 'फसेको', 'Injured' => 'घाइते',
                  'River crossing impossible' => 'नदी तर्न नसकिने', 'House surrounded by water' => 'घर पानीले घेरिएको',
                  'Road blocked' => 'सडक बन्द', 'Medical emergency' => 'मेडिकल आपतकालीन', 'Other' => 'अन्य',
              ] as $val => $np): ?>
                <option value="<?= h($val) ?>" <?= ($old['situation'] ?? '') === $val ? 'selected' : '' ?>><?= h($val) ?> / <?= h($np) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label>Photo (optional) <span class="np" style="display:inline;font-weight:400">/ फोटो (वैकल्पिक)</span></label>
            <div class="photo-box">
              <div class="photo-preview" id="photoPreview">Preview<br>पूर्वावलोकन</div>
              <div class="photo-copy">
                <strong>Photo of the person / group</strong>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
              </div>
            </div>
          </div>
          <div class="field full">
            <label>GPS Location <span class="np" style="display:inline;font-weight:400">/ जीपीएस स्थान</span> <span class="req">*</span></label>
            <div class="notice" style="background:var(--neutral-soft);border-color:var(--border)">
              <button type="button" class="secondary" id="getLocBtn" style="margin-bottom:10px">Use My Location / मेरो स्थान प्रयोग गर्नुहोस्</button>
              <span id="geoStatus" style="display:block;font-size:12.5px;color:var(--muted)">Location not captured yet. / स्थान अझै लिइएको छैन।</span>
              <div class="grid" style="margin-top:10px">
                <div class="field"><label style="font-weight:500">Latitude</label><input type="text" name="latitude" id="latitude" value="<?= h($old['latitude'] ?? '') ?>" required></div>
                <div class="field"><label style="font-weight:500">Longitude</label><input type="text" name="longitude" id="longitude" value="<?= h($old['longitude'] ?? '') ?>" required></div>
              </div>
            </div>
          </div>
          <div class="field full">
            <label>Additional Note <span class="np" style="display:inline;font-weight:400">/ थप विवरण</span></label>
            <textarea name="additional_notes" placeholder="Optional"><?= h($old['additional_notes'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
      <div class="actions">
        <button type="submit" class="primary">Submit Request / अनुरोध पेश गर्नुहोस्</button>
      </div>
    </form>

    <?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';
?>
<script src="assets/app.js"></script>
