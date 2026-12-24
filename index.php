<?php
$pageTitle = 'Modern Gentle Dentistry in Dindoli, Surat';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/google-reviews.php';

$services = get_dental_services();
$doctors = get_doctors();
$googleSettings = get_google_reviews_settings();
$reviewBundle = get_combined_clinic_reviews(true);
$googlePlace = $reviewBundle['google'];
$feedbackList = $reviewBundle['reviews'];
$feedbackCount = count($feedbackList);
$avgFeedbackRating = 0.0;
if ($feedbackCount > 0) {
    $sumRating = 0;
    foreach ($feedbackList as $fbItem) {
        $sumRating += max(1, min(5, (int) ($fbItem['rating'] ?? 5)));
    }
    $avgFeedbackRating = round($sumRating / $feedbackCount, 1);
}
$heroStats = $clinic['stats'];
if (!empty($googlePlace['rating']) && !empty($googlePlace['user_ratings_total'])) {
    $heroStats[0] = [
        'value' => number_format((float) $googlePlace['rating'], 1) . ' / 5',
        'label' => number_format((int) $googlePlace['user_ratings_total']) . ' Google Maps Reviews',
    ];
} elseif ($feedbackCount > 0) {
    $heroStats[0] = [
        'value' => number_format($avgFeedbackRating, 1) . ' / 5',
        'label' => $feedbackCount . ' Verified ' . ($feedbackCount === 1 ? 'Review' : 'Reviews'),
    ];
}
$googleMapsUrl = get_google_maps_clinic_url($googleSettings, $googlePlace);
$googleWriteReviewUrl = get_google_maps_write_review_url($googleSettings, $googlePlace);
$testimonials = get_testimonials();
$faqs = get_faqs();
$categories = ['All', 'Preventive', 'Cosmetic', 'Restorative', 'Orthodontics', 'Emergency'];
?>

