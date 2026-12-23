  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a href="index.php" class="brand brand-light">
            <span class="brand-mark" aria-hidden="true">
              <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="36" height="36" rx="10" fill="#1E5B5C"/>
                <path d="M12.2 10.5C9.9 10.5 8.5 12.4 8.8 15.2C9.2 18.9 11 25.5 13.4 25.5C15 25.5 15.5 21.8 18 21.8C20.5 21.8 21 25.5 22.6 25.5C25 25.5 26.8 18.9 27.2 15.2C27.5 12.4 26.1 10.5 23.8 10.5C21.6 10.5 20.1 11.7 18 11.7C15.9 11.7 14.4 10.5 12.2 10.5Z" stroke="#FBF9F5" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="26.5" cy="9.5" r="2.2" fill="#C89F65"/>
              </svg>
            </span>
            <span class="brand-text">
              <strong>Dr. Ketan's</strong>
              <small>Advanced Dental Clinic</small>
            </span>
          </a>
          <p class="footer-desc">
            <?= h(t($clinic['tagline'])) ?>. Combining gentle human hospitality with 3D digital precision for lifelong oral wellness.
          </p>
          <div class="footer-badges">
            <span>ADA Member</span>
            <span>Invisalign® Provider</span>
            <span>3D CBCT Guided</span>
          </div>
        </div>

        <div>
          <h3 class="footer-heading"><?= h(t('Explore')) ?></h3>
          <ul class="footer-links">
            <li><a href="index.php"><?= h(t('Home')) ?></a></li>
            <li><a href="services.php"><?= h(t('Dental Services')) ?></a></li>
            <li><a href="doctors.php"><?= h(t('Meet Our Dentists')) ?></a></li>
            <li><a href="about.php"><?= h(t('Technology & Comfort')) ?></a></li>
            <li><a href="book.php"><?= h(t('Book an Appointment')) ?></a></li>
            <li><a href="contact.php"><?= h(t('Contact & Directions')) ?></a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading"><?= h(t('Treatments')) ?></h3>
          <ul class="footer-links">
            <li><a href="book.php?service=Comprehensive+Exam+%26+Airflow+Cleaning"><?= h(t('Airflow Hygiene & Exams')) ?></a></li>
            <li><a href="book.php?service=Root+Canal+Treatment+%28Single-Sitting+RCT%29">Root Canal Treatment</a></li>
            <li><a href="book.php?service=Braces+%26+Clear+Aligner+Therapy"><?= h(t('Clear Aligners')) ?></a></li>
            <li><a href="book.php?service=3D-Guided+Dental+Implants"><?= h(t('3D Dental Implants')) ?></a></li>
            <li><a href="book.php?service=Tooth+Extraction+%26+Wisdom+Tooth+Disimpaction"><?= h(t('Same-Day Emergencies')) ?></a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading"><?= h(t('Clinic Hours & Visit')) ?></h3>
          <ul class="footer-hours">
            <?php foreach ($clinic['hours'] as $row): ?>
              <li><span><?= h($row['days']) ?></span><strong><?= h($row['time']) ?></strong></li>
            <?php endforeach; ?>
          </ul>
          <div class="footer-contact-box">
            <p><?= h($clinic['address']) ?>, <?= h($clinic['city_state']) ?></p>
            <p><?= h(t('Front Desk:')) ?> <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>"><?= h($clinic['phone']) ?></a></p>
            <p><?= h(t('Email:')) ?> <a href="mailto:<?= h($clinic['email']) ?>"><?= h($clinic['email']) ?></a></p>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= h($clinic['name']) ?>. <?= h(t('All rights reserved.')) ?></p>
        <div class="footer-bottom-links">
          <a href="book.php"><?= h(t('Patient Booking')) ?></a>
          <a href="admin.php"><?= h(t('Staff Portal')) ?></a>
        </div>
      </div>
    </div>
  </footer>

  <?php if (($activePage ?? '') !== 'admin'): ?>
    <!-- Sticky Mobile Bottom Action Bar -->
    <nav class="mobile-bottom-bar no-print" aria-label="Quick Mobile Actions">
      <a href="index.php" class="mobile-bottom-item <?= nav_active('home', $activePage ?? '') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"/></svg>
        <span><?= h(t('Home')) ?></span>
      </a>
      <a href="services.php" class="mobile-bottom-item <?= nav_active('services', $activePage ?? '') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M8 10h8M8 14h5"/></svg>
        <span><?= h(t('Services')) ?></span>
      </a>
      <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="mobile-bottom-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        <span><?= h(t('Call')) ?></span>
      </a>
      <a href="book.php" class="mobile-bottom-item is-cta <?= nav_active('book', $activePage ?? '') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        <span><?= h(t('Book')) ?></span>
      </a>
    </nav>
  <?php endif; ?>

  <script src="assets/js/main.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/js/main.js') ?: '1' ?>"></script>
</body>
</html>
