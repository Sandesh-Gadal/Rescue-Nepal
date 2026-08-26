<?php
/** @var string $pageTitle */
/** @var string $navCurrent */
$navCurrent = $navCurrent ?? '';
$base = isset($assetBase) ? $assetBase : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= h($pageTitle ?? 'Nepal Rescue') ?></title>
  <meta name="theme-color" content="#1f4d5c" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= h($base) ?>assets/style.css" />
</head>
<body>
  <div class="topbar">
    <div class="topbar-inner">
      <a href="<?= h($base) ?>index.php" class="brand">
        <span class="brand-mark">NP</span>
        <span class="brand-text">
          <span class="name">Nepal Rescue</span>
          <span class="tag">  व्यक्ति विवरण</span>
        </span>
      </a>
      <nav class="nav">
        <a href="<?= h($base) ?>index.php" class="<?= $navCurrent === 'report' ? 'current' : '' ?>">Report <span class="np">/ रिपोर्ट</span></a>
        <a href="<?= h($base) ?>rescue.php" class="<?= $navCurrent === 'rescue' ? 'current' : '' ?>">Rescue <span class="np">/ उद्धार</span></a>
        <a href="<?= h($base) ?>dashboard.php" class="<?= $navCurrent === 'dashboard' ? 'current' : '' ?>">Dashboard <span class="np">/ ड्यासबोर्ड</span></a>
        <a href="<?= h($base) ?>update.php" class="<?= $navCurrent === 'update' ? 'current' : '' ?>">Update Status <span class="np">/ अपडेट</span></a>
      </nav>
    </div>
  </div>
  <main class="wrap<?= !empty($wideWrap) ? ' wide' : '' ?>">
