(function () {
  WN.store = {
    get(key, fallback = null) {
      try { const v = localStorage.getItem(key); return v === null ? fallback : JSON.parse(v); }
      catch (e) { return fallback; }
    },
    set(key, value) {
      try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { }
    },
  };

  // Tema, renk körü modu ve dil değişimleri ani olmasın diye sayfa yumuşakça geçiş yapar.
  // Tarayıcı View Transitions desteklemiyorsa renkler CSS transition ile kayar.
  WN.smoothly = function (change) {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) return change();
    if (document.startViewTransition) {
      document.startViewTransition(change);
      return;
    }
    const root = document.documentElement;
    root.classList.add('fade-colors');
    change();
    clearTimeout(WN.smoothly.timer);
    WN.smoothly.timer = setTimeout(() => root.classList.remove('fade-colors'), 450);
  };

  const themeSelect = document.getElementById('themeSelect');
  const currentTheme = document.documentElement.dataset.theme || 'classic';
  if (themeSelect) {
    themeSelect.value = currentTheme;
    themeSelect.addEventListener('change', () => {
      WN.smoothly(() => { document.documentElement.dataset.theme = themeSelect.value; });
      try { localStorage.setItem('wn_theme', themeSelect.value); } catch (e) {}
    });
  }

  const colorblindBtn = document.getElementById('colorblindBtn');
  if (colorblindBtn) {
    const root = document.documentElement;
    const sync = () => colorblindBtn.setAttribute('aria-pressed', root.dataset.colorblind === 'on' ? 'true' : 'false');
    colorblindBtn.addEventListener('click', () => {
      const on = root.dataset.colorblind !== 'on';
      WN.smoothly(() => {
        if (on) root.dataset.colorblind = 'on';
        else delete root.dataset.colorblind;
        sync();
      });
      try { localStorage.setItem('wn_colorblind', on ? 'on' : 'off'); } catch (e) {}
    });
    sync();
  }

  const langBtn = document.getElementById('uiLangBtn');
  function refreshLangButton() {
    if (langBtn) langBtn.textContent = WN.uiLang() === 'tr' ? 'EN' : 'TR';
  }
  if (langBtn) {
    langBtn.addEventListener('click', () => {
      try { localStorage.setItem('wn_ui_lang', WN.uiLang() === 'tr' ? 'en' : 'tr'); } catch (e) {}
      WN.smoothly(() => {
        WN.applyI18n();
        refreshLangButton();
        document.dispatchEvent(new Event('wn:langchange'));
      });
    });
  }
  WN.applyI18n();
  refreshLangButton();

  // Kullanıcı adı yazılırken boşluk veya izin verilmeyen karakter hemen uyarılır.
  document.querySelectorAll('input[data-username]').forEach(input => {
    input.addEventListener('input', () => {
      const v = input.value;
      const key = /\s/.test(v) ? 'err_username_space' : /[^A-Za-z0-9_]/.test(v) ? 'err_username_chars' : '';
      input.setCustomValidity(key ? WN.t(key) : '');
      if (key) input.reportValidity();
    });
  });

  document.querySelectorAll('form[data-remember]').forEach(form => {
    const key = form.dataset.remember;
    const saved = WN.store.get(key);

    if (!location.search && saved && Object.values(saved).some(v => v)) {
      location.replace('?' + new URLSearchParams(saved).toString());
      return;
    }
    WN.store.set(key, Object.fromEntries(new FormData(form)));
  });
})();
