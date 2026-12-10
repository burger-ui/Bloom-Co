(() => {
  const root = document.getElementById('content');
  if (!root) return;
  const $ = (s, c = root) => c.querySelector(s);
  const $$ = (s, c = root) => [...c.querySelectorAll(s)];

  // Dialogs
  $$('[data-ct-open]').forEach((btn) => btn.addEventListener('click', () => {
    const dlg = document.getElementById(btn.dataset.ctOpen);
    if (!dlg) return;
    if (btn.dataset.ctMode) {
      const edit = btn.dataset.ctMode === 'edit';
      $('#ctTemplateDialogTitle').textContent = edit ? 'Edit Template' : 'Add Template';
      $('#ctTemplateSubmit').textContent = edit ? 'Save Template' : 'Add Template';
      $('#ctTemplateDo').value = edit ? 'edit' : 'add';
      $('#ctTemplateId').value = edit ? btn.dataset.id : '';
      $('#ctTemplateOccasion').value = edit ? btn.dataset.occasion : '';
      $('#ctTemplateMessage').value = edit ? btn.dataset.message : '';
    }
    dlg.showModal();
  }));
  $$('[data-ct-close]').forEach((btn) => btn.addEventListener('click', () => btn.closest('dialog').close()));
  $$('.ct-dialog').forEach((dlg) => dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); }));

  // Confirm destructive forms, auto-submit toggles
  $$('form[data-ct-confirm]').forEach((f) => f.addEventListener('submit', (e) => { if (!window.confirm(f.dataset.ctConfirm)) e.preventDefault(); }));
  $$('[data-ct-autosubmit]').forEach((c) => c.addEventListener('change', () => c.form.requestSubmit()));

  // Template occasion filter
  const pills = $$('[data-ct-filter]');
  pills.forEach((pill) => pill.addEventListener('click', () => {
    pills.forEach((p) => p.setAttribute('aria-pressed', String(p === pill)));
    $$('.ct-card').forEach((card) => { card.hidden = pill.dataset.ctFilter !== '' && card.dataset.occasion !== pill.dataset.ctFilter; });
  }));

  // Banner preview
  const headline = $('#ctHeadline'), bannerText = $('#ctBannerText'), file = $('#ctBannerFile');
  headline?.addEventListener('input', () => { bannerText.textContent = headline.value; });
  file?.addEventListener('change', () => {
    const f = file.files[0];
    if (!f) return;
    $('#ctBannerName').textContent = f.name + (f.size > 3145728 ? ' is over 3 MB' : '');
    const img = $('#ctBannerPreview img');
    img.src = URL.createObjectURL(f); img.hidden = false; $('.ct-banner-empty').hidden = true;
  });

  // Time slots
  const value = $('#ctSlotsValue'), chips = $('#ctSlotChips'), rows = $('#ctSlotRows'), editor = $('#ctSlotsEditor'), editBtn = $('#ctSlotsEdit');
  let slots = value.value.split(',').filter(Boolean).map((s) => s.split('-'));
  const label = (t) => { const [h, m] = t.split(':').map(Number); return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`; };
  const sync = () => {
    const valid = slots.filter(([a, b]) => a && b && a < b);
    value.value = slots.map(([a, b]) => `${a}-${b}`).join(',');
    chips.replaceChildren(...valid.map(([a, b]) => Object.assign(document.createElement('li'), { textContent: `${label(a)} – ${label(b)}` })));
  };
  const draw = () => {
    rows.replaceChildren(...slots.map((slot, i) => {
      const row = document.createElement('div'); row.className = 'ct-slot-row';
      const mk = (idx, name) => { const input = document.createElement('input'); input.type = 'time'; input.value = slot[idx] || ''; input.required = true; input.setAttribute('aria-label', `Slot ${i + 1} ${name}`); input.addEventListener('input', () => { slot[idx] = input.value; sync(); }); return input; };
      const del = document.createElement('button'); del.type = 'button'; del.className = 'ap-btn ap-btn-ghost'; del.textContent = 'Remove'; del.setAttribute('aria-label', `Remove slot ${i + 1}`);
      del.addEventListener('click', () => { slots.splice(i, 1); draw(); sync(); });
      row.append(mk(0, 'start'), document.createTextNode(' to '), mk(1, 'end'), del);
      return row;
    }));
  };
  editBtn?.addEventListener('click', () => { const open = editor.hidden; editor.hidden = !open; editBtn.setAttribute('aria-expanded', String(open)); if (open) draw(); });
  $('#ctSlotAdd')?.addEventListener('click', () => { if (slots.length < 8) { slots.push(['09:00', '12:00']); draw(); sync(); } });

  // Site page editor
  const panes = $$('.ct-editor'), tabs = $$('[data-ct-tab]'), urlBar = $('#ctUrlBar'), urlInput = $('#ctUrlInput');
  let active = panes[0], savedRange = null, urlMode = '';
  const show = (key) => {
    tabs.forEach((t) => { const on = t.dataset.ctTab === key; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; });
    panes.forEach((p) => { p.hidden = p.dataset.page !== key; if (!p.hidden) active = p; });
    urlBar.hidden = true;
  };
  tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.ctTab)));
  panes.forEach((p) => p.addEventListener('focus', () => { active = p; }));
  document.addEventListener('selectionchange', () => {
    const sel = getSelection();
    if (sel.rangeCount && active.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
  });
  const restore = () => { active.focus(); if (savedRange) { const s = getSelection(); s.removeAllRanges(); s.addRange(savedRange); } };
  $('#ctToolbar').addEventListener('mousedown', (e) => { if (e.target.closest('button')) e.preventDefault(); });
  $$('[data-cmd]').forEach((btn) => btn.addEventListener('click', () => {
    const cmd = btn.dataset.cmd;
    if (cmd === 'link' || cmd === 'image') { urlMode = cmd; urlBar.hidden = false; urlInput.value = ''; urlInput.focus(); return; }
    restore();
    if (cmd === 'heading') { const cur = document.queryCommandValue('formatBlock').toLowerCase(); document.execCommand('formatBlock', false, cur === 'h3' ? 'p' : 'h3'); }
    else document.execCommand(cmd, false, null);
  }));
  $('#ctUrlCancel').addEventListener('click', () => { urlBar.hidden = true; });
  $('#ctUrlApply').addEventListener('click', () => {
    const v = urlInput.value.trim();
    const ok = urlMode === 'image' ? /^(https:\/\/|images\/)\S+$/i.test(v) : /^(https?:\/\/|mailto:)\S+$/i.test(v);
    if (!ok) { urlInput.setCustomValidity('Enter a valid address.'); urlInput.reportValidity(); urlInput.setCustomValidity(''); return; }
    restore();
    document.execCommand(urlMode === 'image' ? 'insertImage' : 'createLink', false, v);
    urlBar.hidden = true;
  });
  urlInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); $('#ctUrlApply').click(); } if (e.key === 'Escape') urlBar.hidden = true; });
  $('#contentForm').addEventListener('submit', () => {
    panes.forEach((p) => { const input = $(`input[name="page_${p.dataset.page}"]`); if (input) input.value = p.innerHTML; });
    sync();
  });
  // Also fill on any submit that targets this form from the top button.
  $$('[form="contentForm"][type="submit"]', document).forEach((b) => b.addEventListener('click', () => panes.forEach((p) => { const input = $(`input[name="page_${p.dataset.page}"]`); if (input) input.value = p.innerHTML; })));
})();
