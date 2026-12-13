// Canlı meydan okuma: oyuncuların tahtaları yan yana çizilir ve birkaç saniyede bir güncellenir
// (oyun ekranında her saniye, böylece rakibin harf yazıp silmesi de görünür).
// Başkalarının harfleri gelmez, sadece renkleri görünür.
(function () {
  const POLL_MS = 2500;

  WN.fetchChallenge = async function (id, round) {
    const params = new URLSearchParams({ id });
    if (round !== undefined && round !== null) params.set('round', round);
    const res = await fetch('api/challenge.php?' + params, { cache: 'no-store' });
    return res.json();
  };

  // Her oyuncu için küçük bir tahta çizer. skipMe: kendi tahtası zaten büyük gösteriliyorsa onu atla.
  WN.renderChallengeBoards = function (container, data, opts = {}) {
    container.innerHTML = '';
    const head = document.createElement('div');
    head.className = 'live-head';
    const roundText = WN.t('round_of', { r: data.round + 1, n: data.rounds === null ? '∞' : data.rounds });
    head.textContent = data.finished
      ? (data.winner ? WN.t('series_winner', { u: '@' + data.winner }) : WN.t('st_draw'))
      : roundText;
    if (data.finished) head.classList.add('done');
    container.appendChild(head);

    const grid = document.createElement('div');
    grid.className = 'live-grid';
    data.boards.forEach(b => {
      if (opts.skipMe && b.me) return;
      const card = document.createElement('div');
      card.className = 'rival' + (b.me ? ' me' : '') + (data.winner === b.name ? ' winner' : '');

      const top = document.createElement('div');
      top.className = 'rival-head';
      const av = document.createElement('span');
      av.className = 'avatar';
      av.style.width = av.style.height = '28px';
      av.dataset.avatar = JSON.stringify(b.avatar);
      const nm = document.createElement('b');
      nm.textContent = '@' + b.name;
      const wins = document.createElement('span');
      wins.className = 'badge';
      wins.textContent = b.wins;
      wins.title = WN.t('ch_round_wins');
      top.append(av, nm, wins);

      const board = document.createElement('div');
      board.className = 'rival-board';
      board.style.setProperty('--cols', data.length);
      for (let r = 0; r < data.max; r++) {
        for (let c = 0; c < data.length; c++) {
          const sq = document.createElement('i');
          const mark = b.rows[r] ? b.rows[r][c] : '';
          // Rakibin o an yazdığı satırda, yazdığı harf kadar kutu dolu görünür.
          const typing = r === b.rows.length && c < (b.typing || 0);
          sq.className = 'rb-sq ' + mark + (typing ? ' typing' : '');
          board.appendChild(sq);
        }
      }

      const st = document.createElement('small');
      st.className = 'rival-status st-' + b.status;
      st.textContent = WN.t('rv_' + b.status, { n: b.attempts, m: data.max });

      card.append(top, board, st);
      grid.appendChild(card);
    });
    container.appendChild(grid);
    if (WN.renderAvatars) WN.renderAvatars(container);
  };

  // Belirli aralıklarla durumu sorar; sayfa arka plandayken sormaz.
  WN.pollChallenge = function (id, getRound, onData, every = POLL_MS) {
    let stopped = false;
    async function tick() {
      if (stopped) return;
      if (!document.hidden) {
        try {
          const data = await WN.fetchChallenge(id, getRound());
          if (data.ok) onData(data);
        } catch (e) { }
      }
      setTimeout(tick, every);
    }
    tick();
    return () => { stopped = true; };
  };

  // challenge.php: lobi ve canlı tahtalar.
  const live = document.getElementById('liveBoards');
  if (!live) return;
  const id = live.dataset.id;
  const version = live.dataset.version;
  const wasReady = live.dataset.ready === '1';
  let lastData = null;

  WN.pollChallenge(id, () => null, data => {
    // Biri katıldı, davet değişti ya da bir tur bitti: sayfanın geri kalanı da güncellensin.
    if (data.version !== version) {
      // Herkes katılınca oyuncular doğrudan oyun ekranına geçer.
      if (!wasReady && data.ready && data.player && data.next !== null) {
        location.href = 'index.php?challenge=' + encodeURIComponent(id);
      } else {
        location.reload();
      }
      return;
    }
    lastData = data;
    if (data.ready) WN.renderChallengeBoards(live, data);
  }, 1500);
  document.addEventListener('wn:langchange', () => { if (lastData) WN.renderChallengeBoards(live, lastData); });
})();
