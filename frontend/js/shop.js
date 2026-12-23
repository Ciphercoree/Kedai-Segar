// Kedai Segar: how the shop works.
// Pattern used everywhere: change the data, save it, then draw the page again.

// ---------- 1. Helpers ----------
const $ = (id) => document.getElementById(id);
const money = (sen) => "RM " + (sen / 100).toFixed(2);

// Make typed text safe before it goes into HTML
const safe = (text) => String(text).replace(/[&<>"']/g, (c) => "&#" + c.charCodeAt(0) + ";");

// Keep data in the browser, so a refresh does not empty the basket
function load(key, fallback) {
  try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; }
}
function save(key, value) {
  try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* storage is blocked: carry on without it */ }
}

// ---------- 2. Data ----------
let basket = load("segar-basket", []);   // [{ id, name, price, qty }]
let likes = load("segar-likes", []);     // [ "apple", "milk" ]
let orders = load("segar-orders", []);   // newest first
let shopper = load("segar-shopper", "");
let budget = load("segar-budget", 0);    // in sen, 0 means no budget
let promo = load("segar-promo", "");
let group = "All";
let basketVisible = false;            // is the basket on screen?

const PROMO = { code: "SEGAR10", percent: 10, minimum: 3000 };

// ---------- 3. Sums ----------
function getTotals() {
  let items = 0;
  let subtotal = 0;
  for (const line of basket) {
    items += line.qty;
    subtotal += line.price * line.qty;
  }
  const promoWorks = promo === PROMO.code && subtotal >= PROMO.minimum;
  const discount = promoWorks ? Math.round(subtotal * PROMO.percent / 100) : 0;
  return { items, subtotal, discount, total: subtotal - discount };
}

// ---------- 4. Greeting ----------
function greetUser(name) {
  const hour = new Date().getHours();
  const part = hour < 12 ? "morning" : hour < 18 ? "afternoon" : "evening";
  $("greeting").textContent = "Good " + part + (name ? ", " + name + "!" : "!");
}

$("nameForm").addEventListener("submit", (event) => {
  event.preventDefault();
  shopper = $("shopperName").value.trim();
  save("segar-shopper", shopper);
  greetUser(shopper);
});

// ---------- 5. Products ----------
const HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5C5 15.5 2.5 12 2.5 8.3A4.8 4.8 0 0 1 12 6.6a4.8 4.8 0 0 1 9.5 1.7c0 3.7-2.5 7.2-9.5 12.2z"/></svg>';

const picture = (id) => `<img src="photos/${safe(id)}.jpg" alt="">`;

function showCredits() {
  $("credits").innerHTML = Object.entries(PHOTOS).map(([id, p]) => {
    const name = PRODUCTS.find((x) => x.id === id)?.name ?? "Market stall";
    return `<li><a href="${safe(p.page)}">${safe(name)}</a> by ${safe(p.by)}, ${safe(p.licence)}, cropped to fit</li>`;
  }).join("");
}

function showGroups() {
  const names = ["All", ...new Set(PRODUCTS.map((p) => p.group)), "Favourites"];
  $("groups").innerHTML = names.map((name) =>
    `<button type="button" data-group="${safe(name)}" aria-pressed="${name === group}">${safe(name)}</button>`).join("");
}

function showProducts() {
  const words = $("search").value.trim().toLowerCase();
  const list = PRODUCTS.filter((p) =>
    (group === "All" || p.group === group || (group === "Favourites" && likes.includes(p.id))) &&
    (p.name + " " + p.group).toLowerCase().includes(words));

  const sort = $("sort").value;
  if (sort === "low") list.sort((a, b) => a.price - b.price);
  if (sort === "high") list.sort((a, b) => b.price - a.price);
  if (sort === "name") list.sort((a, b) => a.name.localeCompare(b.name));

  $("found").textContent = list.length + " products shown";
  $("grid").innerHTML = list.map((p) => {
    const line = basket.find((l) => l.id === p.id);
    const liked = likes.includes(p.id);
    return `<article class="card">
      <div class="tile" style="background:${safe(p.colour)}">
        ${picture(p.id)}
        <button type="button" class="heart" data-do="like" data-id="${safe(p.id)}" aria-pressed="${liked}" aria-label="Favourite ${safe(p.name)}">${HEART}</button>
      </div>
      <h3>${safe(p.name)}</h3>
      <p><b>${money(p.price)}</b> ${safe(p.unit)}</p>
      ${stockText(p)}
      ${left(p) === 0 && !line ? `<button type="button" class="add" disabled>Sold out</button>` : line ? stepper(line) : `<button type="button" class="add" data-do="more" data-id="${safe(p.id)}" aria-label="Add ${safe(p.name)}">Add</button>`}
    </article>`;
  }).join("") || `<p class="none">${group === "Favourites" && !words
    ? "No favourites yet. Tap the heart on a product to keep it here."
    : "Nothing matches. Try another word, or add your own item in the basket."}</p>`;
}

