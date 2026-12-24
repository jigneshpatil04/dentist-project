<?php
require_once __DIR__ . '/includes/session.php';
start_clinic_session();
require_once __DIR__ . '/config/i18n.php';
$siteLang = init_site_language();
$supportedLanguages = get_supported_languages();
require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/clinic-data.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$doctors = get_doctors();
$timeSlots = get_time_slots();

$bookingServiceOptions = [
    'Root Canal Treatment',
    'Extraction',
    'Disimpaction or Wisdom Tooth Removal',
    'Composite Restoration',
    'Braces or Aligner',
];

$selectedService = trim((string) ($_GET['service'] ?? ($_POST['service'] ?? '')));
if ($selectedService !== '' && !in_array($selectedService, $bookingServiceOptions, true)) {
    $lowerSvc = strtolower($selectedService);
    if (str_contains($lowerSvc, 'disimpaction') || str_contains($lowerSvc, 'wisdom')) {
        $selectedService = 'Disimpaction or Wisdom Tooth Removal';
    } elseif (str_contains($lowerSvc, 'extract')) {
        $selectedService = 'Extraction';
    } elseif (str_contains($lowerSvc, 'composite') || str_contains($lowerSvc, 'restoration') || str_contains($lowerSvc, 'crown')) {
        $selectedService = 'Composite Restoration';
    } elseif (str_contains($lowerSvc, 'braces') || str_contains($lowerSvc, 'aligner')) {
        $selectedService = 'Braces or Aligner';
    } elseif (str_contains($lowerSvc, 'root canal') || str_contains($lowerSvc, 'rct')) {
        $selectedService = 'Root Canal Treatment';
    }
}
$selectedDoctor = trim((string) ($_GET['doctor'] ?? ($_POST['doctor'] ?? 'Any Available Dentist')));
$visitType = trim((string) ($_POST['visit_type'] ?? 'New Patient'));
$gender = trim((string) ($_POST['gender'] ?? ''));
$preferredTime = trim((string) ($_POST['preferred_time'] ?? $timeSlots[1]));
$preferredDate = trim((string) ($_POST['preferred_date'] ?? ''));
$preferredLang = normalize_appointment_lang((string) ($_POST['preferred_lang'] ?? ($_GET['preferred_lang'] ?? $siteLang)));