<!-- Hero Section -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow"><?= h(t('Accepting New Patients & Same-Day Emergencies')) ?></span>
      <h1><?= h(t('Dentistry designed to feel calm, clear, and surprisingly gentle.')) ?></h1>
      <p class="hero-lead">
        <?= h(t("At Dr. Ketan's Advanced Dental Clinic, we pair Swiss pain-free hygiene and 3D digital smile technology with unhurried, human care—so every visit feels effortless.")) ?>
      </p>
      <div class="hero-actions">
        <a href="book.php" class="btn btn-primary"><?= h(t('Book Your Visit')) ?></a>
        <a href="services.php" class="btn btn-outline"><?= h(t('Explore Treatments & Pricing')) ?></a>
      </div>

      <div class="hero-metrics">
        <?php foreach ($heroStats as $stat): ?>
          <div class="metric-item">
            <strong><?= h($stat['value']) ?></strong>
            <span><?= h($stat['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="hero-visual">
      <div class="hero-image-frame">
        <img src="assets/images/hero-clinic.jpg?v=<?= @filemtime(__DIR__ . '/assets/images/hero-clinic.jpg') ?: '2' ?>" alt="Modern dental operatory and treatment chair at Dr. Ketan's Advanced Dental Clinic" />
      </div>
      <div class="floating-card">
        <div class="floating-card-tag">
          <span class="pulse-dot" aria-hidden="true"></span>
          <?= h(t('Next Available Openings')) ?>
        </div>
        <strong><?= h(t('Morning & Afternoon Slots Open')) ?></strong>
        <p><?= h(t('New patient exams, cleanings, and emergency relief—book online in 60 seconds.')) ?></p>
      </div>
    </div>
  </div>
</section>

<!-- Trust & Insurance Strip -->
<section class="trust-strip" aria-label="Clinic Standards">
  <div class="container trust-grid">
    <div class="trust-item">
      <div class="trust-icon" aria-hidden="true">✓</div>
      <span><?= h(t('Most Major PPO Insurance Accepted')) ?></span>
    </div>
    <div class="trust-item">
      <div class="trust-icon" aria-hidden="true">✦</div>
      <span><?= h(t('Upfront Transparent Treatment Estimates')) ?></span>
    </div>
    <div class="trust-item">
      <div class="trust-icon" aria-hidden="true">◎</div>
      <span><?= h(t('3D CBCT & Radiation-Safe Imaging')) ?></span>
    </div>
    <div class="trust-item">
      <div class="trust-icon" aria-hidden="true">♥</div>
      <span><?= h(t('Anxiety-Free Sedation & Comfort Menu')) ?></span>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/treatment-icons-section.php'; ?>

<!-- Interactive Services Showcase -->
<section class="section">
  <div class="container">
    <div class="section-header-split">
      <div class="section-header">
        <span class="eyebrow"><?= h(t('Comprehensive Care')) ?></span>
        <h2><?= h(t('Every specialist under one calm roof.')) ?></h2>
        <p><?= h(t('Filter by treatment category to see transparent starting fees, visit durations, and reserve your spot directly.')) ?></p>
      </div>
      <a href="services.php" class="btn btn-outline btn-sm"><?= h(t('View Full Fee Guide →')) ?></a>
    </div>

    <div class="filter-pills" role="tablist" aria-label="Filter Dental Services">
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
            <a href="book.php?service=<?= urlencode($svc['title']) ?>" class="btn btn-outline btn-sm"><?= h(t('Book')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Interactive Smile Goal Advisor -->
<section class="section section-soft">
  <div class="container">
    <div class="assistant-box">
      <div>
        <span class="eyebrow"><?= h(t('Quick Visit Finder')) ?></span>
        <h2><?= h(t('Not sure what to book? Tell us your goal.')) ?></h2>
        <p><?= h(t('Choose what brings you in today and we will match you with the right treatment, specialist, and visit length.')) ?></p>

        <div class="goal-buttons">
          <button type="button" class="goal-btn is-active" data-goal="checkup">
            <strong><?= h(t('Routine Checkup & Cleaning')) ?></strong>
            <span><?= h(t('Fresh polish, X-rays & exam')) ?></span>
          </button>
          <button type="button" class="goal-btn" data-goal="brighter">
            <strong><?= h(t('Brighter, Whiter Smile')) ?></strong>
            <span><?= h(t('Remove stains without sensitivity')) ?></span>
          </button>
          <button type="button" class="goal-btn" data-goal="straighter">
            <strong><?= h(t('Straighter Teeth')) ?></strong>
            <span><?= h(t('Discreet clear aligner therapy')) ?></span>
          </button>
          <button type="button" class="goal-btn" data-goal="pain">
            <strong><?= h(t('Tooth Pain or Broken Tooth')) ?></strong>
            <span><?= h(t('Urgent same-day dental care')) ?></span>
          </button>
        </div>
      </div>

      <div class="assistant-result">
        <span class="eyebrow"><?= h(t('Recommended Visit')) ?></span>
        <h3 id="recTitle" style="color: #ffffff; font-family: var(--font-serif); font-size: 1.55rem;">Comprehensive Exam & Airflow Cleaning</h3>
        <p id="recDesc">Best if it has been 6+ months since your last checkup. Includes gentle warm-water biofilm removal, digital low-dose imaging, and an unhurried exam.</p>
        <div class="assistant-result-meta">
          <div>
            <small style="display:block; opacity:.7;"><?= h(t('Estimated Time')) ?></small>
            <strong id="recDuration">45 Minutes</strong>
          </div>
          <div>
            <small style="display:block; opacity:.7;"><?= h(t('Starting Fee')) ?></small>
            <strong id="recPrice">From ₹800</strong>
          </div>
        </div>
        <a id="recBookLink" href="book.php?service=Comprehensive+Exam+%26+Airflow+Cleaning&doctor=Any+Available+Dentist" class="btn btn-gold btn-full">
          <?= h(t('Book This Recommended Visit')) ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- Meet Our Doctors -->
<section class="section">
  <div class="container">
    <div class="section-header-split">
      <div class="section-header">
        <span class="eyebrow"><?= h(t('Clinical Team')) ?></span>
        <h2><?= h(t('Thoughtful specialists who listen first.')) ?></h2>
        <p><?= h(t("You will never feel rushed or lectured. Meet the experienced doctors leading every appointment at Dr. Ketan's Advanced Dental Clinic.")) ?></p>
      </div>
      <a href="doctors.php" class="btn btn-outline btn-sm"><?= h(t('Full Doctor Bios →')) ?></a>
    </div>

    <div class="doctors-grid">
      <?php foreach ($doctors as $doc): ?>
        <article class="doctor-card">
          <div class="doctor-photo">
            <img src="<?= h($doc['image']) ?>" alt="<?= h($doc['name']) ?> - <?= h($doc['role']) ?>" />
          </div>
          <div class="doctor-body">
            <h3><?= h($doc['name']) ?></h3>
            <div class="doctor-role"><?= h($doc['role']) ?></div>
            <div class="doctor-creds"><?= h($doc['credentials']) ?></div>
            <?php if (!empty($doc['bio'])): ?>
              <p><?= h($doc['bio']) ?></p>
            <?php endif; ?>
            <div class="tag-list">
              <?php foreach ($doc['specialties'] as $sp): ?>
                <span class="tag"><?= h($sp) ?></span>
              <?php endforeach; ?>
            </div>
            <a href="book.php?doctor=<?= urlencode($doc['name']) ?>" class="btn btn-primary btn-sm btn-full">
              <?= h(t('Book with')) ?> <?= h(explode(',', $doc['name'])[0]) ?>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Google Reviews Showcase Widget -->
<section class="gmaps-widget-section" id="patient-feedback">
  <div class="container">
    <?php
      $summaryCount = !empty($googlePlace['user_ratings_total']) ? (int) $googlePlace['user_ratings_total'] : $feedbackCount;
      $summaryRating = !empty($googlePlace['rating']) ? (float) $googlePlace['rating'] : ($feedbackCount > 0 ? $avgFeedbackRating : 5.0);
      $summaryStarsCount = max(1, min(5, (int) round($summaryRating)));
      $avatarColors = ['#00897b', '#7e57c2', '#ef6c00', '#1e88e5', '#2e7d32', '#ad1457'];
      $ratingLabels = [
          5 => 'Excellent care and comfortable visit.',
          4 => 'Very good experience with gentle treatment.',
          3 => 'Good overall clinic experience.',
          2 => 'Fair experience — thank you for the feedback.',
          1 => 'Thank you for sharing your honest feedback.',
      ];
    ?>
    <div class="gmaps-widget-shell">
      <div class="gmaps-widget-summary">
        <div class="gmaps-summary-brand">
          <span class="gmaps-summary-logo" aria-hidden="true">
            <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="36" height="36" rx="10" fill="#0F3D3E"/>
              <path d="M12.2 10.5C9.9 10.5 8.5 12.4 8.8 15.2C9.2 18.9 11 25.5 13.4 25.5C15 25.5 15.5 21.8 18 21.8C20.5 21.8 21 25.5 22.6 25.5C25 25.5 26.8 18.9 27.2 15.2C27.5 12.4 26.1 10.5 23.8 10.5C21.6 10.5 20.1 11.7 18 11.7C15.9 11.7 14.4 10.5 12.2 10.5Z" stroke="#FBF9F5" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="26.5" cy="9.5" r="2.2" fill="#C89F65"/>
            </svg>
          </span>
          <strong class="gmaps-summary-name"><?= h($googlePlace['place_name'] ?: $clinic['name']) ?></strong>
        </div>
        <div class="gmaps-summary-stars" aria-label="<?= h(number_format($summaryRating, 1)) ?> out of 5 stars">
          <?= str_repeat('★', $summaryStarsCount) . str_repeat('☆', 5 - $summaryStarsCount) ?>
        </div>
        <div class="gmaps-summary-count">
          <?= number_format($summaryCount) ?> Google <?= $summaryCount === 1 ? 'review' : 'reviews' ?>
        </div>
        <a href="<?= h($googleWriteReviewUrl) ?>" target="_blank" rel="noopener noreferrer" class="gmaps-write-btn">
          <?= h(t('Write a review')) ?>
        </a>
      </div>

      <div class="gmaps-widget-carousel">
        <?php if ($feedbackCount > 0): ?>
          <button type="button" class="gmaps-nav-btn is-prev" aria-label="Previous reviews">‹</button>
          <div class="gmaps-cards-track" id="gmapsCardsTrack">
            <?php foreach ($feedbackList as $idx => $fb): ?>
              <?php
                $r = max(1, min(5, (int) ($fb['rating'] ?? 5)));
                $comment = trim((string) ($fb['comment'] ?? ''));
                $displayQuote = $comment !== '' ? $comment : ($ratingLabels[$r] ?? 'Thank you for visiting our clinic.');
                $patientName = trim((string) ($fb['patient_name'] ?? 'Patient')) ?: 'Patient';
                $categoryName = trim((string) ($fb['category_name'] ?? '')) ?: '';
                $relTime = trim((string) ($fb['relative_time'] ?? ''));
                $createdRaw = trim((string) ($fb['created_at'] ?? ''));
                $customTime = ($categoryName !== '' && $categoryName !== 'Google Maps Review' && $categoryName !== 'Dental Treatment') ? $categoryName : '';
                $createdFormatted = $relTime !== ''
                    ? $relTime
                    : ($customTime !== ''
                        ? $customTime
                        : (($createdRaw !== '' && strtotime($createdRaw) !== false) ? date('M j, Y', strtotime($createdRaw)) : ''));
                $initial = strtoupper(mb_substr($patientName, 0, 1));
                $avatarColor = $avatarColors[$idx % count($avatarColors)];
                $authorPhoto = trim((string) ($fb['author_photo'] ?? ''));
              ?>
              <article class="gmaps-review-card">
                <div class="gmaps-card-top">
                  <div class="gmaps-card-user">
                    <?php if ($authorPhoto !== ''): ?>
                      <img src="<?= h($authorPhoto) ?>" alt="<?= h($patientName) ?>" class="gmaps-avatar-img" referrerpolicy="no-referrer" />
                    <?php else: ?>
                      <span class="gmaps-avatar" style="background:<?= h($avatarColor) ?>;" aria-hidden="true"><?= h($initial) ?></span>
                    <?php endif; ?>
                    <div class="gmaps-user-meta">
                      <strong><?= h($patientName) ?></strong>
                      <?php if ($createdFormatted !== ''): ?>
                        <span><?= h($createdFormatted) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <span class="gmaps-google-g" aria-label="Google">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                      <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                      <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                      <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                      <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                    </svg>
                  </span>
                </div>

                <div class="gmaps-card-stars-row">
                  <span class="gmaps-card-stars" aria-label="<?= $r ?> out of 5 stars"><?= str_repeat('★', $r) . str_repeat('☆', 5 - $r) ?></span>
                  <svg class="gmaps-verified-tick" viewBox="0 0 24 24" width="16" height="16" aria-label="Verified review">
                    <path fill="#1a73e8" d="M23 12l-2.44-2.79.34-3.69-3.61-.82-1.89-3.2L12 2.96 8.6 1.5 6.71 4.69 3.1 5.5l.34 3.7L1 12l2.44 2.79-.34 3.7 3.61.82L8.6 22.5l3.4-1.47 3.4 1.46 1.89-3.19 3.61-.82-.34-3.69L23 12z"/>
                    <path fill="#ffffff" d="M10.09 16.72l-3.8-3.81 1.48-1.48 2.32 2.33 5.85-5.87 1.48 1.48-7.33 7.35z"/>
                  </svg>
                </div>

                <p class="gmaps-card-text"><?= h($displayQuote) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
          <button type="button" class="gmaps-nav-btn is-next" aria-label="Next reviews">›</button>
        <?php else: ?>
          <div style="padding:1.5rem; text-align:center; color:var(--muted); width:100%;">
            No Google reviews added yet.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Comfort & Technology Split -->
<section class="section">
  <div class="container split-grid">
    <div class="photo-card">
      <img src="assets/images/treatment-suite.jpg" alt="Minimalist sunlit dental treatment suite with digital 3D scanner" />
    </div>
    <div>
      <span class="eyebrow"><?= h(t('Designed Around Comfort')) ?></span>
      <h2><?= h(t('Modern technology that replaces guesswork—and discomfort.')) ?></h2>
      <p>
        <?= h(t('We invested in technology specifically to make appointments quieter, faster, and far gentler—whether you are here for a routine polish or a complete smile restoration.')) ?>
      </p>
      <div class="feature-grid">
        <div class="feature-box">
          <h4><?= h(t('Warm-Water Airflow')) ?></h4>
          <p style="margin:0; font-size:.9rem;"><?= h(t('Replaces harsh scraping with a gentle warm mist for plaque and stain removal.')) ?></p>
        </div>
        <div class="feature-box">
          <h4><?= h(t('3D Optical Scanning')) ?></h4>
          <p style="margin:0; font-size:.9rem;"><?= h(t('Zero messy putty molds—digital cameras map your teeth in under two minutes.')) ?></p>
        </div>
        <div class="feature-box">
          <h4><?= h(t('Comfort Menu')) ?></h4>
          <p style="margin:0; font-size:.9rem;"><?= h(t('Noise-canceling headphones, weighted blankets, and ceiling cinema screens.')) ?></p>
        </div>
        <div class="feature-box">
          <h4><?= h(t('Clear Upfront Costs')) ?></h4>
          <p style="margin:0; font-size:.9rem;"><?= h(t('We verify your insurance benefits before treatment so there are never surprises.')) ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FAQ Section -->
<section class="section section-soft">
  <div class="container">
    <div class="section-header">
      <span class="eyebrow"><?= h(t('Common Questions')) ?></span>
      <h2><?= h(t('Helpful answers before you visit.')) ?></h2>
    </div>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $faq): ?>
        <div class="faq-item <?= $i === 0 ? 'is-open' : '' ?>">
          <button type="button" class="faq-trigger" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
            <span><?= h($faq['q']) ?></span>
            <span class="faq-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-panel">
            <?= h($faq['a']) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
