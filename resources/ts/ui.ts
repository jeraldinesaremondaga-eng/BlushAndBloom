import { gsap } from "gsap";
import { prefersReducedMotion } from "./motion";

type ToastType = "success" | "danger" | "info";

function dismiss(el: HTMLElement): void {
  if (prefersReducedMotion) return el.remove();
  gsap.to(el, { y: -16, opacity: 0, duration: 0.3, ease: "power2.in", onComplete: () => el.remove() });
}

function showToast(el: HTMLElement, type: ToastType): void {
  if (!prefersReducedMotion) gsap.from(el, { y: -24, opacity: 0, duration: 0.5, ease: "power3.out" });
  window.setTimeout(() => dismiss(el), type === "danger" ? 9000 : 5500);
}

/** Shows a short message at the top of the page. */
export function toast(message: string, type: ToastType = "success"): void {
  const region = document.querySelector<HTMLElement>("[data-toast-region]");
  if (!region) return;
  const el = document.createElement("div");
  el.className = `flash flash--${type}`;
  el.setAttribute("role", type === "danger" ? "alert" : "status");
  const text = document.createElement("span");
  text.textContent = message;
  el.append(text);
  region.append(el);
  showToast(el, type);
}

function initServerFlash(): void {
  document.querySelectorAll<HTMLElement>("[data-flash]").forEach((el) => {
    showToast(el, el.classList.contains("flash--danger") ? "danger" : "success");
    el.querySelector("[data-flash-close]")?.addEventListener("click", () => dismiss(el));
  });
}

function initConfirmForms(): void {
  document.addEventListener("submit", (event) => {
    const message = (event.target as HTMLFormElement).dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  });
}

function initCounters(): void {
  document.querySelectorAll<HTMLTextAreaElement>("textarea[data-counter]").forEach((area) => {
    const out = area.parentElement?.querySelector<HTMLElement>("[data-counter-out]");
    if (!out) return;
    const update = () => (out.textContent = `${area.value.length} / ${area.maxLength}`);
    area.addEventListener("input", update);
    update();
  });
}

/** Stops double submits and shows that something is happening. */
function initBusyForms(): void {
  document.querySelectorAll<HTMLFormElement>("form[data-checkout], form[data-contact]").forEach((form) => {
    const button = form.querySelector<HTMLButtonElement>("[data-submit]");
    if (!button) return;
    const label = button.textContent ?? "";
    form.addEventListener("submit", (event) => {
      if (event.defaultPrevented) return;
      window.setTimeout(() => {
        button.disabled = true;
        button.textContent = form.hasAttribute("data-checkout") ? "Placing your order…" : "Sending…";
      }, 0);
    });
    window.addEventListener("pageshow", () => {
      button.disabled = false;
      button.textContent = label;
    });
  });
}

function initQuantitySteppers(): void {
  document.querySelectorAll<HTMLElement>("[data-qty]").forEach((box) => {
    const input = box.querySelector<HTMLInputElement>("input");
    if (!input) return;
    const clamp = (n: number) => Math.max(1, Math.min(20, Number.isFinite(n) ? n : 1));
    box.querySelector("[data-qty-inc]")?.addEventListener("click", () => (input.value = String(clamp(+input.value + 1))));
    box.querySelector("[data-qty-dec]")?.addEventListener("click", () => (input.value = String(clamp(+input.value - 1))));
    input.addEventListener("change", () => (input.value = String(clamp(+input.value))));
  });
}

export function initUi(): void {
  initServerFlash();
  initConfirmForms();
  initCounters();
  initBusyForms();
  initQuantitySteppers();
}
