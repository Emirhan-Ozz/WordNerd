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
  // Düğme geçilecek dili bayrağıyla gösterir. Windows bayrak emojilerini çizmediği için bayraklar SVG.
  const FLAGS = {
    TR: '<svg viewBox="0 0 30 20" width="22" height="15" aria-hidden="true"><rect width="30" height="20" fill="#e30a17"/><circle cx="11" cy="10" r="5" fill="#fff"/><circle cx="12.25" cy="10" r="4" fill="#e30a17"/><polygon fill="#fff" points="13.70,10.00 15.39,9.41 15.43,7.62 16.51,9.05 18.22,8.53 17.20,10.00 18.22,11.47 16.51,10.95 15.43,12.38 15.39,10.59"/></svg>',
    EN: '<svg viewBox="0 0 60 40" width="22" height="15" aria-hidden="true"><rect width="60" height="40" fill="#012169"/><path d="M0,0 60,40 M60,0 0,40" stroke="#fff" stroke-width="8"/><path d="M0,0 60,40 M60,0 0,40" stroke="#c8102e" stroke-width="3"/><path d="M30,0V40 M0,20H60" stroke="#fff" stroke-width="12"/><path d="M30,0V40 M0,20H60" stroke="#c8102e" stroke-width="7"/></svg>',
  };
  function refreshLangButton() {
    if (!langBtn) return;
    const next = WN.uiLang() === 'tr' ? 'EN' : 'TR';
    langBtn.innerHTML = FLAGS[next] + '<span>' + next + '</span>';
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