$errors = [];
$confirmedBooking = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please refresh and submit again.';
    }

    $patientName = trim((string) ($_POST['patient_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));

    if ($patientName === '' || mb_strlen($patientName) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if ($phone === '' || mb_strlen(preg_replace('/\D/', '', $phone)) < 7) {
        $errors[] = 'Please enter a valid phone number so we can confirm your slot.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($selectedService === '') {
        $errors[] = 'Please choose a dental service.';
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $errors[] = 'Please select your gender.';
    }
    if ($preferredDate === '' || strtotime($preferredDate) === false) {
        $errors[] = 'Please choose a valid appointment date.';
    } elseif ($preferredDate < date('Y-m-d')) {
        $errors[] = 'Please choose today or a future date.';
    }
    if ($preferredTime === '') {
        $errors[] = 'Please select a preferred time slot.';
    }

    if (empty($errors)) {
        $confirmedBooking = save_appointment([
            'patient_name' => $patientName,
            'phone' => $phone,
            'email' => $email,
            'service' => $selectedService,
            'doctor' => $selectedDoctor ?: 'Any Available Dentist',
            'preferred_date' => $preferredDate,
            'preferred_time' => $preferredTime,
            'visit_type' => $visitType,
            'gender' => $gender,
            'preferred_lang' => $preferredLang,
            'notes' => $notes,
        ]);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

$pageTitle = 'Book an Appointment';
$activePage = 'book';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t('Online Scheduling')) ?></span>
    <h1><?= h(t('Book your visit in 60 seconds.')) ?></h1>
    <p><?= h(t('Choose your treatment, preferred dentist, and time window. Our care coordinator will send an instant confirmation.')) ?></p>
  </div>
</section>

<section class="section">
  <div class="container booking-layout">
    <div>
      <?php if ($confirmedBooking !== null): ?>
        <div class="confirmation-card">
          <span class="eyebrow" style="background: var(--success-soft); color: var(--success);"><?= h(t('Appointment Request Received')) ?></span>
          <h2>We look forward to seeing you, <?= h($confirmedBooking['patient_name']) ?>!</h2>
          <p>Keep your reference code handy. Our front desk will text or email a final calendar confirmation shortly.</p>
          <div class="ref-pill"><?= h($confirmedBooking['reference_code']) ?></div>

          <div class="summary-list">
            <div><span><?= h(t('Treatment')) ?></span><strong><?= h($confirmedBooking['service']) ?></strong></div>
            <div><span><?= h(t('Dentist')) ?></span><strong><?= h($confirmedBooking['doctor']) ?></strong></div>
            <div><span><?= h(t('Preferred Date')) ?></span><strong><?= h(date('l, M j, Y', strtotime($confirmedBooking['preferred_date']))) ?></strong></div>
            <div><span><?= h(t('Time Slot')) ?></span><strong><?= h($confirmedBooking['preferred_time']) ?></strong></div>
            <div><span><?= h(t('Patient Type')) ?></span><strong><?= h(t($confirmedBooking['visit_type'])) ?></strong></div>
            <?php if (!empty($confirmedBooking['gender'])): ?>
              <div><span><?= h(t('Gender')) ?></span><strong><?= h(t($confirmedBooking['gender'])) ?></strong></div>
            <?php endif; ?>
            <?php $bookedLangLabel = $supportedLanguages[$confirmedBooking['preferred_lang'] ?? 'en'] ?? 'English'; ?>
            <div><span><?= h(t('WhatsApp Language')) ?></span><strong><?= h($bookedLangLabel) ?></strong></div>
            <div><span><?= h(t('Status')) ?></span><strong><?= h(t($confirmedBooking['status'])) ?></strong></div>
          </div>

          <div class="hero-actions no-print" style="margin-bottom:0;">
            <button type="button" onclick="window.print()" class="btn btn-primary"><?= h(t('Print Confirmation')) ?></button>
            <a href="book.php" class="btn btn-outline"><?= h(t('Book Another Visit')) ?></a>
          </div>
        </div>
      <?php else: ?>
        <div class="card-panel">
          <h2 style="margin-bottom: 0.4rem;"><?= h(t('Patient Appointment Form')) ?></h2>
          <p style="margin-bottom: 1.5rem;"><?= h(t('No upfront payment required. Cancel or reschedule anytime up to 24 hours before your visit.')) ?></p>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
              <strong>Please fix the following:</strong>
              <ul style="margin: 0.45rem 0 0 1.2rem; padding: 0;">
                <?php foreach ($errors as $err): ?>
                  <li><?= h($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="POST" action="book.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />

            <div class="form-grid">
              <div class="form-field">
                <label for="patient_name"><?= h(t('Full Name *')) ?></label>
                <input class="form-control" type="text" id="patient_name" name="patient_name" required placeholder="e.g. Jordan Taylor" value="<?= h((string) ($_POST['patient_name'] ?? '')) ?>" />
              </div>

              <div class="form-field">
                <label for="phone"><?= h(t('Phone Number *')) ?></label>
                <input class="form-control" type="tel" id="phone" name="phone" required placeholder="+91 90286 14191" value="<?= h((string) ($_POST['phone'] ?? '')) ?>" />
              </div>

              <div class="form-field">
                <label for="email"><?= h(t('Email Address *')) ?></label>
                <input class="form-control" type="email" id="email" name="email" required placeholder="you@example.com" value="<?= h((string) ($_POST['email'] ?? '')) ?>" />
              </div>

              <div class="form-field">
                <label for="visit_type"><?= h(t('Visit Type')) ?></label>
                <select class="form-control" id="visit_type" name="visit_type">
                  <?php foreach (['New Patient', 'Returning Patient', 'Emergency'] as $vt): ?>
                    <option value="<?= h($vt) ?>" <?= $visitType === $vt ? 'selected' : '' ?>><?= h(t($vt)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="gender"><?= h(t('Gender *')) ?></label>
                <select class="form-control" id="gender" name="gender" required>
                  <option value=""><?= h(t('-- Choose gender --')) ?></option>
                  <?php foreach (['Male', 'Female', 'Other'] as $gOpt): ?>
                    <option value="<?= h($gOpt) ?>" <?= $gender === $gOpt ? 'selected' : '' ?>><?= h(t($gOpt)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="service"><?= h(t('Select Service *')) ?></label>
                <select class="form-control" id="service" name="service" required>
                  <option value=""><?= h(t('-- Choose a dental treatment --')) ?></option>
                  <?php foreach ($bookingServiceOptions as $svcOption): ?>
                    <option value="<?= h($svcOption) ?>" <?= $selectedService === $svcOption ? 'selected' : '' ?>>
                      <?= h($svcOption) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="doctor"><?= h(t('Preferred Dentist')) ?></label>
                <select class="form-control" id="doctor" name="doctor">
                  <option value="Any Available Dentist" <?= $selectedDoctor === 'Any Available Dentist' ? 'selected' : '' ?>><?= h(t('Any Available Dentist (Fastest)')) ?></option>
                  <option value="Dr.Ketan Chudhari" <?= $selectedDoctor === 'Dr.Ketan Chudhari' ? 'selected' : '' ?>>Dr.Ketan Chudhari</option>
                  <?php foreach ($doctors as $doc): ?>
                    <option value="<?= h($doc['name']) ?>" <?= $selectedDoctor === $doc['name'] ? 'selected' : '' ?>>
                      <?= h($doc['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="preferred_date"><?= h(t('Preferred Date *')) ?></label>
                <input class="form-control" type="date" id="preferred_date" name="preferred_date" required min="<?= date('Y-m-d') ?>" value="<?= h($preferredDate) ?>" />
              </div>

              <div class="form-field">
                <label for="preferred_lang"><?= h(t('Preferred WhatsApp Language')) ?></label>
                <select class="form-control" id="preferred_lang" name="preferred_lang">
                  <?php foreach ($supportedLanguages as $langCode => $langLabel): ?>
                    <option value="<?= h($langCode) ?>" <?= $preferredLang === $langCode ? 'selected' : '' ?>>
                      <?= h($langLabel) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field full">
                <label><?= h(t('Preferred Time Slot *')) ?></label>
                <div class="slot-grid">
                  <?php foreach ($timeSlots as $slot): ?>
                    <label class="slot-option">
                      <input type="radio" name="preferred_time" value="<?= h($slot) ?>" <?= $preferredTime === $slot ? 'checked' : '' ?> />
                      <span><?= h($slot) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="form-field full">
                <label for="notes"><?= h(t('Comfort Requests or Notes (Optional)')) ?></label>
                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Tell us about tooth sensitivity, anxiety preferences, insurance provider, or anything else we should know..."><?= h((string) ($_POST['notes'] ?? '')) ?></textarea>
              </div>

              <div class="form-field full">
                <button type="submit" class="btn btn-primary btn-full"><?= h(t('Request Appointment')) ?></button>
              </div>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <!-- Sidebar Help & Hours -->
    <aside style="display:grid; gap:1.25rem;">
      <div class="card-panel">
        <span class="eyebrow"><?= h(t('Need Urgent Relief?')) ?></span>
        <h3><?= h(t('Same-Day Emergency Care')) ?></h3>
        <p>Experiencing sudden tooth pain, swelling, or a broken tooth? Call our direct emergency line for same-day triage.</p>
        <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['emergency_phone'])) ?>" class="btn btn-gold btn-full">
          <?= h(t('Call')) ?> <?= h($clinic['emergency_phone']) ?>
        </a>
      </div>

      <div class="card-panel">
        <h3><?= h(t('What to Bring')) ?></h3>
        <ul class="service-highlights" style="margin-bottom:0;">
          <li>Photo ID and dental insurance card (if insured)</li>
          <li>List of current medications or allergies</li>
          <li>Recent X-rays (or we can request them for you)</li>
        </ul>
      </div>

      <div class="card-panel">
        <h3><?= h(t('Clinic Hours')) ?></h3>
        <ul class="footer-hours" style="color: var(--ink);">
          <?php foreach ($clinic['hours'] as $row): ?>
            <li><span><?= h($row['days']) ?></span><strong><?= h($row['time']) ?></strong></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
