<?php
require_once 'auth.php';
// No-cache headers to always fetch fresh assets
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');
$v = time(); // cache-busting version
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta http-equiv="Cache-Control" content="no-store" />
  <title>İnönü Üniversitesi Kampüs Haritası [v<?=$v?>]</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css?v=<?=$v?>" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js?v=<?=$v?>" crossorigin=""></script>
  <link rel="stylesheet" href="css/campus-map.css?v=<?=$v?>" />
  <style> body { transform: none !important; } .dev-badge{position:fixed;right:8px;bottom:8px;background:#263238;color:#fff;padding:6px 10px;border-radius:6px;font-size:12px;z-index:2000;opacity:.85} </style>
</head>
<body>
  <main class="main-with-sidebar">
    <div id="map"></div>
  </main>
  <div class="dev-badge">v<?=$v?> • <?php echo htmlspecialchars(__FILE__, ENT_QUOTES); ?></div>
  <script src="js/campus-map.js?v=<?=$v?>"></script>
</body>
</html>
