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
  <link rel="icon" type="image/svg+xml" href="<?= asset('images/emblem.svg') ?>">
</head>
<body class="print-receipt-body">
  <?= $content ?>

  <!-- Image (html-to-image 1080x1350) & PDF Generation Libraries (Self-hosted locally) -->
  <script src="<?= asset('js/html-to-image.js') ?>"></script>
  <script src="<?= asset('js/jspdf.umd.min.js') ?>"></script>
  <script src="<?= asset('js/receipt-share.js') ?>?v=<?= time() ?>"></script>
</body>
</html>
