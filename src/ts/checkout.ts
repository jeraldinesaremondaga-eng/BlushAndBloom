const STORAGE_KEY = "bloom-checkout";

const formatMoney = (cents: number) =>
  "$" + (cents / 100).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function remember(form: HTMLFormElement): void {
  const values: Record<string, string> = {};
  form.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>("input[name], textarea").forEach((field) => {
    if (field.name === "_token" || field.type === "radio") return;
    values[field.name] = field.value;
  });
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(values));
  } catch {
    /* storage can be blocked; the form still works */
  }
}

function restore(form: HTMLFormElement): void {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? "null") as Record<string, string> | null;
    if (!saved) return;
    form.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>("input[name], textarea").forEach((field) => {
      if (field.name === "_token" || field.type === "radio") return;
      if (field.value === "" && saved[field.name]) field.value = saved[field.name];
    });
  } catch {
    /* ignore */
  }
}

function updateTotals(form: HTMLFormElement): void {
  const chosen = form.querySelector<HTMLInputElement>('input[name="delivery"]:checked');
  const subtotal = Number(document.querySelector<HTMLElement>("[data-subtotal]")?.dataset.cents ?? 0);
  const shipping = Number(chosen?.dataset.cents ?? 0);
  const shippingOut = document.querySelector<HTMLElement>("[data-shipping]");
  const totalOut = document.querySelector<HTMLElement>("[data-total]");
  if (shippingOut) shippingOut.textContent = shipping === 0 ? "Free" : formatMoney(shipping);
  if (totalOut) totalOut.textContent = formatMoney(subtotal + shipping);
}

export function initCheckout(): void {
  const form = document.querySelector<HTMLFormElement>("form[data-checkout]");
  if (form) {
    restore(form);
    form.addEventListener("input", () => remember(form));
    form.addEventListener("change", () => {
      updateTotals(form);
      remember(form);
    });
    updateTotals(form);
    // Take the visitor to the first problem when the server sends the form back.
    form.querySelector<HTMLElement>(".has-error input, .has-error textarea")?.focus({ preventScroll: false });
  }

  if (document.querySelector("[data-clear-checkout]")) {
    try {
      sessionStorage.removeItem(STORAGE_KEY);
    } catch {
      /* ignore */
    }
  }
}
