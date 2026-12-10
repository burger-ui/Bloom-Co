(() => {
  const norm = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase();
  const views = [...document.querySelectorAll('[data-view]')];
  const ids = new Set(views.map((view) => view.id));
  const tabs = document.getElementById('dashTabs'); 
  const navLinks = [...document.querySelectorAll('.ap-nav a[data-nav]')];
  const search = document.getElementById('dashSearch');
  const searchBox = search.closest('.ap-search');

  function currentId() {
    let id = '';
    try { id = decodeURIComponent(location.hash.slice(1)); } catch { }
    return ids.has(id) ? id : 'overview';
  }

  function applySearch() {
    const tokens = norm(search.value.trim()).split(/\s+/).filter(Boolean);
    for (const view of views) {
      const rows = [...view.querySelectorAll('[data-row]')];
      if (!rows.length) continue;
      let shown = 0;
      for (const row of rows) {
        const text = norm(row.dataset.search ?? '');
        row.hidden = !tokens.every((token) => text.includes(token));
        if (!row.hidden) shown += 1;
      }
      const empty = view.querySelector('[data-empty]');
      if (empty) empty.hidden = shown > 0;
    }
  }

  function show(moveFocus) {
    const id = currentId();
    const view = document.getElementById(id);
    const placeholder = view.hasAttribute('data-placeholder');

    for (const item of views) item.hidden = item !== view;
    if (tabs) tabs.hidden = true;
    searchBox.hidden = placeholder || view.hasAttribute('data-no-search');

    // Sidebar
    const navKey = navLinks.some((link) => link.dataset.nav === id) ? id : 'overview';
    for (const link of navLinks) {
      const on = link.dataset.nav === navKey;
      link.classList.toggle('is-active', on);
      if (on) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    }

    for (const group of document.querySelectorAll('.ap-nav details')) {
      if (group.querySelector('a.is-active')) group.open = true;
    }

    window.scrollTo(0, 0);
    if (moveFocus) {
      const heading = view.querySelector('h1');
      if (heading) {
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
      }
    }
    applySearch();
  }

  search.addEventListener('input', applySearch);
  window.addEventListener('hashchange', () => show(true));
  show(false);

  document.addEventListener('invalid', (event) => {
    let group = event.target.closest('details:not([open])');
    while (group) {
      group.open = true;
      group = group.parentElement.closest('details:not([open])');
    }
  }, true);

  /* ------------------------------ Product drawer ------------------------------ */
  const dataNode = document.getElementById('productData');
  const drawer = document.getElementById('productDrawer');
  if (!dataNode || !drawer) return;

  const products = JSON.parse(dataNode.textContent);
  const form = document.getElementById('productForm');
  const field = (name) => form.elements.namedItem(name);
  const title = document.getElementById('productDrawerTitle');
  const preview = document.getElementById('productPreview');
  const fallbackImage = 'images/peony.jpg';

  function setSelect(select, value) {
    if (value && ![...select.options].some((option) => option.value === value)) {
      select.add(new Option(value, value));
    }
    select.value = value;
  }

  function openProduct(id) {
    const product = products[id];
    if (!product) return;
    field('id').value = product.id;
    field('previous_stock').value = product.previous_stock;
    for (const name of ['name', 'subtitle', 'tag', 'care_instructions', 'price_php', 'sale_price_php', 'stock_quantity']) {
      field(name).value = product[name];
    }
    for (const name of ['occasion', 'flower_type', 'product_type', 'image_path']) {
      setSelect(field(name), product[name]);
    }
    for (const name of ['is_active', 'is_featured', 'is_best_seller', 'is_florist_pick', 'available_tomorrow']) {
      field(name).checked = product[name] === 1;
    }
    title.textContent = product.id ? `Edit ${product.name}` : 'Add bouquet';
    preview.src = product.image_path || fallbackImage;
    drawer.showModal();
    drawer.scrollTop = 0;
  }

  for (const button of document.querySelectorAll('[data-open-product]')) {
    button.addEventListener('click', () => openProduct(Number(button.dataset.openProduct)));
  }
  field('image_path').addEventListener('change', (event) => {
    if (event.target.value) preview.src = event.target.value;
  });
  if (drawer.dataset.reopen !== undefined) openProduct(Number(drawer.dataset.reopen));
})();
