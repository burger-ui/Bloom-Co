(() => {
  const menu = document.querySelector('.admin-menu');
  const nav = document.querySelector('.admin-nav');
  const narrowLayout = matchMedia('(max-width: 54rem)');

  function setMenu(open, returnFocus = false) {
    nav.toggleAttribute('data-open', open);
    menu.setAttribute('aria-expanded', String(open));
    if (returnFocus) menu.focus();
  }

  const views = [...document.querySelectorAll('[data-view]')];
  function markSection() {
    const current = views.find((view) => `#${view.id}` === location.hash)
      ?? views.find((view) => !view.hidden && views.some((other) => other.hidden)) ?? views[0];
    for (const view of views) view.hidden = view !== current;
    for (const link of nav.querySelectorAll('a[href^="#"]')) {
      if (link.hash === `#${current.id}`) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    }
  }

  document.body.dataset.adminNavReady = '';
  menu.hidden = false;
  menu.addEventListener('click', () => setMenu(!nav.hasAttribute('data-open')));
  nav.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link || !narrowLayout.matches) return;
    setMenu(false);
    const heading = document.getElementById(link.hash.slice(1))?.querySelector('h2');
    if (heading) {
      heading.tabIndex = -1;
      heading.focus({ preventScroll: true });
    }
  });
  document.addEventListener('click', (event) => {
    if (!nav.contains(event.target) && !menu.contains(event.target)) setMenu(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && nav.hasAttribute('data-open')) setMenu(false, true);
  });
  narrowLayout.addEventListener('change', () => setMenu(false));
  window.addEventListener('hashchange', markSection);
  markSection();

  document.addEventListener('invalid', (event) => {
    let group = event.target.closest('details:not([open])');
    while (group) {
      group.open = true;
      group = group.parentElement.closest('details:not([open])');
    }
  }, true);

  const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });
  const normalize = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase();

  for (const section of document.querySelectorAll('[data-admin-index]')) {
    const items = [...section.querySelectorAll('[data-admin-item]')];
    if (!items.length) continue;

    const controls = section.querySelector('[data-admin-controls]');
    const search = controls.querySelector('[data-admin-search]');
    const filter = controls.querySelector('[data-admin-filter]');
    const count = section.querySelector('[data-admin-count]');
    const empty = section.querySelector('[data-admin-empty]');
    const table = section.querySelector('[data-admin-table]');
    const searchText = items.map((item) => normalize(item.dataset.adminItem));

    if (filter.options.length === 1) {
      const options = new Set(items.map((item) => item.dataset.adminStatus).filter(Boolean));
      for (const option of [...options].sort(collator.compare)) filter.add(new Option(option));
    }

    const extras = [...controls.querySelectorAll('[data-admin-extra]')];
    for (const select of extras) {
      const values = new Set(items.map((item) => item.dataset[select.dataset.adminExtra]).filter(Boolean));
      for (const value of [...values].sort(collator.compare)) select.add(new Option(value));
      select.addEventListener('change', () => updateResults());
    }

    function updateResults() {
      const tokens = normalize(search.value.trim()).split(/\s+/).filter(Boolean);
      let visible = 0;
      items.forEach((item, index) => {
        const matchingStatus = (!filter.value || item.dataset.adminStatus === filter.value)
          && extras.every((select) => !select.value || item.dataset[select.dataset.adminExtra] === select.value);
        item.hidden = !(matchingStatus && tokens.every((token) => searchText[index].includes(token)));
        if (!item.hidden) visible += 1;
      });
      const result = `${visible} of ${items.length} ${section.dataset.adminIndex}`;
      if (count.textContent !== result) count.textContent = result;
      empty.hidden = visible > 0;
      if (table) table.hidden = visible === 0;
    }

    controls.hidden = false;
    count.hidden = false;
    search.addEventListener('input', updateResults);
    filter.addEventListener('change', updateResults);
    empty.querySelector('[data-admin-reset]').addEventListener('click', () => {
      search.value = '';
      filter.value = '';
      for (const select of extras) select.value = '';
      updateResults();
      search.focus();
    });
    window.addEventListener('pageshow', updateResults);
    updateResults();

    if (table) enableSorting(table, items, controls.querySelector('[data-admin-sort-select]'));
  }

  function enableSorting(table, rows, sortSelect) {
    const columns = [...table.querySelectorAll('th[data-admin-sort]')];
    const rowGroup = rows[0].parentElement;

    function sortRows(column, direction) {
      const ordered = [...rows].sort((first, second) => {
        const cellValue = (row) => {
          const cell = row.cells[column.cellIndex];
          return cell.dataset.sortValue ?? cell.textContent.trim();
        };
        const a = cellValue(first);
        const b = cellValue(second);
        const compare = column.dataset.adminSort === 'number' ? Number(a) - Number(b) : collator.compare(a, b);
        return direction === 'ascending' ? compare : -compare;
      });
      rowGroup.append(...ordered);
      table.querySelector('[aria-sort]')?.removeAttribute('aria-sort');
      column.setAttribute('aria-sort', direction);
      sortSelect.value = `${column.cellIndex}:${direction}`;
    }

    for (const column of columns) {
      const label = column.textContent.trim();
      const sortLabel = column.dataset.sortLabel || label;
      const date = column.dataset.adminSort === 'date';
      const number = column.dataset.adminSort === 'number';
      const directions = date ? ['oldest first', 'newest first'] : number ? ['low to high', 'high to low'] : ['A to Z', 'Z to A'];
      sortSelect.add(new Option(`${sortLabel}, ${directions[0]}`, `${column.cellIndex}:ascending`));
      sortSelect.add(new Option(`${sortLabel}, ${directions[1]}`, `${column.cellIndex}:descending`));

      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = label;
      button.setAttribute('aria-label', `Sort by ${sortLabel.toLowerCase()}`);
      button.addEventListener('click', () => {
        const direction = column.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
        sortRows(column, direction);
      });
      column.replaceChildren(button);
    }

    const initial = columns.find((column) => column.hasAttribute('aria-sort'));
    if (initial) sortSelect.value = `${initial.cellIndex}:${initial.getAttribute('aria-sort')}`;
    sortSelect.addEventListener('change', () => {
      const [index, direction] = sortSelect.value.split(':');
      sortRows(columns.find((column) => column.cellIndex === Number(index)), direction);
    });
  }

  const drawer = document.getElementById('admin-drawer');
  if (typeof drawer.showModal !== 'function') return;

  const drawerTitle = document.getElementById('admin-drawer-title');
  const drawerContent = drawer.querySelector('.admin-drawer-content');
  let activeRecord;

  for (const details of document.querySelectorAll('[data-admin-detail]')) {
    const summary = details.querySelector('summary');
    const record = details.querySelector('.admin-record');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = summary.className;
    button.setAttribute('aria-haspopup', 'dialog');
    button.setAttribute('aria-controls', drawer.id);
    button.append(...summary.childNodes);
    details.before(button);
    details.hidden = true;

    button.addEventListener('click', () => {
      drawerTitle.textContent = details.dataset.adminDetail;
      drawerContent.append(record);
      activeRecord = { details, record, button };
      drawer.showModal();
      drawer.scrollTop = 0;
    });
    if (details.open) button.click();
  }

  drawer.querySelector('[data-admin-close]').addEventListener('click', () => drawer.close());
  drawer.addEventListener('close', () => {
    if (!activeRecord) return;
    activeRecord.details.append(activeRecord.record);
    activeRecord.button.focus();
    activeRecord = undefined;
  });
})();