// How many the shop has. Without the backend there is no stock to count.
const left = (product) => product?.stock ?? 99;
function stockText(p) {
  const n = left(p);
  return n > 0 && n <= 5 ? `<p class="few">Only ${n} left</p>` : "";
}

// The minus, number and plus control, used on products and in the basket
function stepper(line) {
  const id = safe(line.id);
  const name = safe(line.name);
  const product = PRODUCTS.find((p) => p.id === line.id);
  const full = line.qty >= Math.min(99, left(product));
  return `<div class="step">
    <button type="button" data-do="less" data-id="${id}" aria-label="One less ${name}">−</button>
    <b>${line.qty}</b>
    <button type="button" data-do="more" data-id="${id}" aria-label="One more ${name}"${full ? " disabled" : ""}>+</button>
  </div>`;
}

// ---------- 6. Basket ----------
function showBasket() {
  const t = getTotals();

  $("lines").innerHTML = basket.map((line) => {
    const product = PRODUCTS.find((p) => p.id === line.id);
    const tile = product
      ? `<div class="pic" style="background:${safe(product.colour)}">${picture(product.id)}</div>`
      : `<div class="pic">${safe(line.name[0].toUpperCase())}</div>`;
    return `<li>${tile}<div><strong>${safe(line.name)}</strong><span>${money(line.price * line.qty)}</span></div>${stepper(line)}</li>`;
  }).join("") || '<li class="empty">Your basket is empty. Add something from the shelf.</li>';

  $("totalItems").textContent = t.items;
  $("subtotal").textContent = money(t.subtotal);
  $("discountRow").hidden = t.discount === 0;
  $("discount").textContent = "−" + money(t.discount);
  $("totalPrice").textContent = money(t.total);
  $("checkoutBtn").disabled = t.items === 0;
  $("checkoutBtn").style.opacity = t.items === 0 ? 0.5 : 1;
  $("resetBtn").hidden = t.items === 0;
  $("jump").hidden = t.items === 0 || basketVisible || !$("ordersPage").hidden;
  $("jump").textContent = `View basket: ${t.items} ${t.items === 1 ? "item" : "items"}, ${money(t.total)}`;

  // Promo message
  let message = "SEGAR10 takes 10% off when you spend RM 30.";
  if (promo === PROMO.code) {
    message = t.discount > 0
      ? "SEGAR10 applied. You saved " + money(t.discount) + "."
      : "SEGAR10 is ready. Spend " + money(PROMO.minimum - t.subtotal) + " more to use it.";
  } else if (promo) {
    message = `“${promo}” is not a code we know.`;
  }
  $("promoText").textContent = message;

  // Budget bar
  $("budgetBox").hidden = budget === 0;
  if (budget > 0) {
    const left = budget - t.total;
    $("budgetBar").style.width = Math.min(100, t.total / budget * 100) + "%";
    $("budgetBox").classList.toggle("over", left < 0);
    $("budgetText").textContent = left >= 0
      ? money(left) + " left of your " + money(budget) + " budget"
      : money(-left) + " over your " + money(budget) + " budget";
  }
}

