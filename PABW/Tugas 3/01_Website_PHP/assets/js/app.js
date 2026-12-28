(function () {
  'use strict';

  const THEME_KEY = 'smk-coding-theme';

  function getPreferredTheme() {
    const stored = window.localStorage.getItem(THEME_KEY);
    if (stored === 'dark' || stored === 'light') {
      return stored;
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const btn = document.getElementById('theme-toggle');
    if (!btn) return;
    const isDark = theme === 'dark';
    btn.setAttribute('aria-pressed', String(isDark));
    const labelEl = btn.querySelector('[data-theme-label]');
    if (labelEl) {
      labelEl.textContent = isDark ? 'Terang' : 'Gelap';
    }
    btn.setAttribute('aria-label', isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
  }

  function initThemeToggle() {
    applyTheme(getPreferredTheme());
    const btn = document.getElementById('theme-toggle');
    if (!btn) return;

    btn.addEventListener('click', function () {
      const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      const next = current === 'dark' ? 'light' : 'dark';
      window.localStorage.setItem(THEME_KEY, next);
      applyTheme(next);
    });
  }

  function initMobileMenu() {
    const toggle = document.getElementById('menu-toggle');
    const drawer = document.getElementById('mobile-drawer');
    if (!toggle || !drawer) return;

    function closeMenu(restoreFocus) {
      drawer.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      if (restoreFocus) {
        toggle.focus();
      }
    }

    toggle.addEventListener('click', function () {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      if (open) {
        closeMenu(false);
      } else {
        drawer.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        const firstLink = drawer.querySelector('a[href]');
        if (firstLink) firstLink.focus();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !drawer.hidden) {
        closeMenu(true);
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth >= 900 && !drawer.hidden) {
        closeMenu(false);
      }
    });
  }

  function initDismissibleAlerts() {
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const alertBox = btn.closest('.alert');
        if (alertBox) {
          alertBox.remove();
        }
      });
    });
  }

  function initRegistrationForm() {
    const form = document.querySelector('[data-validate-form]');
    if (!form) return;

    const summary = document.getElementById('form-error-summary');
    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');

    form.querySelectorAll('[data-counter-target]').forEach(function (input) {
      const targetId = input.getAttribute('data-counter-target');
      const max = Number(input.getAttribute('maxlength') || 0);
      const counter = document.getElementById(targetId);
      if (!counter || !max) return;

      function updateCount() {
        counter.textContent = input.value.length + '/' + max;
      }

      updateCount();
      input.addEventListener('input', updateCount);
    });

    // Keep focused fields clear of mobile on-screen keyboards
    form.querySelectorAll('input, textarea, select').forEach(function (control) {
      control.addEventListener('focus', function () {
        if (window.innerWidth < 900) {
          control.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
      });
    });

    function setFieldError(fieldName, message) {
      const errorEl = document.getElementById('error-' + fieldName);
      const inputs = form.querySelectorAll('[name="' + fieldName + '"]');
      if (errorEl) {
        errorEl.textContent = message;
      }
      inputs.forEach(function (el) {
        if (message) {
          el.setAttribute('aria-invalid', 'true');
        } else {
          el.removeAttribute('aria-invalid');
        }
      });
    }

    function validateField(fieldName) {
      if (fieldName === 'jenis_kelamin') {
        const checked = form.querySelector('input[name="jenis_kelamin"]:checked');
        if (!checked) {
          setFieldError('jenis_kelamin', 'Pilih salah satu jenis kelamin.');
          return form.querySelector('input[name="jenis_kelamin"]');
        }
        setFieldError('jenis_kelamin', '');
        return null;
      }

      const input = form.querySelector('[name="' + fieldName + '"]');
      if (!input) return null;

      const value = input.value.trim();
      const maxLen = Number(input.getAttribute('maxlength') || 0);

      if (!value) {
        const labels = {
          nama: 'Nama lengkap wajib diisi.',
          alamat: 'Alamat lengkap wajib diisi.',
          agama: 'Pilih salah satu agama.',
          sekolah_asal: 'Nama sekolah asal wajib diisi.'
        };
        setFieldError(fieldName, labels[fieldName] || 'Kolom ini wajib diisi.');
        return input;
      }

      if (maxLen > 0 && value.length > maxLen) {
        setFieldError(fieldName, 'Panjang maksimal ' + maxLen + ' karakter.');
        return input;
      }

      setFieldError(fieldName, '');
      return null;
    }

    const fieldOrder = ['nama', 'alamat', 'jenis_kelamin', 'agama', 'sekolah_asal'];

    fieldOrder.forEach(function (name) {
      form.querySelectorAll('[name="' + name + '"]').forEach(function (el) {
        const evt = el.type === 'radio' || el.tagName === 'SELECT' ? 'change' : 'blur';
        el.addEventListener(evt, function () {
          validateField(name);
        });
      });
    });

    form.addEventListener('submit', function (event) {
      const invalidControls = [];
      fieldOrder.forEach(function (name) {
        const bad = validateField(name);
        if (bad) invalidControls.push(bad);
      });

      if (invalidControls.length > 0) {
        event.preventDefault();
        if (summary) {
          summary.hidden = false;
          const textEl = summary.querySelector('[data-summary-text]');
          if (textEl) {
            textEl.textContent =
              'Terdapat ' + invalidControls.length + ' isian yang perlu diperbaiki sebelum data dikirim.';
          }
        }
        invalidControls[0].focus();
        return;
      }

      if (summary) {
        summary.hidden = true;
      }

      if (submitBtn) {
        submitBtn.setAttribute('aria-busy', 'true');
        if (submitBtn.tagName === 'BUTTON') {
          submitBtn.textContent = 'Menyimpan data...';
        }
      }
    });
  }

  function initDirectoryFilters() {
    const tableBody = document.getElementById('siswa-tbody');
    const searchInput = document.getElementById('filter-search');
    const genderSelect = document.getElementById('filter-gender');
    const religionSelect = document.getElementById('filter-agama');
    const resetBtn = document.getElementById('filter-reset');
    const statusText = document.getElementById('filter-status');
    const emptyFilterPanel = document.getElementById('empty-filter-state');
    const ledgerWrap = document.getElementById('ledger-wrap');

    if (!tableBody || !searchInput || !genderSelect || !religionSelect) return;

    const rows = Array.from(tableBody.querySelectorAll('tr[data-row]'));
    const totalCount = rows.length;

    function applyFilters() {
      const keyword = searchInput.value.trim().toLowerCase();
      const gender = genderSelect.value.toLowerCase();
      const agama = religionSelect.value.toLowerCase();

      let visible = 0;

      rows.forEach(function (row) {
        const hay = (row.getAttribute('data-search') || '').toLowerCase();
        const rowGender = (row.getAttribute('data-gender') || '').toLowerCase();
        const rowAgama = (row.getAttribute('data-agama') || '').toLowerCase();

        const matchKeyword = !keyword || hay.indexOf(keyword) !== -1;
        const matchGender = !gender || rowGender === gender;
        const matchAgama = !agama || rowAgama === agama;
        const show = matchKeyword && matchGender && matchAgama;

        row.hidden = !show;
        if (show) visible += 1;
      });

      if (statusText) {
        statusText.textContent =
          'Menampilkan ' + visible + ' dari ' + totalCount + ' data calon siswa.';
      }

      if (emptyFilterPanel && ledgerWrap && totalCount > 0) {
        const noMatches = visible === 0;
        emptyFilterPanel.hidden = !noMatches;
        ledgerWrap.hidden = noMatches;
      }
    }

    function resetFilters() {
      searchInput.value = '';
      genderSelect.value = '';
      religionSelect.value = '';
      applyFilters();
      searchInput.focus();
    }

    searchInput.addEventListener('input', applyFilters);
    genderSelect.addEventListener('change', applyFilters);
    religionSelect.addEventListener('change', applyFilters);

    if (resetBtn) {
      resetBtn.addEventListener('click', resetFilters);
    }

    document.querySelectorAll('[data-reset-filters]').forEach(function (btn) {
      btn.addEventListener('click', resetFilters);
    });
  }

  function initDeleteDialog() {
    const dialog = document.getElementById('delete-dialog');
    const nameTarget = document.getElementById('delete-student-name');
    const idInput = document.getElementById('delete-student-id');
    const cancelBtn = document.getElementById('delete-cancel');

    if (!dialog || !nameTarget || !idInput) return;

    let lastTrigger = null;

    document.querySelectorAll('[data-delete-trigger]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        lastTrigger = btn;
        idInput.value = btn.getAttribute('data-id') || '';
        nameTarget.textContent = btn.getAttribute('data-nama') || 'calon siswa ini';
        if (typeof dialog.showModal === 'function') {
          dialog.showModal();
        } else {
          dialog.setAttribute('open', '');
        }
      });
    });

    if (cancelBtn) {
      cancelBtn.addEventListener('click', function () {
        if (typeof dialog.close === 'function') {
          dialog.close();
        } else {
          dialog.removeAttribute('open');
        }
      });
    }

    dialog.addEventListener('click', function (event) {
      if (event.target === dialog && typeof dialog.close === 'function') {
        dialog.close();
      }
    });

    dialog.addEventListener('close', function () {
      if (lastTrigger) {
        lastTrigger.focus();
      }
    });
  }

  function initAnalysisTabs() {
    const tablist = document.querySelector('[data-analysis-tabs]');
    if (!tablist) return;

    const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
    const items = Array.from(document.querySelectorAll('[data-finding-category]'));
    const countEl = document.getElementById('finding-count');

    function activateTab(tab, moveFocus) {
      const selectedCat = tab.getAttribute('data-category') || 'semua';

      tabs.forEach(function (t) {
        const active = t === tab;
        t.setAttribute('aria-selected', String(active));
        t.setAttribute('tabindex', active ? '0' : '-1');
      });

      let shown = 0;
      items.forEach(function (item) {
        const cat = item.getAttribute('data-finding-category');
        const match = selectedCat === 'semua' || cat === selectedCat;
        item.hidden = !match;
        if (match) shown += 1;
      });

      if (countEl) {
        countEl.textContent = 'Menampilkan ' + shown + ' dari ' + items.length + ' temuan error.';
      }

      if (moveFocus) {
        tab.focus();
      }
    }

    tabs.forEach(function (tab, idx) {
      tab.addEventListener('click', function () {
        activateTab(tab, false);
      });

      tab.addEventListener('keydown', function (event) {
        let nextIdx = null;
        if (event.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
        if (event.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
        if (event.key === 'Home') nextIdx = 0;
        if (event.key === 'End') nextIdx = tabs.length - 1;

        if (nextIdx !== null) {
          event.preventDefault();
          activateTab(tabs[nextIdx], true);
        }
      });
    });

    const printBtn = document.getElementById('print-report');
    if (printBtn) {
      printBtn.addEventListener('click', function () {
        window.print();
      });
    }

    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.getAttribute('data-copy-target');
        const codeEl = document.getElementById(id);
        if (!codeEl) return;

        const text = codeEl.textContent || '';
        const finish = function () {
          const original = btn.getAttribute('data-original-label') || 'Salin';
          btn.textContent = 'Disalin';
          window.setTimeout(function () {
            btn.textContent = original;
          }, 1600);
        };

        const fallbackCopy = function () {
          const area = document.createElement('textarea');
          area.value = text;
          area.setAttribute('readonly', '');
          area.style.position = 'fixed';
          area.style.opacity = '0';
          document.body.appendChild(area);
          area.select();
          document.execCommand('copy');
          document.body.removeChild(area);
          finish();
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(finish, fallbackCopy);
        } else {
          fallbackCopy();
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initMobileMenu();
    initDismissibleAlerts();
    initRegistrationForm();
    initDirectoryFilters();
    initDeleteDialog();
    initAnalysisTabs();
  });
})();
