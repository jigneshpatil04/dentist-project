<?php
require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/clinic-data.php';

$queueDate = trim((string) ($_GET['date'] ?? date('Y-m-d')));
if ($queueDate === '' || strtotime($queueDate) === false) {
    $queueDate = date('Y-m-d');
} else {
    $queueDate = date('Y-m-d', strtotime($queueDate));
}

$queue = get_live_queue_for_date($queueDate);

if (isset($_GET['live']) && $_GET['live'] === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    $formatPublicItem = static function (?array $item): ?array {
        if ($item === null) {
            return null;
        }
        return [
            'reference_code' => (string) ($item['reference_code'] ?? ''),
            'token_number' => (int) ($item['token_number'] ?? 0),
            'patient_name' => (string) ($item['patient_name'] ?? 'Patient'),
            'doctor' => (string) ($item['doctor'] ?? ''),
            'service' => (string) ($item['service'] ?? ''),
            'preferred_time' => (string) ($item['preferred_time'] ?? ''),
            'queue_status' => (string) ($item['queue_status'] ?? 'waiting'),
        ];
    };

    echo json_encode([
        'date' => $queue['date'],
        'now_serving' => $formatPublicItem($queue['now_serving']),
        'next_waiting' => $formatPublicItem($queue['next_waiting']),
        'waiting_count' => count($queue['waiting_list']),
        'completed_count' => count($queue['completed_list']),
        'items' => array_map($formatPublicItem, $queue['items']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pageTitle = 'Live Clinic Queue';
$activePage = 'queue';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" id="publicLiveQueueApp" data-queue-date="<?= h($queue['date']) ?>">
    <div class="section-header-split" style="margin-bottom:1.75rem;">
      <div class="section-header" style="margin-bottom:0;">
        <span class="eyebrow">
          <span class="pulse-dot" style="display:inline-block; vertical-align:middle; margin-right:6px;" aria-hidden="true"></span>
          <?= h(t('Live Queue')) ?> · <?= h(date('D, M j, Y', strtotime($queue['date']))) ?>
        </span>
        <h1><?= h(t('Live Clinic Token Queue')) ?></h1>
        <p><?= h(t('Track today\'s active token number in real time. When your turn arrives, you also receive an automatic WhatsApp alert.')) ?></p>
      </div>
      <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
        <a href="book.php" class="btn btn-primary btn-sm"><?= h(t('Book Appointment')) ?></a>
      </div>
    </div>

    <div class="queue-board-grid">
      <div class="queue-highlight-card is-serving">
        <span class="queue-card-label"><?= h(t('Now Serving')) ?></span>
        <strong id="lqServingToken" class="queue-token-big">
          <?= $queue['now_serving'] !== null ? 'Token #' . (int) $queue['now_serving']['token_number'] : '—' ?>
        </strong>
        <div id="lqServingName" class="queue-patient-meta">
          <?php if ($queue['now_serving'] !== null): ?>
            <?= h((string) $queue['now_serving']['patient_name']) ?> · <?= h((string) $queue['now_serving']['doctor']) ?>
          <?php else: ?>
            <?= h(t('Waiting for next patient call')) ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="queue-highlight-card is-next">
        <span class="queue-card-label"><?= h(t('Next Up')) ?></span>
        <strong id="lqNextToken" class="queue-token-big">
          <?= $queue['next_waiting'] !== null ? 'Token #' . (int) $queue['next_waiting']['token_number'] : '—' ?>
        </strong>
        <div id="lqNextName" class="queue-patient-meta">
          <?php if ($queue['next_waiting'] !== null): ?>
            <?= h((string) $queue['next_waiting']['patient_name']) ?> · <?= h((string) $queue['next_waiting']['preferred_time']) ?>
          <?php else: ?>
            <?= h(t('No waiting tokens right now')) ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="queue-highlight-card is-waiting">
        <span class="queue-card-label"><?= h(t('Waiting / Completed Today')) ?></span>
        <strong id="lqCounts" class="queue-token-big">
          <?= count($queue['waiting_list']) ?> / <?= count($queue['completed_list']) ?>
        </strong>
        <div class="queue-patient-meta"><?= h(t('Auto-updates every 8 seconds')) ?></div>
      </div>
    </div>

    <div class="card-panel" style="margin-top:1.75rem; padding:1.25rem 1.4rem;">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem;">
        <h2 style="margin:0; font-size:1.25rem;"><?= h(t('Today\'s Queue Schedule')) ?></h2>
        <span id="lqTokenCountBadge" class="tag"><?= count($queue['items']) ?> <?= h(t('Confirmed Tokens')) ?></span>
      </div>

      <div id="lqListContainer">
        <?php if (empty($queue['items'])): ?>
          <p style="margin:0; padding:1.25rem 0; color:var(--muted); text-align:center;">
            <?= h(t('No confirmed tokens in today\'s queue yet.')) ?>
          </p>
        <?php else: ?>
          <div class="queue-list-grid">
            <?php foreach ($queue['items'] as $item): ?>
              <?php
                $qs = (string) ($item['queue_status'] ?? 'waiting');
                $isNext = ($queue['next_waiting'] !== null && ($queue['next_waiting']['reference_code'] ?? '') === ($item['reference_code'] ?? ''));
                $badgeText = $qs === 'serving' ? t('Now Serving') : ($qs === 'done' ? t('Completed') : ($isNext ? t('Next Up') : t('Waiting')));
                $badgeClass = $qs === 'serving' ? 'is-serving' : ($qs === 'done' ? 'is-done' : ($isNext ? 'is-next' : 'is-waiting'));
              ?>
              <div class="queue-row-card <?= h($badgeClass) ?>">
                <div class="queue-row-left">
                  <span class="queue-token-pill">Token #<?= (int) $item['token_number'] ?></span>
                  <div>
                    <strong><?= h((string) $item['patient_name']) ?></strong>
                    <small><?= h((string) $item['preferred_time']) ?> · <?= h((string) $item['doctor']) ?></small>
                  </div>
                </div>
                <span class="queue-state-badge <?= h($badgeClass) ?>"><?= h($badgeText) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
