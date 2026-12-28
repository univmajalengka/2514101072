<?php
declare(strict_types=1);

$page_title = $page_title ?? 'Portal PPDB | SMK Coding';
$active_nav = $active_nav ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?></title>
  <script>
    (function () {
      var saved = null;
      try { saved = localStorage.getItem('smk-coding-theme'); } catch (e) {}
      var theme = (saved === 'dark' || saved === 'light')
        ? saved
        : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/app.js" defer></script>
</head>
<body>
  <a href="#main-content" class="skip-link">Lompat ke konten utama</a>

  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-link">
        <span class="brand-wordmark">SMK Coding</span>
        <span class="brand-sub">Portal PPDB</span>
      </a>

      <nav class="primary-nav" aria-label="Navigasi utama">
        <ul class="nav-list">
          <li>
            <a href="index.php" class="nav-link"<?= $active_nav === 'index' ? ' aria-current="page"' : '' ?>>Daftar Pendaftar</a>
          </li>
          <li>
            <a href="form-daftar.php" class="nav-link"<?= $active_nav === 'form' ? ' aria-current="page"' : '' ?>>Formulir Pendaftaran</a>
          </li>
          <li>
            <a href="analisis-error.php" class="nav-link"<?= $active_nav === 'analisis' ? ' aria-current="page"' : '' ?>>Analisis Error</a>
          </li>
        </ul>
      </nav>

      <div class="header-actions">
        <button type="button" id="theme-toggle" class="icon-btn" aria-pressed="false" aria-label="Ganti ke mode gelap">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
          </svg>
          <span data-theme-label>Gelap</span>
        </button>

        <button type="button" id="menu-toggle" class="icon-btn menu-toggle" aria-expanded="false" aria-controls="mobile-drawer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M4 7h16M4 12h16M4 17h16"></path>
          </svg>
          <span>Menu</span>
        </button>
      </div>
    </div>

    <div id="mobile-drawer" class="mobile-drawer" hidden>
      <nav aria-label="Navigasi seluler">
        <ul class="mobile-nav-list">
          <li>
            <a href="index.php" class="nav-link"<?= $active_nav === 'index' ? ' aria-current="page"' : '' ?>>Daftar Pendaftar</a>
          </li>
          <li>
            <a href="form-daftar.php" class="nav-link"<?= $active_nav === 'form' ? ' aria-current="page"' : '' ?>>Formulir Pendaftaran</a>
          </li>
          <li>
            <a href="analisis-error.php" class="nav-link"<?= $active_nav === 'analisis' ? ' aria-current="page"' : '' ?>>Analisis Error</a>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main-content" class="site-main" tabindex="-1">
    <div class="container">