// Save, then draw everything that depends on the basket.
// Drawing replaces the buttons, so put the keyboard focus back afterwards.
function update() {
  save("segar-basket", basket);
  save("segar-likes", likes);
  const active = document.activeElement;
  const box = active?.closest?.("#grid, #lines");
  const { do: action, id } = active?.dataset ?? {};
  showProducts();
  showBasket();
  if (box && action) {
    const same = [...box.querySelectorAll("[data-do]")].filter((b) => b.dataset.id === id);
    (same.find((b) => b.dataset.do === action) || same.find((b) => b.dataset.do === "more") || $("basket")).focus({ preventScroll: true });
  }
}

function changeQty(id, amount) {
  hideToast();   // an older Undo no longer matches the basket
  const line = basket.find((l) => l.id === id);
  if (line) {
    if (line.qty + amount < 1) {
      const before = structuredClone(basket);
      basket = basket.filter((l) => l.id !== id);
      toast(line.name + " removed", () => { basket = before; update(); });
    } else {
      const most = left(PRODUCTS.find((p) => p.id === id));
      line.qty = Math.min(99, amount > 0 ? Math.max(line.qty, most) : 99, line.qty + amount);
    }
  } else {
    const product = PRODUCTS.find((p) => p.id === id);
    basket.push({ id, name: product.name, price: product.price, qty: amount });
  }
  update();
}

// One listener handles every product and basket button
document.addEventListener("click", (event) => {
  const button = event.target.closest("[data-do]");
  if (!button) return;
  const id = button.dataset.id;
  if (button.dataset.do === "more") changeQty(id, 1);
  if (button.dataset.do === "less") changeQty(id, -1);
  if (button.dataset.do === "like") {
    likes = likes.includes(id) ? likes.filter((x) => x !== id) : [...likes, id];
    update();
  }
});

$("resetBtn").addEventListener("click", () => {
  const before = { basket, promo };
  basket = [];
  promo = "";
  $("promo").value = "";
  save("segar-promo", promo);
  update();
  toast("Basket emptied", () => {
    ({ basket, promo } = before);
    $("promo").value = promo;
    save("segar-promo", promo);
    update();
  });
});

$("ownForm").addEventListener("submit", (event) => {
  event.preventDefault();
  const name = $("ownName").value.trim();
  const price = Math.round(parseFloat($("ownPrice").value) * 100);
  if (!name) { $("ownError").textContent = "Enter an item name."; $("ownName").focus(); return; }
  if (!(price >= 0 && price <= 1000000)) { $("ownError").textContent = "Enter a price from 0 to 10,000."; $("ownPrice").focus(); return; }

  hideToast();
  const id = "own-" + name.toLowerCase() + "-" + price;
  const line = basket.find((l) => l.id === id);
  if (line) line.qty = Math.min(99, line.qty + 1);
  else basket.push({ id, name, price, qty: 1 });
  $("ownError").textContent = "";
  event.target.reset();
  $("ownName").focus();
  update();
});

$("promoForm").addEventListener("submit", (event) => {
  event.preventDefault();
  promo = $("promo").value.trim().toUpperCase();
  save("segar-promo", promo);
  showBasket();
});

$("budget").addEventListener("input", () => {
  budget = Math.max(0, Math.round((parseFloat($("budget").value) || 0) * 100));
  save("segar-budget", budget);
  showBasket();
});

// ---------- 7. Search, filter and sort ----------
$("search").addEventListener("input", () => {
  if (location.hash === "#orders") { location.hash = "#shop"; showPage(); }
  showProducts();
});
$("sort").addEventListener("change", showProducts);
$("groups").addEventListener("click", (event) => {
  const button = event.target.closest("[data-group]");
  if (!button) return;
  group = button.dataset.group;
  document.querySelectorAll("#groups button").forEach((b) => b.setAttribute("aria-pressed", b === button));
  showProducts();
});

// ---------- 8. Checkout and receipt ----------
$("checkoutBtn").addEventListener("click", () => {
  $("orderName").value = shopper;
  $("payTotal").textContent = money(getTotals().total);
  $("checkoutError").textContent = "";
  $("demoNote").hidden = online;
  $("checkout").showModal();
});

