<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/image.php';

$caseId = trim($_GET['case_id'] ?? $_POST['case_id'] ?? '');
$case = null;
$kind = null; // 'missing' or 'rescue'
$lookupError = '';
$errors = [];
$done = false;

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
    if (!$case) {
        $lookupError = 'No case found with that ID. Please check and try again. / यो आईडीको कुनै केस भेटिएन। कृपया जाँच गरी पुनः प्रयास गर्नुहोस्।';
    }
}

$isOpen = $case && ($kind === 'missing' ? $case['status'] === 'missing' : $case['status'] === 'waiting');

if ($case && $isOpen && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_update'])) {
    csrf_check();

    $location = trim($_POST['resolved_location'] ?? '');
    $when = trim($_POST['resolved_at'] ?? '');
    $note = trim($_POST['status_note'] ?? '');
    $lat = trim($_POST['resolved_latitude'] ?? '');
    $lon = trim($_POST['resolved_longitude'] ?? '');
    $status = $_POST['status'] ?? '';

    if ($kind === 'missing' && !in_array($status, ['found', 'deceased'], true)) {
        $errors[] = 'Please select whether the person was found alive or deceased. / व्यक्ति भेटिएको वा मृत्यु भएको छान्नुहोस्।';
    }
    if ($location === '') {
        $errors[] = 'Please provide the location. / स्थान उल्लेख गर्नुहोस्।';
    }
    $whenDt = DateTime::createFromFormat('Y-m-d\TH:i', $when);
    if (!$whenDt) {
        $errors[] = 'Please provide a valid date and time. / मान्य मिति र समय दिनुहोस्।';
    }
    if (($lat !== '' && !is_numeric($lat)) || ($lon !== '' && !is_numeric($lon))) {
        $errors[] = 'Latitude/longitude must be numbers, or left blank. / अक्षांश/देशान्तर अंकमा हुनुपर्छ, वा खाली छोड्नुहोस्।';
    }

    $photoPath = null;
    $photoField = $kind === 'missing' ? 'resolution_photo' : 'resolution_photo';
    if (!empty($_FILES[$photoField]) && $_FILES[$photoField]['error'] !== UPLOAD_ERR_NO_FILE) {
        [$photoOk, $photoResult] = compress_and_save_photo($_FILES[$photoField], $case['case_id'] . '-update-' . time());
        if (!$photoOk) {
            $errors[] = $photoResult;
        } else {
            $photoPath = $photoResult;
        }
    }

    if (!$errors) {
        if ($kind === 'missing') {
            $stmt = $pdo->prepare(
                'UPDATE reports SET status = ?, status_note = ?, resolved_location = ?, resolved_at = ?,
                 resolved_latitude = ?, resolved_longitude = ?,
                 resolution_photo_path = COALESCE(?, resolution_photo_path) WHERE id = ?'
            );
            $stmt->execute([
                $status, $note ?: null, $location, $whenDt->format('Y-m-d H:i:s'),
                $lat !== '' ? $lat : null, $lon !== '' ? $lon : null,
                $photoPath, $case['id'],
            ]);
            $stmt = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE rescue_requests SET status = "rescued", status_note = ?, resolved_at = ?,
                 resolved_latitude = ?, resolved_longitude = ?,
                 resolution_photo_path = COALESCE(?, resolution_photo_path) WHERE id = ?'
            );
            $stmt->execute([
                $note ?: null, $whenDt->format('Y-m-d H:i:s'),
                $lat !== '' ? $lat : null, $lon !== '' ? $lon : null,
                $photoPath, $case['id'],
            ]);
            // rescue_requests has no free-text resolved_location column; fold it into the note.
            if ($location !== '') {
                $prepend = $pdo->prepare('UPDATE rescue_requests SET status_note = TRIM(CONCAT("Rescued from: ", ?, ". ", COALESCE(status_note, ""))) WHERE id = ?');
                $prepend->execute([$location, $case['id']]);
            }
            $stmt = $pdo->prepare('SELECT * FROM rescue_requests WHERE id = ?');
        }
        $done = true;
        $stmt->execute([$case['id']]);
        $case = $stmt->fetch();
        $isOpen = false;
    }
}

