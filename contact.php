<?php
require_once __DIR__ . '/includes/session.php';
start_clinic_session();
require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/google-reviews.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$sentMessage = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please refresh and submit again.';
    }

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '') {
        $errors[] = 'Please select or enter a subject.';
    }
    if ($message === '' || mb_strlen($message) < 8) {
        $errors[] = 'Please write a short message (at least 8 characters).';
    }

    if (empty($errors)) {
        $sentMessage = save_contact_message([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
        ]);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

$pageTitle = 'Contact & Directions';
$activePage = 'contact';
require_once __DIR__ . '/includes/header.php';
$googleSettings = get_google_reviews_settings();
$googleMapsUrl = get_google_maps_clinic_url($googleSettings);
$googleEmbedUrl = get_google_maps_embed_url($googleSettings);
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t('Get in Touch')) ?></span>
    <h1><?= h(t('Questions, insurance checks, or directions.')) ?></h1>
    <p>Reach our friendly Surat front desk by phone, email, or message—we respond to all inquiries within one business hour.</p>
  </div>
</section>

<section class="section">
  <div class="container booking-layout">
    <div class="card-panel">
      <?php if ($sentMessage !== null): ?>
        <div class="alert alert-success">
          <strong>Message received!</strong> Thank you, <?= h($sentMessage['full_name']) ?>. Our care team will reply to <strong><?= h($sentMessage['email']) ?></strong> shortly.
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <strong>Please check the form:</strong>
          <ul style="margin:0.4rem 0 0 1.2rem; padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?= h($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <h2><?= h(t('Send Us a Message')) ?></h2>
      <p style="margin-bottom: 1.5rem;">Ask about PPO insurance coverage, cosmetic consultations, or kid-friendly visits.</p>

      <form method="POST" action="contact.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
        <div class="form-grid">
          <div class="form-field">
            <label for="full_name"><?= h(t('Full Name *')) ?></label>
            <input class="form-control" type="text" id="full_name" name="full_name" required value="<?= h($sentMessage ? '' : (string) ($_POST['full_name'] ?? '')) ?>" />
          </div>

          <div class="form-field">
            <label for="email"><?= h(t('Email Address *')) ?></label>
            <input class="form-control" type="email" id="email" name="email" required value="<?= h($sentMessage ? '' : (string) ($_POST['email'] ?? '')) ?>" />
          </div>

          <div class="form-field">
            <label for="phone"><?= h(t('Phone (Optional)')) ?></label>
            <input class="form-control" type="tel" id="phone" name="phone" value="<?= h($sentMessage ? '' : (string) ($_POST['phone'] ?? '')) ?>" />
          </div>

          <div class="form-field">
            <label for="subject"><?= h(t('Topic *')) ?></label>
            <select class="form-control" id="subject" name="subject" required>
              <?php
              $topics = ['Insurance Verification', 'Cosmetic Consultation', 'Billing & Financing', 'General Question'];
              $currTopic = $sentMessage ? '' : (string) ($_POST['subject'] ?? '');
              foreach ($topics as $t):
              ?>
                <option value="<?= h($t) ?>" <?= $currTopic === $t ? 'selected' : '' ?>><?= h($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field full">
            <label for="message"><?= h(t('Message *')) ?></label>
            <textarea class="form-control" id="message" name="message" rows="4" required placeholder="How can our dental team help you?"><?= h($sentMessage ? '' : (string) ($_POST['message'] ?? '')) ?></textarea>
          </div>

          <div class="form-field full">
            <button type="submit" class="btn btn-primary"><?= h(t('Send Message')) ?></button>
          </div>
        </div>
      </form>
    </div>

    <aside style="display:grid; gap:1.25rem;">
      <div class="card-panel">
        <span class="eyebrow"><?= h(t('Visit Our Studio')) ?></span>
        <h3><?= h($clinic['name']) ?></h3>
        <p style="margin-bottom:0.6rem;"><strong>Address:</strong><br /><?= h($clinic['address']) ?><br /><?= h($clinic['city_state']) ?></p>
        <p style="margin-bottom:0.6rem;"><strong><?= h(t('Front Desk:')) ?></strong> <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>"><?= h($clinic['phone']) ?></a></p>
        <p style="margin-bottom:0.6rem;"><strong><?= h(t('Emergency:')) ?></strong> <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['emergency_phone'])) ?>"><?= h($clinic['emergency_phone']) ?></a></p>
        <p style="margin-bottom:0;"><strong><?= h(t('Email:')) ?></strong> <a href="mailto:<?= h($clinic['email']) ?>"><?= h($clinic['email']) ?></a></p>
      </div>

      <div class="card-panel">
        <h3><?= h(t('Parking & Accessibility')) ?></h3>
        <p style="margin-bottom:0.85rem;">Convenient parking is available near Madhuram Circle with elevator access to the 3rd floor (Shop no 13, Aatman, Madhuram-2, Dindoli, Surat). Wheelchair-accessible support is available upon request.</p>
        <div class="gmaps-embed-frame" style="height:240px; border-radius:var(--radius-sm); overflow:hidden; margin-bottom:0.85rem;">
          <iframe
            title="<?= h($clinic['name']) ?> Google Maps"
            src="<?= h($googleEmbedUrl) ?>"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen
          ></iframe>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:0.55rem;">
          <a href="<?= h($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
            <?= h(t('Open in Google Maps')) ?> →
          </a>
          <a href="index.php#patient-feedback" class="btn btn-outline btn-sm">
            ★ <?= h(t('Google Maps Reviews')) ?>
          </a>
        </div>
      </div>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
