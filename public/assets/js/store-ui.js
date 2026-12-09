const storeHeader = document.querySelector(".store-header");
const storeMenuButton = document.getElementById("storeMenuBtn");
const storeNav = document.getElementById("storeNav");
const storeAccount = document.querySelector(".account-menu");
document.getElementById("main")?.setAttribute("tabindex", "-1");

const storePageLoader = document.createElement("div");
storePageLoader.className = "store-page-loader";
storePageLoader.hidden = true;
storePageLoader.innerHTML = '<div class="store-page-loader-panel"><span class="store-page-loader-spinner" aria-hidden="true"></span><span role="status"></span></div>';
document.body.append(storePageLoader);
const storePageStatus = storePageLoader.querySelector('[role="status"]');
let storePageDelay;
let storePageFallback;

function resetStorePageLoader() {
  clearTimeout(storePageDelay);
  clearTimeout(storePageFallback);
  storePageLoader.hidden = true;
  storePageStatus.textContent = "";
}

function showStorePageLoader() {
  clearTimeout(storePageDelay);
  clearTimeout(storePageFallback);
  storePageDelay = setTimeout(() => {
    storePageLoader.hidden = false;
    storePageStatus.textContent = "Loading page…";
  }, 140);
  storePageFallback = setTimeout(resetStorePageLoader, 15000);
}

window.addEventListener("click", (event) => {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const link = event.target.closest?.("a[href]");
  if (!link || link.hasAttribute("download") || (link.target && link.target.toLowerCase() !== "_self")) return;
  const destination = new URL(link.href, location.href);
  if (destination.origin !== location.origin || !["http:", "https:"].includes(destination.protocol)) return;
  if (link.getAttribute("href").startsWith("#") ||
    (destination.pathname === location.pathname && destination.search === location.search && (destination.hash || location.hash))) return;
  showStorePageLoader();
});

window.addEventListener("submit", (event) => {
  const form = event.target;
  const submitter = event.submitter;
  const target = submitter?.getAttribute("formtarget") ?? form.target;
  const method = submitter?.getAttribute("formmethod") ?? form.method;
  if (event.defaultPrevented || method.toLowerCase() === "dialog" || (target && target.toLowerCase() !== "_self")) return;
  const action = submitter?.getAttribute("formaction") ?? form.action;
  if (new URL(action, location.href).origin === location.origin) showStorePageLoader();
});

window.addEventListener("pagehide", resetStorePageLoader);
window.addEventListener("pageshow", resetStorePageLoader);

function setStoreMenu(open) {
  if (!storeMenuButton || !storeNav) return;
  storeNav.toggleAttribute("data-open", open);
  storeMenuButton.setAttribute("aria-expanded", String(open));
}

if (storeHeader && storeMenuButton && storeNav) {
  storeHeader.dataset.menuReady = "";
  storeMenuButton.hidden = false;
  storeMenuButton.addEventListener("click", () => {
    const open = !storeNav.hasAttribute("data-open");
    if (open && storeAccount) storeAccount.open = false;
    setStoreMenu(open);
    if (open) storeNav.querySelector("a")?.focus();
  });
  storeNav.addEventListener("click", (event) => {
    if (event.target.closest("a")) setStoreMenu(false);
  });
  matchMedia("(min-width: 861px)").addEventListener("change", () => setStoreMenu(false));
  storeHeader.addEventListener("focusout", (event) => {
    if (event.relatedTarget && !storeHeader.contains(event.relatedTarget)) setStoreMenu(false);
  });
}
storeAccount?.addEventListener("toggle", () => {
  if (storeAccount.open) setStoreMenu(false);
});
document.addEventListener("click", (event) => {
  const closer = event.target.closest("[data-close-dialog]");
  if (closer) closer.closest("dialog")?.close();
  if (!storeHeader?.contains(event.target)) setStoreMenu(false);
  if (storeAccount?.open && !storeAccount.contains(event.target)) storeAccount.open = false;
  if (event.target instanceof HTMLDialogElement) {
    const box = event.target.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) {
      event.target.close();
    }
  }
});
document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape" || document.querySelector("dialog[open]")) return;
  if (storeAccount?.open) {
    storeAccount.open = false;
    storeAccount.querySelector("summary").focus();
  } else if (storeNav?.hasAttribute("data-open")) {
    setStoreMenu(false);
    storeMenuButton.focus();
  }
});

document.querySelectorAll("[data-count-for]").forEach((counter) => {
  const field = document.getElementById(counter.dataset.countFor);
  if (!field) return;
  const update = () => {
    counter.textContent = `${field.value.length} / ${field.maxLength}`;
  };
  field.addEventListener("input", update);
  update();
});

const gallery = document.getElementById("storeGallery");
const galleryPhotos = [...document.querySelectorAll("a[data-gallery-photo]")];
if (gallery && galleryPhotos.length) {
  const enlarged = gallery.querySelector("img");
  const galleryTitle = gallery.querySelector("h2");
  let galleryIndex = 0;
  const showPhoto = (index) => {
    galleryIndex = (index + galleryPhotos.length) % galleryPhotos.length;
    const photo = galleryPhotos[galleryIndex];
    enlarged.src = photo.href;
    galleryTitle.textContent = photo.dataset.galleryPhoto;
  };
  galleryPhotos.forEach((photo, index) => photo.addEventListener("click", (event) => {
    event.preventDefault();
    showPhoto(index);
    gallery.showModal();
  }));
  gallery.querySelectorAll("[data-gallery-step]").forEach((button) => {
    button.hidden = galleryPhotos.length < 2;
    button.addEventListener("click", () => showPhoto(galleryIndex + Number(button.dataset.galleryStep)));
  });
  gallery.addEventListener("keydown", (event) => {
    if (event.key === "ArrowRight") showPhoto(galleryIndex + 1);
    if (event.key === "ArrowLeft") showPhoto(galleryIndex - 1);
  });
}

