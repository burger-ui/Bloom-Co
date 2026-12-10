(() => {
  const el = (tag, text = '', className = '') => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  };
  const norm = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase();
  const notify = (message, tone = 'info') => {
    if (typeof window.notifyStore === 'function') window.notifyStore(message, tone);
    else window.alert(message);
  };

  document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  }, true);

  /* ------------------------------ Categories ------------------------------ */
  const catList = document.getElementById('catList');
  if (catList) {
    const rows = [...catList.querySelectorAll('[data-cat-row]')];
    const search = document.getElementById('catSearch');
    const empty = document.getElementById('catEmpty');
    search.addEventListener('input', () => {
      const query = norm(search.value.trim());
      let shown = 0;
      for (const row of rows) {
        row.hidden = !norm(row.dataset.name).includes(query);
        if (!row.hidden) shown += 1;
      }
      empty.hidden = shown > 0;
    });

    const dialog = document.getElementById('nameDialog');
    const nameForm = dialog.querySelector('form');
    const field = (name) => nameForm.elements.namedItem(name);
    const title = document.getElementById('nameDialogTitle');
    const openName = (mode, id = '', name = '') => {
      field('do').value = mode;
      field('id').value = id;
      field('name').value = name;
      title.textContent = mode === 'add' ? 'Add category' : 'Rename category';
      dialog.showModal();
      field('name').select();
    };
    document.querySelectorAll('[data-cat-add]').forEach((button) => button.addEventListener('click', () => openName('add')));
    catList.addEventListener('click', (event) => {
      const rename = event.target.closest('[data-cat-rename]');
      if (rename) openName('rename', rename.dataset.id, rename.dataset.name);
    });

    const assign = document.getElementById('assignForm');
    const select = assign.elements.namedItem('id');
    const boxes = [...assign.querySelectorAll('input[name="products[]"]')];
    const chips = document.getElementById('assignChips');
    const save = document.getElementById('assignSave');
    const summary = document.getElementById('assignSummary');
    const productSearch = document.getElementById('assignSearch');

    function renderChips() {
      chips.replaceChildren();
      const checked = boxes.filter((box) => box.checked);
      for (const box of checked) {
        const chip = el('span', box.dataset.name, 'am-chip');
        const remove = el('button', '×');
        remove.type = 'button';
        remove.setAttribute('aria-label', `Remove ${box.dataset.name}`);
        remove.addEventListener('click', () => { box.checked = false; renderChips(); });
        chip.append(remove);
        chips.append(chip);
      }
      if (!checked.length) chips.append(el('span', 'No products selected', 'ap-muted'));
      summary.textContent = checked.length ? `(${checked.length} selected)` : '';
      save.disabled = !select.value || !checked.length;
    }
    select.addEventListener('change', () => {
      const name = select.selectedOptions[0]?.dataset.name ?? '';
      for (const box of boxes) box.checked = Boolean(select.value) && box.dataset.occasion === name;
      renderChips();
    });
    for (const box of boxes) box.addEventListener('change', renderChips);
    productSearch.addEventListener('input', () => {
      const query = norm(productSearch.value.trim());
      for (const label of assign.querySelectorAll('[data-product-name]')) {
        label.hidden = !norm(label.dataset.productName).includes(query);
      }
    });
    catList.addEventListener('click', (event) => {
      const pill = event.target.closest('[data-assign-cat]');
      if (!pill) return;
      select.value = pill.dataset.assignCat;
      select.dispatchEvent(new Event('change'));
      select.focus();
    });
    renderChips();
  }

  /* -------------------------------- Orders -------------------------------- */
  const dataNode = document.getElementById('orderData');
  if (!dataNode) return;

  const orders = new Map(JSON.parse(dataNode.textContent).map((order) => [order.id, order]));
  const rows = [...document.querySelectorAll('[data-order-row]')];
  const search = document.getElementById('orderSearch');
  const fStatus = document.getElementById('fStatus');
  const fDate = document.getElementById('fDate');
  const fPayment = document.getElementById('fPayment');
  const fType = document.getElementById('fType');
  const count = document.getElementById('orderCount');
  const empty = document.getElementById('orderEmpty');
  const today = document.body.dataset.today;
  const addDays = (iso, days) => {
    const date = new Date(`${iso}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);
    return date.toISOString().slice(0, 10);
  };
  const dateMatches = (mode, date) => {
    switch (mode) {
      case 'today': return date === today;
      case 'tomorrow': return date === addDays(today, 1);
      case 'week': return date !== '' && date >= today && date <= addDays(today, 7);
      case 'past': return date !== '' && date < today;
      case 'none': return date === '';
      default: return true;
    }
  };

  function applyFilters() {
    const tokens = norm(search.value.trim()).split(/\s+/).filter(Boolean);
    let shown = 0;
    for (const row of rows) {
      const d = row.dataset;
      row.hidden = !(tokens.every((token) => d.search.includes(token))
        && (!fStatus.value || d.status === fStatus.value)
        && (!fPayment.value || d.method === fPayment.value)
        && (!fType.value || d.type === fType.value)
        && dateMatches(fDate.value, d.date));
      if (!row.hidden) shown += 1;
    }
    count.textContent = `Showing ${shown} of ${rows.length} orders`;
    empty.hidden = shown > 0;
  }
  for (const control of [search, fStatus, fDate, fPayment, fType]) {
    control.addEventListener('input', applyFilters);
    control.addEventListener('change', applyFilters);
  }
  window.addEventListener('pageshow', applyFilters);
  applyFilters();

  // Status dropdown saves on change, after a confirmation.
  for (const status of document.querySelectorAll('[data-autosubmit]')) {
    status.addEventListener('change', () => {
      if (status.value === status.dataset.current) return;
      const label = status.selectedOptions[0].textContent;
      if (window.confirm(`Mark order ${status.dataset.order} as ${label}? The customer is emailed.`)) {
        status.form.requestSubmit();
      } else {
        status.value = status.dataset.current;
      }
    });
  }

  // Details drawer
  const drawer = document.getElementById('orderDrawer');
  const detailsForm = document.getElementById('detailsForm');
  const cancelForm = document.getElementById('cancelForm');
  const card = document.getElementById('orderCard');
  const cardEdit = document.getElementById('cardEdit');
  const cardMeta = document.getElementById('cardMeta');
  const cancelButton = document.getElementById('cancelBtn');
  const schedule = (order) => [order.date, order.slot].filter(Boolean).join(' · ') || 'Schedule pending';

  function fill(list, pairs) {
    list.replaceChildren();
    for (const [label, value] of pairs) {
      if (value === '' || value == null) continue;
      list.append(el('dt', label));
      const dd = el('dd');
      if (Array.isArray(value)) {
        const ul = el('ul');
        for (const item of value) ul.append(el('li', item));
        dd.append(ul);
      } else {
        dd.textContent = value;
      }
      list.append(dd);
    }
  }
  function startEditing() {
    card.readOnly = false;
    card.focus();
  }
  function openOrder(id, edit) {
    const order = orders.get(id);
    if (!order) return;
    document.getElementById('orderDrawerTitle').textContent = `Order ${order.number} Details`;
    fill(document.getElementById('orderSummary'), [
      ['Status', order.statusLabel],
      ['Payment', `${order.payment} · ${order.method}`],
      ['Items', order.items],
      ['Total', order.total],
    ]);
    const isDelivery = order.fulfillment === 'Delivery';
    fill(document.getElementById('orderDelivery'), [
      ['Type', `${order.fulfillment} · ${schedule(order)}`],
      ['Recipient', order.name],
      ['Address', isDelivery ? order.address : ''],
      ['Contact No.', order.phone],
      ['Email', order.email],
    ]);
    detailsForm.elements.namedItem('id').value = id;
    cancelForm.elements.namedItem('id').value = id;
    card.value = order.card;
    card.readOnly = true;
    card.placeholder = order.card ? '' : 'No greeting card message.';
    cardEdit.hidden = !order.canEditCard;
    cardMeta.textContent = order.anonymous && order.card ? 'The sender is kept anonymous on the card.' : '';
    detailsForm.elements.namedItem('internal_notes').value = order.notes;
    cancelButton.hidden = !order.canCancel;
    drawer.showModal();
    drawer.scrollTop = 0;
    if (edit && order.canEditCard) startEditing();
  }
  for (const button of document.querySelectorAll('[data-open-order]')) {
    button.addEventListener('click', () => openOrder(Number(button.dataset.openOrder), button.hasAttribute('data-edit')));
  }
  cardEdit.addEventListener('click', startEditing);
  document.getElementById('cardCopy').addEventListener('click', async () => {
    if (!card.value) { cardMeta.textContent = 'There is no message to copy.'; return; }
    try {
      await navigator.clipboard.writeText(card.value);
      cardMeta.textContent = 'Card message copied.';
    } catch {
      card.select();
      cardMeta.textContent = 'Press Ctrl+C to copy the selected message.';
    }
  });


  const area = document.getElementById('printArea');
  function printOrders(kind) {
    let list = rows.filter((row) => !row.hidden).map((row) => orders.get(Number(row.dataset.id)))
      .filter((order) => order && order.status !== 'Cancelled');
    area.replaceChildren();
    if (kind === 'delivery') {
      list = list.filter((order) => order.fulfillment === 'Delivery')
        .sort((a, b) => `${a.date}${a.slot}${a.number}`.localeCompare(`${b.date}${b.slot}${b.number}`));
    }
    if (kind === 'cards') list = list.filter((order) => order.card !== '');
    if (!list.length) {
      notify('There are no matching orders to print. Adjust the filters and try again.');
      return;
    }

    if (kind === 'slips') {
      area.append(el('h1', 'Order slips'));
      for (const order of list) {
        const slip = el('section', '', 'am-slip');
        slip.append(el('h2', `Order ${order.number}`), el('p', `${order.fulfillment} · ${schedule(order)}`),
          el('p', `Recipient: ${order.name}${order.phone ? ` · ${order.phone}` : ''}`));
        if (order.fulfillment === 'Delivery' && order.address) slip.append(el('p', `Address: ${order.address}`));
        const items = el('ul');
        for (const item of order.items) items.append(el('li', item));
        slip.append(items, el('p', `Total ${order.total} · ${order.payment} (${order.method})`));
        if (order.notes) slip.append(el('p', `Notes: ${order.notes}`));
        area.append(slip);
      }
    } else if (kind === 'delivery') {
      area.append(el('h1', 'Delivery list'));
      const table = el('table', '', 'am-print-table');
      const head = el('tr');
      for (const label of ['Date & time', 'Order', 'Recipient', 'Phone', 'Address', 'Items']) head.append(el('th', label));
      table.append(head);
      for (const order of list) {
        const tr = el('tr');
        for (const value of [schedule(order), order.number, order.name, order.phone, order.address, order.items.join(', ')]) tr.append(el('td', value));
        table.append(tr);
      }
      area.append(table);
    } else {
      area.append(el('h1', 'Greeting card messages'));
      for (const order of list) {
        const slip = el('section', '', 'am-slip');
        slip.append(el('h2', `Order ${order.number} · for ${order.name}`), el('p', schedule(order)),
          el('p', order.card, 'am-message'));
        if (order.anonymous) slip.append(el('p', 'Sender is anonymous: do not sign the card.'));
        area.append(slip);
      }
    }
    window.print();
  }
  for (const button of document.querySelectorAll('[data-print]')) {
    button.addEventListener('click', () => printOrders(button.dataset.print));
  }
})();
