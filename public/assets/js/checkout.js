const checkoutForm = document.getElementById("paymentForm");
const deliveryAddress = document.getElementById("deliveryAddress");
const deliveryDate = document.getElementById("fulfillmentDate");
const checkoutSlots = document.getElementById("fulfillmentSlot");
const quoteMessage = document.getElementById("quoteMessage");
const promoFeedback = document.getElementById("promoFeedback");
const previewPromo = document.getElementById("previewPromo");
const checkoutTotals = document.getElementById("checkoutTotals");
const checkoutBreakdown = document.getElementById("checkoutBreakdown");
const compactCheckout = matchMedia("(max-width: 760px)");
const setCheckoutBreakdown = () => { checkoutBreakdown.open = !compactCheckout.matches; };
setCheckoutBreakdown();
compactCheckout.addEventListener("change", setCheckoutBreakdown);
const { blackouts, fullSlots, today, clock, addresses } = JSON.parse(document.getElementById("checkoutData").textContent);
const savedAddress = document.getElementById("savedAddress");
const checkoutSubmit = checkoutForm.querySelector('button[type="submit"]');
const checkoutPreview = document.getElementById("checkoutPreviewItems");
let quoteRequest;

for (const [field, key] of [["promo", "bloomco_promo"], ["card_note", "bloomco_greeting"]]) {
  const input = checkoutForm.elements[field];
  if (!input.value) input.value = sessionStorage.getItem(key) || "";
  input.addEventListener("input", () => sessionStorage.setItem(key, input.value));
}

function syncCheckoutForm() {
  const delivery = checkoutForm.elements.fulfillment.value === "Delivery";
  document.getElementById("deliveryAddressGroup").hidden = !delivery;
  if (savedAddress) document.getElementById("savedAddressGroup").hidden = !delivery;
  deliveryAddress.disabled = !delivery;
  deliveryAddress.required = delivery;

  const tomorrowOnly = bag.some((product) => product.availableTomorrow);
  const dateUnavailable = blackouts.includes(deliveryDate.value) || (tomorrowOnly && deliveryDate.value === today);
  deliveryDate.setCustomValidity(dateUnavailable ? "Your order is unavailable on this date. Choose another date." : "");
  for (const option of checkoutSlots.options) {
    option.disabled = Boolean(option.value && (dateUnavailable
      || fullSlots[deliveryDate.value]?.includes(option.value)
      || (deliveryDate.value === today && option.value.slice(0, 5) <= clock)));
  }
  if (checkoutSlots.selectedOptions[0]?.disabled) checkoutSlots.value = "";
  const hasSlots = [...checkoutSlots.options].some((option) => option.value && !option.disabled);
  document.getElementById("slotMessage").textContent = deliveryDate.value && !hasSlots
    ? "No slots available. Choose another date."
    : "";

  checkoutForm.elements.cart.value = JSON.stringify(bag.map(({ id, qty }) => ({ id, qty })));
  document.getElementById("checkoutEmpty").hidden = bag.length > 0;
  checkoutTotals.hidden = bag.length === 0;
  checkoutSubmit.disabled = bag.length === 0;
  previewPromo.disabled = bag.length === 0;
  checkoutPreview.innerHTML = bag.map((item) => `<li><img src="${escapeHtml(item.img)}" alt="">
    <span>${item.qty} × ${escapeHtml(item.name)}</span><strong>${formatPeso(item.qty * item.price)}</strong></li>`).join("");
}

