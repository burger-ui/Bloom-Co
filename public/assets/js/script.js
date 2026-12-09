const petalsLayer = document.getElementById("cursorPetalsLayer");
if (petalsLayer && getComputedStyle(petalsLayer).display !== "none" && matchMedia("(hover: hover) and (prefers-reduced-motion: no-preference)").matches) {
  const petalColors = [
    { bg: "#F2CDD5", edge: "#D59AA7", center: "#B37E8A" },
    { bg: "#DCE7E2", edge: "#9EB7AC", center: "#779486" },
    { bg: "#F7E1E6", edge: "#DFB0BA", center: "#C27485" }
  ];

  const petalSpots = [
    { x: 0.05, y: 0.16, size: 28, rot: -18, kind: "blossom" },
    { x: 0.12, y: 0.27, size: 22, rot: 26, kind: "petal" },
    { x: 0.07, y: 0.41, size: 25, rot: -32, kind: "petal" },
    { x: 0.16, y: 0.54, size: 30, rot: 15, kind: "blossom" },
    { x: 0.06, y: 0.68, size: 24, rot: -24, kind: "petal" },
    { x: 0.19, y: 0.81, size: 22, rot: 35, kind: "blossom" },
    { x: 0.34, y: 0.14, size: 21, rot: -14, kind: "petal" },
    { x: 0.42, y: 0.29, size: 26, rot: 28, kind: "blossom" },
    { x: 0.31, y: 0.47, size: 20, rot: -40, kind: "petal" },
    { x: 0.47, y: 0.62, size: 24, rot: 19, kind: "petal" },
    { x: 0.36, y: 0.78, size: 28, rot: -22, kind: "blossom" },
    { x: 0.53, y: 0.19, size: 22, rot: 42, kind: "petal" },
    { x: 0.58, y: 0.43, size: 25, rot: -16, kind: "blossom" },
    { x: 0.54, y: 0.71, size: 21, rot: 25, kind: "petal" },
    { x: 0.67, y: 0.53, size: 26, rot: -29, kind: "blossom" },
    { x: 0.73, y: 0.77, size: 22, rot: 17, kind: "petal" },
    { x: 0.83, y: 0.17, size: 28, rot: -20, kind: "blossom" },
    { x: 0.91, y: 0.29, size: 22, rot: 31, kind: "petal" },
    { x: 0.85, y: 0.44, size: 24, rot: -36, kind: "petal" },
    { x: 0.94, y: 0.58, size: 30, rot: 12, kind: "blossom" },
    { x: 0.82, y: 0.69, size: 23, rot: -25, kind: "petal" },
    { x: 0.90, y: 0.83, size: 26, rot: 22, kind: "blossom" },
    { x: 0.25, y: 0.65, size: 20, rot: 38, kind: "petal" },
    { x: 0.76, y: 0.36, size: 24, rot: -12, kind: "blossom" }
  ];

  let pointerX = -999;
  let pointerY = -999;

  window.addEventListener("mousemove", (e) => {
    pointerX = e.clientX;
    pointerY = e.clientY;
  });

  const petals = petalSpots.map((spot, idx) => {
    const el = document.createElement("div");
    el.className = spot.kind === "blossom" ? "cursor-blossom" : "cursor-petal";
    const pal = petalColors[idx % petalColors.length];
    el.style.setProperty("--size", `${spot.size}px`);
    el.style.setProperty("--petal-bg", pal.bg);
    el.style.setProperty("--petal-edge", pal.edge);
    el.style.setProperty("--center-color", pal.center);
    petalsLayer.appendChild(el);

    return {
      el,
      baseRatioX: spot.x,
      baseRatioY: spot.y,
      baseRot: spot.rot,
      offsetX: 0,
      offsetY: 0,
      extraRot: 0
    };
  });

  function updateCursorPetals() {
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    petals.forEach((p, idx) => {
      const homeX = p.baseRatioX * vw;
      const homeY = p.baseRatioY * vh;
      const curX = homeX + p.offsetX;
      const curY = homeY + p.offsetY;

      const dx = curX - pointerX;
      const dy = curY - pointerY;
      const dist = Math.hypot(dx, dy);

      if (dist < 165 && dist > 1) {
        const force = (165 - dist) / 165;
        p.offsetX += (dx / dist) * force * 3.8;
        p.offsetY += (dy / dist) * force * 3.8;
        p.extraRot += (idx % 2 === 0 ? 2.1 : -2.1) * force;
      }

      p.offsetX *= 0.91;
      p.offsetY *= 0.91;
      p.extraRot *= 0.92;

      const finalX = homeX + p.offsetX;
      const finalY = homeY + p.offsetY;
      const finalRot = p.baseRot + p.extraRot;

      p.el.style.transform = `translate3d(${finalX.toFixed(1)}px, ${finalY.toFixed(1)}px, 0) rotate(${finalRot.toFixed(1)}deg)`;
    });

    requestAnimationFrame(updateCursorPetals);
  }

  updateCursorPetals();
}

