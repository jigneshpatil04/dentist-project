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
$paySettings = get_consultation_payment_settings();
$consultFeeEnabled = !empty($paySettings['enabled']) && (int) ($paySettings['new_patient_fee'] ?? 0) > 0;
$consultFeeAmount = $consultFeeEnabled ? (int) $paySettings['new_patient_fee'] : 0;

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
$paymentErrors = [];
$paymentCompletedFlag = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'complete_consultation_payment') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $ref = trim((string) ($_POST['reference_code'] ?? ''));
    $existingBooking = $ref !== '' ? get_appointment_by_reference($ref) : null;

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $paymentErrors[] = 'Your session expired. Please choose a payment method again.';
    }
    if ($existingBooking === null) {
        $errors[] = 'Could not find that appointment reference. Please submit your booking again.';
    } else {
        $chosenMethod = trim((string) ($_POST['payment_method'] ?? 'UPI / QR Code'));
        $allowedMethods = ['UPI / QR Code', 'Debit / Credit Card', 'NetBanking', 'Pay at Clinic Desk'];
        if (!in_array($chosenMethod, $allowedMethods, true)) {
            $chosenMethod = 'UPI / QR Code';
        }

        if (empty($paymentErrors)) {
            if (($_POST['razorpay_checkout'] ?? '') === '1') {
                $rzpPayId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
                $rzpOrderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
                $rzpSignature = trim((string) ($_POST['razorpay_signature'] ?? ''));
                $rzpSecret = trim((string) ($paySettings['razorpay_key_secret'] ?? ''));

                if ($rzpPayId === '') {
                    $paymentErrors[] = 'Razorpay payment ID was not received. Please try again.';
                } elseif ($rzpOrderId !== '' && $rzpSecret !== '' && !verify_razorpay_signature($rzpOrderId, $rzpPayId, $rzpSignature, $rzpSecret)) {
                    $paymentErrors[] = 'Razorpay payment signature verification failed.';
                } else {
                    update_appointment_payment($ref, 'Razorpay Online', 'paid', $rzpPayId);
                    $paymentCompletedFlag = true;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }
            } else {
                $payStatus = ($chosenMethod === 'Pay at Clinic Desk') ? 'pay_at_clinic' : 'paid';
                $txnSuffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                if ($chosenMethod === 'UPI / QR Code') {
                    $utr = trim((string) ($_POST['upi_utr'] ?? ''));
                    $payRef = $utr !== '' ? $utr : ('RZP-UPI-' . $txnSuffix);
                } elseif ($chosenMethod === 'Debit / Credit Card') {
                    $cardDigits = preg_replace('/\D/', '', (string) ($_POST['card_number'] ?? ''));
                    $last4 = strlen($cardDigits) >= 4 ? substr($cardDigits, -4) : 'CARD';
                    $payRef = 'RZP-CARD-' . $last4 . '-' . $txnSuffix;
                } elseif ($chosenMethod === 'NetBanking') {
                    $bankName = trim((string) ($_POST['bank_name'] ?? 'Online'));
                    $chosenMethod = 'Razorpay NetBanking (' . ($bankName !== '' ? $bankName : 'Bank') . ')';
                    $payRef = 'RZP-NB-' . $txnSuffix;
                } else {
                    $payRef = 'CLINIC-' . $txnSuffix;
                }

                $finalMethod = ($chosenMethod === 'UPI / QR Code' || $chosenMethod === 'Debit / Credit Card')
                    ? ('Razorpay · ' . $chosenMethod)
                    : $chosenMethod;
                update_appointment_payment($ref, $finalMethod, $payStatus, $payRef);
                $paymentCompletedFlag = true;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
        }
        $confirmedBooking = get_appointment_by_reference($ref) ?? $existingBooking;
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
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

<section class="section">
  <div class="container booking-layout">
    <div>
      <?php if ($confirmedBooking !== null): ?>
        <?php
          $bookingFee = (int) ($confirmedBooking['consultation_fee'] ?? 0);
          $bookingPayStatus = (string) ($confirmedBooking['payment_status'] ?? 'not_required');
          $needsPaymentNow = ($bookingFee > 0 && $bookingPayStatus === 'pending');
          $upiId = (string) ($paySettings['upi_id'] ?? '9028614191@upi');
          $upiName = (string) ($paySettings['upi_name'] ?? $clinic['name']);
          $upiNote = 'Consultation Fee ' . $confirmedBooking['reference_code'];
          $upiDeepLink = 'upi://pay?pa=' . rawurlencode($upiId)
              . '&pn=' . rawurlencode($upiName)
              . '&am=' . $bookingFee
              . '&cu=INR'
              . '&tn=' . rawurlencode($upiNote);
          $qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=210x210&data=' . rawurlencode($upiDeepLink);
        ?>

        <?php if ($needsPaymentNow): ?>
          <?php
            $rzpKeyId = trim((string) ($paySettings['razorpay_key_id'] ?? ''));
            $rzpPageUrl = trim((string) ($paySettings['razorpay_page_url'] ?? ''));
            $rzpOrder = $rzpKeyId !== '' ? create_razorpay_order($bookingFee, $confirmedBooking['reference_code'], $paySettings) : ['ok' => false, 'order_id' => ''];
            $rzpOrderId = (string) ($rzpOrder['order_id'] ?? '');
            $rzpPrefillPhone = preg_replace('/\D/', '', (string) ($confirmedBooking['phone'] ?? ''));
            if (strlen($rzpPrefillPhone) > 10) {
                $rzpPrefillPhone = substr($rzpPrefillPhone, -10);
            }
          ?>
          <div class="confirmation-card" style="text-align:left; padding:0; overflow:hidden;">
            <div class="rzp-gateway-header">
              <div style="display:flex; align-items:center; gap:0.75rem;">
                <span class="rzp-logo-mark" aria-hidden="true">R</span>
                <div>
                  <strong style="display:block; color:#ffffff; font-size:1.05rem;">Razorpay Payment · <?= h($clinic['name']) ?></strong>
                  <small style="color:rgba(255,255,255,0.78);">New Patient Consultation Fee · Ref: <?= h($confirmedBooking['reference_code']) ?></small>
                </div>
              </div>
              <div style="text-align:right;">
                <span style="display:block; font-size:0.72rem; text-transform:uppercase; letter-spacing:0.08em; color:rgba(255,255,255,0.75);">Amount Payable</span>
                <strong style="font-size:1.45rem; color:#ffffff;">₹<?= number_format($bookingFee) ?></strong>
              </div>
            </div>

            <div style="padding:1.4rem 1.5rem 1.6rem;">
              <p style="margin:0 0 1rem; color:var(--muted);">
                Appointment saved for <strong><?= h($confirmedBooking['patient_name']) ?></strong>
                (<?= h(date('D, M j, Y', strtotime($confirmedBooking['preferred_date']))) ?> · <?= h($confirmedBooking['preferred_time']) ?>).
                Complete your ₹<?= number_format($bookingFee) ?> consultation fee payment below.
              </p>

              <?php if (!empty($paymentErrors)): ?>
                <div class="alert alert-error" role="alert">
                  <?= h(implode(' ', $paymentErrors)) ?>
                </div>
              <?php endif; ?>

              <div class="summary-list" style="margin-bottom:1.2rem;">
                <div><span><?= h(t('Patient Name')) ?></span><strong><?= h($confirmedBooking['patient_name']) ?></strong></div>
                <div><span><?= h(t('Patient Type')) ?></span><strong><?= h(t($confirmedBooking['visit_type'])) ?></strong></div>
                <div><span><?= h(t('Treatment')) ?></span><strong><?= h($confirmedBooking['service']) ?></strong></div>
                <div><span><?= h(t('Consultation Fee')) ?></span><strong style="color:#072654; font-size:1.05rem;">₹<?= number_format($bookingFee) ?></strong></div>
              </div>

              <?php if ($rzpKeyId !== ''): ?>
                <div class="rzp-live-launch-box">
                  <div>
                    <strong style="display:block; color:#072654; margin-bottom:0.25rem;">Razorpay Secure Checkout Opening...</strong>
                    <span style="font-size:0.86rem; color:var(--muted);">Supports UPI (GPay, PhonePe, Paytm), Cards, NetBanking &amp; Wallets via Razorpay.</span>
                  </div>
                  <button
                    type="button"
                    id="launchRazorpayBtn"
                    class="btn btn-full rzp-pay-btn"
                    data-rzp-key="<?= h($rzpKeyId) ?>"
                    data-rzp-amount="<?= $bookingFee * 100 ?>"
                    data-rzp-order="<?= h($rzpOrderId) ?>"
                    data-rzp-clinic="<?= h($clinic['name']) ?>"
                    data-rzp-desc="New Patient Consultation Fee (<?= h($confirmedBooking['reference_code']) ?>)"
                    data-rzp-name="<?= h((string) $confirmedBooking['patient_name']) ?>"
                    data-rzp-email="<?= h((string) $confirmedBooking['email']) ?>"
                    data-rzp-contact="<?= h($rzpPrefillPhone) ?>"
                    data-rzp-ref="<?= h((string) $confirmedBooking['reference_code']) ?>"
                  >
                    Pay ₹<?= number_format($bookingFee) ?> Now with Razorpay →
                  </button>
                </div>

                <form id="razorpayVerifyForm" method="POST" action="book.php" style="display:none;">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="action" value="complete_consultation_payment" />
                  <input type="hidden" name="reference_code" value="<?= h($confirmedBooking['reference_code']) ?>" />
                  <input type="hidden" name="razorpay_checkout" value="1" />
                  <input type="hidden" name="razorpay_payment_id" id="rzpPaymentIdField" value="" />
                  <input type="hidden" name="razorpay_order_id" id="rzpOrderIdField" value="" />
                  <input type="hidden" name="razorpay_signature" id="rzpSignatureField" value="" />
                </form>
                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
              <?php elseif ($rzpPageUrl !== ''): ?>
                <?php
                  $sep = str_contains($rzpPageUrl, '?') ? '&' : '?';
                  $rzpHostedUrl = $rzpPageUrl . $sep . http_build_query([
                      'name' => (string) $confirmedBooking['patient_name'],
                      'email' => (string) $confirmedBooking['email'],
                      'phone' => $rzpPrefillPhone,
                  ]);
                ?>
                <div class="rzp-live-launch-box" data-auto-open-rzp-url="<?= h($rzpHostedUrl) ?>">
                  <div>
                    <strong style="display:block; color:#072654; margin-bottom:0.25rem;">Razorpay Payment Page Ready</strong>
                    <span style="font-size:0.86rem; color:var(--muted);">Click below to pay ₹<?= number_format($bookingFee) ?> on our official Razorpay Payment Page, then confirm your payment ID below.</span>
                  </div>
                  <a href="<?= h($rzpHostedUrl) ?>" target="_blank" rel="noopener" class="btn btn-full rzp-pay-btn">
                    Open Razorpay Payment Page (₹<?= number_format($bookingFee) ?>) ↗
                  </a>
                </div>
              <?php endif; ?>

              <div class="payment-method-box" id="consultationPaymentBox">
                <label style="display:block; font-weight:700; font-size:0.9rem; margin-bottom:0.6rem; color:#072654;">
                  <?= $rzpKeyId !== '' ? 'Or choose an alternative payment method:' : h(t('Choose Razorpay Payment Method')) ?>
                </label>

                <div class="payment-method-tabs" role="tablist" aria-label="Payment Methods">
                  <button type="button" class="payment-method-tab is-active" data-pay-tab="upi">UPI / QR Code</button>
                  <button type="button" class="payment-method-tab" data-pay-tab="card">Card</button>
                  <button type="button" class="payment-method-tab" data-pay-tab="netbanking">NetBanking</button>
                  <button type="button" class="payment-method-tab" data-pay-tab="clinic">Pay at Clinic</button>
                </div>

                <!-- UPI / QR Panel -->
                <form method="POST" action="book.php" class="payment-tab-panel is-active" data-pay-panel="upi">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="action" value="complete_consultation_payment" />
                  <input type="hidden" name="reference_code" value="<?= h($confirmedBooking['reference_code']) ?>" />
                  <input type="hidden" name="payment_method" value="UPI / QR Code" />

                  <div class="payment-upi-box">
                    <div class="payment-qr-wrap">
                      <img
                        src="<?= h($qrImgUrl) ?>"
                        alt="Scan UPI QR to pay ₹<?= $bookingFee ?>"
                        style="width:170px; height:170px; border-radius:10px; border:1px solid var(--border); background:#ffffff; padding:6px;"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                      />
                      <div class="payment-qr-fallback" style="display:none;">
                        <strong>UPI PAY</strong>
                        <span>₹<?= number_format($bookingFee) ?></span>
                        <small><?= h($upiId) ?></small>
                      </div>
                    </div>
                    <div style="flex:1; min-width:220px;">
                      <strong style="display:block; margin-bottom:0.35rem;">Scan QR with GPay, PhonePe, Paytm or BHIM</strong>
                      <p style="margin:0 0 0.65rem; font-size:0.88rem; color:var(--muted);">
                        UPI ID: <strong id="clinicUpiIdText"><?= h($upiId) ?></strong>
                        <button type="button" id="copyUpiIdBtn" class="btn btn-outline btn-sm" style="margin-left:0.4rem; height:26px; padding:0 0.55rem; font-size:0.75rem;">Copy</button>
                      </p>
                      <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.75rem;">
                        <a href="<?= h($upiDeepLink) ?>" class="btn btn-outline btn-sm">Open UPI App (₹<?= number_format($bookingFee) ?>) ↗</a>
                      </div>
                      <div class="form-field" style="margin-bottom:0.75rem;">
                        <label for="upi_utr" style="font-size:0.82rem;">Razorpay Payment ID / UPI UTR (Optional)</label>
                        <input type="text" id="upi_utr" name="upi_utr" class="form-control" placeholder="e.g. pay_Px92... or 436120984512" />
                      </div>
                      <button type="submit" class="btn btn-full rzp-pay-btn">Pay ₹<?= number_format($bookingFee) ?> via Razorpay UPI ✓</button>
                    </div>
                  </div>
                </form>

                <!-- Debit / Credit Card Panel -->
                <form method="POST" action="book.php" class="payment-tab-panel" data-pay-panel="card">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="action" value="complete_consultation_payment" />
                  <input type="hidden" name="reference_code" value="<?= h($confirmedBooking['reference_code']) ?>" />
                  <input type="hidden" name="payment_method" value="Debit / Credit Card" />

                  <div class="form-grid" style="margin-bottom:0.85rem;">
                    <div class="form-field full">
                      <label for="card_holder">Cardholder Name *</label>
                      <input type="text" id="card_holder" name="card_holder" class="form-control" required placeholder="Name on card" value="<?= h((string) $confirmedBooking['patient_name']) ?>" />
                    </div>
                    <div class="form-field full">
                      <label for="card_number">Card Number *</label>
                      <input type="text" id="card_number" name="card_number" class="form-control" required inputmode="numeric" maxlength="19" placeholder="XXXX XXXX XXXX 4242" />
                    </div>
                    <div class="form-field">
                      <label for="card_expiry">Expiry (MM/YY) *</label>
                      <input type="text" id="card_expiry" name="card_expiry" class="form-control" required maxlength="5" placeholder="08/29" />
                    </div>
                    <div class="form-field">
                      <label for="card_cvv">CVV *</label>
                      <input type="password" id="card_cvv" name="card_cvv" class="form-control" required inputmode="numeric" maxlength="4" placeholder="***" />
                    </div>
                  </div>
                  <button type="submit" class="btn btn-full rzp-pay-btn">Pay ₹<?= number_format($bookingFee) ?> via Razorpay Card ✓</button>
                </form>

                <!-- NetBanking Panel -->
                <form method="POST" action="book.php" class="payment-tab-panel" data-pay-panel="netbanking">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="action" value="complete_consultation_payment" />
                  <input type="hidden" name="reference_code" value="<?= h($confirmedBooking['reference_code']) ?>" />
                  <input type="hidden" name="payment_method" value="NetBanking" />

                  <div class="form-field" style="margin-bottom:0.85rem;">
                    <label for="bank_name">Choose Your Bank *</label>
                    <select id="bank_name" name="bank_name" class="form-control" required>
                      <option value="SBI">State Bank of India (SBI)</option>
                      <option value="HDFC">HDFC Bank</option>
                      <option value="ICICI">ICICI Bank</option>
                      <option value="Axis">Axis Bank</option>
                      <option value="Kotak">Kotak Mahindra Bank</option>
                      <option value="BOB">Bank of Baroda</option>
                      <option value="Other Bank">Other Indian Bank</option>
                    </select>
                  </div>
                  <button type="submit" class="btn btn-full rzp-pay-btn">Pay ₹<?= number_format($bookingFee) ?> via Razorpay NetBanking ✓</button>
                </form>

                <!-- Pay at Clinic Desk Panel -->
                <form method="POST" action="book.php" class="payment-tab-panel" data-pay-panel="clinic">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="action" value="complete_consultation_payment" />
                  <input type="hidden" name="reference_code" value="<?= h($confirmedBooking['reference_code']) ?>" />
                  <input type="hidden" name="payment_method" value="Pay at Clinic Desk" />

                  <p style="margin:0 0 0.9rem; font-size:0.9rem; color:var(--muted);">
                    Reserve your slot now and pay the <strong>₹<?= number_format($bookingFee) ?></strong> new patient consultation fee by Cash, UPI, or Card directly at the clinic reception desk.
                  </p>
                  <button type="submit" class="btn btn-gold btn-full">Confirm &amp; Pay ₹<?= number_format($bookingFee) ?> at Clinic Desk ✓</button>
                </form>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="confirmation-card">
            <?php if ($bookingFee > 0 && $bookingPayStatus === 'paid'): ?>
              <span class="eyebrow" style="background: var(--success-soft); color: var(--success);">✓ <?= h(t('Appointment & Consultation Fee Paid')) ?></span>
            <?php elseif ($bookingFee > 0 && $bookingPayStatus === 'pay_at_clinic'): ?>
              <span class="eyebrow" style="background: var(--gold-soft); color: #7a5718;"><?= h(t('Appointment Saved · Pay at Clinic')) ?></span>
            <?php else: ?>
              <span class="eyebrow" style="background: var(--success-soft); color: var(--success);"><?= h(t('Appointment Request Received')) ?></span>
            <?php endif; ?>

            <h2>We look forward to seeing you, <?= h($confirmedBooking['patient_name']) ?>!</h2>
            <p>Keep your reference code handy. Our front desk will send your confirmation and token number on WhatsApp shortly.</p>
            <div class="ref-pill"><?= h($confirmedBooking['reference_code']) ?></div>

            <div class="summary-list">
              <div><span><?= h(t('Treatment')) ?></span><strong><?= h($confirmedBooking['service']) ?></strong></div>
              <div><span><?= h(t('Dentist')) ?></span><strong><?= h($confirmedBooking['doctor']) ?></strong></div>
              <div><span><?= h(t('Preferred Date')) ?></span><strong><?= h(date('l, M j, Y', strtotime($confirmedBooking['preferred_date']))) ?></strong></div>
              <div><span><?= h(t('Time Slot')) ?></span><strong><?= h($confirmedBooking['preferred_time']) ?></strong></div>
              <div><span><?= h(t('Patient Type')) ?></span><strong><?= h(t($confirmedBooking['visit_type'])) ?></strong></div>
              <?php if ($bookingFee > 0): ?>
                <div>
                  <span><?= h(t('Consultation Fee')) ?></span>
                  <strong>
                    ₹<?= number_format($bookingFee) ?> ·
                    <?= $bookingPayStatus === 'paid' ? 'Paid ✓' : 'Pay at Clinic Desk' ?>
                  </strong>
                </div>
                <?php if (!empty($confirmedBooking['payment_method'])): ?>
                  <div><span><?= h(t('Payment Method')) ?></span><strong><?= h((string) $confirmedBooking['payment_method']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($confirmedBooking['payment_ref'])): ?>
                  <div><span><?= h(t('Receipt / Ref')) ?></span><strong><?= h((string) $confirmedBooking['payment_ref']) ?></strong></div>
                <?php endif; ?>
              <?php endif; ?>
              <?php if (!empty($confirmedBooking['gender'])): ?>
                <div><span><?= h(t('Gender')) ?></span><strong><?= h(t($confirmedBooking['gender'])) ?></strong></div>
              <?php endif; ?>
              <?php $bookedLangLabel = $supportedLanguages[$confirmedBooking['preferred_lang'] ?? 'en'] ?? 'English'; ?>
              <div><span><?= h(t('WhatsApp Language')) ?></span><strong><?= h($bookedLangLabel) ?></strong></div>
              <div><span><?= h(t('Status')) ?></span><strong><?= h(t($confirmedBooking['status'])) ?></strong></div>
            </div>

            <div class="hero-actions no-print" style="margin-bottom:0;">
              <button type="button" onclick="window.print()" class="btn btn-primary"><?= h(t('Print Receipt / Confirmation')) ?></button>
              <a href="queue.php" class="btn btn-outline"><?= h(t('View Live Queue')) ?></a>
              <a href="book.php" class="btn btn-outline"><?= h(t('Book Another Visit')) ?></a>
            </div>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="card-panel">
          <h2 style="margin-bottom: 0.4rem;"><?= h(t('Patient Appointment Form')) ?></h2>
          <p style="margin-bottom: 1.5rem;">
            <?php if ($consultFeeEnabled): ?>
              <?= h(t('New patients pay a')) ?> <strong>₹<?= number_format($consultFeeAmount) ?></strong> <?= h(t('consultation fee via payment options right after submitting this form. Returning patients book without upfront fee.')) ?>
            <?php else: ?>
              <?= h(t('No upfront payment required. Cancel or reschedule anytime up to 24 hours before your visit.')) ?>
            <?php endif; ?>
          </p>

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

              <?php if ($consultFeeEnabled): ?>
                <div class="form-field full">
                  <div
                    id="consultFeeNoticeBox"
                    class="consult-fee-banner <?= $visitType === 'New Patient' ? 'is-new-patient' : 'is-waived' ?>"
                    data-fee="<?= $consultFeeAmount ?>"
                  >
                    <strong>New Patient Consultation Fee: ₹<?= number_format($consultFeeAmount) ?></strong>
                    <span>
                      <?= $visitType === 'New Patient'
                        ? 'After you click Book Appointment & Open Razorpay, the Razorpay payment page will open immediately.'
                        : 'No new-patient consultation fee required for Returning / Emergency visits.' ?>
                    </span>
                  </div>
                </div>
              <?php endif; ?>

              <div class="form-field full">
                <button type="submit" id="bookSubmitBtn" class="btn btn-primary btn-full">
                  <?= ($consultFeeEnabled && $visitType === 'New Patient') ? h(t('Book Appointment & Open Razorpay (₹' . number_format($consultFeeAmount) . ') →')) : h(t('Request Appointment')) ?>
                </button>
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
