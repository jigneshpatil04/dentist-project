<?php
/**
 * Shared Header & Navigation Component
 * Expected variables:
 *   $pageTitle (string)
 *   $activePage (string): 'home' | 'services' | 'doctors' | 'about' | 'contact' | 'book' | 'admin'
 *   $pageDescription (string, optional)
 */
require_once dirname(__DIR__) . '/config/clinic-data.php';
require_once dirname(__DIR__) . '/config/i18n.php';
$currentLang = init_site_language();
$supportedLanguages = get_supported_languages();
$clinic = get_clinic_info();
$pageTitle = $pageTitle ?? $clinic['name'];
$activePage = $activePage ?? 'home';
$pageDescription = $pageDescription ?? 'Calm, precision general, cosmetic, implant, and emergency dental care in Dindoli, Surat, Gujarat.';

function nav_active(string $key, string $active): string
{
    return $key === $active ? 'is-active' : '';
}

function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="<?= h($currentLang) ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= h($pageTitle) ?> | <?= h($clinic['name']) ?></title>
  <meta name="description" content="<?= h($pageDescription) ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 36 36'%3E%3Crect width='36' height='36' rx='10' fill='%230F3D3E'/%3E%3Cpath d='M12.2 10.5C9.9 10.5 8.5 12.4 8.8 15.2C9.2 18.9 11 25.5 13.4 25.5C15 25.5 15.5 21.8 18 21.8C20.5 21.8 21 25.5 22.6 25.5C25 25.5 26.8 18.9 27.2 15.2C27.5 12.4 26.1 10.5 23.8 10.5C21.6 10.5 20.1 11.7 18 11.7C15.9 11.7 14.4 10.5 12.2 10.5Z' fill='none' stroke='%23FBF9F5' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='26.5' cy='9.5' r='2.5' fill='%23C89F65'/%3E%3C/svg%3E" />
  <link rel="stylesheet" href="assets/css/styles.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/css/styles.css') ?: '1' ?>" />
  <?php if (!empty($_SERVER['VERCEL']) || getenv('VERCEL') !== false || str_ends_with(strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), '.vercel.app')): ?>
    <!-- Vercel Web Analytics -->
    <script>
      window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
    </script>
    <script defer src="/_vercel/insights/script.js"></script>
  <?php endif; ?>
