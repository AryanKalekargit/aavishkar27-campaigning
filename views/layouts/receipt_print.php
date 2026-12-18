<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($receipt['receipt_number'] ?? 'Official Receipt') ?> — Aavishkar'27 GCE Karad</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@700;800;900&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= asset('css/print.css') ?>?v=<?= time() ?>">
  <link rel="icon" type="image/x-icon" href="<?= url('favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('images/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= asset('images/apple-touch-icon.png') ?>">
  <meta name="theme-color" content="#08090C">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Aavishkar'27 — GCE Karad">
  <meta property="og:title" content="<?= e(($receipt['receipt_number'] ?? 'Official Receipt') . " — Aavishkar'27 GCE Karad") ?>">
  <meta property="og:description" content="Official event registration receipt voucher issued by Aavishkar'27, Government College of Engineering, Karad.">
  <meta property="og:image" content="<?= e(full_url('assets/images/og-preview.jpg')) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
</head>
<body class="print-receipt-body">
  <?= $content ?>

  <!-- Image (html-to-image 1080x1350) & PDF Generation Libraries (Self-hosted locally) -->
  <script src="<?= asset('js/html-to-image.js') ?>"></script>
  <script src="<?= asset('js/jspdf.umd.min.js') ?>"></script>
  <script src="<?= asset('js/receipt-share.js') ?>?v=<?= time() ?>"></script>
</body>
</html>