$("checkoutForm").addEventListener("submit", async (event) => {
  event.preventDefault();
  const name = $("orderName").value.trim();
  if (!name) { $("checkoutError").textContent = "Enter a name so we know whose order it is."; $("orderName").focus(); return; }
  if (basket.length === 0) return;
  hideToast();

  $("placeBtn").disabled = true;        // stop a double click ordering twice
  $("checkoutError").textContent = "";
  let order;
  try {
    order = await placeOrder(name, event.target.elements.slot.value, $("orderNote").value.trim());
  } catch (error) {
    // The order was not taken, so keep the basket and say why
    if (error.status === 409) {
      await loadProducts();
      update();
      $("payTotal").textContent = money(getTotals().total);
    }
    $("checkoutError").textContent = error.message;
    return;
  } finally {
    $("placeBtn").disabled = false;
  }

  orders.unshift(order);
  save("segar-orders", orders);
  basket = [];
  promo = "";
  $("promo").value = "";
  save("segar-promo", promo);
  $("orderNote").value = "";
  await loadProducts();                 // the stock has changed
  update();
  $("checkout").close();
  showReceipt(order, "Order placed");
});

// Ask the backend to take the order. It looks up the prices and adds up the total itself.
async function placeOrder(name, slot, note) {
  const totals = getTotals();
  if (!online) {
    const number = load("segar-number", 0) + 1;
    save("segar-number", number);
    return { number: "L" + number, name, slot, note, status: "placed", time: new Date().toISOString(), lines: basket, ...totals };
  }
  const lines = basket.map((l) => l.id.startsWith("own-")
    ? { name: l.name, price: l.price, qty: l.qty }
    : { id: l.id, qty: l.qty });
  return api("POST", "/orders", { name, slot, note, promo, total: totals.total, lines });
}

function when(order) {
  return new Date(order.time).toLocaleString("en-GB", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });
}

let shown;                            // the order on the open receipt
function showReceipt(order, title) {
  shown = order;
  $("receiptBody").innerHTML = `
    <h2 id="receiptTitle">${title}</h2>
    <p>Kedai Segar, order ${order.number}<br>${when(order)}<br>For ${safe(order.name)}. Collect: ${safe(order.slot)}.</p>
    ${order.note ? `<p class="note">Note: ${safe(order.note)}</p>` : ""}
    ${order.token ? tracker(order) : ""}
    <table><tbody>${order.lines.map((l) => `<tr><td>${l.qty} × ${safe(l.name)}</td><td>${money(l.price * l.qty)}</td></tr>`).join("")}</tbody></table>
    <dl>
      <div><dt>Total items</dt><dd>${order.items}</dd></div>
      ${order.discount ? `<div><dt>Subtotal</dt><dd>${money(order.subtotal)}</dd></div><div><dt>Discount</dt><dd>−${money(order.discount)}</dd></div>` : ""}
      <div class="big"><dt>Total price</dt><dd>${money(order.total)}</dd></div>
    </dl>
    <p class="where">${order.status === "cancelled" ? "This order was cancelled." : order.status === "ready" ? "This order is ready to collect." : order.token ? "Saved in the shop’s database." : "Saved on this device only. Use Send order to share it."}</p>`;
  if (!$("receipt").open) $("receipt").showModal();
}

// Send the order as a message, using the device's own share menu
$("sendBtn").addEventListener("click", async () => {
  const text = [
    `Kedai Segar, order ${shown.number}`,
    `Name: ${shown.name}`,
    `Collect: ${shown.slot}`,
    ...(shown.note ? [`Note: ${shown.note}`] : []),
    ...shown.lines.map((l) => `${l.qty} x ${l.name}: ${money(l.price * l.qty)}`),
    ...(shown.discount ? [`Discount: -${money(shown.discount)}`] : []),
    `Total: ${money(shown.total)}`
  ].join("\n");
  try {
    if (navigator.share) await navigator.share({ text });
    else { await navigator.clipboard.writeText(text); toast("Order copied. Paste it into a message."); }
  } catch (error) {
    if (error.name !== "AbortError") toast("Your browser could not share the order. Try Print instead.");
  }
});

$("skip").addEventListener("click", (event) => {
  event.preventDefault();             // the address after # picks the page, so do not change it
  if (location.hash === "#orders") { location.hash = "#shop"; showPage(); }
  $("basket").focus();
});

