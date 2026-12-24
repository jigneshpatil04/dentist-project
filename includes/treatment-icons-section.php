<?php
/**
 * 12-Card Dental Specialty Treatments Showcase Grid (6x2 Desktop, 3x4 Tablet, 2x6 Mobile)
 */
$treatmentCards = function_exists('get_specialty_treatment_cards') ? get_specialty_treatment_cards() : [];

if (!function_exists('render_treatment_card_svg')) {
    function render_treatment_card_svg(string $id): string
    {
        return match ($id) {
            'braces' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="6" y="15" width="10" height="17" rx="4"/>
                <rect x="19" y="15" width="10" height="17" rx="4"/>
                <rect x="32" y="15" width="10" height="17" rx="4"/>
                <line x1="4" y1="23.5" x2="44" y2="23.5"/>
                <rect x="9.5" y="21.5" width="3" height="4" rx="0.6" fill="currentColor" stroke="none"/>
                <rect x="22.5" y="21.5" width="3" height="4" rx="0.6" fill="currentColor" stroke="none"/>
                <rect x="35.5" y="21.5" width="3" height="4" rx="0.6" fill="currentColor" stroke="none"/>
            </svg>',
            'ulcers' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22c0-7.5 5.4-13 12-13s12 5.5 12 13c0 7-4.5 15-12 15S12 29 12 22z"/>
                <path d="M16 20c2.2-2.8 4.8-3.8 8-3.8s5.8 1 8 3.8"/>
                <path d="M17 24c1.2 6.8 3.8 10 7 10s5.8-3.2 7-10"/>
                <line x1="24" y1="22" x2="24" y2="29"/>
                <circle cx="20.5" cy="27" r="1" fill="currentColor" stroke="none"/>
            </svg>',
            'implant' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15.5 11.5c0-2.5 2.1-4.5 4.6-4.5 1.7 0 2.9.8 3.9.8s2.2-.8 3.9-.8c2.5 0 4.6 2 4.6 4.5 0 3.2-1.4 7.5-3.2 8.8H18.7c-1.8-1.3-3.2-5.6-3.2-8.8z"/>
                <line x1="19" y1="24" x2="29" y2="24"/>
                <path d="M20.5 24v12.5c0 2.2 1.6 4 3.5 4s3.5-1.8 3.5-4V24"/>
                <line x1="19.5" y1="28.5" x2="28.5" y2="27.2"/>
                <line x1="19.5" y1="32.5" x2="28.5" y2="31.2"/>
                <line x1="20.2" y1="36.2" x2="27.8" y2="35.1"/>
            </svg>',
            'aligners' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="16" y1="11" x2="32" y2="11"/>
                <line x1="16" y1="9" x2="16" y2="13"/>
                <line x1="32" y1="9" x2="32" y2="13"/>
                <rect x="8" y="27" width="32" height="7" rx="3.5" fill="#e9eef5"/>
                <path d="M12 27v-5c0-2 1.6-3.5 3.6-3.5h1.2c2 0 3.6 1.5 3.6 3.5v5"/>
                <path d="M20.4 27v-5c0-2 1.6-3.5 3.6-3.5s3.6 1.5 3.6 3.5v5"/>
                <path d="M27.6 27v-5c0-2 1.6-3.5 3.6-3.5h1.2c2 0 3.6 1.5 3.6 3.5v5"/>
            </svg>',
            'kids' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="24" cy="24" r="14"/>
                <path d="M11.5 18.5c3.5 3.5 8 5.2 13 5.2 4.5 0 8.5-1.5 11.8-4.5"/>
                <path d="M16.5 27.5c2 3.8 5.2 5.5 7.5 5.5s5.5-1.7 7.5-5.5z"/>
                <line x1="21.5" y1="27.5" x2="21.5" y2="31"/>
                <line x1="26.5" y1="27.5" x2="26.5" y2="31"/>
            </svg>',
            'laser' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M31 9l6 6-4.5 4.5-6-6z"/>
                <line x1="29" y1="16.5" x2="25" y2="20.5"/>
                <path d="M12.5 25c0-3.2 2.6-5.5 5.5-5.5 1.8 0 3 .8 4 .8s2.2-.8 4-.8c2.9 0 5.5 2.3 5.5 5.5v4.5h-19V25z"/>
                <rect x="9.5" y="29.5" width="25" height="7" rx="3.5"/>
            </svg>',
            'rct' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="22" y="7" width="4" height="5" rx="1"/>
                <line x1="24" y1="12" x2="24" y2="24"/>
                <path d="M14 19.5c0-3.6 2.7-6 5.8-6 1.8 0 3 .9 4.2.9s2.4-.9 4.2-.9c3.1 0 5.8 2.4 5.8 6 0 4.6-2 8.2-3 12.2-.6 2.5-1.1 6.3-2.9 6.3-1.5 0-2-3.4-4.1-3.4s-2.6 3.4-4.1 3.4c-1.8 0-2.3-3.8-2.9-6.3-1-4-3-7.6-3-12.2z"/>
            </svg>',
            'crowns' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14.5 17.5c0-4.2 2.7-7 5.8-7 1.7 0 2.7.9 3.7.9s2-.9 3.7-.9c3.1 0 5.8 2.8 5.8 7 0 2.8-.6 5-1.3 6.5H15.8c-.7-1.5-1.3-3.7-1.3-6.5z" fill="#dff0f7"/>
                <path d="M15.8 24c.6 2.5 1.4 4.8 1.9 7.8.5 2.6 1 6.2 2.7 6.2 1.4 0 1.9-3.3 3.6-3.3s2.2 3.3 3.6 3.3c1.7 0 2.2-3.6 2.7-6.2.5-3 1.3-5.3 1.9-7.8"/>
            </svg>',
            'fillings' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 11c1.8-1 4.2-1.4 6-1.4s4.2.4 6 1.4c.5 1.8-1.4 3.6-6 3.6s-6.5-1.8-6-3.6z" fill="#eef5f4"/>
                <path d="M14 20.5c0-3.5 2.6-5.8 5.5-5.8 1.6 0 2.8 2.4 4.5 2.4s2.9-2.4 4.5-2.4c2.9 0 5.5 2.3 5.5 5.8 0 4.6-2 8.2-3 12.2-.6 2.5-1.1 6.3-2.9 6.3-1.5 0-2-3.4-4.1-3.4s-2.6 3.4-4.1 3.4c-1.8 0-2.3-3.8-2.9-6.3-1-4-3-7.6-3-12.2z"/>
            </svg>',
            'wisdom' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M8.5 18.5c0-2.8 1.8-4.8 4-4.8 1.2 0 2 .6 2.8.6s1.6-.6 2.8-.6c2.2 0 4 2 4 4.8 0 3.6-1.4 6.5-2.1 9.6-.5 2.1-.9 5.2-2.2 5.2-1 0-1.4-2.8-2.5-2.8s-1.5 2.8-2.5 2.8c-1.3 0-1.7-3.1-2.2-5.2-.7-3.1-2.1-6-2.1-9.6z"/>
                <path d="M25.9 18.5c0-2.8 1.8-4.8 4-4.8 1.2 0 2 .6 2.8.6s1.6-.6 2.8-.6c2.2 0 4 2 4 4.8 0 3.6-1.4 6.5-2.1 9.6-.5 2.1-.9 5.2-2.2 5.2-1 0-1.4-2.8-2.5-2.8s-1.5 2.8-2.5 2.8c-1.3 0-1.7-3.1-2.2-5.2-.7-3.1-2.1-6-2.1-9.6z"/>
            </svg>',
            'dentures' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="24" y1="8" x2="24" y2="12"/>
                <line x1="16.5" y1="10.5" x2="18.5" y2="13.8"/>
                <line x1="31.5" y1="10.5" x2="29.5" y2="13.8"/>
                <path d="M13 24c0-3.2 2.4-6 5.5-6 2 0 3.4 1.2 5.5 1.2S27.5 18 29.5 18c3.1 0 5.5 2.8 5.5 6v4H13v-4z" stroke-dasharray="2.5 2.5"/>
                <rect x="10.5" y="28" width="27" height="8" rx="4"/>
            </svg>',
            'gum' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14.5 24.5v-5.8c0-3.2 2.5-5.7 5.5-5.7 1.6 0 2.7.9 4 .9s2.4-.9 4-.9c3 0 5.5 2.5 5.5 5.7v5.8"/>
                <path d="M9.5 26.5c0-2.1 1.7-3.8 3.8-3.8 2.4 0 3.6 1.5 5.7 1.5 2 0 3.2-1.2 5-1.2s3 1.2 5 1.2c2.1 0 3.3-1.5 5.7-1.5 2.1 0 3.8 1.7 3.8 3.8v1.7c0 3.2-2.6 5.8-5.8 5.8H15.3c-3.2 0-5.8-2.6-5.8-5.8v-1.7z"/>
            </svg>',
            default => '',
        };
    }
}
?>
<section class="treatment-icons-section" aria-label="Dental Specialities">
  <div class="container">
    <div class="treatment-icons-grid">
      <?php foreach ($treatmentCards as $card): ?>
        <a href="<?= h($card['href']) ?>" class="treatment-icon-card">
          <?= render_treatment_card_svg($card['id']) ?>
          <span><?= h(t($card['title'])) ?></span>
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
