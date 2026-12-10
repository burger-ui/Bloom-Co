(() => {
  const KEY = 'bloomco-admin-theme';
  const root = document.documentElement;
  const media = matchMedia('(prefers-color-scheme: dark)');

  const saved = () => {
    try { const value = localStorage.getItem(KEY); return value === 'dark' || value === 'light' ? value : null; } catch { return null; }
  };
  const store = (value) => {
    try {
      if (value === 'system') localStorage.removeItem(KEY);
      else localStorage.setItem(KEY, value);
    } catch { }
  };
  const resolved = () => saved() ?? (media.matches ? 'dark' : 'light');

  function apply(theme) {
    root.dataset.theme = theme;
    const button = document.getElementById('adminThemeToggle');
    if (button) {
      button.setAttribute('aria-pressed', String(theme === 'dark'));
      button.title = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
    }
    const choice = saved() ?? 'system';
    for (const radio of document.querySelectorAll('input[name="adminTheme"]')) radio.checked = radio.value === choice;
  }

  apply(resolved());

  document.addEventListener('DOMContentLoaded', () => {
    apply(resolved());
    document.getElementById('adminThemeToggle')?.addEventListener('click', () => {
      store(root.dataset.theme === 'dark' ? 'light' : 'dark');
      apply(resolved());
    });
    for (const radio of document.querySelectorAll('input[name="adminTheme"]')) {
      radio.addEventListener('change', () => { store(radio.value); apply(resolved()); });
    }
  });

  media.addEventListener('change', () => { if (!saved()) apply(resolved()); });
  window.addEventListener('storage', (event) => { if (event.key === KEY) apply(resolved()); });
})();

  document.addEventListener('DOMContentLoaded', () => {
    for (const alert of document.querySelectorAll('.ap-alert-ok')) {
      setTimeout(() => {
        alert.style.transition = 'opacity .4s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 400);
      }, 30000);
    }
  });