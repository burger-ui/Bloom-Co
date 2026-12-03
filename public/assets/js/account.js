(() => {
  const page = document.querySelector(".account-page");
  if (!page) return;

  const links = [...page.querySelectorAll(".account-nav a[href^='#']")];
  const panels = [...page.querySelectorAll(".account-view[id]")];
  const defaultPanel = panels.find((panel) => panel.id === "profile") ?? panels[0];
  const stackedLayout = matchMedia("(max-width: 820px)");

  function showCurrentSection(fromNavigation = false) {
    const id = window.location.hash.slice(1) || page.dataset.accountSection;
    const target = document.getElementById(id);
    const current = target?.closest(".account-view") ?? defaultPanel;
    if (!panels.includes(current)) return;

    const wasHidden = current.hidden;
    for (const panel of panels) {
      panel.hidden = panel !== current;
    }
    for (const link of links) {
      if (link.hash === "#" + current.id) {
        link.setAttribute("aria-current", "location");
      } else {
        link.removeAttribute("aria-current");
      }
    }

    if (target && target !== current && current.contains(target)) {
      const disclosure = target.closest("details");
      if (disclosure) disclosure.open = true;
      target.scrollIntoView({ block: "nearest" });
    } else if (fromNavigation && stackedLayout.matches) {
      const heading = current.querySelector("h2");
      if (heading) {
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
      }
      current.scrollIntoView({ block: "start" });
    } else if (target && wasHidden && !fromNavigation) {
      current.scrollIntoView({ block: "start" });
    }
  }

  if (defaultPanel) {
    page.classList.add("account-enhanced");
    showCurrentSection();
    window.addEventListener("hashchange", () => showCurrentSection());
    for (const link of links) {
      link.addEventListener("click", (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (window.location.hash !== link.hash) window.history.pushState(null, "", link.hash);
        showCurrentSection(true);
      });
    }
  }

  for (const button of page.querySelectorAll("[data-password-toggle]")) {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!(input instanceof HTMLInputElement) || input.type !== "password") continue;

    button.hidden = false;
    button.setAttribute("aria-controls", input.id);
    button.setAttribute("aria-pressed", "false");
    button.addEventListener("click", () => {
      const visible = input.type === "password";
      input.type = visible ? "text" : "password";
      button.textContent = visible ? "Hide" : "Show";
      button.setAttribute("aria-pressed", String(visible));
    });
  }

  const search = page.querySelector("#account-order-search");
  const status = page.querySelector("#account-order-status");
  const orderSort = page.querySelector("#account-order-sort");
  const orderList = page.querySelector("#account-order-list");
  const orderCount = page.querySelector("#account-order-count");
  const rows = [...page.querySelectorAll("[data-order-row]")];
  const filters = search?.closest(".account-order-filters");
  if (filters) filters.hidden = false;
  const empty = page.querySelector("#account-order-no-results");
  const normalize = (value) => value.trim().toLocaleLowerCase();

  function filterOrders() {
    const matches = normalize(search?.value ?? "").split(/\s+/);
    const selected = normalize(status?.value ?? "");
    let count = 0;

    for (const row of rows) {
      const content = normalize(row.dataset.orderSearch ?? row.textContent);
      const orderStatus = normalize(row.dataset.orderStatus ?? "");
      row.hidden = (selected !== "" && selected !== "all" && selected !== orderStatus)
        || !matches.every((word) => content.includes(word));
      if (!row.hidden) count += 1;
    }

    if (empty) empty.hidden = count !== 0 || rows.length === 0;
    if (orderCount) orderCount.textContent = `${count} ${count === 1 ? "order" : "orders"}`;
  }

  search?.addEventListener("input", filterOrders);
  status?.addEventListener("change", filterOrders);
  orderSort?.addEventListener("change", () => {
    const direction = orderSort.value === "oldest" ? 1 : -1;
    const sorted = [...rows].sort((a, b) => direction * a.dataset.orderDate.localeCompare(b.dataset.orderDate));
    orderList.append(...sorted);
  });
  page.querySelector("#account-order-reset")?.addEventListener("click", () => {
    search.value = "";
    status.value = "";
    search.focus();
    filterOrders();
  });
  filterOrders();

  for (const button of page.querySelectorAll("[data-account-copy]")) {
    if (!navigator.clipboard?.writeText) continue;
    button.hidden = false;
    button.addEventListener("click", async () => {
      const feedback = button.closest("[data-order-row]")?.querySelector("[data-account-copy-feedback]");
      try {
        await navigator.clipboard.writeText(button.dataset.accountCopy);
        if (feedback) feedback.textContent = "Order number copied.";
      } catch {
        if (feedback) feedback.textContent = "Could not copy. Select the order number to copy it.";
      }
    });
  }
})();
