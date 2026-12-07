import Offcanvas from "bootstrap/js/dist/offcanvas";
import { gsap } from "gsap";
import { formatMoney } from "./currency";
import { prefersReducedMotion } from "./motion";
import { toast } from "./ui";

interface Line {
  id: number;
  slug: string;
  name: string;
  category: string;
  image: string;
  price: string;
  quantity: number;
  total: string;
}

interface CartState {
  count: number;
  subtotal: string;
  freeShipping: { enabled: boolean; threshold: string; remaining: string; reached: boolean; progress: number };
  lines: Line[];
}

const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? "";
let state: CartState = JSON.parse(document.getElementById("cart-state")?.textContent ?? "null") ?? {
  count: 0,
  subtotal: formatMoney(0),
  freeShipping: { enabled: false, threshold: "", remaining: "", reached: false, progress: 0 },
  lines: [],
};
let changedSinceOpen = false;

const esc = (value: string) =>
  value.replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c] as string);

async function post(url: string, data: Record<string, string | number>): Promise<CartState & { added?: string }> {
  const response = await fetch(url, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/x-www-form-urlencoded",
      "X-CSRF-Token": csrf,
    },
    body: new URLSearchParams(Object.entries(data).map(([k, v]) => [k, String(v)])),
  });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(body.error ?? "Something went wrong. Please try again.");
  return body;
}

function drawer(): Offcanvas | null {
  const el = document.getElementById("bag");
  return el ? Offcanvas.getOrCreateInstance(el) : null;
}

function renderLine(line: Line): string {
  return `
    <div class="bag__line tone-${esc(line.category)}">
      <a class="thumb art" href="/shop/${esc(line.slug)}" tabindex="-1" aria-hidden="true">
        <img src="${esc(line.image)}" alt="" onerror="this.remove()">
      </a>
      <div>
        <a class="bag__name" href="/shop/${esc(line.slug)}">${esc(line.name)}</a>
        <div class="bag__meta">
          <div class="qty qty--sm">
            <button class="qty__btn" type="button" data-line="${line.id}" data-qty="${line.quantity - 1}" aria-label="One fewer ${esc(line.name)}">&minus;</button>
            <span class="qty__input" aria-live="polite" aria-label="Quantity">${line.quantity}</span>
            <button class="qty__btn" type="button" data-line="${line.id}" data-qty="${line.quantity + 1}" aria-label="One more ${esc(line.name)}">+</button>
          </div>
          <button class="bag__remove" type="button" data-line="${line.id}" data-qty="0">Remove</button>
        </div>
      </div>
      <span class="bag__price">${esc(line.total)}</span>
    </div>`;
}

function render(): void {
  document.querySelectorAll<HTMLElement>("[data-bag-count]").forEach((el) => (el.textContent = String(state.count)));
  const button = document.querySelector<HTMLElement>(".bag-btn");
  button?.classList.toggle("has-items", state.count > 0);
  button?.setAttribute("aria-label", state.count > 0 ? `Open your bag, ${state.count} items` : "Open your bag");

  const ship = document.querySelector<HTMLElement>("[data-bag-ship]");
  const lines = document.querySelector<HTMLElement>("[data-bag-lines]");
  const foot = document.querySelector<HTMLElement>("[data-bag-foot]");
  if (!ship || !lines || !foot) return;

  if (state.lines.length === 0) {
    ship.innerHTML = "";
    lines.innerHTML = `<div class="bag__empty"><p>Your bag is empty.</p><a class="btn btn-bloom" href="/shop">Shop the collection</a></div>`;
    foot.innerHTML = "";
    return;
  }

  const free = state.freeShipping;
  ship.innerHTML = free.enabled
    ? `<span>${free.reached ? "Your standard shipping is free." : `Add <strong>${esc(free.remaining)}</strong> more for free standard shipping.`}</span>
       <div class="meter" aria-hidden="true"><span style="--p:${free.progress}"></span></div>`
    : "";
  lines.innerHTML = state.lines.map(renderLine).join("");
  foot.innerHTML = `
    <div class="bag__subtotal"><span>Subtotal</span><span>${esc(state.subtotal)}</span></div>
    <p class="bag__note">Shipping and your final total are shown at checkout.</p>
    <a class="btn btn-bloom btn-lg" href="/checkout">Checkout</a>`;
}

function bump(): void {
  const button = document.querySelector<HTMLElement>(".bag-btn");
  if (!button || prefersReducedMotion) return;
  gsap.fromTo(button, { scale: 1 }, { scale: 1.25, duration: 0.15, yoyo: true, repeat: 1, ease: "power2.out" });
}

