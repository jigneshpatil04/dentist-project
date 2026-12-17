<?php
$pageTitle = 'Meet Our Dentists';
$activePage = 'doctors';
require_once __DIR__ . '/includes/header.php';

$doctors = get_doctors();
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t('Our Clinical Team')) ?></span>
    <h1><?= h(t('Specialists who treat people, not just teeth.')) ?></h1>
    <p>Meet the gentle, fellowship-trained doctors behind Dr. Ketan's Advanced Dental Clinic—committed to conservative, lifelong care.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="doctors-grid">
      <?php foreach ($doctors as $doc): ?>
        <article class="doctor-card">
          <div class="doctor-photo">
            <img src="<?= h($doc['image']) ?>" alt="<?= h($doc['name']) ?>" />
          </div>
          <div class="doctor-body">
            <h3><?= h($doc['name']) ?></h3>
            <div class="doctor-role"><?= h($doc['role']) ?></div>
            <div class="doctor-creds"><?= h($doc['credentials']) ?></div>
            <?php if (!empty($doc['bio'])): ?>
              <p><?= h($doc['bio']) ?></p>
            <?php endif; ?>
            <?php if (!empty($doc['experience']) || !empty($doc['languages'])): ?>
              <div style="font-size: 0.84rem; color: var(--muted); margin-bottom: 1rem;">
                <?php if (!empty($doc['experience'])): ?>
                  <strong><?= h(t('Experience:')) ?></strong> <?= h($doc['experience']) ?><br />
                <?php endif; ?>
                <?php if (!empty($doc['languages'])): ?>
                  <strong><?= h(t('Languages:')) ?></strong> <?= h($doc['languages']) ?>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <div class="tag-list">
              <?php foreach ($doc['specialties'] as $sp): ?>
                <span class="tag"><?= h($sp) ?></span>
              <?php endforeach; ?>
            </div>
            <a href="book.php?doctor=<?= urlencode($doc['name']) ?>" class="btn btn-primary btn-full">
              Schedule with <?= h(explode(',', $doc['name'])[0]) ?>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-soft">
  <div class="container">
    <div class="card-panel" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1.5rem;">
      <div>
        <span class="eyebrow"><?= h(t('Second Opinions Welcome')) ?></span>
        <h2><?= h(t('Want an honest, pressure-free treatment review?')) ?></h2>
        <p style="margin:0;">Bring any recent X-rays or treatment plan and one of our specialists will walk you through every conservative option.</p>
      </div>
      <a href="book.php" class="btn btn-primary"><?= h(t('Book a Consultation')) ?></a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
