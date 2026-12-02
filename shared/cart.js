/**
 * Northfield "Add to bag": adds in the background and confirms with a toast instead of
 * leaving the page. Shared by the Shopify theme and the WordPress demo (same markup).
 *
 * Shopify: product forms (product page and product cards) post to /cart/add.js.
 * WordPress: the product page form has a button name="add-to-cart"; product cards are
 * ?add-to-cart=ID links. Both go to WooCommerce's ?wc-ajax=add_to_cart endpoint.
 * If fetch fails or is missing, the normal form post or link still works.
 */
(() => {
  if (!window.fetch) return;

  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

  let timer;
  const toast = (html, isError) => {
    document.querySelector('.nf-toast')?.remove();
    const t = document.createElement('div');
    t.className = 'nf-toast' + (isError ? ' nf-toast--error' : '');
    t.setAttribute('role', 'status');
    t.innerHTML = html;
    document.body.appendChild(t);
    requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('is-in')));
    clearTimeout(timer);
    timer = setTimeout(() => {
      t.classList.remove('is-in');
      setTimeout(() => t.remove(), 500);
    }, 4500);
  };

  const cartLink = () => document.querySelector('.site-header__cart');
  const shownCount = () => parseInt(document.querySelector('.site-header__count')?.textContent, 10) || 0;
  const setCount = (n) => {
    const cart = cartLink();
    if (!cart) return;
    let badge = cart.querySelector('.site-header__count');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'site-header__count';
      cart.appendChild(badge);
    }
    badge.textContent = n;
    cart.setAttribute('aria-label', `Bag, ${n} items`);
  };

  // Name, photo and bag colour of the product being added: from its card, or from the product page.
  const describe = (el) => {
    const card = el.closest('.product-card');
    const scope = card || document.querySelector('.pdp') || document;
    const name = (card ? card.querySelector('.product-card__title') : scope.querySelector('.pdp__title h1'))?.textContent.trim();
    const img = scope.querySelector(card ? '.product-card__media img' : '.pdp__slide img');
    const bag = getComputedStyle(card || scope.querySelector('.pdp') || document.body).getPropertyValue('--bag');
    return { name: name || 'Your coffee', img: img ? img.currentSrc || img.src : '', bag };
  };

  const add = async (trigger, run, qty) => {
    trigger.setAttribute('aria-busy', 'true');
    try {
      const count = await run();
      setCount(count);
      const p = describe(trigger);
      toast(
        `<div class="nf-toast__img" style="--bag:${esc(p.bag)}">${p.img ? `<img src="${esc(p.img)}" alt="">` : ''}</div>` +
          `<div class="nf-toast__body"><span class="nf-toast__title">Added to your bag</span>` +
          `<span class="nf-toast__name">${esc(p.name)}${qty > 1 ? ` × ${qty}` : ''}</span>` +
          `<a href="${esc(cartLink()?.href || '/cart')}">View bag (${count})</a></div>`
      );
    } catch (err) {
      toast(`<div class="nf-toast__body"><span class="nf-toast__title">Couldn't add that</span><span>${esc(err.message || 'Please try again.')}</span></div>`, true);
    } finally {
      trigger.removeAttribute('aria-busy');
    }
  };

  const wooAdd = async (base, id, qty) => {
    const res = await fetch(new URL('?wc-ajax=add_to_cart', base), {
      method: 'POST',
      body: new URLSearchParams({ product_id: id, quantity: qty }),
      credentials: 'same-origin',
    });
    const data = await res.json();
    if (!res.ok || data.error) throw new Error('That coffee could not be added. Please try again.');
    return shownCount() + qty;
  };

  // Forms: Shopify product page and cards, WordPress product page
  document.addEventListener('submit', (e) => {
    const form = e.target;
    const wpId = form.querySelector('[name="add-to-cart"]')?.value;
    const isShopify = /\/cart\/add/.test(form.getAttribute('action') || '');
    if (!wpId && !isShopify) return;
    e.preventDefault();
    const button = e.submitter || form.querySelector('[type="submit"]') || form;
    const qty = Math.max(1, parseInt(form.querySelector('[name="quantity"]')?.value, 10) || 1);
    add(
      button,
      async () => {
        if (wpId) return wooAdd(form.action || location.href, wpId, qty);
        const res = await fetch('/cart/add.js', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!res.ok) throw new Error(data.description || data.message);
        return (await (await fetch('/cart.js')).json()).item_count;
      },
      qty
    );
  });

  // Links: WordPress product cards (?add-to-cart=ID)
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href*="add-to-cart="]');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
    const id = new URL(a.href, location.href).searchParams.get('add-to-cart');
    if (!id) return;
    e.preventDefault();
    add(a, () => wooAdd(location.href, id, 1), 1);
  });
})();
