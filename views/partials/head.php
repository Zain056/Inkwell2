<?php
/**
 * Shared <head> partial — v5.0
 * Adds: Dancing Script (handwriting font), Three.js, Vanta, VanillaTilt
 */
$pageTitle = $pageTitle ?? 'Inkwell';
$pageDesc  = $pageDesc  ?? 'Inkwell — where stories find their ink.';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#080508">
<meta name="description" content="<?php echo htmlspecialchars($pageDesc); ?>">
<meta property="og:title"       content="<?php echo htmlspecialchars($pageTitle); ?> — Inkwell">
<meta property="og:description" content="<?php echo htmlspecialchars($pageDesc); ?>">
<meta property="og:type"        content="website">
<title><?php echo htmlspecialchars($pageTitle); ?> — Inkwell</title>

<!-- Google Fonts: Display + Handwriting + UI -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;0,900;1,400;1,700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=Lora:ital,wght@0,400;0,600;1,400&family=JetBrains+Mono:wght@400;500&display=swap">

<link rel="stylesheet" href="assets/css/inkwell.css">
<link rel="stylesheet" href="assets/css/reader.css">
<link rel="stylesheet" href="assets/css/overrides.css">

<!-- Anti-FOUC theme -->
<script>
(function(){
    var t = localStorage.getItem('inkwell_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', t);
    var rm = localStorage.getItem('inkwell_reading_mode') || 'dark';
    document.documentElement.setAttribute('data-reading', rm);
})();
</script>

<!-- VanillaTilt 3D card hover -->
<script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js" crossorigin="anonymous" defer></script>
