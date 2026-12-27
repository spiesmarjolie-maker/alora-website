/* Alora: one continuous scroll piece. The golden opening plays by itself; visitor-driven motion (scrub) always runs, even with
   "reduce motion" on; only things that move by themselves (smoothing, reveals) are switched off. */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---- Loading screen (home): the site opens only once the film, photos and fonts are all in ----------
  const loader = $('[data-loader]');
  let lenis = null;
  let opening = () => {};         // starts the golden opening once the loading screen lifts
  let filmDone, filmIn = false;   // filmIn: the film itself has arrived (not just given up on)
  const filmReady = new Promise((r) => { filmDone = r; });
  if (!$('[data-film-video]')) filmDone();
  const prog = { film: 0, page: 0 };
  const showProg = () => {
    if (!loader) return;
    const p = Math.min(1, prog.film * 0.85 + prog.page * 0.15);
    $('[data-loader-bar]', loader).style.transform = `scaleX(${p})`;
    $('[data-loader-pct]', loader).textContent = `${Math.round(p * 100)}%`;
  };
  if (loader) {
    const pageLoaded = new Promise((r) => (document.readyState === 'complete' ? r() : addEventListener('load', r, { once: true })))
      .then(() => { prog.page = 1; showProg(); });
    const fonts = document.fonts ? document.fonts.ready : Promise.resolve();
    const everything = Promise.all([pageLoaded, fonts, filmReady]);
    const tooLong = new Promise((r) => setTimeout(r, 30000));   // a very slow line still gets in, never stuck
    Promise.race([everything, tooLong]).then(() => {
      prog.film = prog.page = 1; showProg();
      // Not here in time: open with the still logo and drawn branch; the film takes over at the top once it arrives.
      if (!filmIn) $('.film__stage')?.classList.add('is-filmless');
      setTimeout(() => {
        // Two frames so the first film frame is painted under the loader before it lifts.
        requestAnimationFrame(() => requestAnimationFrame(() => {
          loader.classList.add('is-done');
          document.documentElement.classList.remove('is-loading');
          lenis?.start();
          window.ScrollTrigger?.refresh();
          opening();
          setTimeout(() => loader.remove(), 1400);
        }));
      }, 250);
    });
  }

  // ---- Bag: add without leaving the page ----------------------------------
  const toast = $('[data-toast]');
  let toastTimer;
  const say = (msg) => {
    toast.textContent = msg;
    toast.classList.add('is-on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-on'), 2600);
  };
  if (toast.textContent.trim()) toastTimer = setTimeout(() => toast.classList.remove('is-on'), 3200);

  const addToBag = async (id, qty = 1, option = '') => {
    const body = new FormData();
    body.set('csrf', window.ALORA.csrf);
    body.set('id', id);
    body.set('qty', qty);
    if (option) body.set('option', option);
    try {
      const r = await fetch('/bag/', { method: 'POST', body, headers: { Accept: 'application/json' } });
      const j = await r.json();
      const c = $('[data-bag-count]');
      c.textContent = j.count;
      c.hidden = !j.count;
      say(j.message);
    } catch {
      say('Could not add that. Please try again.');
    }
  };
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-add]');
    if (!b) return;
    e.preventDefault();
    addToBag(b.dataset.add);
  });
  const form = $('[data-add-form]');
  form?.addEventListener('submit', (e) => {
    if (form.picture?.files.length) return;      // an own picture goes up with the normal form
    e.preventDefault();
    addToBag(form.id.value, form.qty.value, form.querySelector('input[name=option]:checked')?.value || '');
  });

  // ---- Product gallery ------------------------------------------------------
  const main = $('[data-main]');
  const thumbs = $$('[data-thumb]');
  thumbs.forEach((t) => t.addEventListener('click', () => {
    const p = t.dataset.thumb;
    main.src = `/media/${p}-600.webp`;
    main.srcset = [600, 1200, 1600].map((w) => `/media/${p}-${w}.webp ${w}w`).join(', ');
    $$('[data-thumb]').forEach((x) => x.removeAttribute('aria-current'));
    t.setAttribute('aria-current', 'true');
    // Photos of one colour (Spa Set): photo and colour choice always match.
    const o = t.dataset.opt && $$('input[name=option]', form).find((i) => i.value === t.dataset.opt);
    if (o) o.checked = true;
  }));
  $$('input[name=option]').forEach((i) => i.addEventListener('change', () => thumbs.find((t) => t.dataset.opt === i.value)?.click()));
  const step = (d) => { const n = thumbs.findIndex((t) => t.getAttribute('aria-current')); thumbs[(n + d + thumbs.length) % thumbs.length].click(); };
  $$('[data-step]').forEach((b) => b.addEventListener('click', () => step(+b.dataset.step)));
  const frame = $('.pd__main');
  if (frame && thumbs.length > 1) {              // swipe sideways through the photos
    let x0 = null, y0 = 0;
    frame.addEventListener('touchstart', (e) => { x0 = e.touches.length === 1 ? e.touches[0].clientX : null; y0 = e.touches[0].clientY; }, { passive: true });
    frame.addEventListener('touchend', (e) => {
      const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (x0 !== null && Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.5) step(dx < 0 ? 1 : -1);
    }, { passive: true });
  }

  // ---- Checkout: locker vs door delivery, live total --------------------------
  const money = (c) => 'R' + (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  $$('[data-ship]').forEach((r) => r.addEventListener('change', () => {
    // Pick-up (data-address="collect") swaps the details and the Payfast button for one WhatsApp button.
    $$('[data-for-address]').forEach((box) => { box.hidden = box.dataset.forAddress !== r.dataset.address; });
    $$('[data-not-collect]').forEach((box) => { box.hidden = r.dataset.address === 'collect'; });
    const total = $('[data-total]');
    $('[data-ship-cost]').textContent = money(+r.dataset.price);
    total.textContent = money(+total.dataset.subtotal + +r.dataset.price);
  }));

  // ---- Scroll choreography ---------------------------------------------------
  if (!window.gsap || !window.ScrollTrigger) { filmDone(); return; }
  gsap.registerPlugin(ScrollTrigger);

  if (!calm && window.Lenis) {
    lenis = new Lenis({ lerp: 0.1, smoothWheel: true });
    if (loader) lenis.stop();                  // no scrolling until the loading screen lifts
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((t) => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
  }

  // Prepare an SVG path to be "drawn" by animating its dash offset.
  const drawable = (path) => {
    const len = path.getTotalLength();
    gsap.set(path, { strokeDasharray: len, strokeDashoffset: len });
    return path;
  };

  const film = $('[data-film]');
  const nav = $('[data-nav]');
  if (film) {
    const stage = $('.film__stage', film);
    const scene = (n) => $(`[data-scene="${n}"]`, film);
    const pieces = (...k) => k.map((c) => $(`.piece--${c}`, film)).filter(Boolean);
    const branchLines = $$('.film__branch .draw', film).map(drawable);
    const olives = $$('.film__branch .olive', film);

    const words = (n) => $('.scene-in', scene(n));   // scenes 1 and 2: the opening moves the words, the scroll moves the scene
    gsap.set([3, 4, 5].map(scene), { autoAlpha: 0, y: 40 });
    gsap.set(words(2), { autoAlpha: 0, y: 40 });
    // Centred with percentages so pixel moves (y) can be layered on top.
    gsap.set(['.film__logo', '.piece--gift', '.film__glow'], { xPercent: -50, yPercent: -50, x: 0, y: 0 });
    gsap.set(olives, { scale: 0, transformOrigin: '50% 50%' });

    // The opening plays by itself, no scrolling needed (owner 27 Dec): logo → liquid gold → olive branch.
    // The film does the gold; the still logo, glow and drawn branch only show if the film could not load (.is-filmless).
    const intro = gsap.timeline({ paused: true, defaults: { ease: 'power2.inOut', duration: 1 } })
      .fromTo('.film__glow', { autoAlpha: 0.35, scale: 0.8 }, { autoAlpha: 1, scale: 1.15, duration: 4, ease: 'none' }, 0)
      .to(words(1), { autoAlpha: 0, y: -40, duration: 0.9 }, 2.6)
      .to('.film__logo', { scale: 0.7, y: -70, autoAlpha: 0.35, duration: 2 }, 2.2)
      .to('.film__branch', { autoAlpha: 1, duration: 0.6 }, 3)
      .to(branchLines, { strokeDashoffset: 0, stagger: 0.16, duration: 2 }, 3)
      .to(olives, { scale: 1, stagger: 0.2, ease: 'back.out(2)', duration: 0.6 }, 5)
      .to(words(2), { autoAlpha: 1, y: 0, duration: 1.1, ease: 'power2.out' }, 6.4);

    const out = () => ({ autoAlpha: 0, y: -40, duration: 0.5 });
    const IVORY = 10.5;   // on the scroll timeline: from here the picture is light, so the nav turns dark on light
    const handOver = (s) => { nav.classList.toggle('is-over-dark', s.progress * (s.animation?.duration() || 12.6) < IVORY); roll(); };
    let roll = () => {};  // keeps the film in step with where the visitor is (below)
    const tl = gsap.timeline({
      defaults: { ease: 'power2.inOut', duration: 1 },
      scrollTrigger: {
        trigger: film, pin: stage, start: 'top top', end: '+=620%', scrub: 0.8, anticipatePin: 1,
        onUpdate: (s) => handOver(s), onRefresh: (s) => handOver(s),
      },
    });

    // 2 → 3: the words go, the light dims over the branch, and only then jewellery and nails float in.
    // Every group has left before the next one arrives, so nothing lies on top of anything else (owner 24 Dec).
    tl.to([scene(1), scene(2)], out(), 0.3)
      .to(['.film__logo', '.film__branch'], { opacity: 0, duration: 0.5 }, 0.3)
      .to('.film__veil', { autoAlpha: 1, duration: 1, ease: 'sine.inOut' }, 0.3)
      .fromTo('.film__dust', { yPercent: 0 }, { yPercent: -25, duration: 10.6, ease: 'none' }, 0.3)   // the gold flakes keep drifting
      .fromTo(pieces('a', 'b', 'c'), { autoAlpha: 0, y: 120, scale: 0.85, rotate: (i) => [-6, 5, -3][i] },
        { autoAlpha: 1, y: 0, scale: 1, rotate: (i) => [-3, 3, -1][i], stagger: 0.18, duration: 1 }, 1.1)
      .to(scene(3), { autoAlpha: 1, y: 0, duration: 0.6 }, 1.4)

    // 3 → 4: the next pieces take their place.
      .to(scene(3), out(), 3.3)
      .to(pieces('a', 'b', 'c'), { autoAlpha: 0, y: -90, stagger: 0.05, duration: 0.6, ease: 'power2.in' }, 3.3)
      .fromTo(pieces('d', 'e', 'f', 'g'), { autoAlpha: 0, y: 120, scale: 0.85 },
        { autoAlpha: 1, y: 0, scale: 1, stagger: 0.18, duration: 1 }, 3.9)
      .to(scene(4), { autoAlpha: 1, y: 0, duration: 0.6 }, 4.1)

    // 4 → 5: the gift arrives in the light.
      .to(scene(4), out(), 6.5)
      .to(pieces('d', 'e', 'f', 'g'), { autoAlpha: 0, y: -90, stagger: 0.05, duration: 0.6, ease: 'power2.in' }, 6.5)
      .fromTo(pieces('gift'), { autoAlpha: 0, scale: 0.6 }, { autoAlpha: 1, scale: 1, duration: 1.1, ease: 'power3.out' }, 7.15)
      .to(scene(5), { autoAlpha: 1, y: 0, duration: 0.6 }, 7.4)

    // 5 → shop: black warms to ivory and the film hands over to the page.
      .to(scene(5), { autoAlpha: 0, duration: 0.5 }, 9.4)
      .to('.film__glow', { autoAlpha: 0, duration: 0.6 }, 9.4)
      // The gift drifts away softly; no shapes or flashes on the way out.
      .to(pieces('gift'), { autoAlpha: 0, y: -30, duration: 0.7, ease: 'sine.inOut' }, 9.4)
      .to('.film__warm', { autoAlpha: 0.92, duration: 1.2, ease: 'sine.inOut' }, 8.1)
      .to('.film__warm', { autoAlpha: 0, duration: 1.1, ease: 'sine.inOut' }, 10.3)
      .to('.film__veil', { autoAlpha: 0, duration: 1.2, ease: 'sine.inOut' }, 9.7)
      .set(stage, { '--shade': 0, backgroundColor: '#f8f4ec' }, 11.1) // ivory behind the silk: no dark line at its lower edge
      .set($('.film__glow, .film__pieces, .film__copy, .film__logo, .film__branch', stage), { autoAlpha: 0 }, 11.1)
      // Full-screen satin, always moving; its lower edge softly melts into ivory so that, when the pin lets
      // go, the silk lifts away with the page and "New in" follows on straight from it with no seam.
      .to('.film__hem', { autoAlpha: 1, duration: 1.2, ease: 'sine.inOut' }, 11.3)
      // The satin keeps flowing while a few pieces pop up onto it, one after another (owner 2 Dec).
      .fromTo('.film__shelf-label', { autoAlpha: 0, y: 24 }, { autoAlpha: 1, y: 0, duration: 0.5, ease: 'power2.out' }, 11)
      .fromTo('.film__shelf .shelf__item', { autoAlpha: 0, y: 90, scale: 0.7 },
        { autoAlpha: 1, y: 0, scale: 1, stagger: 0.22, duration: 0.7, ease: 'back.out(1.7)' }, 11.2);
    // As the silk scrolls away it drifts a little slower than the page and settles, like fabric lifting off.
    const drape = $('.film__drape', stage);
    if (drape) gsap.fromTo(drape, { yPercent: 0, scale: 1 }, {
      yPercent: 22, scale: 1.06, ease: 'none',
      scrollTrigger: { trigger: film, start: 'bottom bottom', end: 'bottom top', scrub: true },
    });
    const newIn = $('.sec--new .sec__head');
    if (newIn) gsap.fromTo(newIn, { autoAlpha: 0, y: 40 }, {
      autoAlpha: 1, y: 0, ease: 'power2.out',
      scrollTrigger: { trigger: '.sec--new', start: 'top 95%', end: 'top 45%', scrub: true },
    });

    // The Flow film plays as a real video, never frame by frame with the scroll, so it always flows. One file, four parts:
    // the opening (0 to b0), the branch breathing in the light (b0 to b1, round and round), the light flooding into
    // silk (c0 to s0) and the silk moving (s0 to s1, round and round). Both rounds join where the movement stands still.
    const PART = { b0: 11.708, b1: 20.083, c0: 20.083, s0: 26.354, s1: 35.25 };
    const video = $('[data-film-video]', film);
    if (video) {
      // Held in memory as a blob: jumping between the parts then never waits on the network or on server range support.
      // Full HD on computers, its own upright cut on phones (less data); the loading screen shows how far the download is.
      const filmless = () => { stage.classList.add('is-filmless'); filmDone(); }; // logo and drawn branch take over
      if (innerWidth < 900) video.poster = video.dataset.posterNarrow;
      const wide = innerWidth >= 900;
      const upright = innerWidth >= 600 ? video.dataset.srcTablet : video.dataset.srcNarrow;   // iPads held upright get their own sharp cut
      const url = !wide ? upright
        : innerWidth * devicePixelRatio > 2000 ? video.dataset.srcSharp : video.dataset.srcWide; // 1440p for sharp screens
      // Slow line (over 15 s still to go after 2.5 s): open with the light cut, then fetch the HD one quietly
      // and swap it in while the film is hidden behind the light.
      const light = (wide ? video.dataset.srcWide : upright).replace('.mp4', '-light.mp4');
      const get = async (u, bar, maySwitch) => {
        const stop = new AbortController(), r = await fetch(u, { signal: stop.signal });
        if (!r.ok) throw r.status;
        const size = +r.headers.get('content-length') || 8e6, t0 = performance.now();
        if (!r.body) return r.blob();
        const reader = r.body.getReader(), parts = [];
        let got = 0;
        for (;;) {
          const { done, value } = await reader.read();
          if (done) break;
          parts.push(value);
          got += value.length;
          const t = performance.now() - t0;
          if (maySwitch && t > 2500 && (t * (size - got)) / got > 15000) { stop.abort(); return null; }
          if (bar) { prog.film = Math.max(prog.film, Math.min(0.97, got / size)); showProg(); }
        }
        return new Blob(parts, { type: 'video/mp4' });
      };
      const play = (b) => { video.preload = 'auto'; video.src = URL.createObjectURL(b); };
      video.addEventListener('loadeddata', () => { filmIn = true; prog.film = 1; showProg(); filmDone(); }, { once: true });
      video.addEventListener('error', filmless, { once: true });
      get(url, true, true).then(async (b) => {
        if (b) return play(b);
        play(await get(light, true));
        if (navigator.connection?.saveData) return;
        hd = await get(url).catch(() => null);
      }).catch(filmless);
      let hd = null, part = '', seen = true, still = calm;   // still: "reduce motion", or a phone that will not play by itself
      const at = (t) => { if (Math.abs(video.currentTime - t) > 0.03) video.currentTime = t; };
      const go = () => {
        if (still || !seen) return;
        video.play().catch((e) => { if (e.name === 'NotAllowedError') { still = true; part = ''; roll(); intro.progress(1); } });
      };
      roll = () => {
        if (!started || video.readyState < 1) return;
        const t = tl.time(), now = t < 1.25 ? 'open' : t < 9.7 ? 'behind' : 'silk';
        if (now === part) return;
        const was = part;
        part = now;
        if (now === 'open') { if (still || was) at(PART.b0 + 0.01); go(); }        // back at the top: the branch, not the whole opening again
        else if (now === 'behind') {                                              // the light covers the film: rest, and wait at the flood of light
          video.pause();
          if (hd) { video.src = URL.createObjectURL(hd); hd = null; }
          at(PART.c0 + 0.01);
        } else { at(still ? PART.s0 : PART.c0 + 0.01); go(); }
      };
      gsap.ticker.add(() => {
        roll();
        const t = video.currentTime;
        if (part === 'open' && t >= PART.b1 - 0.03) video.currentTime = PART.b0;
        else if (part === 'silk' && t >= PART.s1 - 0.03) video.currentTime = PART.s0;
      });
      new IntersectionObserver(([e]) => { seen = e.isIntersecting; if (!seen) video.pause(); else if (part && part !== 'behind') go(); }).observe(stage);
      document.addEventListener('visibilitychange', () => { if (!document.hidden && part && part !== 'behind') go(); });
      // A phone in battery saver only plays after a touch: then the branch and the silk come alive.
      addEventListener('touchend', () => { if (still && !calm) { still = false; if (part !== 'behind') go(); } }, { once: true, passive: true });
      tl.to(drape, { autoAlpha: 0, duration: 0.5, ease: 'none' }, 0.75).to(drape, { autoAlpha: 1, duration: 0.5, ease: 'none' }, 9.15);   // no ghost of the branch behind the products
      tl.to(stage, { '--shade': 0, duration: 0.8 }, 9.7);   // lift the reading shade off the bright silk
    }
    // Start together: the words of the opening follow the film.
    let started = false;
    opening = () => { if (started) return; started = true; if (calm) intro.progress(1); else intro.play(0); roll(); };
    if (!loader) opening();
    // No film (yet): the black stage fades evenly to ivory instead. Hidden by CSS while the film is in charge.
    tl.fromTo('.film__ivory', { autoAlpha: 0 }, { autoAlpha: 1, duration: 1.1, ease: 'sine.inOut' }, 9.9);

    nav.classList.add('is-over-dark');
  }

  // Categories: vertical scroll walks sideways through the shop.
  const rail = $('[data-rail]');
  if (rail) {
    const track = $('[data-rail-track]', rail);
    const dist = () => Math.max(0, track.scrollWidth - innerWidth);
    gsap.to(track, {
      x: () => -dist(), ease: 'none',
      scrollTrigger: { trigger: rail, pin: $('.rail__pin', rail), start: 'top top', end: () => `+=${dist()}`, scrub: 0.6, invalidateOnRefresh: true },
    });
  }

  // Everything else glides into its place once, in reading order.
  if (!calm) {
    ScrollTrigger.batch('[data-reveal]', {
      start: 'top 90%',
      once: true,
      onEnter: (els) => gsap.to(els, { autoAlpha: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.07 }),
    });
  }

  // ---- Home decoration: the gold leaves drift a little as the page scrolls (deeper leaves move more) ----
  if (!calm) {
    $$('.deco__sprig[data-depth]').forEach((leaf) => {
      const sec = leaf.closest('.has-deco');
      const d = 80 * +leaf.dataset.depth;   // the CSS sway uses transform; the drift uses the separate translate property
      ScrollTrigger.create({ trigger: sec, start: 'top bottom', end: 'bottom top',
        onUpdate: (st) => { leaf.style.translate = `0 ${(d / 2 - st.progress * d).toFixed(1)}px`; } });
    });
  }

  // ---- Blind Date with a Book: the drawing follows the genre and colour ------
  const blind = $('[data-blind]');
  if (blind) {
    const show = () => {
      const of = (n) => $(`input[name=${n}]:checked`, blind).value, g = of('genre'), tag = $('[data-blind-tag]', blind), pic = $('[data-blind-photo]', blind);
      tag.textContent = g; tag.style.fontSize = g.length > 18 ? '35px' : g.length > 12 ? '41px' : '';
      $('[data-blind-lang]', blind).textContent = 'IN ' + of('language').toUpperCase();
      const file = '/media/c/book2-' + of('colour').toLowerCase(), set = `${file}-600.webp 600w, ${file}-1200.webp 1200w, ${file}-1600.webp 1344w`;
      if (pic.srcset.includes(file)) return;
      const next = new Image(); next.sizes = pic.sizes; next.srcset = set;   // swap only once the new photo is here, so nothing flashes
      next.decode().catch(() => {}).then(() => { if ('/media/c/book2-' + of('colour').toLowerCase() === file) { pic.srcset = set; pic.src = file + '-1200.webp'; } });
    };
    blind.addEventListener('change', show); show();
  }

  // ---- Mystery Scoop: the total follows the number of scoops ----------------
  const rand = (c) => 'R' + (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  const scoop = $('[data-scoop]');
  if (scoop) {
    const each = +scoop.dataset.each;
    const total = $('[data-scoop-total]', scoop);
    scoop.addEventListener('change', () => { total.textContent = rand(each * +($('input[name=qty]:checked', scoop)?.value || 1)); });
  }

  // ---- Mystery Scoop: scoop it yourself (bowl of gold olives -> mirror tray, one tap = one scoop) ----
  const play = $('[data-scoop-play]');
  if (play && scoop) {
    const pile = $('[data-sp-pile]', play), tool = $('[data-sp-tool]', play), bowl = $('[data-sp-bowl]', play);
    const go = $('[data-sp-go]', play), undo = $('[data-sp-undo]', play), count = $('[data-sp-count]', play);
    const dir = bowl.src.replace(/olive-bowl\.webp.*$/, '');
    const PER = 8, MAX = 7, each = +scoop.dataset.each;
    // Where olives land on the tray (% of the tray box): a mound that grows from the middle outwards and upwards.
    let seed = 7;
    const rnd = () => ((seed = (seed * 9301 + 49297) % 233280) / 233280);
    const spots = [];
    for (let i = 0; i < PER * MAX; i++) {
      const layer = i < 34 ? 0 : i < 50 ? 1 : 2;
      const j = layer === 0 ? i : layer === 1 ? i - 34 : i - 50;
      const n = [34, 16, 6][layer], spread = [1, .62, .3][layer];
      const t = Math.sqrt((j + .5) / n), a = j * 2.39996 + layer;
      spots.push({ x: 50 + Math.cos(a) * t * 34 * spread, y: 54 + Math.sin(a) * t * 22 * spread - layer * 11,
        r: Math.round(rnd() * 360), img: Math.floor(rnd() * 12), z: Math.round(100 + Math.sin(a) * t * 50) + layer * 100 });
    }
    let n = 0, busy = Promise.resolve();
    const radios = $$('input[name=qty]', scoop);
    const setQty = (q) => {
      const r = radios.find((x) => +x.value === Math.max(1, q));
      if (r && !r.checked) { r.checked = true; scoop.dispatchEvent(new Event('change', { bubbles: true })); }
    };
    const show = () => {
      count.innerHTML = n ? `<strong>${n}</strong> ${n === 1 ? 'scoop' : 'scoops'} on your tray · ${rand(each * n)}`
        : 'Tap <strong>Scoop!</strong> to fill your tray';
      go.disabled = n >= MAX;
      go.textContent = n >= MAX ? '7 is the max' : n ? 'One more scoop' : 'Scoop!';
      undo.hidden = n < 1;
    };
    const box = (el) => { const a = el.getBoundingClientRect(), p = play.getBoundingClientRect(); return { x: a.left - p.left, y: a.top - p.top, w: a.width, h: a.height }; };
    const olive = (s) => {
      const o = document.createElement('span');
      o.className = 'sp__olive';
      o.style.cssText = `left:${s.x}%;top:${s.y}%;--r:${s.r}deg;z-index:${s.z}`;
      o.innerHTML = `<img src="${dir}olive-${s.img}.webp?v=2" alt="">`;
      return o;
    };
    const sparkle = (x, y) => {
      for (let i = 0; i < 9; i++) {
        const s = document.createElement('span');
        s.className = 'sp__spark';
        s.style.cssText = `left:${x}px;top:${y}px`;
        play.append(s);
        const dx = (Math.random() - .5) * 90, dy = 20 + Math.random() * 80;
        s.animate([{ transform: 'translate(0,0) scale(1)', opacity: 1 }, { transform: `translate(${dx}px,${dy}px) scale(.3)`, opacity: 0 }],
          { duration: 700 + Math.random() * 500, easing: 'cubic-bezier(.2,.6,.4,1)' }).finished.then(() => s.remove());
      }
    };
    const wait = (ms) => new Promise((r) => setTimeout(r, ms));
    const addScoop = async (quick) => {
      if (n >= MAX) return;
      const mine = spots.slice(n * PER, n * PER + PER);
      n++; show(); setQty(n);
      if (calm) { mine.forEach((s) => pile.append(olive(s))); return; }
      const t = box(tool), b = box(bowl), pl = box(pile);
      const to = (x, y, rot) => `translate(${x - t.x}px, ${y - t.y}px) rotate(${rot}deg)`;
      const atBowl = to(b.x + b.w * .25, b.y + b.h * .12, -18), dip = to(b.x + b.w * .25, b.y + b.h * .2, -10);
      const overTray = to(pl.x + pl.w * .36, pl.y + pl.h * .02 - t.h, -4), pour = to(pl.x + pl.w * .4, pl.y + pl.h * .12 - t.h * .9, -38);
      const sp = quick ? .55 : 1;
      const step = (from, toT, ms, easing = 'cubic-bezier(.45,0,.25,1)') =>
        tool.animate([{ transform: from }, { transform: toT }], { duration: ms * sp, easing, fill: 'forwards' }).finished;
      const home = 'translate(0,0) rotate(0deg)';
      await step(home, atBowl, 520);
      await step(atBowl, dip, 220);
      tool.classList.add('is-full');
      await step(dip, overTray, 620);
      await step(overTray, pour, 300);
      tool.classList.remove('is-full');
      const lip = { x: pl.x + pl.w * .4 + t.w * .12, y: pl.y + pl.h * .12 + t.h * .35 };
      sparkle(lip.x, lip.y);
      mine.forEach((s, i) => {
        const o = olive(s);
        pile.append(o);
        const tx = pl.x + pl.w * s.x / 100, ty = pl.y + pl.h * s.y / 100;
        o.animate([
          { transform: `translate(${lip.x - tx - 0}px, ${lip.y - ty}px) translate(-50%,-80%) rotate(0deg)`, opacity: 0 },
          { opacity: 1, offset: .15 },
          { transform: `translate(-50%,-80%) rotate(${s.r}deg)` },
        ], { duration: 520 * sp, delay: i * 45 * sp, easing: 'cubic-bezier(.5,0,.75,1.15)', fill: 'backwards' });
      });
      await wait(260 * sp);
      await step(pour, home, 650);
      tool.getAnimations().forEach((a) => a.cancel());
    };
    const removeScoop = () => {
      if (n < 1) return;
      const os = $$('.sp__olive', pile).slice(-PER);
      n--; show(); setQty(n);
      os.forEach((o, i) => (calm ? o.remove()
        : o.animate([{ opacity: 1 }, { opacity: 0, transform: 'translate(-50%,-140%)' }], { duration: 380, delay: i * 25, fill: 'forwards' }).finished.then(() => o.remove())));
    };
    const queue = (fn) => { busy = busy.then(fn).catch(() => {}); return busy; };
    go.addEventListener('click', () => queue(() => addScoop(false)));
    bowl.addEventListener('click', () => queue(() => addScoop(false)));
    undo.addEventListener('click', () => queue(removeScoop));
    // Picking a number below brings the tray to that many scoops.
    radios.forEach((r) => r.addEventListener('change', () => {
      const want = +r.value;
      queue(async () => {
        while (n < want) await addScoop(true);
        while (n > want) { removeScoop(); await wait(120); }
      });
    }));
    show();
    // #scoops=3 on the link starts with that many scoops on the tray (handy for sharing and checking).
    const pre = +(location.hash.match(/^#scoops=([1-7])$/) || [])[1];
    if (pre) {
      for (let i = 0; i < pre; i++) spots.slice(i * PER, i * PER + PER).forEach((s) => pile.append(olive(s)));
      n = pre; show(); setQty(n);
    }
    // First scoop pours by itself when the tray comes into view, so it is clear what to do.
    new IntersectionObserver((es, ob) => {
      if (es[0].isIntersecting) { ob.disconnect(); setTimeout(() => { if (!n) queue(() => addScoop(false)); }, 500); }
    }, { threshold: .5 }).observe(play);
  }

  // ---- Teachers Box: live lid preview (name, line, colour, design, own picture) and total ----
  const tb = $('[data-tb]');
  if (tb) {
    const boxEl = $('[data-tb-box]', tb), pic = $('[data-tb-pic]', tb);
    const fallback = { name: 'Ms Spies', line: 'Grade 1 Teacher' };
    $$('[data-tb-in]', tb).forEach((i) => i.addEventListener('input', () => {
      $(`[data-tb-${i.dataset.tbIn}]`, tb).textContent = i.value.trim() || fallback[i.dataset.tbIn];
    }));
    let picUrl;
    $('[data-tb-file]', tb).addEventListener('change', (ev) => {
      const file = ev.target.files[0];
      if (picUrl) URL.revokeObjectURL(picUrl);
      picUrl = null; pic.hidden = true;
      if (!file) return;
      if (file.size > 10 * 1024 * 1024) { say('That photo is over 10 MB. Please choose a smaller one.'); ev.target.value = ''; return; }
      // iPhone HEIC photos cannot be previewed in most browsers, but they still upload fine.
      picUrl = URL.createObjectURL(file);
      pic.onerror = () => { pic.hidden = true; say('Photo added. The preview cannot show this file type, but we will receive it.'); };
      pic.onload = () => { pic.hidden = false; };
      pic.src = picUrl;
      const own = $('input[name=theme][value=own]', tb);
      own.checked = true; boxEl.dataset.theme = 'own';
    });
    const total = () => {
      const combo = $('input[name="combo"]:checked', tb);
      const base = combo ? +combo.dataset.price : +tb.dataset.box;
      if (combo && $('[data-tb-box-label]', tb)) {
        $('[data-tb-box-label]', tb).textContent = combo.dataset.label || 'Teachers Box';
        $('[data-tb-box-price]', tb).textContent = rand(base);
      }
      const on = $$('input[name="addons[]"]:checked, input[name="extras[]"]:checked', tb);
      const sum = on.reduce((s, i) => s + +i.dataset.price, 0), all = rand(base + sum);
      $('[data-tb-count]', tb).textContent = on.length ? `${on.length} extra${on.length === 1 ? '' : 's'}` : 'No extras';
      $('[data-tb-extras]', tb).textContent = rand(sum);
      $('[data-tb-total]', tb).textContent = all;
      $('[data-tb-total-bar]', tb).textContent = all;
    };
    tb.addEventListener('change', (ev) => {
      const t = ev.target;
      if (t.name === 'colour') boxEl.dataset.colour = t.value;
      if (t.name === 'theme') { boxEl.dataset.theme = t.value; pic.hidden = t.value !== 'own' || !picUrl; }
      total();
    });
    total();
  }

  // ---- DIY paint your own: live total per kit ------------------------------
  // Letters: show the typed name in plaster letters instead of the photo, updating as they type.
  const spell = (f, text) => {
    const box = $('[data-diy-preview]', f), photo = $('[data-diy-photo]', f);
    if (!box) return;
    const clean = text.toUpperCase().replace(/[^A-Z ]/g, '').replace(/ +/g, ' ').trim();
    const n = clean.replace(/ /g, '').length;
    box.hidden = !n;
    if (photo) photo.hidden = !!n;
    const brush = $('[data-diy-brush]', f);
    if (brush) brush.hidden = !n;
    // Letters shrink as the name grows so a whole name fits on one or two lines.
    // Sized so the name fits on one line (letters are ~0.6 as wide as tall); very long names wrap.
    const room = (box.clientWidth || box.parentNode.clientWidth) - 40;
    const units = n * 0.64 + (clean.length - n) * 0.4;
    box.style.setProperty('--lh', `${Math.max(34, Math.min(130, room / Math.max(units, 1)))}px`);
    const kids = [...box.children];
    const parts = [...clean];
    parts.forEach((ch, i) => {
      const el = kids[i];
      if (el && el.dataset.ch === ch) return;              // unchanged letters stay put (no flicker)
      const fresh = document.createElement(ch === ' ' ? 'span' : 'img');
      fresh.dataset.ch = ch;
      if (ch === ' ') fresh.className = 'gap';
      else { fresh.src = `/media/diy/letters/${ch}.webp`; fresh.alt = ch; fresh.style.setProperty('--tilt', `${((i * 37) % 7) - 3}deg`); }
      if (el) box.replaceChild(fresh, el); else box.appendChild(fresh);
    });
    kids.slice(parts.length).forEach((el) => box.removeChild(el));
  };
  $$('[data-diy]').forEach((f) => {
    const word = $('[data-diy-word]', f);
    word?.addEventListener('input', () => spell(f, word.value));
    if (word) spell(f, word.value);
    const total = () => {
      let c = 0;
      if (f.dataset.base) c += +f.dataset.base * Math.max(1, +($('[data-diy-qty]', f)?.value || 1));
      if (word) {
        const n = word.value.replace(/[^a-z]/gi, '').length;
        $('[data-diy-count]', f).textContent = `${n} letter${n === 1 ? '' : 's'}`;
        c += n * +f.dataset.letter;
      }
      $$('input[type=number][data-price]', f).forEach((i) => {
        const n = Math.max(0, +i.value || 0);
        c += n * +i.dataset.price;
        i.closest('.diy__piece')?.classList.toggle('is-on', n > 0);
      });
      const chosen = $$('input[type=checkbox][data-price]:checked', f);
      chosen.forEach((i) => { c += +i.dataset.price; });
      $('[data-diy-total]', f).textContent = rand(c);
      // Houses: the chosen ones pop up (up to 3 of each), with the brush and paint colours, like the letters.
      const scene = $('[data-diy-scene]', f);
      if (scene) {
        const row = $('[data-diy-row]', scene);
        const want = [];
        $$('input[type=number][data-price]', f).forEach((i) => {
          const n = Math.min(3, Math.max(0, +i.value || 0));
          const pic = $('img', i.closest('.diy__piece'));
          for (let k = 0; k < n; k++) want.push({ key: `${i.name}#${k}`, src: pic.currentSrc || pic.src, alt: pic.alt });
        });
        [...row.children].forEach((el) => { if (!want.some((w) => w.key === el.dataset.key)) row.removeChild(el); });
        want.forEach((w, n) => {
          if ([...row.children].some((el) => el.dataset.key === w.key)) return;
          const im = document.createElement('img');
          im.src = w.src; im.alt = w.alt; im.dataset.key = w.key;
          im.style.setProperty('--tilt', `${((n * 37) % 7) - 3}deg`);
          row.insertBefore(im, row.children[n] || null);
        });
        row.style.setProperty('--hh', `${Math.max(46, Math.min(170, 520 / Math.max(want.length, 1)))}px`);
        scene.hidden = !want.length;
        const photo = $('[data-diy-photo]', f);
        if (photo) photo.hidden = !!want.length;
      }
      // Picked paint colours appear as little pots under the name / houses.
      const picked = $('[data-diy-picked]', f);
      if (picked) {
        const want = chosen.map((i) => i.value);
        const have = [...picked.children].map((el) => el.dataset.k);
        if (want.join() !== have.join()) {
          [...picked.children].forEach((el) => { if (!want.includes(el.dataset.k)) el.remove(); });
          want.forEach((k, n) => {
            if (have.includes(k)) return;
            const dot = document.createElement('span');
            dot.className = `diy__dot tb__swatch--${k}`;
            dot.dataset.k = k;
            dot.title = chosen.find((i) => i.value === k).dataset.label;
            picked.insertBefore(dot, picked.children[n] || null);
          });
        }
        picked.hidden = !want.length;
      }
    };
    // Paint-a-Flower: the chosen flower pops up big over the kit photo.
    const pop = $('[data-diy-pop]', f);
    if (pop) {
      f.addEventListener('change', (e) => {
        if (e.target.name !== 'flower') return;
        const lab = e.target.closest('.diy__piece');
        $('img', pop).src = $('img', lab).currentSrc || $('img', lab).src;
        $('img', pop).alt = $('span', lab).textContent;
        $('figcaption', pop).textContent = $('span', lab).textContent;
        pop.hidden = false;
        pop.classList.remove('is-in'); void pop.offsetWidth; pop.classList.add('is-in');
        if (innerWidth < 900) pop.parentNode.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
      });
    }
    f.addEventListener('input', total);
    f.addEventListener('change', total);
    total();
  });

  // ---- Build a Box: ticked pieces drop into the drawn box ------------------
  const bab = $('[data-bab]');
  if (bab) {
    const boxCents = +bab.dataset.box;
    const inputs = $$('input[name="items[]"]', bab);
    const layer = $('[data-bab-items]', bab);
    const list = $('[data-bab-list]', bab);
    const shown = new Map(); // input -> <img> inside the box
    const anim = window.gsap && !calm;

    const place = () => {
      // Pieces stand side by side in rows, the newest row in front; up to 5 per row, then they overlap.
      const els = [...shown.values()];
      const perRow = Math.min(5, Math.max(1, Math.ceil(Math.sqrt(els.length * 1.6))));
      els.forEach((el, i) => {
        const row = Math.floor(i / perRow), col = i % perRow, inRow = Math.min(perRow, els.length - row * perRow);
        el.style.left = `${((col + 0.5) / inRow) * 100}%`;
        el.style.bottom = `${8 + row * 16}%`;
        el.style.zIndex = String(10 - row);
        el.style.setProperty('--h', `${Math.max(34, 70 - els.length * 3)}%`);
      });
    };

    const render = () => {
      const on = inputs.filter((i) => i.checked);
      let sum = 0;
      for (const i of on) sum += +i.dataset.price;
      for (const i of on) {
        if (shown.has(i)) continue;
        const img = document.createElement('img');
        img.src = i.dataset.img; img.alt = '';
        img.className = 'bab__piece' + (i.dataset.cut === '1' ? ' is-cut' : '');
        layer.append(img);
        shown.set(i, img);
        if (anim) gsap.from(img, { y: -260, autoAlpha: 0, rotate: gsap.utils.random(-14, 14), duration: 0.8, ease: 'bounce.out' });
      }
      for (const [i, img] of shown) {
        if (i.checked) continue;
        shown.delete(i);
        if (anim) gsap.to(img, { y: -120, autoAlpha: 0, duration: 0.4, onComplete: () => img.remove() }); else img.remove();
      }
      place();
      const n = on.length, words = `${n} ${n === 1 ? 'piece' : 'pieces'}`;
      $('[data-bab-count]', bab).textContent = words;
      $('[data-bab-count-bar]', bab).textContent = words;
      $('[data-bab-items-total]', bab).textContent = rand(sum);
      $('[data-bab-total]', bab).textContent = rand(boxCents + sum);
      $('[data-bab-total-bar]', bab).textContent = rand(boxCents + sum);
      $$('[data-bab-go]', bab).forEach((b) => { b.disabled = !n; });
      list.replaceChildren(...on.map((i) => {
        const li = document.createElement('li');
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = '×'; b.setAttribute('aria-label', `Take ${i.dataset.name} out of the box`);
        b.addEventListener('click', () => { i.checked = false; render(); });
        li.append(Object.assign(document.createElement('span'), { textContent: i.dataset.name }), b);
        return li;
      }));
    };
    inputs.forEach((i) => i.addEventListener('change', render));

    // Category filter.
    const chips = $$('[data-bab-cat]', bab);
    chips.forEach((c) => c.addEventListener('click', () => {
      chips.forEach((x) => x.setAttribute('aria-pressed', String(x === c)));
      const want = c.dataset.babCat;
      $$('.bab__item', bab).forEach((it) => { it.hidden = want && !it.dataset.cats.split(' ').includes(want); });
    }));
    render();
  }

  // ---- Carousels (Teachers Box gallery): arrows, dots, slow auto-advance until the visitor touches it ----
  $$('[data-carousel]').forEach((car) => {
    const track = $('[data-carousel-track]', car);
    const slides = [...track.children];
    const prev = $('[data-carousel-prev]', car);
    const next = $('[data-carousel-next]', car);
    const dots = $('[data-carousel-dots]', car);
    slides.forEach(() => dots.append(document.createElement('span')));
    const step = () => slides[1] ? slides[1].offsetLeft - slides[0].offsetLeft : track.clientWidth;
    const at = () => Math.round(track.scrollLeft / step());
    const sync = () => {
      const i = at(), end = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      [...dots.children].forEach((d, k) => d.classList.toggle('is-on', k === i));
      prev.disabled = i <= 0;
      next.disabled = end;
    };
    const go = (i) => track.scrollTo({ left: Math.max(0, i) * step(), behavior: calm ? 'auto' : 'smooth' });
    prev.addEventListener('click', () => { stop(); go(at() - 1); });
    next.addEventListener('click', () => { stop(); go(at() + 1); });
    track.addEventListener('scroll', () => requestAnimationFrame(sync), { passive: true });
    let timer = calm ? null : setInterval(() => {
      const end = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      if (track.getBoundingClientRect().bottom > 0 && track.getBoundingClientRect().top < innerHeight) go(end ? 0 : at() + 1);
    }, 4200);
    function stop() { clearInterval(timer); timer = null; }
    ['pointerdown', 'wheel', 'touchstart', 'focusin'].forEach((ev) => track.addEventListener(ev, stop, { passive: true }));
    sync();
  });

  // ---- Search from every page (22 Dec): quick results while typing ----------------------------------
  const findBtn = $('[data-find-btn]');
  const find = $('[data-find]');
  if (findBtn && find) {
    const input = $('[data-find-input]', find), body = $('[data-find-body]', find), results = $('[data-find-results]', find);
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
    const setFind = (open) => {
      findBtn.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('find-open', open);
      if (open) {
        if ($('[data-menu-btn]')?.getAttribute('aria-expanded') === 'true') $('[data-menu-btn]').click();
        const nav = $('[data-nav]');   // just under the header, wherever it sits
        if (nav) find.style.top = Math.round(nav.getBoundingClientRect().bottom + 8) + 'px';
        find.style.maxHeight = `calc(100svh - ${parseInt(find.style.top || 74) + 12}px)`;
        find.hidden = false; requestAnimationFrame(() => find.classList.add('is-open')); lenis?.stop();
        setTimeout(() => input.focus(), 30);
      } else {
        find.classList.remove('is-open'); setTimeout(() => { if (!find.classList.contains('is-open')) find.hidden = true; }, 200); lenis?.start();
      }
    };
    findBtn.addEventListener('click', () => setFind(findBtn.getAttribute('aria-expanded') !== 'true'));
    addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !find.hidden) { setFind(false); findBtn.focus(); }
      // "/" opens search on computers, unless the visitor is typing somewhere
      if (e.key === '/' && find.hidden && !e.target.closest?.('input, textarea, select, [contenteditable]')) { e.preventDefault(); setFind(true); }
    });
    document.addEventListener('click', (e) => { if (!find.hidden && !find.contains(e.target) && !findBtn.contains(e.target)) setFind(false); });

    let timer = 0, seq = 0;
    const show = (d) => {
      results.replaceChildren();
      body.hidden = !!d.q;
      if (!d.q) return;
      if (d.links.length) {
        const p = el('p', 'find__chips');
        d.links.forEach((l) => { const a = el('a', '', l.name); a.href = l.url; p.append(a); });
        results.append(el('p', 'find__h', 'Go to'), p);
      }
      if (d.items.length) {
        const ul = el('ul', 'find__list');
        d.items.forEach((it) => {
          const li = el('li', 'find__item'), a = el('a');
          a.href = it.url;
          const im = it.img ? el('img') : el('span', 'find__noimg');
          if (it.img) { im.src = it.img; im.alt = ''; im.loading = 'lazy'; }
          const nm = el('span', 'find__name', it.name);
          if (it.out) nm.append(el('small', '', 'Sold out'));
          a.append(im, nm, el('span', 'find__price', it.price));
          li.append(a); ul.append(li);
        });
        results.append(el('p', 'find__h', 'Pieces'), ul);
        const all = el('a', 'find__all', d.total > d.items.length ? `See all ${d.total} results` : 'See them in the shop');
        all.href = '/shop/?q=' + encodeURIComponent(d.q);
        results.append(all);
      } else if (!d.links.length) {
        const p = el('p', 'find__none', `Nothing found for “${d.q}”. `);
        const wa = el('a', '', 'Ask us on WhatsApp');
        wa.href = find.dataset.wa + encodeURIComponent(`Hi Alora! Do you have ${d.q}?`);
        wa.target = '_blank'; wa.rel = 'noopener';
        p.append(wa, document.createTextNode(' or try one of these:'));
        results.append(p);
        body.hidden = false;
      }
    };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { show({ q: '' }); return; }
      timer = setTimeout(async () => {
        const mine = ++seq;
        try {
          const d = await (await fetch('/search/suggest/?q=' + encodeURIComponent(q))).json();
          if (mine === seq) show(d);
        } catch { /* offline: the Search button still works */ }
      }, 180);
    });
    // Arrow keys move through the results; Enter opens the one chosen (or searches).
    input.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowDown') return;
      const first = $('a', results); if (first) { e.preventDefault(); first.focus(); }
    });
    results.addEventListener('keydown', (e) => {
      if (!['ArrowDown', 'ArrowUp'].includes(e.key)) return;
      const links = $$('a', results), i = links.indexOf(document.activeElement);
      e.preventDefault();
      if (e.key === 'ArrowUp' && i <= 0) { input.focus(); return; }
      links[Math.min(links.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1))]?.focus();
    });
  }

  // ---- Phone menu --------------------------------------------------------------------------------
  const menuBtn = $('[data-menu-btn]');
  const menu = $('[data-menu]');
  if (menuBtn && menu) {
    $$('a', menu).forEach((a) => { if (a.pathname === location.pathname) a.setAttribute('aria-current', 'page'); });
    const setMenu = (open) => {
      menuBtn.setAttribute('aria-expanded', String(open));
      menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
      document.body.classList.toggle('menu-open', open);
      if (open && $('[data-find-btn]')?.getAttribute('aria-expanded') === 'true') $('[data-find-btn]').click();
      if (open) { menu.hidden = false; requestAnimationFrame(() => menu.classList.add('is-open')); lenis?.stop(); }
      else { menu.classList.toggle('is-open', false); setTimeout(() => { if (!menu.classList.contains('is-open')) menu.hidden = true; }, 300); lenis?.start(); }
    };
    menuBtn.addEventListener('click', () => setMenu(menuBtn.getAttribute('aria-expanded') !== 'true'));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });
    matchMedia('(min-width: 860px)').addEventListener('change', (m) => { if (m.matches) setMenu(false); });
  }

  addEventListener('load', () => ScrollTrigger.refresh());
})();

