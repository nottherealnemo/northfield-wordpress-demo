/**
 * Northfield motion layer (GSAP + ScrollTrigger).
 *
 * Every effect animates FROM a hidden state TO the element's normal look, so if this
 * script or GSAP fails to load, the page is still complete and readable.
 * Settings come from <body data-motion-*> (Theme settings → Motion).
 */
(() => {
  const html = document.documentElement;
  // Shopify passes settings as <body data-motion-*>; WordPress sets window.NF_MOTION.
  const opts = window.NF_MOTION || document.body.dataset;
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const on = (key) => opts[key] === 'true' && !reduce;

  /* ---------- Height of the sticky header (admin bar + announcement + nav), for panels that sit under it ---------- */
  const siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    const headerH = () => html.style.setProperty('--header-h', Math.max(0, siteHeader.getBoundingClientRect().bottom) + 'px');
    headerH();
    addEventListener('resize', headerH);
  }

  /* ---------- Hero (plus the marquee strip right under it) fills the first screen ---------- */
  const hero = document.querySelector('.hero');
  if (hero) {
    const fit = () => {
      const top = hero.getBoundingClientRect().top + scrollY;
      const strip = document.querySelector('.marquee');
      const s = strip && strip.getBoundingClientRect();
      const under = s && Math.abs(s.top - hero.getBoundingClientRect().bottom) < 2 ? s.height : 0;
      html.style.setProperty('--hero-top', top + under + 'px');
    };
    fit();
    addEventListener('resize', fit);
  }

  /* ---------- Page transitions: circle reveal from the click point ---------- */
  if (on('motionTransitions')) {
    // The inline script in <head> adds .nf-arriving when the previous page started a transition.
    if (html.classList.contains('nf-arriving')) {
      requestAnimationFrame(() => requestAnimationFrame(() => html.classList.add('nf-arrived')));
      setTimeout(() => html.classList.remove('nf-arriving', 'nf-arrived'), 800);
    }

    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const url = new URL(a.href, location.href);
      if (a.target === '_blank' || a.hasAttribute('download') || url.origin !== location.origin) return;
      if (a.closest('#wpadminbar') || /\/wp-admin|[?&]add-to-cart=/.test(url.pathname + url.search)) return;
      if (url.pathname === location.pathname && url.hash) return;
      if (/\/(cart|checkout|account)\b/.test(url.pathname) && a.closest('form')) return;
      e.preventDefault();
      html.style.setProperty('--x', e.clientX + 'px');
      html.style.setProperty('--y', e.clientY + 'px');
      html.classList.add('nf-leaving');
      try {
        sessionStorage.setItem('nf-transition', '1');
      } catch (err) {}
      setTimeout(() => (location.href = url.href), 520);
    });
    // Coming back with the browser's back button restores the page from cache: reset the curtain.
    window.addEventListener('pageshow', (e) => {
      if (e.persisted) html.classList.remove('nf-leaving', 'nf-arriving', 'nf-arrived');
    });
  }

  /* ---------- Back to top, with a ring showing scroll progress ---------- */
  const top = document.querySelector('.nf-top');
  if (top) {
    const ring = top.querySelector('.ring');
    const update = () => {
      const max = document.documentElement.scrollHeight - innerHeight;
      const p = max > 0 ? scrollY / max : 0;
      top.classList.toggle('is-visible', scrollY > innerHeight * 0.8);
      if (ring) ring.style.strokeDashoffset = String(145 - 145 * p);
    };
    addEventListener('scroll', update, { passive: true });
    update();
    top.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }));
  }

  if (reduce || typeof window.gsap === 'undefined') return;
  const gsap = window.gsap;
  if (window.ScrollTrigger) gsap.registerPlugin(window.ScrollTrigger);
  const ST = window.ScrollTrigger;
  const introDelay = html.classList.contains('nf-intro') ? 1.7 : html.classList.contains('nf-arriving') ? 0.4 : 0.1;

  /* ---------- Custom cursor ---------- */
  const cursor = document.querySelector('.nf-cursor');
  if (cursor && on('motionCursor') && matchMedia('(pointer: fine)').matches) {
    html.classList.add('nf-has-cursor');
    // Short follow time: with the OS cursor hidden, the dot is the only pointer, so it must stay close.
    const x = gsap.quickTo(cursor, 'x', { duration: 0.12, ease: 'power3' });
    const y = gsap.quickTo(cursor, 'y', { duration: 0.12, ease: 'power3' });
    addEventListener('pointermove', (e) => {
      x(e.clientX);
      y(e.clientY);
      const t = e.target;
      cursor.classList.toggle('is-view', !!t.closest('.product-card__media, .product__image'));
      cursor.classList.toggle('is-link', !cursor.classList.contains('is-view') && !!t.closest('a, button, summary, input, select'));
    });
    document.addEventListener('pointerleave', () => gsap.to(cursor, { opacity: 0, duration: 0.2 }));
    document.addEventListener('pointerenter', () => gsap.to(cursor, { opacity: 1, duration: 0.2 }));
  }

  if (!on('motionScroll')) return;

  /* ---------- Hero: headline words slide up, photo settles and drifts ---------- */
  document.querySelectorAll('.hero h1').forEach((h1) => {
    // Wrap each word (keeping <em> highlights) in a clipping span.
    const wrapWords = (node) => {
      [...node.childNodes].forEach((child) => {
        if (child.nodeType === 3) {
          const frag = document.createDocumentFragment();
          child.textContent.split(/(\s+)/).forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) return frag.append(part);
            const w = document.createElement('span');
            w.className = 'w';
            const inner = document.createElement('span');
            inner.textContent = part;
            w.append(inner);
            frag.append(w);
          });
          child.replaceWith(frag);
        } else if (child.nodeType === 1) {
          wrapWords(child);
        }
      });
    };
    wrapWords(h1);
    h1.classList.add('nf-split');
    const words = h1.querySelectorAll('.w > span');
    const tl = gsap.timeline({ delay: introDelay });
    tl.from(words, { yPercent: 110, duration: 0.9, ease: 'power4.out', stagger: 0.06 })
      .from('.hero .eyebrow, .hero__text, .hero__buttons > *', { y: 18, opacity: 0, duration: 0.7, ease: 'power3.out', stagger: 0.08 }, 0.25)
      .from('.nf-stamp', { scale: 0, rotate: -120, duration: 0.9, ease: 'back.out(1.6)' }, 0.5);
  });

  const heroImg = document.querySelector('.hero__bg img');
  if (heroImg) {
    gsap.from(heroImg, { scale: 1.14, duration: 2.2, ease: 'power2.out', delay: introDelay - 0.1 });
    if (ST) {
      gsap.to(heroImg, {
        yPercent: 14,
        ease: 'none',
        scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
      });
    }
  }

  if (!ST) return;

  /* ---------- Scroll reveals: things rise in as they enter the screen ---------- */
  const revealTargets = [
    '.values__item',
    '.head-row',
    '.product-card',
    '.iwt__copy > *',
    '.cafe',
    '.offer__inner > *',
    '.newsletter__inner > *',
    '.specs',
    '.contact__form',
    '.page-main > *',
    '.page-head > *',
  ].join(',');
  ST.batch(revealTargets, {
    start: 'top 88%',
    once: true,
    onEnter: (batch) =>
      gsap.from(batch, { y: 42, opacity: 0, duration: 0.85, ease: 'power3.out', stagger: 0.09, overwrite: true }),
  });

  /* ---------- Photos wipe open from the side ---------- */
  gsap.utils.toArray('.iwt__media img').forEach((img) => {
    const flip = img.closest('.iwt__inner--flip');
    gsap.from(img, {
      clipPath: flip ? 'inset(0 0 0 100% round 18px)' : 'inset(0 100% 0 0 round 18px)',
      scale: 1.12,
      duration: 1.3,
      ease: 'power4.out',
      scrollTrigger: { trigger: img, start: 'top 82%', once: true },
    });
  });

  /* ---------- Figures count up ---------- */
  gsap.utils.toArray('.iwt__stats b').forEach((el) => {
    const m = el.textContent.match(/^(\D*)([\d.,]+)(.*)$/);
    if (!m) return;
    const [, pre, num, post] = m;
    const target = parseFloat(num.replace(/,/g, ''));
    const decimals = (num.split('.')[1] || '').length;
    const counter = { v: 0 };
    gsap.to(counter, {
      v: target,
      duration: 1.6,
      ease: 'power2.out',
      scrollTrigger: { trigger: el, start: 'top 90%', once: true },
      onUpdate: () => (el.textContent = pre + counter.v.toFixed(decimals) + post),
    });
  });

  /* ---------- Marquees lean with scroll speed ---------- */
  const tracks = gsap.utils.toArray('.marquee__track');
  if (tracks.length) {
    const skew = tracks.map((t) => gsap.quickTo(t, 'skewX', { duration: 0.4, ease: 'power3' }));
    ST.create({
      onUpdate: (self) => {
        const v = gsap.utils.clamp(-12, 12, self.getVelocity() / -220);
        skew.forEach((s) => s(v));
      },
    });
    addEventListener('scrollend', () => skew.forEach((s) => s(0)));
  }

})();
