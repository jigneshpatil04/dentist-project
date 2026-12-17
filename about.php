<?php
$pageTitle = 'Our Clinic & Technology';
$activePage = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= h(t('The Clinic Experience')) ?></span>
    <h1><?= h(t('Hospital-grade sterilization wrapped in a calm sanctuary.')) ?></h1>
    <p>Every detail—from our acoustic ceiling baffles and aromatherapy to low-dose 3D scanners—was crafted to eliminate dental anxiety.</p>
  </div>
</section>

<section class="section">
  <div class="container split-grid">
    <div>
      <span class="eyebrow"><?= h(t('Our Philosophy')) ?></span>
      <h2><?= h(t('Conservative care built to preserve natural enamel.')) ?></h2>
      <p>
        We believe great dentistry is never rushed or aggressive. Before recommending any procedure, we show you high-definition intraoral photos of your teeth on chairside screens so you understand your health clearly and choose with confidence.
      </p>
      <p>
        Our clinic uses strictly biocompatible, BPA-free and mercury-free materials, paired with medical-grade HEPA air filtration in every suite.
      </p>
      <div class="hero-actions" style="margin-bottom:0;">
        <a href="book.php" class="btn btn-primary"><?= h(t('Book Your First Visit')) ?></a>
        <a href="doctors.php" class="btn btn-outline"><?= h(t('Meet the Team')) ?></a>
      </div>
    </div>
    <div class="photo-card">
      <img src="assets/images/treatment-suite.jpg" alt="Modern sunlit dental treatment suite at Dr. Ketan's Advanced Dental Clinic" />
    </div>
  </div>
</section>

<section class="section section-soft">
  <div class="container">
    <div class="section-header">
      <span class="eyebrow"><?= h(t('Patient Comfort Menu')) ?></span>
      <h2><?= h(t('Complimentary amenities at every appointment.')) ?></h2>
    </div>
    <div class="feature-grid feature-grid-3">
      <div class="feature-box">
        <h3>Noise-Canceling Audio</h3>
        <p style="margin:0;">Bose headphones with calming soundscapes or your favorite streaming playlist.</p>
      </div>
      <div class="feature-box">
        <h3>Warm Lavender Towels</h3>
        <p style="margin:0;">Refresh after your visit with heated essential-oil towels and organic lip balm.</p>
      </div>
      <div class="feature-box">
        <h3>Ceiling Cinema Screens</h3>
        <p style="margin:0;">Watch Netflix, nature documentaries, or calming visuals while reclined.</p>
      </div>
      <div class="feature-box">
        <h3>3D CBCT & iTero Scans</h3>
        <p style="margin:0;">Ultra-low radiation imaging and digital impressions with zero gagging putty.</p>
      </div>
      <div class="feature-box">
        <h3>Swiss Airflow Hygiene</h3>
        <p style="margin:0;">Warm erythritol mist cleans gently around sensitive gums, veneers, and implants.</p>
      </div>
      <div class="feature-box">
        <h3>Sedation Options</h3>
        <p style="margin:0;">Nitrous oxide and oral conscious sedation for complete peace of mind.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