function applyState(next: CartState): void {
  state = next;
  changedSinceOpen = true;
  render();
  if (!prefersReducedMotion) {
    gsap.fromTo(".bag__subtotal span:last-child", { y: 8, opacity: 0.3 }, { y: 0, opacity: 1, duration: 0.35, ease: "power3.out" });
    gsap.fromTo(".meter > span", { scaleX: 0 }, { scaleX: state.freeShipping.progress, duration: 0.7, ease: "power3.out" });
  }
}

/** A small copy of the product's picture flies into the bag icon. */
function flyToBag(form: HTMLFormElement): Promise<void> {
  const target = document.querySelector<HTMLElement>(".bag-btn");
  const source = form.closest<HTMLElement>(".card, .product")?.querySelector<HTMLElement>(".card__media, .product__stage");
  if (!target || !source || prefersReducedMotion) return Promise.resolve();
  const from = source.getBoundingClientRect();
  const to = target.getBoundingClientRect();
  const size = 64;
  const dot = document.createElement("div");
  dot.className = "fly";
  const photo = source.querySelector("img")?.currentSrc;
  if (photo) dot.style.backgroundImage = `url("${photo}")`;
  Object.assign(dot.style, { width: `${size}px`, height: `${size}px`, left: `${from.left + from.width / 2 - size / 2}px`, top: `${from.top + from.height / 2 - size / 2}px` });
  document.body.append(dot);
  return new Promise((resolve) => {
    gsap.timeline({ onComplete: () => { dot.remove(); resolve(); } })
      .fromTo(dot, { scale: 0.4, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.2, ease: "power2.out" })
      .to(dot, {
        x: to.left + to.width / 2 - size / 2 - (from.left + from.width / 2 - size / 2),
        y: to.top + to.height / 2 - size / 2 - (from.top + from.height / 2 - size / 2),
        scale: 0.25,
        duration: 0.7,
        ease: "power2.inOut",
      })
      .to(dot, { opacity: 0, duration: 0.1 });
  });
}

async function addToBag(form: HTMLFormElement): Promise<void> {
  const button = form.querySelector<HTMLButtonElement>('button[type="submit"]');
  const original = button?.textContent ?? "";
  if (button) button.disabled = true;
  try {
    const data = new FormData(form);
    const next = await post("/cart/add", {
      product_id: String(data.get("product_id")),
      quantity: String(data.get("quantity") ?? 1),
    });
    if (button) {
      button.textContent = "Added \u2713";
      if (!prefersReducedMotion) gsap.fromTo(button, { scale: 0.88 }, { scale: 1, duration: 0.5, ease: "back.out(3)" });
    }
    await flyToBag(form);
    applyState(next);
    bump();
    drawer()?.show();
  } catch (error) {
    toast((error as Error).message, "danger");
  } finally {
    window.setTimeout(() => {
      if (button) {
        button.disabled = false;
        button.textContent = original;
      }
    }, 1200);
  }
}

async function setQuantity(id: string, quantity: number): Promise<void> {
  try {
    applyState(await post("/cart/set", { product_id: id, quantity }));
  } catch (error) {
    toast((error as Error).message, "danger");
  }
}

export function initCart(): void {
  render();

  document.addEventListener("click", (event) => {
    const target = event.target as HTMLElement;

    const opener = target.closest("[data-bag-open]");
    if (opener) {
      event.preventDefault();
      drawer()?.show();
      return;
    }

    const lineButton = target.closest<HTMLElement>("[data-line]");
    if (lineButton) {
      const id = lineButton.dataset.line ?? "";
      const quantity = Number(lineButton.dataset.qty);
      const row = lineButton.closest<HTMLElement>(".bag__line");
      if (quantity === 0 && row && !prefersReducedMotion) {
        gsap.to(row, { x: 48, opacity: 0, height: 0, paddingBlock: 0, duration: 0.4, ease: "power2.in", onComplete: () => void setQuantity(id, 0) });
      } else {
        void setQuantity(id, quantity);
      }
    }
  });

  document.addEventListener("submit", (event) => {
    const form = event.target as HTMLFormElement;
    if (!form.matches("form[data-add-form]")) return;
    event.preventDefault();
    void addToBag(form);
  });

  document.getElementById("bag")?.addEventListener("shown.bs.offcanvas", () => {
    if (prefersReducedMotion) return;
    gsap.from(".bag__line", { x: 28, opacity: 0, duration: 0.5, stagger: 0.07, ease: "power3.out", clearProps: "opacity,transform" });
    gsap.fromTo(".meter > span", { scaleX: 0 }, { scaleX: state.freeShipping.progress, duration: 0.9, ease: "power3.out" });
  });

  // The checkout page shows the bag too, so refresh it after the drawer closes if the bag changed.
  document.getElementById("bag")?.addEventListener("hidden.bs.offcanvas", () => {
    if (changedSinceOpen && document.querySelector("form[data-checkout]")) {
      document.dispatchEvent(new Event("bag:reload"));
      window.location.reload();
    }
    changedSinceOpen = false;
  });
}
