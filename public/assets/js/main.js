/* Portfolio Thomas Häder – Interaktion
   Alles funktioniert auch ohne JavaScript; dieses Skript ergänzt nur. */
(() => {
  'use strict';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Kopfzeile: Linie erst nach dem Scrollen ---------- */
  const head = document.querySelector('.site-head');
  if (head) {
    const onScroll = () => head.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Einblenden: nur Elemente unterhalb des Sichtbereichs, nur einmal ---------- */
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.remove('pending'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    document.querySelectorAll('.reveal').forEach((el) => {
      if (el.getBoundingClientRect().top > window.innerHeight) {
        el.classList.add('pending');
        io.observe(el);
      }
    });
    // Sicherheitsnetz bei sehr schnellem Scrollen: alles oberhalb des unteren Rands zeigen
    const sweep = () => {
      document.querySelectorAll('.reveal.pending').forEach((el) => {
        if (el.getBoundingClientRect().top < window.innerHeight) { el.classList.remove('pending'); io.unobserve(el); }
      });
    };
    window.addEventListener('scroll', sweep, { passive: true });
    window.addEventListener('resize', sweep);
  }



  /* ---------- Hero-Video: nur wenn vorhanden, nie bei «reduzierter Bewegung» oder Datensparmodus ---------- */
  (() => {
    const media = document.querySelector('.hero-media');
    const video = media && media.querySelector('video');
    const btn = document.querySelector('.hero-pause');
    if (!media || !video) return;
    const drop = () => { media.remove(); if (btn) btn.remove(); };
    const saver = navigator.connection && (navigator.connection.saveData || /(^|-)2g$/.test(navigator.connection.effectiveType || ''));
    if (reduceMotion || saver) { drop(); return; }
    const source = video.querySelector('source');
    if (source) source.addEventListener('error', drop);       // Datei fehlt: Hero bleibt wie bisher
    video.addEventListener('error', drop);
    video.addEventListener('canplay', () => {
      const p = video.play();
      if (p && p.catch) p.catch(drop);
      media.classList.add('is-ready');
      if (btn) btn.hidden = false;
    }, { once: true });
    if (btn) {
      btn.addEventListener('click', () => {
        const paused = btn.getAttribute('aria-pressed') !== 'true';
        btn.setAttribute('aria-pressed', String(paused));
        btn.textContent = paused ? 'Video abspielen' : 'Video pausieren';
        if (paused) video.pause(); else video.play().catch(() => {});
      });
    }
    // Läuft nur, solange der Hero sichtbar ist (spart Akku)
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((es) => es.forEach((e) => {
        if (btn && btn.getAttribute('aria-pressed') === 'true') return;
        if (e.isIntersecting) video.play().catch(() => {}); else video.pause();
      })).observe(media);
    }
  })();

  /* ---------- Auftritt und Takt (nur ohne «reduzierte Bewegung») ---------- */
  if (!reduceMotion) {
    // Hero-Titel: jede Zeile steigt einzeln aus einer Maske (Text bleibt für Screenreader derselbe)
    const h1 = document.querySelector('.hero h1');
    if (h1 && !h1.dataset.split) {
      h1.dataset.split = '1';
      h1.innerHTML = h1.innerHTML.split(/<br\s*\/?>/i)
        .map((part, i) => `<span class="line"><span style="--i:${i}">${part.trim()}</span></span>`).join(' ');
    }

    // REC-Zeile: blinkender Punkt und echter Timecode, der ab Seitenaufruf läuft
    const rec = document.querySelector('.hero-text > .mono');
    if (rec && /00:00:00:00/.test(rec.textContent)) {
      rec.setAttribute('aria-hidden', 'true'); // dekorativ, soll nicht ständig vorgelesen werden
      rec.innerHTML = rec.innerHTML.replace('●', '<span class="rec-dot">●</span>')
        .replace('00:00:00:00', '<span class="tc">00:00:00:00</span>');
      const tc = rec.querySelector('.tc');
      const t0 = performance.now();
      const pad = (n) => String(n).padStart(2, '0');
      const tick = () => {
        const f = Math.floor((performance.now() - t0) / 40); // 25 Bilder pro Sekunde
        const s = Math.floor(f / 25);
        tc.textContent = `${pad(Math.floor(s / 3600))}:${pad(Math.floor(s / 60) % 60)}:${pad(s % 60)}:${pad(f % 25)}`;
        if (!document.hidden) requestAnimationFrame(tick); else document.addEventListener('visibilitychange', () => requestAnimationFrame(tick), { once: true });
      };
      requestAnimationFrame(tick);
    }

    // Lesefortschritt
    const bar = document.createElement('div');
    bar.className = 'progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    const upd = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.transform = `scaleX(${max > 0 ? Math.min(1, window.scrollY / max) : 0})`;
    };
    window.addEventListener('scroll', upd, { passive: true });
    window.addEventListener('resize', upd);
    upd();

    // Überschriften: kursive Wörter unterstreichen sich, sobald die Überschrift im Bild ist
    if ('IntersectionObserver' in window) {
      const hio = new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('in-view'); hio.unobserve(e.target); }
      }), { threshold: .6 });
      document.querySelectorAll('.section h2').forEach((h) => hio.observe(h));
    }

    // Polaroid: leichte Tiefe beim Scrollen (Parallax), nur wenn es sichtbar ist
    const pol = document.querySelector('.polaroid');
    if (pol && window.matchMedia('(min-width: 861px)').matches) {
      let ticking = false;
      window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
          const y = Math.min(window.scrollY, 700);
          pol.style.translate = `0 ${(y * 0.08).toFixed(1)}px`;
          ticking = false;
        });
      }, { passive: true });
    }
  }

  /* ---------- Projekte: aus der Datenbank laden, nach Kategorie filtern (ohne Neuladen) ---------- */
  const works = document.getElementById('works');
  const filterBox = document.getElementById('filters');
  const statusEl = document.getElementById('works-status');
  const emptyEl = document.getElementById('works-empty');
  if (works && filterBox && 'fetch' in window) {
    const fallbackHTML = works.innerHTML;
    let projects = [];
    let active = 'alle';

    const say = (text, bad = false) => {
      statusEl.textContent = text;
      statusEl.classList.toggle('bad', bad);
      statusEl.hidden = !text;
    };
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // Nur eigene Upload-Pfade als Bildquelle zulassen
    const safeCover = (src) => (/^uploads\/[a-f0-9]{20}\.(jpg|png|webp)$/.test(src || '') ? src : '');
    // Vorschaubild vom Anbieter (Spotify/YouTube/Vimeo): nur https und bekannte Bild-Hosts
    const safeThumb = (src) => (/^https:\/\/([a-z0-9-]+\.)*(scdn\.co|spotifycdn\.com|ytimg\.com|vimeocdn\.com)\//.test(src || '') ? src : '');

    function card(p) {
      const meta = [p.category.name, p.client, p.year].filter(Boolean).join(' · ');
      let visual;
      if (safeCover(p.cover)) {
        visual = `<div class="work-visual"><img src="${esc(p.cover)}" alt="" loading="lazy"></div>`;
      } else if (safeThumb(p.thumb)) {
        visual = `<div class="work-visual"><img src="${esc(p.thumb)}" alt="" loading="lazy" referrerpolicy="no-referrer"></div>`;
      } else if (p.category.slug === 'film') {
        visual = '<div class="work-visual reels" aria-hidden="true"><i></i><i></i><i></i></div>';
      } else if (p.category.slug === 'moderation') {
        visual = `<div class="work-visual stage" aria-hidden="true"><span>${esc(p.title)}</span></div>`;
      } else if (p.category.slug === 'podcast' || p.category.slug === 'audio') {
        // Wellenform: Höhen aus dem Titel abgeleitet, damit jede Karte anders aussieht
        let h = 7;
        for (const ch of p.title) h = (h * 31 + ch.charCodeAt(0)) % 9973;
        const bars = Array.from({ length: 24 }, (_, i) => {
          h = (h * 1103 + 12345 + i) % 9973;
          return `<i style="--h:${20 + (h % 70)};--n:${i}"></i>`;
        }).join('');
        visual = `<div class="work-visual sound" aria-hidden="true"><div class="bars">${bars}</div></div>`;
      } else {
        visual = `<div class="work-visual generic" aria-hidden="true"><span>${esc(p.category.name)}</span></div>`;
      }
      return `<article class="work">
        <a class="work-link" href="${esc(p.url)}">
          ${visual}
          <span class="mono">${esc(meta)}</span>
          <h3 class="work-title">${esc(p.title)}</h3>
          ${p.summary ? `<span class="work-finish">${esc(p.summary)}</span>` : ''}
        </a>
      </article>`;
    }

    function render() {
      const shown = active === 'alle' ? projects : projects.filter((p) => p.category.slug === active);
      works.innerHTML = shown.map(card).join('');
      works.querySelectorAll('.work').forEach((el, i) => { el.style.setProperty('--i', i); el.classList.add('enter'); });
      emptyEl.hidden = shown.length > 0;
      const label = active === 'alle' ? 'alle Projekte' : (filterBox.querySelector(`[data-cat="${active}"]`)?.firstChild?.textContent || '');
      say(`${shown.length} ${shown.length === 1 ? 'Projekt' : 'Projekte'}${active === 'alle' ? '' : ' · ' + label}`);
    }

    function buildFilters(categories) {
      const all = [{ slug: 'alle', name: 'Alle', count: projects.length }, ...categories];
      filterBox.innerHTML = all.map((c) =>
        `<button type="button" class="chip" data-cat="${esc(c.slug)}" aria-pressed="${c.slug === active}">${esc(c.name)}<span class="count">${c.count}</span></button>`
      ).join('');
      filterBox.hidden = false;
    }

    filterBox.addEventListener('click', (ev) => {
      const btn = ev.target.closest('.chip');
      if (!btn) return;
      active = btn.dataset.cat;
      filterBox.querySelectorAll('.chip').forEach((c) => c.setAttribute('aria-pressed', String(c === btn)));
      render();
    });

    async function load() {
      say('Projekte werden geladen …');
      try {
        const res = await fetch('api/projects.php', { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || 'Fehler');
        if (!data.projects.length) { say(''); return; }   // noch nichts in der Datenbank: Ausweichversion bleibt
        projects = data.projects;
        buildFilters(data.categories);
        render();
      } catch (err) {
        works.innerHTML = fallbackHTML;
        say('Die Projekte konnten nicht geladen werden. Gezeigt wird eine feste Auswahl.', true);
      }
    }
    load();
  }

  /* ---------- Stimme: Wellenform + Transkript im Takt ---------- */
  const voice = document.getElementById('stimme');
  if (voice) {
    const btn = voice.querySelector('.play');
    const label = voice.querySelector('.play-label');
    const canvas = voice.querySelector('.wave');
    const timeEl = voice.querySelector('.voice-time');
    const audio = document.getElementById('stimme-audio');
    const lines = [...voice.querySelectorAll('.transcript span')];
    const ctx = canvas.getContext('2d');
    const BARS = 96;
    let duration = 20;
    let peaks = fallbackPeaks(BARS);
    let playing = false;
    let readAlong = false;   // Mitlesen ohne Aufnahme, falls noch keine Datei existiert
    let readStart = 0;
    let readOffset = 0;
    let raf = 0;

    // Gleichmässige Ersatz-Wellenform, bis die echte Aufnahme geladen ist
    function fallbackPeaks(n) {
      const out = [];
      for (let i = 0; i < n; i++) {
        const v = Math.abs(Math.sin(i * 0.37) * 0.55 + Math.sin(i * 0.11 + 1) * 0.35 + Math.sin(i * 1.7) * 0.1);
        out.push(0.18 + v * 0.75);
      }
      return out;
    }

    // Echte Spitzenwerte aus der Audiodatei berechnen (Web Audio API)
    async function loadRealPeaks() {
      try {
        const res = await fetch(audio.getAttribute('src'));
        if (!res.ok) return;
        const buf = await res.arrayBuffer();
        const AC = window.AudioContext || window.webkitAudioContext;
        const ac = new AC();
        const decoded = await ac.decodeAudioData(buf);
        const data = decoded.getChannelData(0);
        const block = Math.floor(data.length / BARS);
        const raw = [];
        for (let i = 0; i < BARS; i++) {
          let sum = 0;
          for (let j = 0; j < block; j++) sum += Math.abs(data[i * block + j]);
          raw.push(sum / block);
        }
        const max = Math.max(...raw) || 1;
        peaks = raw.map((v) => 0.08 + (v / max) * 0.92);
        duration = decoded.duration;
        ac.close && ac.close();
        draw(0);
        setTime(0);
      } catch (_) { /* keine Aufnahme vorhanden: Ersatz-Wellenform bleibt */ }
    }

    function draw(progress) {
      const dpr = window.devicePixelRatio || 1;
      const w = canvas.clientWidth, h = canvas.clientHeight;
      if (canvas.width !== Math.round(w * dpr)) { canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr); }
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);
      const gap = 2;
      const bw = Math.max(1, (w - gap * (BARS - 1)) / BARS);
      const played = '#f1ece4', rest = 'rgba(241, 236, 228, 0.35)';
      peaks.forEach((p, i) => {
        const x = i * (bw + gap);
        const bh = Math.max(2, p * h);
        ctx.fillStyle = (i / BARS) < progress ? played : rest;
        ctx.fillRect(x, (h - bh) / 2, bw, bh);
      });
    }

    function fmt(s) { s = Math.max(0, Math.floor(s)); return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`; }
    function setTime(t) { timeEl.textContent = `${fmt(t)} / ${fmt(duration)}`; }

    function current() {
      return readAlong ? readOffset + (performance.now() - readStart) / 1000 : audio.currentTime;
    }

    function highlight(t) {
      lines.forEach((l, i) => {
        const start = parseFloat(l.dataset.t);
        const next = lines[i + 1] ? parseFloat(lines[i + 1].dataset.t) : duration;
        l.classList.toggle('is-now', t >= start && t < next);
        l.classList.toggle('is-done', t >= next);
      });
    }

    function tick() {
      const t = Math.min(current(), duration);
      draw(t / duration); setTime(t); highlight(t);
      if (t >= duration) { stop(true); return; }
      raf = requestAnimationFrame(tick);
    }

    const box = voice.querySelector('.transcript-box');
    function start() {
      if (box) box.open = true;
      playing = true;
      btn.setAttribute('aria-pressed', 'true');
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(tick);
    }
    function stop(ended) {
      playing = false;
      btn.setAttribute('aria-pressed', 'false');
      cancelAnimationFrame(raf);
      if (readAlong) readOffset = ended ? 0 : current();
      if (ended) { if (!readAlong) audio.currentTime = 0; draw(1); highlight(duration); }
    }

    btn.addEventListener('click', async () => {
      if (playing) { readAlong ? stop(false) : audio.pause(); return; }
      if (readAlong) { readStart = performance.now(); start(); return; }
      try {
        await audio.play();
      } catch (_) {
        // Noch keine Aufnahme: Transkript im gleichen Takt mitlesen
        readAlong = true;
        label.textContent = 'Mitlesen (Aufnahme folgt)';
        readStart = performance.now(); readOffset = 0;
        start();
      }
    });
    audio.addEventListener('play', start);
    audio.addEventListener('pause', () => stop(false));
    audio.addEventListener('ended', () => stop(true));
    audio.addEventListener('loadedmetadata', () => { if (isFinite(audio.duration)) duration = audio.duration; });

    // In der Wellenform springen
    canvas.addEventListener('click', (ev) => {
      const r = canvas.getBoundingClientRect();
      const t = ((ev.clientX - r.left) / r.width) * duration;
      if (readAlong) { readOffset = t; readStart = performance.now(); }
      else if (audio.readyState > 0) audio.currentTime = t;
      draw(t / duration); setTime(t); highlight(t);
    });

    window.addEventListener('resize', () => draw(current() / duration));
    draw(0); setTime(0);
    // Echte Wellenform erst laden, wenn die Stimme sichtbar wird
    if ('IntersectionObserver' in window) {
      const vo = new IntersectionObserver((e) => { if (e[0].isIntersecting) { loadRealPeaks(); vo.disconnect(); } });
      vo.observe(voice);
    } else { loadRealPeaks(); }
  }

  /* ---------- Kontaktformular: prüfen und ohne Neuladen senden ---------- */
  const form = document.querySelector('.form');
  if (form) {
    const status = form.querySelector('.form-status');
    const send = form.querySelector('.send');
    const rules = {
      'f-name': (v) => v.trim().length >= 2 || 'Bitte geben Sie Ihren Namen an.',
      'f-email': (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Bitte prüfen Sie die E-Mail-Adresse.',
      'f-body': (v) => v.trim().length >= 10 || 'Erzählen Sie mir in ein paar Worten vom Anlass.',
    };
    const check = (id) => {
      const el = document.getElementById(id);
      const res = rules[id](el.value);
      const msg = res === true ? '' : res;
      el.setAttribute('aria-invalid', msg ? 'true' : 'false');
      el.setAttribute('aria-describedby', id + '-err');
      document.getElementById(id + '-err').textContent = msg;
      return !msg;
    };
    Object.keys(rules).forEach((id) => document.getElementById(id).addEventListener('blur', () => check(id)));

    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const ok = Object.keys(rules).map(check).every(Boolean);
      if (!ok) { status.className = 'form-status bad'; status.textContent = 'Bitte ergänzen Sie die markierten Felder.'; return; }
      send.disabled = true; status.className = 'form-status'; status.textContent = 'Wird gesendet …';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) throw new Error(data.error || 'Die Anfrage konnte nicht gesendet werden.');
        form.reset();
        status.className = 'form-status ok';
        status.textContent = 'Danke! Ihre Anfrage ist angekommen. Ich melde mich innert zwei Arbeitstagen.';
      } catch (err) {
        status.className = 'form-status bad';
        status.textContent = err.message + ' Bitte versuchen Sie es später nochmals.';
      } finally {
        send.disabled = false;
      }
    });
  }
})();