const toastRegion = document.createElement("div");
toastRegion.className = "store-toast";
toastRegion.setAttribute("role", "status");
document.body.append(toastRegion);
let toastTimer;
let toastFrame;

function notifyStore(message, tone = "info", visualOnly = false) {
  clearTimeout(toastTimer);
  cancelAnimationFrame(toastFrame);
  toastRegion.textContent = "";
  toastRegion.setAttribute("aria-hidden", String(visualOnly));
  toastRegion.dataset.notice = tone;
  toastFrame = requestAnimationFrame(() => {
    toastRegion.textContent = message;
    toastTimer = setTimeout(() => { toastRegion.textContent = ""; }, 5500);
  });
}

const serverNotice = document.querySelector("[data-flash][data-notice]");
if (serverNotice?.textContent.trim()) {
  notifyStore(serverNotice.textContent.trim(), serverNotice.dataset.notice, true);
}

function setStoreBusy(control, busy) {
  if (!control) return;
  control.toggleAttribute("data-pending", busy);
  control.setAttribute("aria-busy", String(busy));
}

const fieldErrors = new WeakMap();
let nextErrorId = 0;

function clearFieldError(field) {
  const error = fieldErrors.get(field);
  if (!error) return;
  const descriptions = (field.getAttribute("aria-describedby") ?? "").split(/\s+/).filter((id) => id && id !== error.id);
  if (descriptions.length) field.setAttribute("aria-describedby", descriptions.join(" "));
  else field.removeAttribute("aria-describedby");
  field.removeAttribute("aria-invalid");
  error.remove();
  fieldErrors.delete(field);
}

function updateFieldError(field) {
  if (!(field instanceof HTMLElement) || !field.validity || !field.form) return;
  if (field.form.method !== "post" && !field.form.hasAttribute("data-inline-validation")) return;
  if (field.validity.valid || !field.willValidate) {
    clearFieldError(field);
    return;
  }

  let error = fieldErrors.get(field);
  if (!error) {
    error = document.createElement("span");
    error.className = "field-error";
    error.id = `bloomco-field-error-${++nextErrorId}`;
    const passwordWrap = field.closest(".pwd-field, .account-password-control");
    (passwordWrap ?? field).after(error);
    const descriptions = field.getAttribute("aria-describedby");
    field.setAttribute("aria-describedby", descriptions ? `${descriptions} ${error.id}` : error.id);
    field.setAttribute("aria-invalid", "true");
    fieldErrors.set(field, error);
  }
  error.textContent = field.validity.typeMismatch && field.type === "email"
    ? "Enter an email address in the format name@example.com."
    : field.validationMessage;
}

document.addEventListener("invalid", (event) => updateFieldError(event.target), true);
document.addEventListener("focusout", (event) => {
  if (event.target.value || fieldErrors.has(event.target)) updateFieldError(event.target);
});
for (const type of ["input", "change"]) {
  window.addEventListener(type, (event) => {
    if (fieldErrors.has(event.target)) updateFieldError(event.target);
  });
}
document.addEventListener("reset", (event) => {
  if (event.target instanceof HTMLFormElement) Array.from(event.target.elements).forEach(clearFieldError);
});

const pendingForms = new Map();
document.addEventListener("submit", (event) => {
  if (pendingForms.has(event.target)) event.preventDefault();
}, true);
window.addEventListener("submit", (event) => {
  const form = event.target;
  if (event.defaultPrevented || form.method !== "post" || event.submitter?.formMethod === "dialog") return;
  const submitter = event.submitter;
  setStoreBusy(submitter, true);
  pendingForms.set(form, submitter);
});
window.addEventListener("pageshow", () => {
  for (const submitter of pendingForms.values()) setStoreBusy(submitter, false);
  pendingForms.clear();
});

document.addEventListener("DOMContentLoaded", () => {
  if (!("IntersectionObserver" in window)) return;

  const reducedMotion = matchMedia("(prefers-reduced-motion: reduce)");
  const targets = document.querySelectorAll([
    ".hero-copy", ".hero-image-wrap", ".store-main .section-heading",
    ".occasion-item", ".bestseller-card", ".info-box:not(.checkout-summary, .checkout-entry)",
    ".checkout-fields", ".auth-shell > .auth-heading", ".auth-confirmation-actions > :is(button, a)",
    ".account-masthead", ".tracking-feature", ".tracking-page > .customer-panel",
    ".admin-heading", ".admin-metrics > div", ".admin-section > h2",
    ".store-footer .footer-inner > div",
  ].join(", "));

  const observer = new IntersectionObserver((entries) => {
    let delay = 0;
    for (const { isIntersecting, target } of entries) {
      if (!isIntersecting || reducedMotion.matches) continue;
      observer.unobserve(target);
      if (target.matches(":focus-within")) continue;
      target.style.setProperty("--reveal-delay", `${delay}ms`);
      target.classList.add("store-reveal");
      delay = Math.min(delay + 28, 84);
    }
  }, { threshold: 0.12 });

  function updateRevealPreference() {
    if (reducedMotion.matches) observer.disconnect();
    else for (const target of targets) {
      if (target.isConnected && !target.classList.contains("store-reveal")) observer.observe(target);
    }
  }

  updateRevealPreference();
  reducedMotion.addEventListener("change", updateRevealPreference);
});