const BLOOMCO_BOUQUETS = JSON.parse(document.getElementById("bloomcoCatalog")?.textContent || "[]");
const bouquetById = new Map(BLOOMCO_BOUQUETS.map((item) => [item.id, item]));
const accountCart = JSON.parse(document.getElementById("bloomcoSavedCart")?.textContent || "null");
const accountToken = document.querySelector('meta[name="bloomco-account-csrf"]')?.content;
const urlParams = new URLSearchParams(window.location.search);
const legacyOccasions = { Romance: "Romantic", Sympathy: "Sympathy / Funeral" };
let cartSave = Promise.resolve(true);

function escapeHtml(value) {
  return String(value).replace(/[&<>"\x27]/g, (character) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", "\x22": "&quot;", "\x27": "&#39;"
  }[character]));
}

function formatPeso(amount) {
  return `₱${Number(amount).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function loadBag() {
  try {
    const stored = accountCart?.items ?? JSON.parse(localStorage.getItem("bloomco_bag") || "[]");
    if (!Array.isArray(stored)) return [];
    return stored.flatMap((entry) => {
      const product = bouquetById.get(Number(entry?.id));
      const quantity = Number(entry?.qty);
      if (!product || !Number.isSafeInteger(quantity) || quantity < 1) return [];
      const qty = Math.min(quantity, product.stock ?? 999, 999);
      return qty > 0 ? [{ ...product, qty }] : [];
    });
  } catch (e) {
    return [];
  }
}

function saveBag(items) {
  const snapshot = items.map(({ id, qty }) => ({ id, qty }));
  if (accountCart?.token) {
    cartSave = cartSave.then(async () => {
      const response = await fetch("cart.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ token: accountCart.token, items: snapshot }),
        keepalive: true,
      });
      if (!response.ok) throw new Error("Cart could not be saved.");
      if (accountCart.items === null) {
        localStorage.removeItem("bloomco_bag");
        accountCart.items = snapshot;
      }
      const feedback = document.getElementById("cartFeedback");
      if (feedback) feedback.textContent = "";
      return true;
    }).catch(() => {
      const message = "Your bag could not be saved to your account. Try again before checkout.";
      const feedback = document.getElementById("cartFeedback");
      if (feedback) feedback.textContent = message;
      const previewFeedback = bouquetDialog?.open && bouquetDialog.querySelector(".bouquet-feedback");
      if (previewFeedback) {
        previewFeedback.textContent = message;
        previewFeedback.dataset.notice = "error";
      } else if (!cartDrawer?.open) {
        notifyStore(message, "error");
      }
      return false;
    });
  } else {
    localStorage.setItem("bloomco_bag", JSON.stringify(snapshot));
  }
}

const bag = loadBag();
const occasionParam = urlParams.get("occasion");
let selectedOccasion = legacyOccasions[occasionParam] ?? occasionParam;
let searchTerm = urlParams.get("q") ?? "";
let flowerType = urlParams.get("flower") ?? "";
let productType = urlParams.get("product") ?? "";
let specialFilter = urlParams.get("special") ?? "";
let availability = urlParams.get("availability") ?? "";
let sortOrder = urlParams.get("sort") ?? "";
let pageIndex = 0;
const onHome = document.body.dataset.page === "home";
const compactCatalog = matchMedia("(max-width: 760px)");

const bestsellerGrid = document.getElementById("bestsellerGrid");
const featuredGrid = document.getElementById("featuredGrid");
const saleGrid = document.getElementById("saleGrid");
const catalogFilters = document.getElementById("catalogFilters");
const catalogResultCount = document.getElementById("catalogResultCount");
const catalogFilterCount = document.getElementById("catalogFilterCount");
const filterDisclosure = document.getElementById("shopFilterDisclosure");
const filterToggle = document.getElementById("shopFilterToggle");
const cartCount = document.getElementById("cartCount");
const drawerList = document.getElementById("drawerList");
const drawerTotal = document.getElementById("drawerTotal");
const cartDrawer = document.getElementById("cartDrawer");
const cartBtn = document.getElementById("cartBtn");
const placeOrderBtn = document.getElementById("placeOrderBtn");
const bouquetDialog = document.getElementById("bouquetDialog");
const bagUndo = document.getElementById("bagUndo");
const bagUndoMessage = document.getElementById("bagUndoMessage");
const bagUndoButton = document.getElementById("bagUndoButton");
let lastRemoved;

function bouquetPrice(item) {
  return formatPeso(item.price) + (item.onSale
    ? ` <s class="catalog-regular-price">${formatPeso(item.regularPrice)}</s>` : "");
}

function bouquetStockLabel(item) {
  if (item.stock === 0) return "Sold out";
  return item.stock == null ? "In stock" : `${item.stock.toLocaleString("en-PH")} in stock`;
}

const bouquetReferencePhotos = {
  "images/birthday.jpg": "Red and cream roses in ivory paper with a plum ribbon",
  "images/pink_flowers.jpg": "Pink meadow flowers and greenery in ivory paper with a plum ribbon",
};

function bouquetPhotoNote(item) {
  return bouquetReferencePhotos[item.img] ? '<p class="bouquet-reference-note">Reference photo</p>' : "";
}

function wishlistForm(item) {
  return accountToken ? `<form method="post" action="account.php" class="catalog-wishlist">
    <input type="hidden" name="csrf" value="${escapeHtml(accountToken)}">
    <input type="hidden" name="action" value="wishlist_add">
    <input type="hidden" name="product_id" value="${item.id}">
    <button type="submit" class="view-all-link" aria-label="Save ${escapeHtml(item.name)} to wishlist">Save to wishlist</button>
  </form>` : "";
}

function catalogCard(item) {
  const badge = item.stock === 0 ? null : [
    item.availableTomorrow && "Available Tomorrow",
    item.onSale && "Sale",
    item.bestSeller && "Best Seller",
    item.floristPick && "Florist Pick",
  ].find(Boolean);
  const quantity = bag.find((line) => line.id === item.id)?.qty ?? 0;
  return `
        <article class="bestseller-card">
          <div>
            <h3 class="bouquet-card-heading">
              <button class="bouquet-details" type="button" data-bouquet="${item.id}" aria-haspopup="dialog" aria-label="Quick view: ${escapeHtml(item.name)}">
                <span class="bestseller-blob bouquet-photo"><img src="${escapeHtml(item.img)}" alt="" loading="lazy" /></span>
                <span class="bestseller-name">${escapeHtml(item.name)}</span>
              </button>
            </h3>
            <div class="bestseller-price">${bouquetPrice(item)}</div>
            <p class="catalog-stock" ${item.stock === 0 ? "data-sold-out" : ""}>${bouquetStockLabel(item)}</p>
            ${bouquetPhotoNote(item)}
            ${badge ? `<div class="catalog-badges"><span class="stem-tag" data-badge="${badge}">${badge}</span></div>` : ""}
          </div>
          <div class="catalog-card-actions">
            <button class="add-to-cart-btn" type="button" data-add-bouquet="${item.id}" aria-label="Add to bag: ${escapeHtml(item.name)}" ${item.stock === 0 ? "disabled" : ""}>Add to bag</button>
            <div class="catalog-bag-state" data-bag-state="${item.id}" ${quantity ? "" : "hidden"}>
              <span>${quantity} in bag</span>
              <button type="button" class="view-all-link" data-view-bag>View bag</button>
            </div>
          </div>
        </article>`;
}

function remainingBagStock(item) {
  const line = bag.find(({ id }) => id === item.id);
  if (!line && bag.length >= 100) return 0;
  return Math.max(0, Math.min(item.stock ?? 999, 999) - (line?.qty ?? 0));
}

let bouquetTrigger;
bouquetDialog?.addEventListener("close", () => {
  if (!cartDrawer?.open) bouquetTrigger?.focus({ preventScroll: true });
});

function openBouquet(item, trigger) {
  if (!bouquetDialog || !item) return;
  bouquetTrigger = trigger;
  const remaining = remainingBagStock(item);
  bouquetDialog.innerHTML = `
    <div class="store-dialog-header">
      <h2 id="bouquetDialogTitle">${escapeHtml(item.name)}</h2>
      <button type="button" class="store-close" data-close-dialog aria-label="Close bouquet details" autofocus>&times;</button>
    </div>
    <div class="bouquet-preview">
      <img class="bouquet-preview-photo" src="${escapeHtml(item.img)}" alt="${escapeHtml(bouquetReferencePhotos[item.img] ?? item.name)}">
      <div>
        <p class="bestseller-price">${bouquetPrice(item)}</p>
        <p class="catalog-stock" ${item.stock === 0 ? "data-sold-out" : ""}>${bouquetStockLabel(item)}</p>
        ${bouquetPhotoNote(item)}
        <p>${escapeHtml(item.subtitle)}</p>
        <p class="care-tip"><strong>Care instructions</strong><br>${escapeHtml(item.care)}</p>
        ${item.availableTomorrow && item.stock !== 0 ? "<p>Available from tomorrow</p>" : ""}
        <form class="bouquet-preview-actions" id="bouquetPreviewForm" data-inline-validation>
          <label>Quantity <input type="number" name="quantity" required min="1" max="${Math.max(1, remaining)}" value="1" ${remaining ? "" : "disabled"}></label>
          <button type="submit" class="btn-rose" ${remaining ? "" : "disabled"}>${item.stock === 0 ? "Sold out" : remaining ? "Add to bag" : "Bag limit reached"}</button>
        </form>
        <p class="bouquet-feedback" role="status"></p>
        <button type="button" class="view-all-link" data-preview-bag ${bag.length ? "" : "hidden"}>View bag</button>
        ${wishlistForm(item)}
      </div>
    </div>`;
  const form = bouquetDialog.querySelector("#bouquetPreviewForm");
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const quantity = form.elements.quantity.valueAsNumber;
    const next = addBagItem(item.id, quantity, false);
    const feedback = bouquetDialog.querySelector(".bouquet-feedback");
    feedback.textContent = next ? `Added ${quantity} to your bag.` : "You’ve reached the available quantity.";
    feedback.dataset.notice = next ? "success" : "error";
    if (!next) return;
    const maximum = remainingBagStock(item);
    form.elements.quantity.max = Math.max(1, maximum);
    form.elements.quantity.value = 1;
    form.elements.quantity.disabled = maximum === 0;
    form.querySelector("button").disabled = maximum === 0;
    bouquetDialog.querySelector("[data-preview-bag]").hidden = false;
  });
  bouquetDialog.querySelector("[data-preview-bag]").addEventListener("click", () => {
    bouquetDialog.close();
    openStoreBag(bouquetTrigger);
  });
  bouquetDialog.showModal();
}

function renderCatalogGrid(grid, products, emptyMessage, hasFilters = false) {
  if (!grid) return;
  if (products.length) {
    grid.innerHTML = products.map(catalogCard).join("");
  } else {
    const empty = document.createElement("div");
    empty.className = "store-empty";
    const heading = document.createElement("h3");
    heading.textContent = emptyMessage;
    const action = hasFilters ? document.createElement("button") : document.createElement("a");
    action.className = "btn-rose";
    if (hasFilters) {
      action.type = "reset";
      action.setAttribute("form", "catalogFilters");
      action.textContent = "Clear filters";
      action.addEventListener("click", () => document.getElementById("catalogSearch").focus());
    } else {
      action.href = document.body.dataset.page === "products" ? "contact.php" : "products.php";
      action.textContent = document.body.dataset.page === "products" ? "Contact the studio" : "Browse all bouquets";
    }
    empty.append(heading, action);
    grid.replaceChildren(empty);
  }
}

const catalogSort = {
  "price-asc": (a, b) => a.price - b.price,
  "price-desc": (a, b) => b.price - a.price,
  newest: (a, b) => b.createdAt.localeCompare(a.createdAt) || b.id - a.id,
  best: (a, b) => b.sold - a.sold || Number(b.bestSeller) - Number(a.bestSeller),
  sale: (a, b) => Number(b.onSale) - Number(a.onSale) || (b.regularPrice - b.price) - (a.regularPrice - a.price),
};

function renderBouquets() {
  if (!bestsellerGrid) return;
  const q = searchTerm.trim().toLowerCase();
  const list = BLOOMCO_BOUQUETS.filter((item) =>
    (!selectedOccasion || item.occasion === selectedOccasion) &&
    (!flowerType || item.flowerType === flowerType) &&
    (!productType || item.productType === productType) &&
    (specialFilter !== "best" || item.bestSeller) &&
    (specialFilter !== "new" || item.newArrival) &&
    (specialFilter !== "sale" || item.onSale) &&
    (availability !== "in-stock" || item.stock !== 0) &&
    (availability !== "sold-out" || item.stock === 0) &&
    (!onHome || selectedOccasion || q || item.bestSeller) &&
    (!q || [item.name, item.subtitle, item.flowerType, item.occasion].some((text) => text.toLowerCase().includes(q)))
  );
  if (Object.hasOwn(catalogSort, sortOrder)) list.sort(catalogSort[sortOrder]);
  if (onHome && !selectedOccasion && !q) list.sort(catalogSort.best);
  const perPage = compactCatalog.matches ? 2 : 4;
  const isPaged = onHome && !selectedOccasion && !q;
  const slice = isPaged ? list.slice(pageIndex * perPage, (pageIndex + 1) * perPage) : list;
  const hasFilters = Boolean(catalogFilters && (q || selectedOccasion || flowerType || productType || specialFilter || availability));
  renderCatalogGrid(bestsellerGrid, slice, hasFilters ? "No bouquets match your filters" : "No bouquets here yet", hasFilters);
  if (catalogResultCount) catalogResultCount.textContent = `${list.length} ${list.length === 1 ? "result" : "results"}`;
  for (const control of ["prevPageBtn", "nextPageBtn"]) {
    const button = document.getElementById(control);
    if (button) button.hidden = !isPaged || list.length <= perPage;
  }
  if (catalogFilterCount) {
    const activeFilters = [selectedOccasion, flowerType, productType, specialFilter, availability].filter(Boolean).length;
    catalogFilterCount.textContent = activeFilters ? ` (${activeFilters})` : "";
  }
  const filterTags = document.getElementById("catalogActiveFilters");
  if (filterTags && catalogFilters) {
    const labels = { q: "Search", occasion: "Occasion", flower: "Flower", product: "Product", special: "Special", availability: "Availability" };
    filterTags.replaceChildren(...Object.entries(labels).flatMap(([name, label]) => {
      const field = catalogFilters.elements.namedItem(name);
      if (!field.value.trim()) return [];
      const value = field.selectedOptions?.[0]?.textContent ?? field.value.trim();
      const chip = document.createElement("button");
      chip.type = "button";
      chip.className = "filter-chip";
      chip.textContent = `${label}: ${value} ×`;
      chip.setAttribute("aria-label", `${label}: ${value}, remove filter`);
      chip.addEventListener("click", () => {
        field.value = "";
        field.dispatchEvent(new Event("input", { bubbles: true }));
        if (filterDisclosure.hidden && filterDisclosure.contains(field)) filterToggle.focus();
        else field.focus();
      });
      return [chip];
    }));
    document.querySelectorAll(".occasion-chip").forEach((link) => {
      link.setAttribute("aria-current", String(link.dataset.occasion === selectedOccasion));
    });
  }
}

if (onHome) {
  for (const [id, direction] of [["prevPageBtn", -1], ["nextPageBtn", 1]]) {
    document.getElementById(id).addEventListener("click", () => {
      const perPage = compactCatalog.matches ? 2 : 4;
      const totalPages = Math.max(1, Math.ceil(BLOOMCO_BOUQUETS.filter((item) => item.bestSeller).length / perPage));
      pageIndex = (pageIndex + direction + totalPages) % totalPages;
      renderBouquets();
    });
  }
  compactCatalog.addEventListener("change", () => {
    pageIndex = 0;
    renderBouquets();
  });
}

const searchInput = document.getElementById("searchInput");
const searchBtn = document.getElementById("searchBtn");
const searchDialog = document.getElementById("storeSearch");
const searchResults = document.getElementById("storeSearchResults");
if (searchBtn && searchDialog && searchInput && searchResults && typeof searchDialog.showModal === "function") {
  const searchStatus = document.getElementById("storeSearchStatus");
  searchBtn.setAttribute("aria-haspopup", "dialog");
  searchBtn.addEventListener("click", (event) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    searchDialog.showModal();
  });
  searchInput.addEventListener("input", () => {
    const value = searchInput.value.trim().toLocaleLowerCase();
    if (!value) {
      searchResults.replaceChildren();
      searchStatus.textContent = "";
      return;
    }
    const results = BLOOMCO_BOUQUETS.filter((item) =>
      [item.name, item.subtitle, item.flowerType, item.occasion].some((text) => text.toLocaleLowerCase().includes(value))
    ).slice(0, 5);
    searchResults.innerHTML = results.length
      ? results.map((item) => `<button type="button" class="search-match" data-bouquet="${item.id}">
          <img src="${escapeHtml(item.img)}" alt=""><span>${escapeHtml(item.name)}</span><span>${formatPeso(item.price)}</span>
        </button>`).join("")
      : '<p class="store-empty">No bouquets match. Try a flower name or an occasion.</p>';
    searchStatus.textContent = results.length ? `${results.length} suggested ${results.length === 1 ? "bouquet" : "bouquets"}.` : "No bouquets match.";
  });
}

if (catalogFilters) {
  const field = (name) => catalogFilters.elements.namedItem(name);
  const filterNames = ["q", "occasion", "flower", "product", "special", "availability", "sort"];
  const setDisclosure = (open) => {
    if (!open && filterDisclosure.contains(document.activeElement)) filterToggle.focus();
    filterDisclosure.hidden = !open;
    filterToggle.setAttribute("aria-expanded", String(open));
  };
  filterToggle.hidden = false;
  filterToggle.addEventListener("click", () => setDisclosure(filterDisclosure.hidden));
  const updateDisclosure = () => setDisclosure(!compactCatalog.matches);
  compactCatalog.addEventListener("change", updateDisclosure);
  updateDisclosure();
  field("q").value = searchTerm;
  field("occasion").value = selectedOccasion ?? "";
  field("flower").value = flowerType;
  field("product").value = productType;
  field("special").value = specialFilter;
  field("availability").value = availability;
  field("sort").value = sortOrder;
  selectedOccasion = field("occasion").value || null;
  flowerType = field("flower").value;
  productType = field("product").value;
  specialFilter = field("special").value;
  availability = field("availability").value;
  sortOrder = field("sort").value;

  const applyFilters = () => {
    searchTerm = field("q").value;
    selectedOccasion = field("occasion").value || null;
    flowerType = field("flower").value;
    productType = field("product").value;
    specialFilter = field("special").value;
    availability = field("availability").value;
    sortOrder = field("sort").value;
    const updated = new URL(window.location.href);
    for (const name of filterNames) {
      const value = field(name).value.trim();
      if (value) updated.searchParams.set(name, value);
      else updated.searchParams.delete(name);
    }
    if (updated.href !== window.location.href) window.history.replaceState(null, "", updated);
    renderBouquets();
  };
  document.addEventListener("input", (event) => {
    if (event.target.form === catalogFilters) applyFilters();
  });
  catalogFilters.addEventListener("submit", (event) => {
    event.preventDefault();
    applyFilters();
  });
  catalogFilters.addEventListener("reset", () => queueMicrotask(applyFilters));
  document.querySelectorAll(".occasion-chip").forEach((link) => {
    link.addEventListener("click", (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      const occasion = field("occasion");
      occasion.value = occasion.value === link.dataset.occasion ? "" : link.dataset.occasion;
      applyFilters();
    });
  });
}

function addBagItem(id, quantity = 1, announce = true, position = bag.length) {
  const item = bouquetById.get(id);
  if (!item || !Number.isSafeInteger(quantity) || quantity < 1 || quantity > remainingBagStock(item)) {
    if (announce) notifyStore("You’ve reached the available quantity.", "error");
    return false;
  }
  const found = bag.find((x) => x.id === id);
  if (found) found.qty += quantity;
  else bag.splice(position, 0, { ...item, qty: quantity });
  saveBag(bag);
  syncBag();
  if (announce) notifyStore(`${item.name} added to your bag.`, "success");
  return true;
}

function stepQty(id, delta) {
  const target = bag.find((x) => x.id === id);
  if (!target) return;
  const next = target.qty + delta;
  if (next < 1 || next > Math.min(target.stock ?? 999, 999)) return;
  target.qty = next;
  saveBag(bag);
  syncBag();
}

function removeBagItem(id) {
  const position = bag.findIndex((item) => item.id === id);
  if (position < 0) return;
  const [item] = bag.splice(position, 1);
  lastRemoved = { item, position };
  saveBag(bag);
  syncBag();
  bagUndo.hidden = false;
  bagUndoMessage.textContent = `${item.name} removed.`;
  bagUndoButton.focus();
}

bagUndoButton?.addEventListener("click", () => {
  if (!lastRemoved) return;
  const { item, position } = lastRemoved;
  if (!addBagItem(item.id, item.qty, false, position)) {
    bagUndoMessage.textContent = `${item.name} could not be restored. Check the available quantity.`;
    return;
  }
  lastRemoved = null;
  bagUndo.hidden = true;
  drawerList.querySelector(`[data-bag-remove="${item.id}"]`)?.focus();
});

function syncBag() {
  const quantities = new Map(bag.map(({ id, qty }) => [id, qty]));
  document.querySelectorAll("[data-bag-state]").forEach((state) => {
    const quantity = quantities.get(Number(state.dataset.bagState)) ?? 0;
    state.hidden = quantity === 0;
    state.querySelector("span").textContent = `${quantity} in bag`;
  });
  if (cartCount) {
    const count = bag.reduce((sum, x) => sum + x.qty, 0);
    cartCount.textContent = count;
    cartCount.setAttribute("aria-label", `${count} ${count === 1 ? "item" : "items"}`);
  }
  if (placeOrderBtn) placeOrderBtn.disabled = bag.length === 0 || placeOrderBtn.hasAttribute("data-pending");
  const sumPrice = bag.reduce((sum, x) => sum + x.price * x.qty, 0);
  if (drawerTotal) {
    drawerTotal.textContent = formatPeso(sumPrice);
  }
  if (drawerList) {
    drawerList.innerHTML = bag.length
      ? bag.map((x) => `
          <div class="drawer-row">
            <img src="${escapeHtml(x.img)}" alt="">
            <div>
              <div class="bag-line-name">${escapeHtml(x.name)}</div>
              <div class="bag-line-price">${formatPeso(x.price * x.qty)}</div>
              <button type="button" class="view-all-link bag-remove" data-bag-remove="${x.id}" aria-label="Remove ${escapeHtml(x.name)}">Remove</button>
            </div>
            <div class="qty-step">
              <button type="button" data-bag-id="${x.id}" data-bag-step="-1" aria-label="Decrease quantity of ${escapeHtml(x.name)}" ${x.qty === 1 ? "disabled" : ""}>−</button>
              <span>${x.qty}</span>
              <button type="button" data-bag-id="${x.id}" data-bag-step="1" aria-label="Increase quantity of ${escapeHtml(x.name)}" ${x.qty >= Math.min(x.stock ?? 999, 999) ? "disabled" : ""}>+</button>
            </div>
          </div>
        `).join("")
      : '<div class="bag-empty"><p>Your bag is empty.</p><a href="products.php">Explore bouquets</a></div>';
  }
  document.dispatchEvent(new Event("bloomco:bagchange"));
}

let bagTrigger;

function openStoreBag(trigger = cartBtn) {
  if (!cartDrawer || cartDrawer.open) return;
  bagTrigger = trigger;
  cartDrawer.showModal();
}

cartBtn?.addEventListener("click", () => openStoreBag());
cartDrawer?.addEventListener("close", () => {
  const returnTarget = bagTrigger?.isConnected && !bagTrigger.closest("[hidden]") ? bagTrigger : cartBtn;
  returnTarget?.focus({ preventScroll: true });
});
document.addEventListener("click", (event) => {
  const preview = event.target.closest("[data-bouquet]");
  if (preview) {
    const trigger = searchDialog?.open ? searchBtn : preview;
    if (searchDialog?.open) searchDialog.close();
    openBouquet(bouquetById.get(Number(preview.dataset.bouquet)), trigger);
  }
  const add = event.target.closest("[data-add-bouquet]");
  if (add) addBagItem(Number(add.dataset.addBouquet));
  const viewBag = event.target.closest("[data-view-bag]");
  if (viewBag) openStoreBag(viewBag);
  const remove = event.target.closest("[data-bag-remove]");
  if (remove) removeBagItem(Number(remove.dataset.bagRemove));
  const step = event.target.closest("[data-bag-step]");
  if (step) {
    const id = Number(step.dataset.bagId);
    const delta = Number(step.dataset.bagStep);
    stepQty(id, delta);
    const buttons = [...drawerList.querySelectorAll(`[data-bag-id="${id}"]:enabled`)];
    (buttons.find((button) => Number(button.dataset.bagStep) === delta) ?? buttons[0]
      ?? cartDrawer.querySelector("[data-close-dialog]")).focus();
  }
});
if (placeOrderBtn) {
  const drawerFields = document.getElementById("bloomcoDrawerFields");
  if (drawerFields) {
    document.getElementById("bagExtras").append(drawerFields.content.cloneNode(true));
    [
      ["drawerPromo", "bloomco_promo"],
      ["drawerGreeting", "bloomco_greeting"],
    ].forEach(([id, key]) => {
      const input = document.getElementById(id);
      if (!input) return;
      input.value = sessionStorage.getItem(key) ?? "";
      input.addEventListener("input", () => {
        sessionStorage.setItem(key, input.value);
        document.dispatchEvent(new CustomEvent("bloomco:checkoutdraft", { detail: { key, value: input.value } }));
      });
    });
  }
  placeOrderBtn.addEventListener("click", async () => {
    if (!bag.length || placeOrderBtn.disabled) return;
    setStoreBusy(placeOrderBtn, true);
    placeOrderBtn.disabled = true;
    try {
      if (!await cartSave) saveBag(bag);
      if (await cartSave) {
        cartDrawer.close();
        if (!document.getElementById("paymentForm")) {
          showStorePageLoader();
          window.location.assign("payment.php");
        }
      }
    } finally {
      setStoreBusy(placeOrderBtn, false);
      placeOrderBtn.disabled = bag.length === 0;
    }
  });
}


const newsletterForm = document.getElementById("newsletterForm");
if (newsletterForm) {
  newsletterForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const status = document.getElementById("newsStatus");
    const button = newsletterForm.querySelector('button[type="submit"]');
    if (button.disabled) return;
    setStoreBusy(button, true);
    button.disabled = true;
    status?.removeAttribute("data-notice");
    if (status) status.textContent = "Subscribing…";
    try {
      const response = await fetch(newsletterForm.action, { method: "POST", body: new FormData(newsletterForm) });
      const result = await response.json();
      if (typeof result.message !== "string") throw new Error("Invalid newsletter response");
      if (status) status.textContent = result.message;
      notifyStore(result.message, response.ok ? "success" : "error", Boolean(status));
      if (response.ok) newsletterForm.reset();
    } catch {
      const message = "Subscriptions are temporarily unavailable. Try again shortly.";
      if (status) status.textContent = message;
      notifyStore(message, "error", Boolean(status));
    } finally {
      setStoreBusy(button, false);
      button.disabled = false;
    }
  });
}

const collectionLinks = [...document.querySelectorAll("[data-collection]")];
const collectionPanels = [...document.querySelectorAll("[data-collection-panel]")];
function showCollection() {
  const panel = collectionPanels.find(({ id }) => "#" + id === window.location.hash) ?? collectionPanels[0];
  if (!panel) return;
  for (const item of collectionPanels) item.hidden = item !== panel;
  for (const link of collectionLinks) {
    if (link.hash === "#" + panel.id) link.setAttribute("aria-current", "location");
    else link.removeAttribute("aria-current");
  }
}
for (const link of collectionLinks) {
  link.addEventListener("click", (event) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (window.location.hash !== link.hash) window.history.pushState(null, "", link.hash);
    showCollection();
  });
}
window.addEventListener("hashchange", showCollection);
showCollection();

renderBouquets();
renderCatalogGrid(featuredGrid, BLOOMCO_BOUQUETS.filter((item) => item.featured).slice(0, 4), "No featured bouquets right now.");
renderCatalogGrid(saleGrid, BLOOMCO_BOUQUETS.filter((item) => item.onSale).sort(catalogSort.sale).slice(0, 4), "No bouquets are on sale right now.");
if (accountCart?.items === null && bag.length) saveBag(bag);
syncBag();
