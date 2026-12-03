(() => {
  const form = document.getElementById("authForm");
  const modes = document.querySelectorAll("[data-auth-mode]");
  const nameGroup = document.getElementById("fullNameGroup");
  const submit = document.getElementById("authSubmit");
  const password = form.elements.password;
  const toggle = document.getElementById("togglePwdBtn");

  function setMode(mode) {
    const signingUp = mode === "signup";
    form.elements.auth_mode.value = mode;
    nameGroup.hidden = !signingUp;
    form.elements.full_name.required = signingUp;
    if (!signingUp) clearFieldError(form.elements.full_name);
    password.autocomplete = signingUp ? "new-password" : "current-password";
    submit.textContent = signingUp ? "Create account" : "Sign in";
    for (const link of modes) {
      if (link.dataset.authMode === mode) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    }
  }

  for (const link of modes) {
    link.addEventListener("click", (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      setMode(link.dataset.authMode);
      if (link.href !== location.href) history.replaceState(null, "", link.href);
    });
  }

  toggle.hidden = false;
  toggle.addEventListener("click", () => {
    const revealing = password.type === "password";
    password.type = revealing ? "text" : "password";
    toggle.textContent = revealing ? "Hide" : "Show";
    toggle.setAttribute("aria-label", revealing ? "Hide password" : "Show password");
  });
})();