</head>
<body class="<?= $activePage === 'admin' ? 'is-admin-page' : '' ?>">
  <!-- Top Utility Bar -->
  <div class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-meta">
        <span class="hide-sm">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <?= h($clinic['address']) ?>, <?= h($clinic['city_state']) ?>
        </span>
        <span class="show-sm-inline">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          Dindoli, Surat
        </span>
        <span class="hide-sm">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <?= h(t('Mon–Sat Open · Same-Day Emergency Slots')) ?>
        </span>
      </div>
      <div class="topbar-actions">
        <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['emergency_phone'])) ?>" class="topbar-emergency">
          <span class="pulse-dot" aria-hidden="true"></span>
          <?= h(t('Emergency:')) ?> <?= h($clinic['emergency_phone']) ?>
        </a>
        <div class="lang-switcher">
          <select
            id="siteLangSelect"
            class="lang-select"
            aria-label="<?= h(t('Language')) ?>"
            onchange="if (this.value) window.location.href = this.value;"
          >
            <?php foreach ($supportedLanguages as $code => $label): ?>
              <option value="<?= h(build_lang_url($code)) ?>" <?= $currentLang === $code ? 'selected' : '' ?>>
                <?= h($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <a href="admin.php" class="topbar-admin"><?= h(t('Staff Portal')) ?></a>
      </div>
    </div>
  </div>

  <!-- Primary Sticky Navigation -->
  <header class="site-header" id="siteHeader">
    <div class="container header-inner">
      <a href="index.php" class="brand" aria-label="<?= h($clinic['name']) ?> Home">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="36" height="36" rx="10" fill="#0F3D3E"/>
            <path d="M12.2 10.5C9.9 10.5 8.5 12.4 8.8 15.2C9.2 18.9 11 25.5 13.4 25.5C15 25.5 15.5 21.8 18 21.8C20.5 21.8 21 25.5 22.6 25.5C25 25.5 26.8 18.9 27.2 15.2C27.5 12.4 26.1 10.5 23.8 10.5C21.6 10.5 20.1 11.7 18 11.7C15.9 11.7 14.4 10.5 12.2 10.5Z" stroke="#FBF9F5" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="26.5" cy="9.5" r="2.2" fill="#C89F65"/>
          </svg>
        </span>
        <span class="brand-text">
          <strong>Dr. Ketan's</strong>
          <small>Advanced Dental Clinic</small>
        </span>
      </a>

      <nav class="main-nav" aria-label="Primary Navigation">
        <a href="index.php" class="nav-link <?= nav_active('home', $activePage) ?>"><?= h(t('Home')) ?></a>
        <a href="services.php" class="nav-link <?= nav_active('services', $activePage) ?>"><?= h(t('Services')) ?></a>
        <a href="doctors.php" class="nav-link <?= nav_active('doctors', $activePage) ?>"><?= h(t('Our Doctors')) ?></a>
        <a href="about.php" class="nav-link <?= nav_active('about', $activePage) ?>"><?= h(t('Clinic & Tech')) ?></a>
        <a href="queue.php" class="nav-link <?= nav_active('queue', $activePage) ?>"><?= h(t('Live Queue')) ?></a>
        <a href="contact.php" class="nav-link <?= nav_active('contact', $activePage) ?>"><?= h(t('Contact')) ?></a>
      </nav>

      <div class="header-cta">
        <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="header-phone hide-md">
          <?= h($clinic['phone']) ?>
        </a>
        <a href="book.php" class="btn btn-primary header-book-btn <?= nav_active('book', $activePage) ?>">
          <?= h(t('Book Appointment')) ?>
        </a>
        <button class="mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Toggle Menu" aria-expanded="false" aria-controls="mobileDrawer">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </header>

  <!-- Right-Side Mobile Navigation Drawer -->
  <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop" hidden></div>
  <aside class="mobile-drawer" id="mobileDrawer" aria-label="Mobile Navigation" aria-hidden="true" hidden>
    <div class="mobile-drawer-head">
      <div class="mobile-drawer-brand">
        <strong>Dr. Ketan's</strong>
        <small>Advanced Dental Clinic</small>
      </div>
      <button type="button" class="mobile-drawer-close" id="mobileDrawerClose" aria-label="Close Menu">&times;</button>
    </div>
    <div class="mobile-drawer-inner">
      <a href="index.php" class="mobile-link <?= nav_active('home', $activePage) ?>"><?= h(t('Home')) ?></a>
      <a href="services.php" class="mobile-link <?= nav_active('services', $activePage) ?>"><?= h(t('Services & Pricing')) ?></a>
      <a href="doctors.php" class="mobile-link <?= nav_active('doctors', $activePage) ?>"><?= h(t('Our Doctors')) ?></a>
      <a href="about.php" class="mobile-link <?= nav_active('about', $activePage) ?>"><?= h(t('Clinic & Technology')) ?></a>
      <a href="queue.php" class="mobile-link <?= nav_active('queue', $activePage) ?>"><?= h(t('Live Queue')) ?></a>
      <a href="contact.php" class="mobile-link <?= nav_active('contact', $activePage) ?>"><?= h(t('Contact & Hours')) ?></a>
      <a href="admin.php" class="mobile-link <?= nav_active('admin', $activePage) ?>"><?= h(t('Staff Portal')) ?></a>
      <div class="mobile-drawer-footer">
        <div style="display:flex; flex-wrap:wrap; gap:0.4rem;">
          <?php foreach ($supportedLanguages as $code => $label): ?>
            <a
              href="<?= h(build_lang_url($code)) ?>"
              class="btn btn-sm <?= $currentLang === $code ? 'btn-primary' : 'btn-outline' ?>"
            >
              <?= h($label) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <a href="book.php" class="btn btn-primary btn-full"><?= h(t('Book Appointment Now')) ?></a>
        <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="btn btn-outline btn-full"><?= h(t('Call')) ?> <?= h($clinic['phone']) ?></a>
      </div>
    </div>
  </aside>
  <main>
