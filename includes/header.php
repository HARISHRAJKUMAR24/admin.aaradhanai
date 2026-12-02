<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />


<?php if ($favicon = getSiteImageUrl('favicon_image')): ?>
    <link rel="icon" href="<?= htmlspecialchars($favicon) ?>?v=<?= time() ?>">
<?php endif; ?>
<script src="https://cdn.tailwindcss.com"></script>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap" rel="stylesheet" />

<!-- Custom CSS -->
<link rel="stylesheet" href="<?= ADMIN_URL ?>/css/styles.css">