/* WhatsApp button (every page) and the message writer on the Personalised page. Kept apart from the scroll piece, so they always work. */
(() => {
  const wa = document.querySelector('[data-wa].wa');
  if (wa) {
    document.addEventListener('click', (e) => { if (wa.open && (!wa.contains(e.target) || e.target.closest('.wa__box a'))) wa.open = false; });
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && wa.open) { wa.open = false; wa.querySelector('summary').focus(); } });
  }

  const form = document.querySelector('[data-wish]');
  if (!form) return;
  const msg = form.querySelector('[data-wish-msg]'), send = form.querySelector('[data-wish-send]');
  const picked = (n) => [...form.querySelectorAll(`input[name=${n}]:checked`)].map((i) => i.value);
  const link = () => { send.href = `https://wa.me/${form.dataset.wa}?text=${encodeURIComponent(msg.value.trim())}`; };
  const write = () => {
    const what = picked('what').filter((w) => w !== 'Something else').map((w) => w.toLowerCase());
    const list = what.length > 1 ? `${what.slice(0, -1).join(', ')} and ${what.at(-1)}` : what[0];
    const other = picked('what').includes('Something else');
    const l = [`Hi Alora! I would like to order something personalised${list ? `: a ${list}` : ''}${other ? (list ? ', and I have another idea too' : ', I have my own idea') : ''}.`];
    const who = picked('for')[0];
    if (who) l.push(`It is for: ${who}`);
    const how = picked('how');
    if (how.length) l.push(`Please: ${how.map((h) => h.toLowerCase()).join(', ')}`);
    if (form.words.value.trim()) l.push(`The words: ${form.words.value.trim()}`);
    if (form.by.value) l.push(`I need it by: ${form.by.value.split('-').reverse().join('/')}`);
    if (how.some((h) => h.includes('picture'))) l.push('I will send my picture in the next message.');
    l.push('Could you please tell me the price and how long it takes? Thank you!');
    msg.value = l.join('\n');
    link();
  };
  form.addEventListener('input', (e) => (e.target === msg ? link() : write()));
  form.addEventListener('submit', (e) => { e.preventDefault(); send.click(); });
  write();
})();
