<?php
/**
 * 12-Card Dental Specialty Treatments Showcase Grid with Interactive Detail Modal
 */
require_once __DIR__ . '/treatment-icons.php';

$treatmentCards = function_exists('get_specialty_treatment_cards') ? get_specialty_treatment_cards() : [];
$treatmentMap = [];
foreach ($treatmentCards as $card) {
    $treatmentMap[$card['id']] = [
        'id' => $card['id'],
        'title' => t($card['title']),
        'category' => t($card['category'] ?? 'Dental Care'),
        'short' => $card['short'] ?? '',
        'overview' => $card['overview'] ?? '',
        'when_needed' => $card['when_needed'] ?? [],
        'procedure' => $card['procedure'] ?? '',
        'duration' => $card['duration'] ?? '',
        'recovery' => $card['recovery'] ?? '',
        'starting_fee' => $card['starting_fee'] ?? '',
        'care_tips' => $card['care_tips'] ?? [],
        'book_url' => $card['href'] ?? 'book.php',
        'detail_url' => 'treatment.php?id=' . rawurlencode($card['id']),
        'svg' => render_treatment_card_svg($card['id']),
    ];
}
?>
<section class="treatment-icons-section" aria-label="Dental Specialities">
  <div class="container">
    <div class="treatment-icons-grid">
      <?php foreach ($treatmentCards as $card): ?>
        <a
          href="treatment.php?id=<?= h(rawurlencode($card['id'])) ?>"
          class="treatment-icon-card js-treatment-card"
          data-treatment-id="<?= h($card['id']) ?>"
        >
          <?= render_treatment_card_svg($card['id']) ?>
          <span class="treatment-card-title"><?= h(t($card['title'])) ?></span>
          <small class="treatment-card-more"><?= h(t('View Details')) ?> →</small>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="treatment-icons-cta">
      <a href="services.php" class="btn-view-all-services">
        <?= h(t('View All Services')) ?> <span aria-hidden="true">→</span>
      </a>
    </div>
  </div>
</section>

<!-- Detailed Treatment Information Modal -->
<div id="treatmentDetailModal" class="rx-modal-backdrop" hidden>
  <div class="rx-modal-card treatment-modal-card" role="dialog" aria-modal="true" aria-labelledby="treatmentModalTitle">
    <div class="rx-modal-header">
      <div class="treatment-modal-heading">
        <div id="treatmentModalIcon" class="treatment-modal-icon" aria-hidden="true"></div>
        <div>
          <span id="treatmentModalCategory" class="eyebrow" style="margin-bottom:0.25rem;"></span>
          <h2 id="treatmentModalTitle" style="margin:0; font-size:1.45rem;"></h2>
        </div>
      </div>
      <button type="button" id="treatmentModalClose" class="btn btn-outline btn-sm" aria-label="Close details">✕ Close</button>
    </div>

    <p id="treatmentModalOverview" class="treatment-modal-overview"></p>

    <div class="treatment-meta-pills">
      <div class="treatment-meta-pill">
        <small>Visit / Duration</small>
        <strong id="treatmentModalDuration"></strong>
      </div>
      <div class="treatment-meta-pill">
        <small>Recovery</small>
        <strong id="treatmentModalRecovery"></strong>
      </div>
      <div class="treatment-meta-pill">
        <small>Starting Fee</small>
        <strong id="treatmentModalFee"></strong>
      </div>
    </div>

    <div class="treatment-modal-sections">
      <div class="treatment-info-box">
        <h4>When It Is Needed</h4>
        <ul id="treatmentModalWhen"></ul>
      </div>
      <div class="treatment-info-box">
        <h4>How We Perform It</h4>
        <p id="treatmentModalProcedure" style="margin:0; font-size:0.9rem; color:var(--ink);"></p>
      </div>
      <div class="treatment-info-box treatment-info-full">
        <h4>Post-Care &amp; Comfort Tips</h4>
        <ul id="treatmentModalCare"></ul>
      </div>
    </div>

    <div class="treatment-modal-footer">
      <a id="treatmentModalFullLink" href="treatment.php" class="btn btn-outline btn-sm">Open Full Page</a>
      <a id="treatmentModalBookBtn" href="book.php" class="btn btn-primary btn-sm">Book This Treatment →</a>
    </div>
  </div>
</div>

<script>
  window.LUMINA_TREATMENTS = <?= json_encode($treatmentMap, JSON_UNESCAPED_UNICODE) ?>;
</script>
