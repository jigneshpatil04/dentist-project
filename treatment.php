<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/treatment-icons.php';

$allTreatments = get_specialty_treatment_cards();
$requestedId = strtolower(trim((string) ($_GET['id'] ?? 'braces')));
$activeTreatment = $allTreatments[0];
foreach ($allTreatments as $item) {
    if ($item['id'] === $requestedId) {
        $activeTreatment = $item;
        break;
    }
}
$pageTitle = $activeTreatment['title'];
$activePage = 'services';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t($activeTreatment['category'] ?? 'Dental Treatment')) ?></span>
    <h1><?= h(t($activeTreatment['title'])) ?></h1>
    <p><?= h($activeTreatment['short'] ?? '') ?></p>
  </div>
</section>

<section class="section">
  <div class="container booking-layout">
    <div class="card-panel" style="display:grid; gap:1.35rem;">
      <div style="display:flex; align-items:center; gap:1rem;">
        <div class="treatment-modal-icon" style="width:60px; height:60px;">
          <?= render_treatment_card_svg($activeTreatment['id']) ?>
        </div>
        <div>
          <span class="eyebrow" style="margin-bottom:0.2rem;"><?= h($activeTreatment['category']) ?></span>
          <h2 style="margin:0;"><?= h(t($activeTreatment['title'])) ?> Overview</h2>
        </div>
      </div>

      <p style="margin:0; font-size:1rem; line-height:1.7;"><?= h($activeTreatment['overview']) ?></p>

      <div class="treatment-meta-pills">
        <div class="treatment-meta-pill">
          <small>Visit / Duration</small>
          <strong><?= h($activeTreatment['duration']) ?></strong>
        </div>
        <div class="treatment-meta-pill">
          <small>Recovery</small>
          <strong><?= h($activeTreatment['recovery']) ?></strong>
        </div>
        <div class="treatment-meta-pill">
          <small>Starting Fee</small>
          <strong><?= h($activeTreatment['starting_fee']) ?></strong>
        </div>
      </div>

      <div class="treatment-info-box">
        <h4>When It Is Recommended</h4>
        <ul>
          <?php foreach ((array) ($activeTreatment['when_needed'] ?? []) as $point): ?>
            <li><?= h($point) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="treatment-info-box">
        <h4>How Dr. Ketan's Clinic Performs It</h4>
        <p style="margin:0;"><?= h($activeTreatment['procedure']) ?></p>
      </div>

      <div class="treatment-info-box">
        <h4>Post-Care &amp; Comfort Tips</h4>
        <ul>
          <?php foreach ((array) ($activeTreatment['care_tips'] ?? []) as $tip): ?>
            <li><?= h($tip) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div style="display:flex; flex-wrap:wrap; gap:0.75rem; padding-top:0.5rem;">
        <a href="<?= h($activeTreatment['href']) ?>" class="btn btn-primary"><?= h(t('Book This Treatment')) ?> →</a>
        <a href="index.php" class="btn btn-outline">← Back to Home</a>
      </div>
    </div>

    <aside style="display:grid; gap:1.25rem;">
      <div class="card-panel">
        <h3 style="margin-bottom:0.85rem;">All Dental Specialities</h3>
        <div style="display:grid; gap:0.45rem;">
          <?php foreach ($allTreatments as $tItem): ?>
            <a
              href="treatment.php?id=<?= h(rawurlencode($tItem['id'])) ?>"
              class="btn btn-sm <?= $tItem['id'] === $activeTreatment['id'] ? 'btn-primary' : 'btn-outline' ?>"
              style="justify-content:flex-start;"
            >
              <?= h(t($tItem['title'])) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card-panel">
        <h3>Need Guidance?</h3>
        <p style="font-size:0.9rem; margin-bottom:0.75rem;">Call <?= h($clinic['name']) ?> for consultation timings or transparent treatment estimates.</p>
        <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="btn btn-outline btn-sm btn-full">
          <?= h(t('Call')) ?> <?= h($clinic['phone']) ?>
        </a>
      </div>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
