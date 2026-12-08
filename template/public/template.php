<?php $appTitleText = trim(preg_replace('/\s+/', ' ', strip_tags(str_ireplace(array('<br>', '<br/>', '<br />'), ' ', APP_TITLE)))); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($appTitleText) ?></title>
  <base href="<?= htmlspecialchars($publicBasePath ?? '/') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f7f6; color: #243332; }
    header, footer { background: #ffffff; border-color: #dfe7e4; }
    header { border-bottom: 1px solid #dfe7e4; }
    footer { border-top: 1px solid #dfe7e4; }
    .content { min-height: calc(100vh - 145px); }
    .brand-title { color: #2e6568; font-weight: 700; text-decoration: none; }
    .nav-link { color: #385b5d; }
    .nav-link:hover { color: #1b7c83; }
  </style>
</head>
<body>
  <header class="container-fluid py-3">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
      <a class="brand-title h4 mb-0" href="./"><?= APP_TITLE ?></a>
      <nav>
        <ul class="nav">
          <li class="nav-item"><a class="nav-link" href="./">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="./berita">Berita</a></li>
          <li class="nav-item"><a class="nav-link" href="./tamu">Contoh Form</a></li>
          <li class="nav-item"><a class="nav-link" href="./about">About</a></li>
          <li class="nav-item"><a class="nav-link" href="./login.php">Login</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="content">
    <?php
    if (isset($contentView) && file_exists($contentView)) {
        include $contentView;
    }
    ?>
  </main>

  <footer class="text-center py-3">
    <small>&copy; <?= date('Y') ?> <?= htmlspecialchars($appTitleText) ?></small>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <?php
  if (!empty($pageScript) && file_exists(dirname(dirname(__DIR__)) . '/' . $pageScript)) {
      echo '<script src="' . htmlspecialchars($pageScript) . '?v=20260516-public"></script>';
  }
  ?>
</body>
</html>