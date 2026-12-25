/**
 * Lumina Dental Studio - Interactive UI Scripts
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Navigation Drawer (Right-side slide-over)
  const menuBtn = document.getElementById('mobileMenuBtn');
  const drawer = document.getElementById('mobileDrawer');
  const drawerBackdrop = document.getElementById('mobileDrawerBackdrop');
  const drawerCloseBtn = document.getElementById('mobileDrawerClose');
  if (menuBtn && drawer) {
    let closeTimer = null;

    const openDrawer = () => {
      if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
      }
      drawer.removeAttribute('hidden');
      if (drawerBackdrop) drawerBackdrop.removeAttribute('hidden');
      void drawer.offsetWidth;
      drawer.classList.add('is-open');
      if (drawerBackdrop) drawerBackdrop.classList.add('is-open');
      drawer.setAttribute('aria-hidden', 'false');
      menuBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    };

    const closeDrawer = () => {
      drawer.classList.remove('is-open');
      if (drawerBackdrop) drawerBackdrop.classList.remove('is-open');
      drawer.setAttribute('aria-hidden', 'true');
      menuBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      closeTimer = setTimeout(() => {
        if (!drawer.classList.contains('is-open')) {
          drawer.setAttribute('hidden', '');
          if (drawerBackdrop) drawerBackdrop.setAttribute('hidden', '');
        }
      }, 260);
    };

    menuBtn.addEventListener('click', () => {
      if (drawer.classList.contains('is-open')) {
        closeDrawer();
      } else {
        openDrawer();
      }
    });

    if (drawerCloseBtn) {
      drawerCloseBtn.addEventListener('click', closeDrawer);
    }

    if (drawerBackdrop) {
      drawerBackdrop.addEventListener('click', closeDrawer);
    }

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', closeDrawer);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        closeDrawer();
      }
    });
  }

  // 2. Service Category Filtering
  const filterBtns = document.querySelectorAll('[data-filter-btn]');
  const serviceCards = document.querySelectorAll('[data-service-category]');
  if (filterBtns.length && serviceCards.length) {
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const category = btn.getAttribute('data-filter-btn');
        filterBtns.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');

        serviceCards.forEach((card) => {
          const cardCat = card.getAttribute('data-service-category');
          if (category === 'All' || cardCat === category) {
            card.classList.remove('is-hidden');
          } else {
            card.classList.add('is-hidden');
          }
        });
      });
    });
  }

  // 3. Interactive Smile Goal Advisor (on Homepage)
  const goalRecommendations = {
    checkup: {
      title: 'Comprehensive Exam & Airflow Cleaning',
      desc: 'Best if it has been 6+ months since your last checkup. Includes gentle warm-water biofilm removal, digital low-dose imaging, and an unhurried exam.',
      duration: '45 Minutes',
      price: 'From ₹800',
      doctor: 'Any Available Dentist',
    },
    brighter: {
      title: 'Enamel-Safe Laser Whitening',
      desc: 'Lift years of coffee or tea staining up to 6 shades in one relaxing visit—paired with desensitizing hydroxyapatite mineral protection.',
      duration: '60 Minutes',
      price: 'From ₹6,500',
      doctor: 'Dr. Het M. Shah',
    },
    straighter: {
      title: 'Braces & Clear Aligner Therapy',
      desc: 'Subtle removable aligners or ceramic/metal braces planned with a 3D digital scan—see a simulation of your future smile on your first visit.',
      duration: '6–14 Months',
      price: 'From ₹25,000 (0% EMI)',
      doctor: 'Dr. Jigarsinh D. Solanki',
    },
    pain: {
      title: 'Root Canal Treatment (Single-Sitting RCT)',
      desc: 'Sudden toothache or deep cavity? We hold same-day emergency & pain-free single-sitting RCT slots so you get immediate relief today.',
      duration: '45–60 Minutes',
      price: 'From ₹3,500',
      doctor: 'Any Available Dentist',
    },
  };

  const goalButtons = document.querySelectorAll('[data-goal]');
  const recTitle = document.getElementById('recTitle');
  const recDesc = document.getElementById('recDesc');
  const recDuration = document.getElementById('recDuration');
  const recPrice = document.getElementById('recPrice');
  const recBookLink = document.getElementById('recBookLink');

  if (goalButtons.length && recTitle && recBookLink) {
    goalButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-goal');
        const rec = goalRecommendations[key];
        if (!rec) return;

        goalButtons.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');

        recTitle.textContent = rec.title;
        recDesc.textContent = rec.desc;
        recDuration.textContent = rec.duration;
        recPrice.textContent = rec.price;
        recBookLink.href =
          'book.php?service=' +
          encodeURIComponent(rec.title) +
          '&doctor=' +
          encodeURIComponent(rec.doctor);
      });
    });
  }

  // 4. FAQ Accordion
  const faqTriggers = document.querySelectorAll('.faq-trigger');
  faqTriggers.forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const item = trigger.closest('.faq-item');
      const isOpen = item.classList.contains('is-open');
      document.querySelectorAll('.faq-item.is-open').forEach((openItem) => {
        openItem.classList.remove('is-open');
        const t = openItem.querySelector('.faq-trigger');
        if (t) t.setAttribute('aria-expanded', 'false');
      });
      if (!isOpen) {
        item.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });
  });

  // 5. Default Minimum Date on Appointment Date Picker
  const dateInput = document.getElementById('preferred_date');
  if (dateInput && !dateInput.value) {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const yyyy = tomorrow.getFullYear();
    const mm = String(tomorrow.getMonth() + 1).padStart(2, '0');
    const dd = String(tomorrow.getDate()).padStart(2, '0');
    dateInput.value = `${yyyy}-${mm}-${dd}`;
  }

  // 6. Staff Portal: Background WhatsApp sending & mode-panel auto-expand
  const waModeSelect = document.getElementById('waModeSelect');
  if (waModeSelect) {
    const syncWaPanels = () => {
      const m = waModeSelect.value;
      const map = {
        api_key: document.getElementById('waSectionApiKey'),
        meta_cloud: document.getElementById('waSectionMeta'),
        ultramsg: document.getElementById('waSectionAlt'),
        twilio: document.getElementById('waSectionAlt'),
        local_bridge: document.getElementById('waSectionTunnel'),
      };
      Object.values(map).forEach((el) => { if (el) el.open = false; });
      if (map[m]) map[m].open = true;
    };
    waModeSelect.addEventListener('change', syncWaPanels);
  }

  const waModeContainer = document.querySelector('[data-wa-mode]');
  const activeWaMode = waModeContainer ? waModeContainer.getAttribute('data-wa-mode') : 'local_bridge';
  const isBackgroundWaMode = ['local_bridge', 'api_key', 'ultramsg', 'meta_cloud', 'twilio'].includes(activeWaMode);

  const buildRowWhatsappUrl = (row) => {
    if (!row) return '';
    const phone = row.dataset.phone || '';
    if (!phone) return '';

    const dateVal = row.querySelector('.js-appt-date')?.value || '';
    const timeVal = row.querySelector('.js-appt-time')?.value || '';
    let formattedDate = dateVal;
    if (dateVal) {
      const parsed = new Date(`${dateVal}T00:00:00`);
      if (!Number.isNaN(parsed.getTime())) {
        formattedDate = parsed.toLocaleDateString('en-US', {
          weekday: 'long',
          month: 'short',
          day: 'numeric',
          year: 'numeric',
        });
      }
    }

    const lines = [
      `Hello ${row.dataset.patient || 'Patient'},`,
      '',
      `Your appointment at *${row.dataset.clinicName || "Dr. Ketan's Advanced Dental Clinic"}* is *CONFIRMED*!`,
      '',
      `Treatment: ${row.dataset.service || ''}`,
      `Doctor: ${row.dataset.doctor || ''}`,
      `Date: ${formattedDate}`,
      `Time: ${timeVal}`,
      '',
      `Clinic Address: ${row.dataset.clinicAddress || ''}`,
      `Need to reschedule? Call ${row.dataset.clinicPhone || ''}.`,
      '',
      'We look forward to seeing you!',
    ];

    const encoded = encodeURIComponent(lines.join('\n'));
    if (activeWaMode === 'desktop') {
      return `whatsapp://send?phone=${phone}&text=${encoded}`;
    }
    return `https://web.whatsapp.com/send?phone=${phone}&text=${encoded}`;
  };

  document.querySelectorAll('.js-appt-form').forEach((form) => {
    form.addEventListener('submit', () => {
      // Confirm / Save / WhatsApp actions submit to the server for background sending without opening a new tab.
    });
  });

  document.querySelectorAll('.js-open-wa-link').forEach((link) => {
    link.addEventListener('click', () => {
      const row = link.closest('[data-appt-row]');
      const waUrl = buildRowWhatsappUrl(row);
      if (waUrl) {
        link.href = waUrl;
      }
    });
  });

  // 7. Live QR & Status Auto-Refresh inside WhatsApp Scanner panel
  const waScannerPanel = document.getElementById('waScannerPanel');
  const waLiveBox = document.getElementById('waLiveStatusBox');
  const waTopBadge = document.getElementById('waTopBadge');
  if (waScannerPanel && waLiveBox && activeWaMode === 'local_bridge') {
    let pollTimer = null;
    let pollingActive = false;
    let refreshingQr = false;

    const escWa = (str) =>
      String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const renderLoadingBox = (
      title = 'Starting WhatsApp QR Scanner',
      subtitle = 'Preparing WhatsApp Web link. This usually takes a few seconds.',
      stepLabel = 'Preparing WhatsApp Web link'
    ) => {
      const existingTitle = document.getElementById('waLoadingTitle');
      const existingSub = document.getElementById('waLoadingSubtitle');
      const existingStep = document.getElementById('waLoadingStep');
      if (existingTitle && existingSub && existingStep) {
        existingTitle.textContent = title;
        existingSub.textContent = subtitle;
        existingStep.textContent = stepLabel;
        return;
      }
      waLiveBox.innerHTML = `
        <div style="width:240px; height:240px; border-radius:12px; background:#ffffff; border:1px dashed var(--border); display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:1rem; color:var(--muted); font-size:0.88rem;">
          <div class="wa-spinner" style="width:32px; height:32px; border:3px solid var(--border); border-top-color:var(--primary); border-radius:50%; animation:spin 0.9s linear infinite; margin-bottom:0.75rem;"></div>
          <strong>Loading QR Scanner...</strong>
          <span id="waLoadingStep" style="margin-top:0.25rem; font-size:0.8rem;">${escWa(stepLabel)}</span>
        </div>
        <div style="flex:1; min-width:220px;">
          <strong id="waLoadingTitle" style="display:block; margin-bottom:0.45rem;">${escWa(title)}</strong>
          <p id="waLoadingSubtitle" style="margin:0 0 0.85rem; font-size:0.9rem; color:var(--muted);">${escWa(subtitle)}</p>
          <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Generate Fresh QR</button>
        </div>`;
    };

    const setTopBadge = (connected, phone = '') => {
      const waSidebarBadge = document.getElementById('waSidebarBadge');
      if (waTopBadge) {
        if (connected) {
          waTopBadge.style.background = '#e6f6ec';
          waTopBadge.style.color = '#156e3a';
          waTopBadge.textContent = `WhatsApp: Connected ${phone ? `(+${phone})` : '✓'}`;
        } else {
          waTopBadge.style.background = 'var(--warning-soft)';
          waTopBadge.style.color = 'var(--warning)';
          waTopBadge.textContent = 'WhatsApp: Scan QR to Connect';
        }
      }
      if (waSidebarBadge) {
        if (connected) {
          waSidebarBadge.style.background = '#e6f6ec';
          waSidebarBadge.style.color = '#156e3a';
          waSidebarBadge.textContent = 'WhatsApp Connected';
        } else {
          waSidebarBadge.style.background = 'var(--warning-soft)';
          waSidebarBadge.style.color = 'var(--warning)';
          waSidebarBadge.textContent = 'WhatsApp: Scan QR';
        }
      }
    };

    const scheduleNextPoll = (delayMs = 1000) => {
      if (!pollingActive) return;
      if (pollTimer) clearTimeout(pollTimer);
      pollTimer = setTimeout(pollBridgeStatus, delayMs);
    };

    const startPolling = () => {
      pollingActive = true;
      scheduleNextPoll(150);
    };

    const stopPolling = () => {
      pollingActive = false;
      if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
      }
    };

    const triggerRefreshQr = async () => {
      if (refreshingQr) return;
      refreshingQr = true;
      if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
      }
      renderLoadingBox(
        'Generating Fresh QR Code...',
        'Resetting WhatsApp session and loading a fresh QR code.',
        'Starting fresh session...'
      );
      try {
        await fetch('admin.php?wa_refresh=1', { cache: 'no-store' });
      } catch (_) {
        // ignore
      } finally {
        refreshingQr = false;
        startPolling();
      }
    };

    const triggerLogout = async () => {
      if (refreshingQr) return;
      refreshingQr = true;
      if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
      }
      setTopBadge(false);
      renderLoadingBox(
        'Disconnecting Account...',
        'Clearing session and preparing a fresh QR code.',
        'Disconnecting...'
      );
      try {
        await fetch('admin.php?wa_logout=1', { cache: 'no-store' });
      } catch (_) {
        // ignore
      } finally {
        refreshingQr = false;
        startPolling();
      }
    };

    waLiveBox.addEventListener('click', (e) => {
      if (e.target && e.target.id === 'waRefreshQrBtn') {
        triggerRefreshQr();
      } else if (e.target && e.target.id === 'waLogoutBtn') {
        triggerLogout();
      }
    });

    const pollBridgeStatus = async () => {
      if (!pollingActive || refreshingQr) return;
      try {
        const res = await fetch('admin.php?wa_status=1', { cache: 'no-store' });
        if (!res.ok) {
          scheduleNextPoll(1500);
          return;
        }
        const data = await res.json();

        if (data.status === 'ready') {
          setTopBadge(true, data.phone || '');
          waLiveBox.innerHTML = `
            <div style="flex:1; min-width:240px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
              <div style="color:var(--success); font-weight:600;">
                ✓ Clinic WhatsApp connected${data.phone ? ` (+${escWa(data.phone)})` : ''}. Appointment confirmations are sent automatically.
              </div>
              <button type="button" id="waLogoutBtn" class="btn btn-outline btn-sm">Disconnect / Switch Account</button>
            </div>`;
          stopPolling();
          return;
        }

        setTopBadge(false);

        if (data.startError) {
          waLiveBox.innerHTML = `
            <div style="flex:1; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
              <span style="color:var(--danger); font-size:0.92rem;">${escWa(data.startError)}</span>
              <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Retry Scanner</button>
            </div>`;
          scheduleNextPoll(3000);
          return;
        }

        if (data.running && data.qrDataUrl) {
          const existingImg = document.getElementById('waLiveQrImg');
          if (existingImg) {
            if (existingImg.src !== data.qrDataUrl) {
              existingImg.src = data.qrDataUrl;
            }
          } else {
            waLiveBox.innerHTML = `
              <img id="waLiveQrImg" src="${escWa(data.qrDataUrl)}" alt="Scan WhatsApp QR Code" style="width:240px; height:240px; padding:12px; background:#ffffff; border:1px solid var(--border); border-radius:12px;" />
              <div style="flex:1; min-width:220px;">
                <strong style="display:block; margin-bottom:0.45rem;">Scan with WhatsApp → Linked Devices</strong>
                <ol style="margin:0 0 0.85rem; padding-left:1.2rem; font-size:0.9rem; color:var(--muted); line-height:1.6;">
                  <li>Open <strong>WhatsApp</strong> on your phone</li>
                  <li>Tap <strong>Menu (⋮)</strong> or <strong>Settings</strong> → <strong>Linked Devices</strong></li>
                  <li>Tap <strong>Link a Device</strong> and point your camera at this QR code</li>
                </ol>
                <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Refresh QR Code</button>
              </div>`;
          }
          scheduleNextPoll(1500);
          return;
        }

        if (data.status === 'error' || data.status === 'expired' || data.status === 'disconnected') {
          const errText = data.lastError || 'WhatsApp QR session paused. Click Generate Fresh QR to try again.';
          waLiveBox.innerHTML = `
            <div style="flex:1; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.85rem;">
              <div style="flex:1; min-width:240px;">
                <strong style="display:block; color:var(--danger); margin-bottom:0.25rem;">Could not load QR Code</strong>
                <span style="color:var(--muted); font-size:0.9rem;">${escWa(errText)}</span>
              </div>
              <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
                <button type="button" id="waRefreshQrBtn" class="btn btn-primary btn-sm">Generate Fresh QR</button>
                <form method="POST" action="admin.php" style="margin:0;">
                  <input type="hidden" name="action" value="save_wa_settings" />
                  <input type="hidden" name="return_page" value="scanner" />
                  <input type="hidden" name="wa_mode" value="web" />
                  <button type="submit" class="btn btn-outline btn-sm">Use WhatsApp Web (No QR)</button>
                </form>
              </div>
            </div>`;
          scheduleNextPoll(2500);
          return;
        }

        const secs = Number(data.initializingSeconds || 0);
        const stepText = data.detail || (data.starting ? 'Starting WhatsApp service...' : 'Preparing WhatsApp Web link');
        const subText = secs >= 30
          ? `${stepText} (${secs}s elapsed) — if this stays stuck, click Generate Fresh QR.`
          : `${stepText}${secs > 0 ? ` (${secs}s)` : ''}`;
        renderLoadingBox('Generating Fresh QR Code...', subText, stepText);
        scheduleNextPoll(1000);
      } catch (_) {
        scheduleNextPoll(1200);
      }
    };

    if (!document.getElementById('waLogoutBtn')) {
      startPolling();
    }
  }

  // 8. Digital Prescription PDF Composer Modal
  const rxModal = document.getElementById('rxModal');
  const rxCategories = window.LUMINA_RX_CATEGORIES || {};
  const savedRxMap = window.LUMINA_SAVED_RX || {};

  if (rxModal) {
    const rxRefInput = document.getElementById('rxRefInput');
    const rxSubtitle = document.getElementById('rxPatientSubtitle');
    const rxCategorySelect = document.getElementById('rxCategorySelect');
    const rxDoctorInput = document.getElementById('rxDoctorInput');
    const rxToothNotes = document.getElementById('rxToothNotes');
    const rxFollowUpDate = document.getElementById('rxFollowUpDate');
    const rxInstructions = document.getElementById('rxInstructions');
    const rxMedList = document.getElementById('rxMedicinesList');
    const rxMarkCompleted = document.getElementById('rxMarkCompleted');
    const rxCloseBtn = document.getElementById('rxCloseBtn');
    const rxAddMedBtn = document.getElementById('rxAddMedBtn');
    let nextMedIdx = 0;

    const escapeAttr = (val) =>
      String(val || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const createMedRow = (med = {}) => {
      const idx = nextMedIdx++;
      const checked = med.selected !== false ? 'checked' : '';
      const row = document.createElement('div');
      row.className = 'rx-med-row';
      row.innerHTML = `
        <input type="checkbox" name="med_selected[${idx}]" value="1" ${checked} title="Include medicine in PDF" />
        <input type="text" name="med_name[${idx}]" class="form-control" value="${escapeAttr(med.name)}" placeholder="Medicine name & strength" />
        <input type="text" name="med_dosage[${idx}]" class="form-control rx-field-extra" value="${escapeAttr(med.dosage || '1 Tablet')}" placeholder="Dosage" />
        <input type="text" name="med_timing[${idx}]" class="form-control rx-field-extra" value="${escapeAttr(med.timing || 'Morning & Night (After Meal)')}" placeholder="Timing" />
        <input type="text" name="med_duration[${idx}]" class="form-control rx-field-extra" value="${escapeAttr(med.duration || '5 Days')}" placeholder="Duration" />
        <input type="text" name="med_notes[${idx}]" class="form-control rx-field-extra" value="${escapeAttr(med.notes)}" placeholder="Note (e.g. After food)" />
        <button type="button" class="rx-remove-btn" title="Remove row">×</button>
      `;
      row.querySelector('.rx-remove-btn').addEventListener('click', () => {
        row.remove();
      });
      rxMedList.appendChild(row);
    };

    const loadCategoryMedicines = (catId, overrideMeds = null, overrideAdvice = null) => {
      const cat = rxCategories[catId] || Object.values(rxCategories)[0];
      if (!cat) return;
      rxMedList.innerHTML = '';
      nextMedIdx = 0;
      const meds = Array.isArray(overrideMeds) ? overrideMeds : (cat.medicines || []);
      meds.forEach((m) => createMedRow(m));
      rxInstructions.value = overrideAdvice !== null ? overrideAdvice : (cat.care_advice || '');
    };

    const getTodayIsoDate = () => {
      const now = new Date();
      const yyyy = now.getFullYear();
      const mm = String(now.getMonth() + 1).padStart(2, '0');
      const dd = String(now.getDate()).padStart(2, '0');
      return `${yyyy}-${mm}-${dd}`;
    };

    const openRxModalForRow = (row) => {
      if (!row) return;
      const ref = row.dataset.ref || '';
      const patient = row.dataset.patient || 'Patient';
      const phone = row.dataset.phone ? `+${row.dataset.phone}` : 'No phone';
      const service = row.dataset.service || '';
      const existing = savedRxMap[ref] || null;
      const defaultDoctor = 'Dr.Ketan Chudhari';

      rxRefInput.value = ref;
      rxSubtitle.textContent = `Patient: ${patient} · WhatsApp: ${phone} · Ref: ${ref} · Visit: ${service}`;
      rxDoctorInput.value = (existing && existing.doctor && existing.doctor !== 'Any Available Dentist')
        ? existing.doctor
        : defaultDoctor;
      rxToothNotes.value = (existing && existing.tooth_notes) ? existing.tooth_notes : '';
      rxFollowUpDate.value = (existing && existing.follow_up_date) ? existing.follow_up_date : getTodayIsoDate();
      const rxLangSelect = document.getElementById('rxLangSelect');
      if (rxLangSelect) {
        const rowLang = row.querySelector('.js-appt-lang')?.value || row.dataset.lang || 'en';
        rxLangSelect.value = ['en', 'gu', 'hi', 'mr'].includes(rowLang) ? rowLang : 'en';
      }
      rxMarkCompleted.checked = true;

      const catId = (existing && existing.category_id && rxCategories[existing.category_id])
        ? existing.category_id
        : (row.dataset.defaultCat && rxCategories[row.dataset.defaultCat] ? row.dataset.defaultCat : 'root_canal');
      rxCategorySelect.value = catId;

      if (existing && Array.isArray(existing.medicines) && existing.medicines.length > 0) {
        const savedWithSelected = existing.medicines.map((m) => ({ ...m, selected: true }));
        loadCategoryMedicines(catId, savedWithSelected, existing.instructions || '');
      } else {
        loadCategoryMedicines(catId);
      }

      rxModal.removeAttribute('hidden');
      rxModal.hidden = false;
      rxModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    };

    const closeRxModal = () => {
      rxModal.setAttribute('hidden', '');
      rxModal.hidden = true;
      rxModal.style.display = 'none';
      document.body.style.overflow = '';
    };

    rxCategorySelect.addEventListener('change', () => {
      loadCategoryMedicines(rxCategorySelect.value);
    });

    rxAddMedBtn.addEventListener('click', () => {
      createMedRow({ selected: true, name: '', dosage: '1 Tablet', timing: 'Morning & Night (After Meal)', duration: '5 Days', notes: '' });
    });

    rxCloseBtn.addEventListener('click', closeRxModal);
    rxModal.addEventListener('click', (e) => {
      if (e.target === rxModal) closeRxModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !rxModal.hasAttribute('hidden')) closeRxModal();
    });

    document.addEventListener('click', (e) => {
      const openRowBtn = e.target.closest('.js-open-rx-modal');
      if (openRowBtn) {
        e.preventDefault();
        openRxModalForRow(openRowBtn.closest('[data-appt-row]'));
        return;
      }

      const openRefBtn = e.target.closest('.js-open-rx-by-ref');
      if (openRefBtn) {
        e.preventDefault();
        const ref = openRefBtn.getAttribute('data-ref') || '';
        const rows = document.querySelectorAll('[data-appt-row]');
        const match = Array.from(rows).find((r) => r.dataset.ref === ref);
        if (match) openRxModalForRow(match);
      }
    });
  }

  // 8b. Edit Treatment Category & Preset Medicines Modal
  const catEditModal = document.getElementById('catEditModal');
  if (catEditModal) {
    const catIdInput = document.getElementById('catEditIdInput');
    const catNameInput = document.getElementById('catEditNameInput');
    const catAdviceInput = document.getElementById('catEditAdviceInput');
    const catSubtitle = document.getElementById('catEditSubtitle');
    const catMedList = document.getElementById('catMedicinesList');
    const catAddMedBtn = document.getElementById('catAddMedBtn');
    const catCloseBtn = document.getElementById('catEditCloseBtn');
    const catCancelBtn = document.getElementById('catEditCancelBtn');
    let nextCatMedIdx = 0;

    const escapeCatAttr = (val) =>
      String(val || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const createCatMedRow = (med = {}) => {
      const idx = nextCatMedIdx++;
      const checked = med.selected !== false ? 'checked' : '';
      const row = document.createElement('div');
      row.className = 'rx-med-row';
      row.innerHTML = `
        <input type="checkbox" name="cat_med_selected[${idx}]" value="1" ${checked} title="Pre-select by default in Rx PDF" />
        <input type="text" name="cat_med_name[${idx}]" class="form-control" value="${escapeCatAttr(med.name)}" placeholder="Medicine name & strength" required />
        <input type="text" name="cat_med_dosage[${idx}]" class="form-control rx-field-extra" value="${escapeCatAttr(med.dosage || '1 Tablet')}" placeholder="Dosage" />
        <input type="text" name="cat_med_timing[${idx}]" class="form-control rx-field-extra" value="${escapeCatAttr(med.timing || 'Morning & Night (After Meal)')}" placeholder="Timing" />
        <input type="text" name="cat_med_duration[${idx}]" class="form-control rx-field-extra" value="${escapeCatAttr(med.duration || '5 Days')}" placeholder="Duration" />
        <input type="text" name="cat_med_notes[${idx}]" class="form-control rx-field-extra" value="${escapeCatAttr(med.notes)}" placeholder="Note" />
        <button type="button" class="rx-remove-btn" title="Remove medicine">×</button>
      `;
      row.querySelector('.rx-remove-btn').addEventListener('click', () => {
        row.remove();
      });
      catMedList.appendChild(row);
    };

    const openCatEditModal = (catId) => {
      const cat = rxCategories[catId];
      if (!cat) return;
      catIdInput.value = cat.id || catId;
      catNameInput.value = cat.name || '';
      catAdviceInput.value = cat.care_advice || '';
      catSubtitle.textContent = `Editing preset medicines & post-care instructions for "${cat.name || catId}"`;

      catMedList.innerHTML = '';
      nextCatMedIdx = 0;
      const meds = Array.isArray(cat.medicines) ? cat.medicines : [];
      if (meds.length > 0) {
        meds.forEach((m) => createCatMedRow(m));
      } else {
        createCatMedRow({ selected: true });
      }

      catEditModal.removeAttribute('hidden');
      catEditModal.hidden = false;
      catEditModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    };

    const closeCatEditModal = () => {
      catEditModal.setAttribute('hidden', '');
      catEditModal.hidden = true;
      catEditModal.style.display = 'none';
      document.body.style.overflow = '';
    };

    if (catAddMedBtn) {
      catAddMedBtn.addEventListener('click', () => {
        createCatMedRow({ selected: true, name: '', dosage: '1 Tablet', timing: 'Morning & Night (After Meal)', duration: '5 Days', notes: '' });
      });
    }
    if (catCloseBtn) catCloseBtn.addEventListener('click', closeCatEditModal);
    if (catCancelBtn) catCancelBtn.addEventListener('click', closeCatEditModal);
    catEditModal.addEventListener('click', (e) => {
      if (e.target === catEditModal) closeCatEditModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !catEditModal.hasAttribute('hidden')) closeCatEditModal();
    });

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-edit-category-btn');
      if (btn) {
        e.preventDefault();
        openCatEditModal(btn.getAttribute('data-cat-id') || '');
      }
    });
  }

  // 9. Admin Portal: Status Filter Pills & Live Search
  const filterWrap = document.getElementById('adminStatusFilters');
  const searchInput = document.getElementById('adminApptSearch');
  if (filterWrap || searchInput) {
    let activeStatus = (filterWrap && filterWrap.getAttribute('data-initial-filter')) || 'all';
    const applyApptFilters = () => {
      const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
      document.querySelectorAll('[data-appt-row]').forEach((row) => {
        const st = (row.dataset.status || '').trim();
        const matchStatus = activeStatus === 'all' || st === activeStatus;
        const text = row.textContent.toLowerCase();
        const matchSearch = !q || text.includes(q);
        row.style.display = (matchStatus && matchSearch) ? '' : 'none';
      });
    };

    if (filterWrap) {
      filterWrap.querySelectorAll('[data-status-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeStatus = btn.getAttribute('data-status-filter') || 'all';
          filterWrap.querySelectorAll('.admin-filter-pill').forEach((b) => b.classList.remove('is-active'));
          btn.classList.add('is-active');
          applyApptFilters();
        });
      });
    }

    if (searchInput) {
      searchInput.addEventListener('input', applyApptFilters);
    }

    applyApptFilters();
  }

  // 10. Admin Portal: Active Sidebar Link Highlight
  const sidebarNav = document.getElementById('adminSidebarNav');
  if (sidebarNav) {
    const navLinks = sidebarNav.querySelectorAll('.admin-nav-link');
    navLinks.forEach((link) => {
      link.addEventListener('click', () => {
        if (!link.getAttribute('href')?.startsWith('#')) return;
        navLinks.forEach((l) => l.classList.remove('is-active'));
        link.classList.add('is-active');
      });
    });
  }

  // 11. Specialty Treatment Detail Modal (12 Dental Treatments)
  const treatmentModal = document.getElementById('treatmentDetailModal');
  const treatmentsMap = window.LUMINA_TREATMENTS || null;
  if (treatmentModal && treatmentsMap) {
    const tIcon = document.getElementById('treatmentModalIcon');
    const tCat = document.getElementById('treatmentModalCategory');
    const tTitle = document.getElementById('treatmentModalTitle');
    const tOverview = document.getElementById('treatmentModalOverview');
    const tDuration = document.getElementById('treatmentModalDuration');
    const tRecovery = document.getElementById('treatmentModalRecovery');
    const tFee = document.getElementById('treatmentModalFee');
    const tWhen = document.getElementById('treatmentModalWhen');
    const tProc = document.getElementById('treatmentModalProcedure');
    const tCare = document.getElementById('treatmentModalCare');
    const tBook = document.getElementById('treatmentModalBookBtn');
    const tFull = document.getElementById('treatmentModalFullLink');
    const tClose = document.getElementById('treatmentModalClose');

    const fillList = (ul, items) => {
      if (!ul) return;
      ul.innerHTML = '';
      (Array.isArray(items) ? items : []).forEach((line) => {
        const li = document.createElement('li');
        li.textContent = String(line);
        ul.appendChild(li);
      });
    };

    const openTreatmentModal = (id) => {
      const info = treatmentsMap[id];
      if (!info) return;
      if (tIcon) tIcon.innerHTML = info.svg || '';
      if (tCat) tCat.textContent = info.category || 'Dental Care';
      if (tTitle) tTitle.textContent = info.title || '';
      if (tOverview) tOverview.textContent = info.overview || info.short || '';
      if (tDuration) tDuration.textContent = info.duration || '';
      if (tRecovery) tRecovery.textContent = info.recovery || '';
      if (tFee) tFee.textContent = info.starting_fee || '';
      if (tProc) tProc.textContent = info.procedure || '';
      fillList(tWhen, info.when_needed);
      fillList(tCare, info.care_tips);
      if (tBook) tBook.href = info.book_url || 'book.php';
      if (tFull) tFull.href = info.detail_url || 'treatment.php';

      treatmentModal.removeAttribute('hidden');
      treatmentModal.hidden = false;
      treatmentModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    };

    const closeTreatmentModal = () => {
      treatmentModal.setAttribute('hidden', '');
      treatmentModal.hidden = true;
      treatmentModal.style.display = 'none';
      document.body.style.overflow = '';
    };

    document.querySelectorAll('.js-treatment-card').forEach((card) => {
      card.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return;
        const id = card.getAttribute('data-treatment-id');
        if (id && treatmentsMap[id]) {
          e.preventDefault();
          openTreatmentModal(id);
        }
      });
    });

    if (tClose) tClose.addEventListener('click', closeTreatmentModal);
    treatmentModal.addEventListener('click', (e) => {
      if (e.target === treatmentModal) closeTreatmentModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !treatmentModal.hasAttribute('hidden')) closeTreatmentModal();
    });
  }

  // 12. Public Live Queue Auto-Refresh (every 8 seconds)
  const homeQueueStrip = document.getElementById('homeLiveQueueStrip');
  const publicQueueApp = document.getElementById('publicLiveQueueApp');
  if (homeQueueStrip || publicQueueApp) {
    const qDate = (publicQueueApp?.dataset.queueDate || homeQueueStrip?.dataset.queueDate || '').trim();
    const esc = (s) =>
      String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const refreshLiveQueue = async () => {
      try {
        const url = `queue.php?live=1${qDate ? `&date=${encodeURIComponent(qDate)}` : ''}`;
        const res = await fetch(url, { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();

        const servingLabel = data.now_serving ? `Token #${data.now_serving.token_number}` : '—';
        const nextLabel = data.next_waiting ? `Token #${data.next_waiting.token_number}` : '—';

        const hServing = document.getElementById('homeLqServing');
        const hNext = document.getElementById('homeLqNext');
        const hWait = document.getElementById('homeLqWaitingCount');
        if (hServing) hServing.textContent = servingLabel;
        if (hNext) hNext.textContent = nextLabel;
        if (hWait) hWait.textContent = String(data.waiting_count || 0);

        if (publicQueueApp) {
          const lqServingToken = document.getElementById('lqServingToken');
          const lqServingName = document.getElementById('lqServingName');
          const lqNextToken = document.getElementById('lqNextToken');
          const lqNextName = document.getElementById('lqNextName');
          const lqCounts = document.getElementById('lqCounts');
          const lqList = document.getElementById('lqListContainer');
          const lqTokenCountBadge = document.getElementById('lqTokenCountBadge');

          if (lqServingToken) lqServingToken.textContent = servingLabel;
          if (lqServingName) {
            lqServingName.textContent = data.now_serving
              ? `${data.now_serving.patient_name} · ${data.now_serving.doctor || ''}`
              : 'Waiting for next patient call';
          }
          if (lqNextToken) lqNextToken.textContent = nextLabel;
          if (lqNextName) {
            lqNextName.textContent = data.next_waiting
              ? `${data.next_waiting.patient_name} · ${data.next_waiting.preferred_time || ''}`
              : 'No waiting tokens right now';
          }
          if (lqCounts) lqCounts.textContent = `${data.waiting_count || 0} / ${data.completed_count || 0}`;
          if (lqTokenCountBadge && Array.isArray(data.items)) {
            lqTokenCountBadge.textContent = `${data.items.length} Confirmed Tokens`;
          }

          if (lqList && Array.isArray(data.items)) {
            if (data.items.length === 0) {
              lqList.innerHTML = '<p style="margin:0; padding:1.25rem 0; color:var(--muted); text-align:center;">No confirmed tokens in today\'s queue yet.</p>';
            } else {
              const nextRef = data.next_waiting ? data.next_waiting.reference_code : '';
              lqList.innerHTML = `<div class="queue-list-grid">${data.items
                .map((item) => {
                  const qs = item.queue_status || 'waiting';
                  const isNext = nextRef && item.reference_code === nextRef;
                  const cls = qs === 'serving' ? 'is-serving' : qs === 'done' ? 'is-done' : isNext ? 'is-next' : 'is-waiting';
                  const lbl = qs === 'serving' ? 'Now Serving' : qs === 'done' ? 'Completed' : isNext ? 'Next Up' : 'Waiting';
                  return `
                    <div class="queue-row-card ${cls}">
                      <div class="queue-row-left">
                        <span class="queue-token-pill">Token #${Number(item.token_number)}</span>
                        <div>
                          <strong>${esc(item.patient_name)}</strong>
                          <small>${esc(item.preferred_time)} · ${esc(item.doctor)}</small>
                        </div>
                      </div>
                      <span class="queue-state-badge ${cls}">${lbl}</span>
                    </div>`;
                })
                .join('')}</div>`;
            }
          }
        }
      } catch (_) {}
    };

    setInterval(refreshLiveQueue, 8000);
  }

  // 13. Booking Consultation Fee Notice & Post-Booking Payment Method Tabs
  const visitTypeSelect = document.getElementById('visit_type');
  const consultFeeNotice = document.getElementById('consultFeeNoticeBox');
  const bookSubmitBtn = document.getElementById('bookSubmitBtn');
  if (visitTypeSelect && consultFeeNotice) {
    const feeVal = Number(consultFeeNotice.dataset.fee || 0);
    const feeFormatted = feeVal.toLocaleString('en-IN');
    const syncConsultFeeNotice = () => {
      const isNewPatient = visitTypeSelect.value === 'New Patient' && feeVal > 0;
      consultFeeNotice.classList.toggle('is-new-patient', isNewPatient);
      consultFeeNotice.classList.toggle('is-waived', !isNewPatient);
      const titleEl = consultFeeNotice.querySelector('strong');
      const descEl = consultFeeNotice.querySelector('span');
      if (isNewPatient) {
        if (titleEl) titleEl.textContent = `New Patient Consultation Fee: ₹${feeFormatted}`;
        if (descEl) descEl.textContent = 'After you click Book Appointment & Open Razorpay, the Razorpay payment page will open immediately.';
        if (bookSubmitBtn) bookSubmitBtn.textContent = `Book Appointment & Open Razorpay (₹${feeFormatted}) →`;
      } else {
        if (titleEl) titleEl.textContent = 'Consultation Fee: Waived (₹0)';
        if (descEl) descEl.textContent = 'No new-patient consultation fee required for Returning / Emergency visits.';
        if (bookSubmitBtn) bookSubmitBtn.textContent = 'Request Appointment';
      }
    };
    visitTypeSelect.addEventListener('change', syncConsultFeeNotice);
    syncConsultFeeNotice();
  }

  // Launch Razorpay Standard Checkout automatically when Razorpay Key ID is configured
  const launchRazorpayBtn = document.getElementById('launchRazorpayBtn');
  const razorpayVerifyForm = document.getElementById('razorpayVerifyForm');
  if (launchRazorpayBtn && razorpayVerifyForm) {
    const openRazorpayCheckout = () => {
      if (typeof window.Razorpay !== 'function') return;
      const ds = launchRazorpayBtn.dataset;
      const options = {
        key: ds.rzpKey || '',
        amount: Number(ds.rzpAmount || 0),
        currency: 'INR',
        name: ds.rzpClinic || "Dr. Ketan's Advanced Dental Clinic",
        description: ds.rzpDesc || 'New Patient Consultation Fee',
        prefill: {
          name: ds.rzpName || '',
          email: ds.rzpEmail || '',
          contact: ds.rzpContact || '',
        },
        notes: {
          reference_code: ds.rzpRef || '',
        },
        theme: {
          color: '#072654',
        },
        handler: (response) => {
          const payIdInput = document.getElementById('rzpPaymentIdField');
          const orderIdInput = document.getElementById('rzpOrderIdField');
          const sigInput = document.getElementById('rzpSignatureField');
          if (payIdInput) payIdInput.value = response.razorpay_payment_id || '';
          if (orderIdInput) orderIdInput.value = response.razorpay_order_id || '';
          if (sigInput) sigInput.value = response.razorpay_signature || '';
          razorpayVerifyForm.submit();
        },
      };
      if (ds.rzpOrder) {
        options.order_id = ds.rzpOrder;
      }
      try {
        const rzp = new window.Razorpay(options);
        rzp.open();
      } catch (_) {}
    };

    launchRazorpayBtn.addEventListener('click', openRazorpayCheckout);
    setTimeout(openRazorpayCheckout, 300);
  }

  // Scroll payment box smoothly into view right after booking a New Patient appointment
  const payBox = document.getElementById('consultationPaymentBox');
  if (payBox) {
    const cardWrap = payBox.closest('.confirmation-card');
    if (cardWrap) {
      cardWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    const payTabs = payBox.querySelectorAll('[data-pay-tab]');
    const payPanels = payBox.querySelectorAll('[data-pay-panel]');
    payTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.payTab || 'upi';
        payTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        payPanels.forEach((p) => p.classList.toggle('is-active', p.dataset.payPanel === target));
      });
    });

    const copyBtn = document.getElementById('copyUpiIdBtn');
    const upiTextEl = document.getElementById('clinicUpiIdText');
    if (copyBtn && upiTextEl) {
      copyBtn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(upiTextEl.textContent.trim());
          copyBtn.textContent = 'Copied ✓';
          setTimeout(() => {
            copyBtn.textContent = 'Copy';
          }, 1800);
        } catch (_) {}
      });
    }
  }

});