async function updateCheckoutSummary(promoAction = false) {
  syncCheckoutForm();
  quoteRequest?.abort();
  setStoreBusy(previewPromo, false);
  const amounts = ["summarySubtotal", "summaryDiscount", "summaryFee", "summaryTotal"].map((id) => document.getElementById(id));
  promoFeedback.textContent = "";
  quoteMessage.textContent = "";
  quoteMessage.setAttribute("aria-live", promoAction ? "off" : "polite");
  delete quoteMessage.dataset.notice;
  if (!bag.length) {
    checkoutTotals.removeAttribute("aria-busy");
    return;
  }
  const request = new AbortController();
  quoteRequest = request;
  checkoutTotals.setAttribute("aria-busy", "true");
  setStoreBusy(previewPromo, promoAction);
  quoteMessage.textContent = "Updating total…";
  amounts.forEach((amount) => { amount.textContent = "—"; });
  try {
    const data = new URLSearchParams({
      checkout_token: checkoutForm.elements.checkout_token.value,
      cart: checkoutForm.elements.cart.value,
      promo: checkoutForm.elements.promo.value,
      fulfillment: checkoutForm.elements.fulfillment.value,
    });
    const response = await fetch("checkout_quote.php", { method: "POST", body: data, signal: request.signal });
    const quote = await response.json();
    if (request.signal.aborted) return;
    if (!response.ok) {
      showQuoteError(quote.message, promoAction);
      return;
    }
    const totals = [quote.subtotal, quote.discount, quote.fee, quote.total];
    amounts.forEach((amount, index) => { amount.textContent = formatPeso(totals[index] / 100); });
    quoteMessage.textContent = promoAction ? "" : `Total updated to ${amounts[3].textContent}.`;
    if (promoAction) {
      promoFeedback.dataset.notice = "success";
      promoFeedback.textContent = data.get("promo").trim() ? `Promo checked. Your order total is ${amounts[3].textContent}.` : `Your order total is ${amounts[3].textContent}.`;
      notifyStore(promoFeedback.textContent, "success", true);
    }
  } catch {
    if (!request.signal.aborted) showQuoteError("The estimate is temporarily unavailable. Try again shortly.", promoAction);
  } finally {
    if (!request.signal.aborted) {
      checkoutTotals.removeAttribute("aria-busy");
      setStoreBusy(previewPromo, false);
    }
  }
}

function showQuoteError(message, promoAction) {
  quoteMessage.dataset.notice = "error";
  quoteMessage.textContent = typeof message === "string" ? message : "The estimate is temporarily unavailable.";
  if (promoAction) {
    promoFeedback.dataset.notice = "error";
    promoFeedback.textContent = quoteMessage.textContent;
    notifyStore(promoFeedback.textContent, "error", true);
  }
}

savedAddress?.addEventListener("change", () => {
  const address = addresses.find(({ id }) => String(id) === savedAddress.value);
  if (address) {
    checkoutForm.elements.customer_name.value = address.recipient_name;
    checkoutForm.elements.recipient_phone.value = address.phone;
    deliveryAddress.value = address.address;
    [checkoutForm.elements.customer_name, checkoutForm.elements.recipient_phone, deliveryAddress].forEach(updateFieldError);
  }
});
document.getElementById("greetingPreset").addEventListener("change", (event) => {
  if (event.target.value) {
    document.getElementById("cardNote").value = event.target.value;
    document.getElementById("cardNote").dispatchEvent(new Event("input"));
  }
});
previewPromo.addEventListener("click", () => {
  if (!previewPromo.hasAttribute("data-pending")) updateCheckoutSummary(true);
});
checkoutForm.addEventListener("change", (event) => {
  if (event.target.name === "fulfillment") {
    updateCheckoutSummary();
    if (deliveryAddress.disabled) clearFieldError(deliveryAddress);
  }
});
deliveryDate.addEventListener("change", syncCheckoutForm);
checkoutForm.addEventListener("submit", syncCheckoutForm);
document.addEventListener("bloomco:bagchange", () => updateCheckoutSummary());
document.addEventListener("bloomco:checkoutdraft", (event) => {
  const { key, value } = event.detail;
  if (key === "bloomco_greeting") {
    document.getElementById("cardNote").value = value;
    document.getElementById("cardNote").dispatchEvent(new Event("input"));
  } else {
    checkoutForm.elements.promo.value = value;
  }
});
updateCheckoutSummary();
