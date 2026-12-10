(() => {
  const key = 'bloomco-theme';
  const legacyKey = 'bloomco-admin-theme';
  const root = document.documentElement;
  const systemTheme = matchMedia('(prefers-color-scheme: dark)');

  function readPreference() {
    try {
      const value = localStorage.getItem(key) ?? localStorage.getItem(legacyKey);
      if (value === 'light' || value === 'dark') return value;
    } catch {
      // The device preference still works when storage is unavailable.
    }
    return 'system';
  }

  let preference = readPreference();

  function apply() {
    const dark = preference === 'dark' || (preference === 'system' && systemTheme.matches);
    root.dataset.theme = dark ? 'dark' : 'light';
    for (const button of document.querySelectorAll('[data-theme-toggle]')) {
      button.hidden = false;
      button.setAttribute('aria-pressed', String(dark));
      button.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    }
    for (const radio of document.querySelectorAll('input[name="adminTheme"]')) {
      radio.checked = radio.value === preference;
    }
  }

  function selectTheme(value) {
    preference = value;
    try {
      localStorage.setItem(key, value);
    } catch {
      // Keep the choice for the current page.
    }
    apply();
  }

  apply();
  document.addEventListener('DOMContentLoaded', () => {
    apply();
    for (const button of document.querySelectorAll('[data-theme-toggle]')) {
      button.addEventListener('click', () => {
        selectTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
      });
    }
    for (const radio of document.querySelectorAll('input[name="adminTheme"]')) {
      radio.addEventListener('change', () => selectTheme(radio.value));
    }
  });
  systemTheme.addEventListener('change', apply);
  window.addEventListener('storage', event => {
    if (event.key !== null && event.key !== key && event.key !== legacyKey) return;
    preference = readPreference();
    apply();
  });
})();