$pageTitle = 'Update a Case / केस अपडेट गर्नुहोस् | Nepal Rescue';
$navCurrent = 'update';
require __DIR__ . '/includes/header.php';
?>

    <section class="hero">
      <h2>Update a Case<span class="np-title">केस स्थिति अपडेट गर्नुहोस्</span></h2>
      <p>Paste a Case ID (missing-person or waiting-for-rescue) to record what happened — status, location, time, and a photo if you have one.
      <span class="np">केस आईडी (बेपत्ता वा उद्धारको प्रतीक्षा) राखेर के भयो भन्ने विवरण — स्थिति, स्थान, समय र फोटो (भए) — अपडेट गर्नुहोस्।</span></p>
    </section>

    <div class="hero" style="padding:20px">
      <form method="get" class="lookup" style="background:none;border:0;padding:0">
        <input type="text" name="case_id" value="<?= h($caseId) ?>" placeholder="e.g. HX-MP-2026-XXXXXX or HX-RS-2026-XXXXXX" required />
        <button type="submit" class="primary">Find Case / केस खोज्नुहोस्</button>
      </form>
    </div>

    <?php if ($lookupError): ?>
      <div class="status error"><?= h($lookupError) ?></div>
    <?php endif; ?>

    <?php if ($case && $done): ?>
      <div class="status ok">
        Thank you — the case has been updated. / धन्यवाद — केस अपडेट गरियो।
      </div>
    <?php endif; ?>

    <?php if ($case): ?>
      <section class="summary" style="margin-bottom:20px">
        <div class="case-id">Case ID / केस आईडी: <?= h($case['case_id']) ?></div>
        <h3 style="margin:0 0 6px"><?= h($case['full_name']) ?></h3>
        <?php $label = $kind === 'missing' ? status_label($case['status']) : ($case['status'] === 'rescued' ? ['en' => 'Rescued', 'np' => 'उद्धार भयो'] : ['en' => 'Waiting', 'np' => 'प्रतीक्षामा']); ?>
        <span class="badge <?= $case['status'] === 'waiting' ? 'missing' : ($case['status'] === 'rescued' ? 'found' : h($case['status'])) ?>"><?= h($label['en']) ?> / <?= h($label['np']) ?></span>
        <?php if ($kind === 'missing' && $case['resolved_location']): ?>
          <div class="summary-grid" style="margin-top:16px">
            <div class="summary-item"><b>Resolved Location · भेटिएको स्थान</b><?= h($case['resolved_location']) ?></div>
            <div class="summary-item"><b>Resolved At · भेटिएको समय</b><?= $case['resolved_at'] ? h(date('d M Y, h:i A', strtotime($case['resolved_at']))) : '—' ?></div>
          </div>
        <?php elseif ($kind === 'rescue' && $case['resolved_at']): ?>
          <div class="summary-grid" style="margin-top:16px">
            <div class="summary-item"><b>Rescued At · उद्धार भएको समय</b><?= h(date('d M Y, h:i A', strtotime($case['resolved_at']))) ?></div>
          </div>
        <?php endif; ?>
        <?php if ($case['status_note']): ?>
          <p style="margin-top:12px;font-size:14px;color:var(--muted)"><?= nl2br(h($case['status_note'])) ?></p>
        <?php endif; ?>
        <?php if ($case['resolution_photo_path']): ?>
          <div class="summary-photo" style="margin-top:14px">
            <img src="<?= h(UPLOAD_URL . $case['resolution_photo_path']) ?>" alt="Update photo">
          </div>
        <?php endif; ?>
      </section>

      <?php if ($isOpen): ?>
        <?php if ($errors): ?>
          <div class="status error">
            <?php foreach ($errors as $err): ?><div><?= h($err) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="case_id" value="<?= h($case['case_id']) ?>">
          <input type="hidden" name="submit_update" value="1">

          <div class="form-section" style="border-top:none;padding-top:0">
            <div class="form-section-head">
              <h3>What happened? <span class="np" style="display:inline;font-weight:400">/ के भयो?</span></h3>
            </div>
            <div class="grid">
              <?php if ($kind === 'missing'): ?>
                <div class="field full">
                  <label>Status <span class="np" style="display:inline;font-weight:400">/ स्थिति</span> <span class="req">*</span></label>
                  <select name="status" required>
                    <option value="">Select / छान्नुहोस्</option>
                    <option value="found">Found alive / भेटियो (जीवित)</option>
                    <option value="deceased">Deceased / मृत्यु भएको</option>
                  </select>
                </div>
              <?php endif; ?>
              <div class="field full">
                <label>Location <span class="np" style="display:inline;font-weight:400">/ स्थान</span> <span class="req">*</span></label>
                <input type="text" name="resolved_location" placeholder="Where was the person found / rescued?" required />
              </div>
              <div class="field full">
                <label>Date &amp; Time <span class="np" style="display:inline;font-weight:400">/ मिति र समय</span> <span class="req">*</span></label>
                <input type="datetime-local" name="resolved_at" required />
              </div>
              <div class="field full">
                <label>GPS Coordinates (optional) <span class="np" style="display:inline;font-weight:400">/ जीपीएस (वैकल्पिक)</span></label>
                <div class="notice" style="background:var(--neutral-soft);border-color:var(--border)">
                  <button type="button" class="secondary" id="getLocBtn" style="margin-bottom:10px">Use My Location / मेरो स्थान प्रयोग गर्नुहोस्</button>
                  <span id="geoStatus" style="display:block;font-size:12.5px;color:var(--muted)">Location not captured yet. / स्थान अझै लिइएको छैन।</span>
                  <div class="grid" style="margin-top:10px">
                    <div class="field"><label style="font-weight:500">Latitude</label><input type="text" name="resolved_latitude" id="latitude"></div>
                    <div class="field"><label style="font-weight:500">Longitude</label><input type="text" name="resolved_longitude" id="longitude"></div>
                  </div>
                </div>
              </div>
              <div class="field full">
                <label>Photo (optional) <span class="np" style="display:inline;font-weight:400">/ फोटो (वैकल्पिक)</span></label>
                <div class="photo-box">
                  <div class="photo-preview" id="photoPreview">Preview<br>पूर्वावलोकन</div>
                  <div class="photo-copy">
                    <strong>Add a photo <span class="np" style="display:inline;font-weight:400">/ फोटो थप्नुहोस्</span></strong>
                    <small>A recent photo of the person when found, if available.</small>
                    <input id="photo" name="resolution_photo" type="file" accept="image/jpeg,image/png,image/webp" />
                  </div>
                </div>
              </div>
              <div class="field full">
                <label>Additional Notes <span class="np" style="display:inline;font-weight:400">/ थप जानकारी</span></label>
                <textarea name="status_note" placeholder="Any other details that might help the family or authorities"></textarea>
              </div>
            </div>
          </div>

          <div class="actions">
            <button type="submit" class="primary">Submit Update / अपडेट पेश गर्नुहोस्</button>
          </div>
        </form>
      <?php else: ?>
        <div class="notice">
          This case is already marked as resolved. If you have a correction, please contact the admin directly.
          <span class="np">यो केस पहिले नै समाधान भएको रूपमा चिन्ह लगाइएको छ। सच्याउनु परेमा कृपया प्रशासकलाई सम्पर्क गर्नुहोस्।</span>
        </div>
      <?php endif; ?>
    <?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';
?>
<script src="assets/app.js"></script>
