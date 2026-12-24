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
$googleEmbedUrl = get_google_maps_embed_url($googleSettings);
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

<!-- Google Maps & Patient Feedback Reviews -->
<section class="section section-dark" id="patient-feedback">
  <div class="container">
    <div class="section-header" style="margin-bottom:1.5rem;">
      <span class="eyebrow"><?= h(t('Google Maps & Patient Reviews')) ?></span>
      <?php if (!empty($googlePlace['rating']) && !empty($googlePlace['user_ratings_total'])): ?>
        <h2><?= h(number_format((float) $googlePlace['rating'], 1)) ?> / 5 ★ on Google Maps (<?= number_format((int) $googlePlace['user_ratings_total']) ?> reviews)</h2>
        <p>Verified Google Maps reviews for <?= h($clinic['name']) ?> alongside direct patient WhatsApp feedback.</p>
      <?php elseif ($feedbackCount > 0): ?>
        <h2><?= h(number_format($avgFeedbackRating, 1)) ?> / 5 stars across <?= $feedbackCount ?> verified patient <?= $feedbackCount === 1 ? 'review' : 'reviews' ?>.</h2>
        <p>Google Maps reviews and verified WhatsApp patient feedback for <?= h($clinic['name']) ?>.</p>
      <?php else: ?>
        <h2><?= h(t('Google Maps Reviews & Clinic Location')) ?></h2>
        <p>Verified patient experiences and live Google Maps listing for <?= h($clinic['name']) ?>, Dindoli, Surat.</p>
      <?php endif; ?>
    </div>

    <!-- Google Maps Clinic Summary Bar -->
    <div class="gmaps-review-banner">
      <div class="gmaps-banner-left">
        <span class="gmaps-badge-g" aria-hidden="true">G</span>
        <div>
          <strong style="display:block; color:#ffffff; font-size:1.05rem;"><?= h($googlePlace['place_name'] ?: $clinic['name']) ?> — Google Maps</strong>
          <span style="font-size:0.86rem; color:rgba(255,255,255,0.78);">
            <?php if (!empty($googlePlace['rating']) && !empty($googlePlace['user_ratings_total'])): ?>
              <strong style="color:#f6dcb2;">★ <?= h(number_format((float) $googlePlace['rating'], 1)) ?> / 5</strong> · <?= number_format((int) $googlePlace['user_ratings_total']) ?> Google Reviews
            <?php elseif ($feedbackCount > 0): ?>
              <strong style="color:#f6dcb2;">★ <?= h(number_format($avgFeedbackRating, 1)) ?> / 5</strong> · <?= $feedbackCount ?> Verified Patient <?= $feedbackCount === 1 ? 'Review' : 'Reviews' ?>
            <?php else: ?>
              Madhuram Circle, New Dindoli, Surat, Gujarat 394210
            <?php endif; ?>
          </span>
        </div>
      </div>
      <div class="gmaps-banner-actions">
        <a href="<?= h($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="border-color:rgba(255,255,255,0.34); color:#ffffff;">
          <?= h(t('View on Google Maps')) ?> →
        </a>
        <a href="<?= h($googleWriteReviewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-sm">
          ★ <?= h(t('Write a Google Review')) ?>
        </a>
      </div>
    </div>

    <?php if ($feedbackCount > 0): ?>
      <?php
        $ratingLabels = [
            5 => 'Excellent care and comfortable visit.',
            4 => 'Very good experience with gentle treatment.',
            3 => 'Good overall clinic experience.',
            2 => 'Fair experience — thank you for the feedback.',
            1 => 'Thank you for sharing your honest feedback.',
        ];
      ?>
      <div class="testimonials-grid">
        <?php foreach (array_slice($feedbackList, 0, 6) as $fb): ?>
          <?php
            $r = max(1, min(5, (int) ($fb['rating'] ?? 5)));
            $source = (string) ($fb['source'] ?? 'whatsapp');
            $isGoogle = ($source === 'google_maps');
            $comment = trim((string) ($fb['comment'] ?? ''));
            $displayQuote = $comment !== '' ? $comment : ($ratingLabels[$r] ?? 'Thank you for visiting our clinic.');
            $patientName = trim((string) ($fb['patient_name'] ?? 'Patient')) ?: 'Patient';
            $categoryName = trim((string) ($fb['category_name'] ?? ($isGoogle ? 'Google Maps Review' : 'Dental Treatment'))) ?: 'Dental Treatment';
            $doctorName = trim((string) ($fb['doctor'] ?? ''));
            $relTime = trim((string) ($fb['relative_time'] ?? ''));
            $createdRaw = trim((string) ($fb['created_at'] ?? ''));
            $createdFormatted = $relTime !== ''
                ? $relTime
                : (($createdRaw !== '' && strtotime($createdRaw) !== false) ? date('M j, Y', strtotime($createdRaw)) : '');
          ?>
          <article class="testimonial-card">
            <div>
              <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.85rem;">
                <div class="stars" style="margin-bottom:0;" aria-label="<?= $r ?> out of 5 stars">
                  <?= str_repeat('★', $r) . str_repeat('☆', 5 - $r) ?>
                </div>
                <span class="tag" style="background:rgba(255,255,255,0.14); color:#f6dcb2; border:1px solid rgba(255,255,255,0.18);">
                  <?= $isGoogle ? 'G Google Review · ' . $r . '/5' : $r . ' / 5' ?>
                </span>
              </div>
              <p class="testimonial-quote">“<?= h($displayQuote) ?>”</p>
            </div>
            <div class="testimonial-author">
              <strong><?= h($patientName) ?></strong>
              <?php if ($isGoogle): ?>
                <span><?= h($clinic['name']) ?></span>
                <small style="display:block; opacity:0.68; font-size:0.78rem; margin-top:0.25rem;">
                  Google Maps Review<?= $createdFormatted !== '' ? ' · ' . h($createdFormatted) : '' ?>
                </small>
              <?php else: ?>
                <span><?= h($categoryName) ?><?= $doctorName !== '' ? ' · ' . h($doctorName) : '' ?></span>
                <small style="display:block; opacity:0.68; font-size:0.78rem; margin-top:0.25rem;">
                  Verified Patient Feedback<?= $createdFormatted !== '' ? ' · ' . h($createdFormatted) : '' ?>
                </small>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="testimonial-card" style="text-align:center; padding:2rem;">
        <p style="margin:0 0 1rem; color:rgba(255,255,255,0.88);">
          No synced Google Maps reviews cached yet. Open the Google Maps listing below to read patient reviews, or connect your Google Places API key in the Staff Portal to display live Google reviews here automatically.
        </p>
        <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:0.75rem;">
          <a href="<?= h($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-sm">
            View Google Maps Reviews →
          </a>
        </div>
      </div>
    <?php endif; ?>

    <!-- Interactive Google Map of Dr. Ketan's Advanced Dental Clinic -->
    <div class="gmaps-embed-card">
      <div class="gmaps-embed-info">
        <span class="eyebrow" style="background:rgba(255,255,255,0.14); color:#f6dcb2;"><?= h(t('Find Us on Google Maps')) ?></span>
        <h3 style="color:#ffffff; margin:0.25rem 0 0.5rem;"><?= h($clinic['name']) ?></h3>
        <p style="color:rgba(255,255,255,0.8); font-size:0.92rem; margin:0 0 1rem;">
          <?= h($clinic['address']) ?>, <?= h($clinic['city_state']) ?>
        </p>
        <div style="display:flex; flex-wrap:wrap; gap:0.65rem;">
          <a href="<?= h($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-sm">
            <?= h(t('Get Directions on Google Maps')) ?> →
          </a>
          <a href="book.php" class="btn btn-outline btn-sm" style="border-color:rgba(255,255,255,0.34); color:#ffffff;">
            <?= h(t('Book Appointment')) ?>
          </a>
        </div>
      </div>
      <div class="gmaps-embed-frame">
        <iframe
          title="<?= h($clinic['name']) ?> Google Maps Location"
          src="<?= h($googleEmbedUrl) ?>"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
          allowfullscreen
        ></iframe>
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
