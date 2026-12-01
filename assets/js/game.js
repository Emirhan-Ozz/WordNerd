(function () {
  const ALPHABET = {
    tr: 'abcçdefgğhıijklmnoöprsştuüvyz',
    en: 'abcdefghijklmnopqrstuvwxyz',
  };
  const KEYBOARD = {
    tr: ['qwertyuıopğü', 'asdfghjklşi', 'zxcvbnmöç'],
    en: ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'],
  };
  const EMOJI = { correct: '🟩', present: '🟨', absent: '⬜' };
  const EMOJI_CB = { correct: '🟧', present: '🟦', absent: '⬜' };
  const emoji = () => (document.documentElement.dataset.colorblind === 'on' ? EMOJI_CB : EMOJI);

  const $ = id => document.getElementById(id);
  const board = $('board'), keyboard = $('keyboard'), toast = $('toast'), sub = $('gameSub');
  const dialog = $('resultDialog');

  const settings = Object.assign({ lang: 'tr', length: 5, mode: 'daily', hard: false },
                                 WN.store.get('wn_game_settings', {}));
  settings.length = 5;

  const challengeId = new URLSearchParams(location.search).get('challenge');
  if (challengeId) document.body.classList.add('challenge-mode');

  let state = null;
  let revealed = false;
  let current = '';
  let busy = false;

  const locale = () => (settings.lang === 'tr' ? 'tr-TR' : 'en-US');
  const up = s => s.toLocaleUpperCase(locale());
  const low = s => s.toLocaleLowerCase(locale());
  const dailyKey = () => `wn_daily_${settings.lang}_${settings.length}`;

  function showToast(text, ms = 1800) {
    toast.textContent = text;
    toast.classList.add('show');
    clearTimeout(showToast.timer);
    showToast.timer = setTimeout(() => toast.classList.remove('show'), ms);
  }

  async function api(action, data) {
    const res = await fetch('api/game.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF': document.querySelector('meta[name="csrf"]').content,
      },
      body: JSON.stringify(Object.assign({ action }, settings, challengeId ? { mode: 'challenge', challenge: challengeId } : {}, data)),
    });
    if (res.status === 401) { location.href = 'login.php'; return null; }
    return res.json();
  }

  function bindSegment(id, field, parse = v => v) {
    const seg = $(id);
    seg.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', () => {
        btn.blur();
        if (busy) return;
        settings[field] = parse(btn.dataset.value);
        saveSettings();
        start();
      });
    });
  }
  function syncControls() {
    for (const [id, field] of [['langSeg', 'lang'], ['modeSeg', 'mode']]) {
      $(id).querySelectorAll('button').forEach(b => {
        b.classList.toggle('active', b.dataset.value === String(settings[field]));
      });
    }
    $('hardToggle').checked = settings.hard;
    updateLock();
  }
  function updateLock() {
    const locked = !!(state && state.rows.length > 0);
    $('hardWrap').classList.toggle('locked', locked);
    $('hardToggle').setAttribute('aria-disabled', locked ? 'true' : 'false');
  }
  function saveSettings() { WN.store.set('wn_game_settings', settings); }

  bindSegment('langSeg', 'lang');
  bindSegment('modeSeg', 'mode');

  $('hardToggle').addEventListener('change', e => {
    e.target.blur();
    if (state && state.status === 'playing' && state.rows.length > 0) {
      e.target.checked = state.hard;
      const wrap = $('hardWrap');
      wrap.classList.remove('nope');
      void wrap.offsetWidth;
      wrap.classList.add('nope');
      showToast(WN.t('hard_locked'), 2500);
      return;
    }
    settings.hard = e.target.checked;
    saveSettings();
    start();
  });

  async function start(isNew = false) {
    busy = true;
    current = '';
    syncControls();
    const saved = WN.store.get(dailyKey());
    try {
      const data = await api('start', {
        new: isNew,
        saved: settings.mode === 'daily' && saved ? saved.words : [],
        savedDate: saved ? saved.date : '',
      });
      if (!data) return;
      if (!data.ok) { showToast(WN.t(data.error)); return; }
      state = data.state;
      revealed = false;
      settings.hard = state.hard;
      if (challengeId) settings.lang = state.lang;
      syncControls();
      render();
      if (state.status !== 'playing') setTimeout(openResult, 300);
    } catch (err) {
      showToast(WN.t('err_network'));
    } finally {
      busy = false;
    }
  }

  async function submit() {
    if (busy || !state || state.status !== 'playing') return;
    if ([...current].length !== state.length) {
      shake();
      showToast(WN.t('err_length', { n: state.length }));
      return;
    }
    busy = true;
    try {
      const data = await api('guess', { word: current });
      if (!data) return;
      if (!data.ok) {
        shake();
        showToast(WN.t(data.error, data.params));
        return;
      }
      state = data.state;
      current = '';
      if (state.mode === 'daily') {
        WN.store.set(dailyKey(), { date: state.date, words: state.rows.map(r => r.word) });
      }
      render(true);
      if (state.status !== 'playing') {
        setTimeout(openResult, state.length * 250 + 500);
      }
    } catch (err) {
      showToast(WN.t('err_network'));
    } finally {
      busy = false;
    }
  }

  function press(key) {
    if (!state || state.status !== 'playing' || busy) return;
    if (key === 'enter') return submit();
    if (key === 'back') {
      current = [...current].slice(0, -1).join('');
    } else if ([...current].length < state.length && ALPHABET[settings.lang].includes(key)) {
      current += key;
    }
    renderCurrentRow();
  }

  document.addEventListener('keydown', e => {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    if (['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON'].includes(document.activeElement.tagName) && e.key === 'Enter') return;
    const ae = document.activeElement;
    if (['SELECT', 'TEXTAREA'].includes(ae.tagName) || (ae.tagName === 'INPUT' && ae.type !== 'checkbox')) return;
    if (dialog.open) return;
    if (e.key === 'Enter') { e.preventDefault(); press('enter'); }
    else if (e.key === 'Backspace') { e.preventDefault(); press('back'); }
    else if ([...e.key].length === 1) press(low(e.key));
  });

  function render(animateLast = false) {
    renderSub(false);

    board.style.setProperty('--cols', state.length);
    board.innerHTML = '';
    for (let r = 0; r < state.max; r++) {
      const row = document.createElement('div');
      row.className = 'row';
      const done = state.rows[r];
      const letters = done ? [...done.word] : [];
      for (let c = 0; c < state.length; c++) {
        const tile = document.createElement('div');
        tile.className = 'tile';
        if (done) {
          tile.textContent = up(letters[c]);
          tile.classList.add('filled', done.marks[c]);
          if (animateLast && r === state.rows.length - 1) {
            tile.classList.add('reveal');
            tile.style.animationDelay = (c * 250) + 'ms';
          }
        }
        row.appendChild(tile);
      }
      board.appendChild(row);
    }
    renderCurrentRow();
    renderKeyboard();
    updateLock();
  }

  function renderSub(animate) {
    const label = state.mode === 'challenge'
      ? WN.t('sub_challenge', { u: '@' + state.creator })
      : WN.t(state.mode === 'daily' ? 'sub_daily' : 'sub_unlimited');
    const tail = state.mode === 'daily' ? state.date
      : state.mode === 'challenge' ? (state.lang === 'tr' ? 'Türkçe' : 'English')
      : WN.t('sub_unlimited_tail');
    sub.innerHTML = '';
    sub.append(label);
    if (state.status === 'lost' && revealed) {
      const ans = document.createElement('span');
      ans.className = 'sub-answer' + (animate ? ' rise' : '');
      ans.textContent = up(state.answer);
      ans.setAttribute('aria-label', WN.t('the_word_was') + ' ' + up(state.answer));
      sub.append(' · ', ans);
    }
    sub.append(' · ' + tail);
  }

  function renderCurrentRow() {
    if (!state || state.status !== 'playing') return;
    const row = board.children[state.rows.length];
    if (!row) return;
    const letters = [...current];
    [...row.children].forEach((tile, i) => {
      tile.textContent = letters[i] ? up(letters[i]) : '';
      tile.classList.toggle('filled', !!letters[i]);
    });
  }

  function renderKeyboard() {
    const rank = { absent: 1, present: 2, correct: 3 };
    const best = {};
    state.rows.forEach(r => [...r.word].forEach((ch, i) => {
      const m = r.marks[i];
      if (!best[ch] || rank[m] > rank[best[ch]]) best[ch] = m;
    }));

    keyboard.innerHTML = '';
    KEYBOARD[settings.lang].forEach((line, i) => {
      const row = document.createElement('div');
      row.className = 'kb-row';
      if (i === KEYBOARD[settings.lang].length - 1) row.appendChild(keyButton('enter', WN.t('enter'), 'wide'));
      [...line].forEach(ch => {
        const btn = keyButton(ch, up(ch), best[ch] || '');
        if (!ALPHABET[settings.lang].includes(ch)) btn.disabled = true;
        row.appendChild(btn);
      });
      if (i === KEYBOARD[settings.lang].length - 1) row.appendChild(keyButton('back', '⌫', 'wide'));
      keyboard.appendChild(row);
    });
  }

  function keyButton(key, label, cls) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'key ' + cls;
    b.textContent = label;
    b.addEventListener('click', () => { press(key); b.blur(); });
    return b;
  }

  function shake() {
    const row = board.children[state ? state.rows.length : 0];
    if (!row) return;
    row.classList.remove('shake');
    void row.offsetWidth;
    row.classList.add('shake');
  }

  function shareText() {
    const kind = { daily: `${WN.t('share_daily')} ${state.date}`, unlimited: WN.t('share_unlimited'), challenge: WN.t('share_challenge') };
    const head = `WordNerd ${state.lang.toUpperCase()} ${state.length} · ${kind[state.mode]}`;
    const score = (state.status === 'won' ? state.rows.length : 'X') + '/' + state.max + (state.hard ? '*' : '');
    const grid = state.rows.map(r => r.marks.map(m => emoji()[m]).join('')).join('\n');
    return `${head} · ${score}\n\n${grid}`;
  }

  const definitions = {};

  function esc(t) {
    const d = document.createElement('div');
    d.textContent = t;
    return d.innerHTML;
  }

  function renderDefinition(def) {
    const box = $('definitionBox');
    if (!def) {
      box.innerHTML = `<p class="muted">${esc(WN.t('def_unavailable'))}</p>`;
      return;
    }
    if (!def.found) {
      box.innerHTML = `<p class="muted">${esc(WN.t('def_not_found'))}</p>`;
      return;
    }
    const items = def.meanings.map(m => `<li>${m.pos ? `<em>${esc(m.pos)}</em> ` : ''}${esc(m.text)}${m.example ? `<br><span class="example">“${esc(m.example)}”</span>` : ''}</li>`).join('');
    const audio = def.audio ? `<button type="button" class="btn small" id="playAudio" aria-label="${esc(WN.t('listen'))}">🔊 ${esc(WN.t('listen'))}</button>` : '';
    box.innerHTML = `<div class="def-head"><b>${esc(WN.t('meaning'))}</b>${def.phonetic ? `<span class="muted">${esc(def.phonetic)}</span>` : ''}${audio}</div>
      <ol>${items}</ol>
      <small class="muted">${esc(WN.t('source'))}: <a href="${esc(def.url)}" target="_blank" rel="noopener">${esc(def.source)}</a></small>`;
    if (def.audio) $('playAudio').addEventListener('click', () => new Audio(def.audio).play().catch(() => {}));
  }

  async function loadDefinition() {
    const key = state.lang + ':' + state.answer;
    if (key in definitions) return renderDefinition(definitions[key]);
    $('definitionBox').innerHTML = `<p class="muted">${esc(WN.t('def_loading'))}</p>`;
    try {
      const res = await fetch(`api/define.php?lang=${state.lang}&word=${encodeURIComponent(state.answer)}`);
      const data = await res.json();
      definitions[key] = data.ok ? data.definition : null;
    } catch (e) {
      definitions[key] = null;
    }
    if (dialog.open) renderDefinition(definitions[key]);
  }

  function openResult() {
    if (!state || state.status === 'playing') return;
    $('resultTitle').textContent = state.status === 'won'
      ? WN.t('win_titles')[state.rows.length - 1]
      : WN.t('lose_title');
    $('resultAnswer').textContent = up(state.answer);
    const av = $('resultAvatar');
    av.dataset.avatar = dialog.dataset.avatar;
    av.dataset.mood = state.status === 'won' ? 'happy' : 'sad';
    av.classList.toggle('bounce', state.status === 'won');
    WN.renderAvatars(dialog);
    $('shareText').textContent = shareText() + (state.mode === 'daily' ? '\n\n' + WN.t('daily_done') : '');
    $('newGameBtn').hidden = state.mode !== 'unlimited';
    $('challengeBtn').hidden = state.mode !== 'unlimited' || dialog.dataset.guest === '1';
    $('challengeLink').hidden = true;
    updateChallengeLink();
    if (!dialog.open) dialog.showModal();
    loadDefinition();
  }


  async function copy(text) {
    try {
      await navigator.clipboard.writeText(text);
    } catch (e) {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
    }
    showToast(WN.t('copied'));
  }

  $('shareBtn').addEventListener('click', () => copy(shareText()));
  $('newGameBtn').addEventListener('click', () => { dialog.close(); start(true); });

  function updateChallengeLink() {
    const a = $('challengeResults');
    a.hidden = !state.challenge;
    if (state.challenge) a.href = 'challenge.php?id=' + encodeURIComponent(state.challenge);
  }

  $('challengeBtn').addEventListener('click', async () => {
    if (busy) return;
    busy = true;
    try {
      const data = await api('create_challenge', {});
      if (!data || !data.ok) { showToast(WN.t(data ? data.error : 'err_network')); return; }
      state.challenge = data.id;
      const url = new URL('index.php?challenge=' + data.id, location.href).href;
      const input = $('challengeLink');
      input.value = url;
      input.hidden = false;
      input.select();
      updateChallengeLink();
      await copy(url);
      showToast(WN.t('challenge_copied'));
    } catch (e) {
      showToast(WN.t('err_network'));
    } finally {
      busy = false;
    }
  });
  $('closeDialogBtn').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    if (state && state.status === 'lost' && !revealed) {
      revealed = true;
      renderSub(true);
    }
  });

  document.addEventListener('wn:colorblindchange', () => {
    if (dialog.open) $('shareText').textContent = shareText() + (state.mode === 'daily' ? '\n\n' + WN.t('daily_done') : '');
  });

  document.addEventListener('wn:langchange', () => {
    if (!state) return;
    render();
    if (dialog.open) openResult();
  });

  start();
})();