$("printBtn").addEventListener("click", () => window.print());
document.querySelectorAll("[data-close]").forEach((b) => b.addEventListener("click", () => b.closest("dialog").close()));

// ---------- 9. Orders page ----------
const STATUS = { ready: ": ready to collect", collected: ": collected", cancelled: ": cancelled" };

// Placed, ready, collected: shows how far an order has come
function tracker(order) {
  const steps = ["placed", "ready", "collected"];
  const now = steps.indexOf(order.status);
  if (now < 0) return "";                  // cancelled
  const names = { placed: "Placed", ready: "Ready to collect", collected: "Collected" };
  return `<ol class="tracker" aria-label="Order progress">${steps.map((s, i) =>
    `<li class="${i <= now ? "done" : ""}"${i === now ? ' aria-current="step"' : ""}>${names[s]}</li>`).join("")}</ol>`;
}

// Ask the backend whether the shop has packed the newest orders
async function checkOrders() {
  if (!online) return;
  const waiting = orders.filter((o) => o.token && ["placed", "ready"].includes(o.status)).slice(0, 10);
  let changed = false;
  await Promise.all(waiting.map(async (o) => {
    try {
      const { status } = await api("GET", `/orders/${o.number}`, null, o.token);
      if (status !== o.status) {
        o.status = status;
        changed = true;
        if (status === "ready") toast(`Order ${o.number} is ready to collect`);
      }
    } catch { /* keep the last status we know */ }
  }));
  if (!changed) return;
  save("segar-orders", orders);
  if (location.hash === "#orders") showOrders();
  if ($("receipt").open) showReceipt(shown, $("receiptTitle").textContent);
}
setInterval(() => { if (!document.hidden) checkOrders(); }, 20000);

function showOrders() {
  $("clearOrders").hidden = orders.length === 0;
  if (orders.length === 0) {
    $("ordersBody").innerHTML = '<p class="none">No orders yet. When you check out, your orders and spending appear here.</p>';
    return;
  }

  const kept = orders.filter((o) => o.status !== "cancelled");   // cancelled orders cost nothing
  const spent = kept.reduce((sum, o) => sum + o.total, 0);
  const counts = {};
  for (const order of kept) {
    for (const line of order.lines) counts[line.name] = (counts[line.name] || 0) + line.qty;
  }
  const top = Object.entries(counts).sort((a, b) => b[1] - a[1]).slice(0, 6);

  $("ordersBody").innerHTML = `
    <div class="figures">
      <div><b>${money(spent)}</b>spent in total</div>
      <div><b>${kept.length}</b>${kept.length === 1 ? "order" : "orders"}</div>
      <div><b>${money(kept.length ? Math.round(spent / kept.length) : 0)}</b>average order</div>
    </div>
    <div class="split">
      <section><h2>Bought most</h2>${top.map(([name, n]) => `
        <div class="bar"><div><span>${safe(name)}</span><b>${n}</b></div><i style="width:${n / top[0][1] * 100}%"></i></div>`).join("") || "<p>Nothing yet.</p>"}</section>
      <section><h2>Past orders</h2>${orders.map((o) => `
        <div class="order"><b>Order ${o.number}, ${safe(o.name)}${STATUS[o.status] ?? ""}</b><b>${money(o.total)}</b>
          <p>${when(o)}</p><p>${o.items} ${o.items === 1 ? "item" : "items"}</p>
          ${o.token ? tracker(o) : ""}
          <div class="buttons"><button type="button" class="plain" data-receipt="${o.number}">View receipt</button><button type="button" class="plain" data-again="${o.number}">Buy again</button>${o.token && o.status === "placed" ? `<button type="button" class="plain" data-cancel="${o.number}">Cancel order</button>` : ""}</div>
        </div>`).join("")}</section>
    </div>`;
}

