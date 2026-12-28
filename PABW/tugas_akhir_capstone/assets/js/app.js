(() => {
  'use strict';

  const formatRupiah = (amount) => {
    const safe = Number.isFinite(amount) ? Math.max(0, Math.round(amount)) : 0;
    return 'Rp ' + safe.toLocaleString('id-ID');
  };

  const escapeHtml = (str) =>
    String(str ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');

  // Persistent light/dark theme toggle synced across controls and browser tabs.
  const initThemeToggle = () => {
    const buttons = document.querySelectorAll('[data-theme-toggle]');
    if (buttons.length === 0) return;

    const getTheme = () => (document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');

    const syncButtons = (theme) => {
      const isDark = theme === 'dark';
      buttons.forEach((btn) => {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        const label = btn.querySelector('.theme-label');
        if (label) {
          label.textContent = isDark ? 'Terang' : 'Gelap';
        }
      });
    };

    const applyTheme = (theme, persist = true) => {
      document.documentElement.dataset.theme = theme;
      syncButtons(theme);
      if (persist) {
        try {
          localStorage.setItem('ods_theme', theme);
        } catch (e) {}
      }
    };

    syncButtons(getTheme());

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        applyTheme(getTheme() === 'dark' ? 'light' : 'dark', true);
      });
    });

    window.addEventListener('storage', (e) => {
      if (e.key === 'ods_theme' && (e.newValue === 'dark' || e.newValue === 'light')) {
        applyTheme(e.newValue, false);
      }
    });
  };

  // Mobile navigation drawer with focus restoration and Escape close.
  const initMobileDrawer = () => {
    const openBtn = document.getElementById('mobile-menu-toggle');
    const drawer = document.getElementById('mobile-drawer');
    const backdrop = document.getElementById('mobile-drawer-backdrop');
    const closeBtn = document.getElementById('mobile-drawer-close');
    if (!openBtn || !drawer || !backdrop) return;

    const closeDrawer = (restoreFocus = true) => {
      drawer.hidden = true;
      backdrop.hidden = true;
      openBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      if (restoreFocus) openBtn.focus();
    };

    const openDrawer = () => {
      drawer.hidden = false;
      backdrop.hidden = false;
      openBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      if (closeBtn) closeBtn.focus();
    };

    openBtn.addEventListener('click', () => {
      if (drawer.hidden) {
        openDrawer();
      } else {
        closeDrawer(true);
      }
    });

    if (closeBtn) closeBtn.addEventListener('click', () => closeDrawer(true));
    backdrop.addEventListener('click', () => closeDrawer(true));

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => closeDrawer(false));
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !drawer.hidden) {
        closeDrawer(true);
      }
    });
  };

  // Subtle one-time reveal for main sections (MOTION 2), skipped under reduced motion.
  const initScrollReveal = () => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) return;

    const targets = document.querySelectorAll('[data-reveal]');
    if (targets.length === 0) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08 }
    );

    targets.forEach((el) => {
      el.classList.add('reveal-ready');
      observer.observe(el);
    });
  };

  // Day-type toggle synchronized across showtimes and package pricing.
  const initDayToggleAndCatalog = () => {
    const dayButtons = document.querySelectorAll('[data-day-toggle]');
    const categoryButtons = document.querySelectorAll('[data-category-filter]');
    const searchInput = document.getElementById('paket-search');
    const grid = document.getElementById('paket-grid');
    const statusBox = document.getElementById('paket-state-region');
    const countLabel = document.getElementById('paket-count-label');
    if (!grid) return;

    let currentDay = 'weekday';
    let currentCategory = 'semua';
    let searchTerm = '';
    let activeController = null;
    let debounceTimer = null;

    const syncShowtimes = (day) => {
      document.querySelectorAll('[data-showtime-row]').forEach((row) => {
        const labelEl = row.querySelector('[data-showtime-label]');
        const valueEl = row.querySelector('[data-showtime-value]');
        if (!labelEl || !valueEl) return;
        if (day === 'weekend') {
          labelEl.textContent = 'Jadwal Akhir Pekan';
          valueEl.textContent = row.dataset.weekend || '-';
        } else {
          labelEl.textContent = 'Jadwal Hari Kerja';
          valueEl.textContent = row.dataset.weekday || '-';
        }
      });
    };

    const bindSelectButtons = () => {
      grid.querySelectorAll('[data-select-paket]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const paketId = btn.dataset.selectPaket;
          const select = document.getElementById('reservasi-paket-id');
          if (select && paketId) {
            select.value = paketId;
            select.dispatchEvent(new Event('change', { bubbles: true }));
          }
          const section = document.getElementById('reservasi');
          if (section) {
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
          const dateField = document.getElementById('reservasi-tanggal');
          if (dateField) {
            window.setTimeout(() => dateField.focus(), 350);
          }
        });
      });
    };

    const renderPackages = (items) => {
      if (!Array.isArray(items) || items.length === 0) {
        grid.innerHTML = '';
        if (countLabel) countLabel.textContent = '0 paket ditemukan';
        if (statusBox) {
          statusBox.hidden = false;
          statusBox.innerHTML = `
            <div class="state-box">
              <h3>Tidak ada paket yang cocok</h3>
              <p>Pencarian atau filter kategori saat ini tidak menemukan paket aktif. Ubah kata kunci atau tampilkan semua paket.</p>
              <button type="button" class="btn btn-outline" id="reset-paket-filter">Reset filter paket</button>
            </div>
          `;
          const resetBtn = document.getElementById('reset-paket-filter');
          if (resetBtn) {
            resetBtn.addEventListener('click', () => {
              currentCategory = 'semua';
              searchTerm = '';
              if (searchInput) searchInput.value = '';
              categoryButtons.forEach((b) =>
                b.setAttribute('aria-pressed', b.dataset.categoryFilter === 'semua' ? 'true' : 'false')
              );
              fetchPackages();
            });
          }
        }
        return;
      }

      if (statusBox) {
        statusBox.hidden = true;
        statusBox.innerHTML = '';
      }

      if (countLabel) {
        countLabel.textContent = `Menampilkan ${items.length} paket aktif (${currentDay === 'weekend' ? 'tarif akhir pekan' : 'tarif hari kerja'})`;
      }

      grid.innerHTML = items
        .map((pkg) => {
          const activePrice = currentDay === 'weekend' ? Number(pkg.harga_weekend) : Number(pkg.harga_weekday);
          const otherPrice = currentDay === 'weekend' ? Number(pkg.harga_weekday) : Number(pkg.harga_weekend);
          const otherLabel = currentDay === 'weekend' ? 'Hari kerja' : 'Akhir pekan';
          const facilitiesHtml = (pkg.fasilitas_list || [])
            .map((f) => `<li>${escapeHtml(f)}</li>`)
            .join('');

          return `
            <article class="paket-card ${Number(pkg.is_unggulan) === 1 ? 'is-featured' : ''}" data-paket-card>
              <div class="paket-media">
                <img
                  src="${escapeHtml(pkg.gambar)}"
                  alt="${escapeHtml(pkg.nama_paket)}"
                  width="${Number(pkg.img_width) || 900}"
                  height="${Number(pkg.img_height) || 1200}"
                  loading="lazy"
                >
              </div>
              <div class="paket-body">
                <div class="paket-tags">
                  <span class="tag-chip">${escapeHtml(pkg.kategori)}</span>
                  ${Number(pkg.is_unggulan) === 1 ? '<span class="tag-chip tag-featured">Pilihan Keluarga</span>' : ''}
                  <span class="tag-chip">${escapeHtml(pkg.durasi)}</span>
                </div>
                <h3>${escapeHtml(pkg.nama_paket)}</h3>
                <p>${escapeHtml(pkg.deskripsi)}</p>
                <ul class="paket-facilities">${facilitiesHtml}</ul>
                <div class="paket-pricing">
                  <div>
                    <div class="price-main">
                      ${formatRupiah(activePrice)}
                      <span class="price-unit">/ orang</span>
                    </div>
                    <span class="price-alt">${otherLabel}: ${formatRupiah(otherPrice)} · Min. ${Number(pkg.min_pengunjung)} orang</span>
                  </div>
                  <button
                    type="button"
                    class="btn ${Number(pkg.is_unggulan) === 1 ? 'btn-primary' : 'btn-secondary'} btn-sm"
                    data-select-paket="${Number(pkg.id)}"
                  >
                    Pilih Paket
                  </button>
                </div>
              </div>
            </article>
          `;
        })
        .join('');

      bindSelectButtons();
    };

    const fetchPackages = async () => {
      if (activeController) activeController.abort();
      activeController = new AbortController();

      if (statusBox) {
        statusBox.hidden = false;
        statusBox.innerHTML = `
          <div class="loading-inline" role="status" aria-live="polite">
            <span class="spinner" aria-hidden="true"></span>
            <span>Memuat daftar paket dari database MySQL...</span>
          </div>
        `;
      }

      const params = new URLSearchParams();
      if (currentCategory && currentCategory !== 'semua') {
        params.set('kategori', currentCategory);
      }
      if (searchTerm.trim() !== '') {
        params.set('q', searchTerm.trim());
      }

      try {
        const res = await fetch(`api/paket.php?${params.toString()}`, {
          signal: activeController.signal,
          headers: { Accept: 'application/json' },
        });
        const payload = await res.json();
        if (!res.ok || !payload.ok) {
          throw new Error(payload.error || 'Gagal memuat data paket dari server.');
        }
        renderPackages(payload.data);
      } catch (err) {
        if (err.name === 'AbortError') return;
        grid.innerHTML = '';
        if (statusBox) {
          statusBox.hidden = false;
          statusBox.innerHTML = `
            <div class="alert alert-error" role="alert">
              <h3>Gagal memuat daftar paket</h3>
              <p>${escapeHtml(err.message || 'Terjadi kesalahan saat menghubungi server.')}</p>
              <button type="button" class="btn btn-outline btn-sm" id="retry-paket-fetch" style="margin-top:0.75rem;">Coba Muat Ulang</button>
            </div>
          `;
          const retryBtn = document.getElementById('retry-paket-fetch');
          if (retryBtn) retryBtn.addEventListener('click', fetchPackages);
        }
      }
    };

    const updateExistingCardPrices = () => {
      const cards = grid.querySelectorAll('[data-paket-card]');
      if (cards.length === 0) return;

      // If cards came from initial server HTML with data attributes, update in place cleanly.
      let updatedInPlace = true;
      cards.forEach((card) => {
        const wd = Number(card.dataset.weekday);
        const we = Number(card.dataset.weekend);
        const minPax = Number(card.dataset.min || 1);
        const mainEl = card.querySelector('[data-price-main]');
        const altEl = card.querySelector('[data-price-alt]');
        if (!Number.isFinite(wd) || !mainEl || !altEl) {
          updatedInPlace = false;
          return;
        }
        const active = currentDay === 'weekend' ? we : wd;
        const other = currentDay === 'weekend' ? wd : we;
        const otherLabel = currentDay === 'weekend' ? 'Hari kerja' : 'Akhir pekan';
        mainEl.innerHTML = `${formatRupiah(active)} <span class="price-unit">/ orang</span>`;
        altEl.textContent = `${otherLabel}: ${formatRupiah(other)} · Min. ${minPax} orang`;
      });

      if (!updatedInPlace) {
        fetchPackages();
      } else if (countLabel) {
        countLabel.textContent = `Menampilkan ${cards.length} paket aktif (${currentDay === 'weekend' ? 'tarif akhir pekan' : 'tarif hari kerja'})`;
      }
    };

    dayButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextDay = btn.dataset.dayToggle === 'weekend' ? 'weekend' : 'weekday';
        if (nextDay === currentDay) return;
        currentDay = nextDay;
        dayButtons.forEach((b) =>
          b.setAttribute('aria-pressed', b.dataset.dayToggle === currentDay ? 'true' : 'false')
        );
        syncShowtimes(currentDay);
        updateExistingCardPrices();
      });
    });

    categoryButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        currentCategory = btn.dataset.categoryFilter || 'semua';
        categoryButtons.forEach((b) =>
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false')
        );
        fetchPackages();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        searchTerm = searchInput.value;
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(fetchPackages, 220);
      });
    }

    bindSelectButtons();
  };

  // Portrait Gallery Lightbox using native <dialog>.
  const initGalleryLightbox = () => {
    const dialog = document.getElementById('gallery-dialog');
    const triggers = [...document.querySelectorAll('[data-lightbox-index]')];
    if (!dialog || triggers.length === 0) return;

    const imgEl = document.getElementById('lightbox-img');
    const titleEl = document.getElementById('lightbox-title');
    const counterEl = document.getElementById('lightbox-counter');
    const prevBtn = document.getElementById('lightbox-prev');
    const nextBtn = document.getElementById('lightbox-next');
    const closeBtn = document.getElementById('lightbox-close');

    const slides = triggers.map((btn) => ({
      src: btn.dataset.src || '',
      alt: btn.dataset.alt || '',
      title: btn.dataset.title || '',
      trigger: btn,
    }));

    let index = 0;
    let lastTrigger = null;

    const renderSlide = (i) => {
      index = (i + slides.length) % slides.length;
      const slide = slides[index];
      if (imgEl) {
        imgEl.src = slide.src;
        imgEl.alt = slide.alt;
      }
      if (titleEl) titleEl.textContent = slide.title;
      if (counterEl) counterEl.textContent = `${index + 1} / ${slides.length}`;
    };

    triggers.forEach((btn, i) => {
      btn.addEventListener('click', () => {
        lastTrigger = btn;
        renderSlide(i);
        dialog.showModal();
      });
    });

    if (prevBtn) prevBtn.addEventListener('click', () => renderSlide(index - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => renderSlide(index + 1));
    if (closeBtn) closeBtn.addEventListener('click', () => dialog.close());

    dialog.addEventListener('click', (e) => {
      if (e.target === dialog) dialog.close();
    });

    dialog.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        renderSlide(index - 1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        renderSlide(index + 1);
      }
    });

    dialog.addEventListener('close', () => {
      if (lastTrigger) lastTrigger.focus();
    });
  };

  // Real-time visit cost calculator synced with booking form.
  const initBookingCalculator = () => {
    const form = document.getElementById('reservasi-form');
    const select = document.getElementById('reservasi-paket-id');
    const dateInput = document.getElementById('reservasi-tanggal');
    const qtyInput = document.getElementById('reservasi-jumlah');
    if (!form || !select || !dateInput || !qtyInput) return;

    const tarifLabel = document.getElementById('calc-tarif-label');
    const unitEl = document.getElementById('calc-harga-satuan');
    const qtyEl = document.getElementById('calc-jumlah-text');
    const totalEl = document.getElementById('calc-total');
    const minWarnEl = document.getElementById('calc-min-warning');
    const submitBtn = document.getElementById('reservasi-submit');

    const compute = () => {
      const option = select.options[select.selectedIndex];
      if (!option || !option.value) return;

      const weekday = Number(option.dataset.weekday || 0);
      const weekend = Number(option.dataset.weekend || 0);
      const minPax = Number(option.dataset.min || 1);
      const qty = Math.max(1, parseInt(qtyInput.value || '1', 10) || 1);

      let isWeekend = false;
      if (dateInput.value) {
        const parts = dateInput.value.split('-').map(Number);
        if (parts.length === 3) {
          const d = new Date(parts[0], parts[1] - 1, parts[2]);
          const day = d.getDay();
          isWeekend = day === 0 || day === 6;
        }
      }

      const unitPrice = isWeekend ? weekend : weekday;
      const total = unitPrice * qty;

      if (tarifLabel) {
        tarifLabel.textContent = isWeekend ? 'Akhir Pekan (Sabtu/Minggu)' : 'Hari Kerja (Senin-Jumat)';
      }
      if (unitEl) unitEl.textContent = formatRupiah(unitPrice);
      if (qtyEl) qtyEl.textContent = `${qty} orang`;
      if (totalEl) totalEl.textContent = formatRupiah(total);

      if (minWarnEl) {
        if (qty < minPax) {
          minWarnEl.hidden = false;
          minWarnEl.textContent = `Paket ini memerlukan minimal ${minPax} pengunjung. Jumlah saat ini (${qty}) masih di bawah batas minimal.`;
        } else {
          minWarnEl.hidden = true;
          minWarnEl.textContent = '';
        }
      }
    };

    select.addEventListener('change', () => {
      const option = select.options[select.selectedIndex];
      const minPax = Number(option?.dataset.min || 1);
      if ((parseInt(qtyInput.value || '1', 10) || 1) < minPax) {
        qtyInput.value = String(minPax);
      }
      compute();
    });

    dateInput.addEventListener('change', compute);
    qtyInput.addEventListener('input', compute);
    compute();

    form.addEventListener('submit', () => {
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan reservasi...';
      }
    });
  };

  // Booking status lookup against api/reservasi.php with loading, empty, and error states.
  const initBookingLookup = () => {
    const form = document.getElementById('lookup-form');
    const input = document.getElementById('lookup-kode');
    const output = document.getElementById('lookup-result');
    if (!form || !input || !output) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const kode = input.value.trim().toUpperCase();
      if (!kode) {
        input.setAttribute('aria-invalid', 'true');
        output.innerHTML = `
          <div class="alert alert-warn" role="alert">
            <p>Masukkan kode booking terlebih dahulu, misalnya ODS-20261228-AB12.</p>
          </div>
        `;
        input.focus();
        return;
      }

      input.removeAttribute('aria-invalid');
      output.innerHTML = `
        <div class="loading-inline" role="status" aria-live="polite">
          <span class="spinner" aria-hidden="true"></span>
          <span>Mencari data reservasi ${escapeHtml(kode)}...</span>
        </div>
      `;

      try {
        const res = await fetch(`api/reservasi.php?kode=${encodeURIComponent(kode)}`, {
          headers: { Accept: 'application/json' },
        });
        const payload = await res.json();

        if (!res.ok) {
          throw new Error(payload.error || 'Gagal memeriksa kode booking.');
        }

        if (!payload.found) {
          output.innerHTML = `
            <div class="state-box">
              <h3>Kode booking tidak ditemukan</h3>
              <p>Tidak ada reservasi dengan kode <strong>${escapeHtml(kode)}</strong> di database. Periksa kembali penulisan kode Anda.</p>
            </div>
          `;
          return;
        }

        const r = payload.data;
        output.innerHTML = `
          <div class="receipt-card" role="region" aria-label="Hasil pencarian kode booking">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;">
              <span class="receipt-code">${escapeHtml(r.kode_booking)}</span>
              <span class="badge ${escapeHtml(r.status_class)}">${escapeHtml(r.status_label)}</span>
            </div>
            <dl class="receipt-dl">
              <div><dt>Pengunjung</dt><dd>${escapeHtml(r.nama_pengunjung)}</dd></div>
              <div><dt>Paket</dt><dd>${escapeHtml(r.nama_paket_snapshot)}</dd></div>
              <div><dt>Tanggal Kunjungan</dt><dd>${escapeHtml(r.tanggal_kunjungan)} (${r.tipe_hari === 'weekend' ? 'Akhir Pekan' : 'Hari Kerja'})</dd></div>
              <div><dt>Jumlah</dt><dd class="tabular">${Number(r.jumlah_pengunjung)} orang</dd></div>
              <div><dt>Estimasi Total</dt><dd class="tabular">${formatRupiah(Number(r.total_harga))}</dd></div>
            </dl>
          </div>
        `;
      } catch (err) {
        output.innerHTML = `
          <div class="alert alert-error" role="alert">
            <h3>Gagal menghubungi server</h3>
            <p>${escapeHtml(err.message || 'Coba lagi beberapa saat lagi.')}</p>
          </div>
        `;
      }
    });
  };

  // Delete confirmation modal and live image preview for kelola.php.
  const initCrudHelpers = () => {
    const deleteDialog = document.getElementById('delete-dialog');
    if (deleteDialog) {
      const nameTarget = document.getElementById('delete-item-name');
      const idInput = document.getElementById('delete-item-id');
      const actionInput = document.getElementById('delete-item-action');
      const cancelBtn = document.getElementById('delete-cancel-btn');
      let triggerBtn = null;

      document.querySelectorAll('[data-delete-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
          triggerBtn = btn;
          if (nameTarget) nameTarget.textContent = btn.dataset.itemName || 'data ini';
          if (idInput) idInput.value = btn.dataset.itemId || '';
          if (actionInput) actionInput.value = btn.dataset.itemAction || '';
          deleteDialog.showModal();
        });
      });

      if (cancelBtn) cancelBtn.addEventListener('click', () => deleteDialog.close());
      deleteDialog.addEventListener('click', (e) => {
        if (e.target === deleteDialog) deleteDialog.close();
      });
      deleteDialog.addEventListener('close', () => {
        if (triggerBtn) triggerBtn.focus();
      });
    }

    // Live thumbnail preview when selecting stock image or uploading a file.
    const previewImg = document.getElementById('paket-img-preview');
    const previewCaption = document.getElementById('paket-img-caption');
    const fileInput = document.getElementById('gambar_upload');
    const radios = document.querySelectorAll('input[name="gambar_pilihan"]');

    if (previewImg) {
      radios.forEach((radio) => {
        radio.addEventListener('change', () => {
          if (radio.checked) {
            previewImg.src = radio.value;
            if (previewCaption) previewCaption.textContent = radio.dataset.label || radio.value;
            if (fileInput) fileInput.value = '';
          }
        });
      });

      if (fileInput) {
        fileInput.addEventListener('change', () => {
          const file = fileInput.files?.[0];
          if (!file) return;
          const objectUrl = URL.createObjectURL(file);
          previewImg.src = objectUrl;
          if (previewCaption) previewCaption.textContent = `Unggahan baru: ${file.name}`;
        });
      }
    }

    // Print receipt button on index.php.
    document.querySelectorAll('[data-print-receipt]').forEach((btn) => {
      btn.addEventListener('click', () => window.print());
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initMobileDrawer();
    initScrollReveal();
    initDayToggleAndCatalog();
    initGalleryLightbox();
    initBookingCalculator();
    initBookingLookup();
    initCrudHelpers();
  });
})();
