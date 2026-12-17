<?php
$pageTitle = 'Dental Services & Fee Guide';
$activePage = 'services';
require_once __DIR__ . '/includes/header.php';

$services = get_dental_services();
$categories = ['All', 'Preventive', 'Cosmetic', 'Restorative', 'Orthodontics', 'Emergency'];
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t('Treatments & Transparent Pricing')) ?></span>
    <h1><?= h(t('Comprehensive dental care under one roof.')) ?></h1>
    <p><?= h(t('From gentle preventive cleanings to 3D-guided implants and custom porcelain veneers, explore every treatment with honest upfront starting fees.')) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="filter-pills" role="tablist" aria-label="Filter Treatments">
      <?php foreach ($categories as $idx => $cat): ?>
        <button type="button" class="filter-pill <?= $idx === 0 ? 'is-active' : '' ?>" data-filter-btn="<?= h($cat) ?>">
          <?= h(t($cat)) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="services-grid">
      <?php foreach ($services as $svc): ?>
        <article class="service-card" data-service-category="<?= h($svc['category']) ?>">
          <div>
            <div class="service-top">
              <span class="service-cat"><?= h(t($svc['category'])) ?></span>
              <span class="badge"><?= h($svc['badge']) ?></span>
            </div>
            <h3><?= h($svc['title']) ?></h3>
            <p><?= h($svc['short']) ?></p>
            <ul class="service-highlights">
              <?php foreach ($svc['highlights'] as $pt): ?>
                <li><?= h($pt) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="service-footer">
            <div class="service-meta">
              <strong><?= h($svc['price']) ?></strong>
              <span><?= h($svc['duration']) ?></span>
            </div>
            <a href="book.php?service=<?= urlencode($svc['title']) ?>" class="btn btn-primary btn-sm"><?= h(t('Book Service')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-soft">
  <div class="container split-grid">
    <div class="card-panel">
      <span class="eyebrow"><?= h(t('Insurance & Membership')) ?></span>
      <h2><?= h(t('No dental insurance? No problem.')) ?></h2>
      <p>Our <strong>Clinic Wellness Membership (₹3,999/year)</strong> covers 100% of your preventive care and unlocks instant savings—with zero waiting periods or annual caps.</p>
      <ul class="service-highlights">
        <li>2 Comprehensive Airflow Cleanings & Exams per year</li>
        <li>All routine digital X-rays & 3D wellness scans included</li>
        <li>1 Emergency exam + X-ray included annually</li>
        <li>15% off all fillings, crowns, veneers, whitening & implants</li>
      </ul>
      <a href="book.php?service=Comprehensive+Exam+%26+Airflow+Cleaning" class="btn btn-primary"><?= h(t('Join & Book First Visit')) ?></a>
    </div>

    <div class="card-panel">
      <span class="eyebrow"><?= h(t('In-Network PPO Plans')) ?></span>
      <h2><?= h(t('We handle all insurance paperwork.')) ?></h2>
      <p>We gladly file claims on your behalf and verify your exact out-of-pocket estimate prior to any treatment.</p>
      <div class="tag-list" style="margin-top: 1rem;">
        <span class="tag">Delta Dental PPO</span>
        <span class="tag">Cigna Radius</span>
        <span class="tag">Aetna PPO</span>
        <span class="tag">MetLife PDP Plus</span>
        <span class="tag">BlueCross BlueShield</span>
        <span class="tag">Guardian</span>
        <span class="tag">UnitedHealthcare</span>
        <span class="tag">Humana</span>
      </div>
      <p style="margin-top: 1rem; font-size: .9rem;">CareCredit & 0% APR monthly payment plans are also available for cosmetic and implant treatments.</p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