$("ordersBody").addEventListener("click", async (event) => {
  const { receipt, again, cancel } = event.target.dataset;
  if (cancel) await cancelOrder(cancel, event.target);
  if (receipt) showReceipt(orders.find((o) => String(o.number) === receipt), "Receipt");
  if (again) {
    for (const line of orders.find((o) => String(o.number) === again).lines) {
      const now = PRODUCTS.find((p) => p.id === line.id);   // use today's price
      const id = line.id ?? "own-" + line.name.toLowerCase() + "-" + line.price;
      const existing = basket.find((l) => l.id === id);
      const qty = Math.min(99, left(now), (existing?.qty ?? 0) + line.qty);
      if (qty < 1) continue;                               // sold out
      if (existing) existing.qty = qty;
      else basket.push({ id, name: line.name, qty, price: now ? now.price : line.price });
    }
    update();
    location.hash = "#shop";
    setTimeout(() => toast("Added to your basket"), 50);   // after the page has changed
  }
});

async function cancelOrder(number, button) {
  button.disabled = true;
  const order = orders.find((o) => String(o.number) === number);
  try {
    const result = await api("POST", `/orders/${number}/cancel`, {}, order.token);
    order.status = result.status;
    save("segar-orders", orders);
    showOrders();
    toast(`Order ${number} cancelled`);
  } catch (error) {
    button.disabled = false;
    toast(error.message);
  }
}

$("clearOrders").addEventListener("click", () => {
  const before = orders;
  orders = [];
  save("segar-orders", orders);
  showOrders();
  toast("History cleared", () => { orders = before; save("segar-orders", orders); showOrders(); });
});

// ---------- 10. Pages, theme and messages ----------
function showPage() {
  const onOrders = location.hash === "#orders";
  $("ordersPage").hidden = !onOrders;
  $("shopPage").hidden = onOrders;
  $("navOrders").removeAttribute("aria-current");
  $("navShop").removeAttribute("aria-current");
  $(onOrders ? "navOrders" : "navShop").setAttribute("aria-current", "page");
  if (onOrders) { showOrders(); checkOrders(); }
  showBasket();
}
window.addEventListener("hashchange", () => { hideToast(); showPage(); window.scrollTo(0, 0); });

function showTheme() {
  $("themeBtn").textContent = document.documentElement.dataset.theme === "dark" ? "Light" : "Dark";
}
$("themeBtn").addEventListener("click", () => {
  const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
  document.documentElement.dataset.theme = next;
  save("segar-theme", next);
  showTheme();
});

// On phones the "View basket" bar hides once the basket is on screen
new IntersectionObserver((entries) => {
  basketVisible = entries[0].isIntersecting;
  showBasket();
}, { rootMargin: "0px 0px -120px 0px" }).observe($("basket"));

$("jump").addEventListener("click", () => {
  $("basket").scrollIntoView();
  $("basket").focus({ preventScroll: true });
});

let toastTimer;
let undoAction;
function hideToast() {
  $("toast").hidden = true;
  undoAction = null;
}
function toast(text, undo) {
  clearTimeout(toastTimer);
  undoAction = undo;
  // An open dialog covers the page, so put the message inside it
  (document.querySelector("dialog[open]") ?? document.body).append($("toast"));
  $("toastText").textContent = text;
  $("undoBtn").hidden = !undo;
  $("toast").hidden = false;
  toastTimer = setTimeout(hideToast, 7000);
}
$("undoBtn").addEventListener("click", () => {
  const action = undoAction;
  hideToast();
  action?.();
});

// ---------- 11. Start ----------
let online = false;                   // is the backend answering?

// Get the products from the backend. Without it, the copy in products.js is used.
async function loadProducts() {
  try {
    PRODUCTS = await api("GET", "/products");
    online = true;
  } catch { /* keep the list we have */ }
  // Prices may have changed since the basket was saved
  basket = basket.filter((l) => l.id.startsWith("own-") || PRODUCTS.some((p) => p.id === l.id));
  for (const line of basket) {
    const product = PRODUCTS.find((p) => p.id === line.id);
    if (product) Object.assign(line, { name: product.name, price: product.price });
  }
}

// Lets the shop be installed like an app, and open without internet
if ("serviceWorker" in navigator && location.protocol !== "file:") navigator.serviceWorker.register("sw.js").catch(() => {});

$("shopperName").value = shopper;
$("promo").value = promo;
if (budget) $("budget").value = budget / 100;
greetUser(shopper);
showTheme();
loadProducts().then(() => {
  showCredits();
  showGroups();
  showProducts();
  showPage();
});
