export interface CurrencyState {
  code: string;
  symbol: string;
  rate: number;
  decimals: number;
  country_code: string;
  country_name: string;
}

const DEFAULT_CURRENCY: CurrencyState = {
  code: "PHP",
  symbol: "₱",
  rate: 58,
  decimals: 2,
  country_code: "PH",
  country_name: "Philippines",
};

let cached: CurrencyState | null = null;

export function getCurrency(): CurrencyState {
  if (cached) return cached;
  try {
    const raw = document.getElementById("currency-state")?.textContent;
    if (raw) {
      const parsed = JSON.parse(raw) as Partial<CurrencyState>;
      if (parsed.code && parsed.symbol && typeof parsed.rate === "number") {
        cached = {
          code: parsed.code,
          symbol: parsed.symbol,
          rate: parsed.rate,
          decimals: parsed.decimals ?? 2,
          country_code: parsed.country_code ?? "",
          country_name: parsed.country_name ?? "",
        };
        return cached;
      }
    }
  } catch {
    /* ignore */
  }
  cached = DEFAULT_CURRENCY;
  return cached;
}

export function formatMoney(usdCents: number): string {
  const cur = getCurrency();
  const converted = (usdCents / 100) * cur.rate;
  const amount = cur.decimals === 0 ? Math.round(converted) : converted;
  return (
    cur.symbol +
    amount.toLocaleString("en-US", {
      minimumFractionDigits: cur.decimals,
      maximumFractionDigits: cur.decimals,
    })
  );
}

export function initCurrency(): void {
  document.querySelectorAll<HTMLFormElement>("[data-currency-menu]").forEach((form) => {
    const trigger = form.querySelector<HTMLButtonElement>("[data-currency-trigger]");
    const list = form.querySelector<HTMLUListElement>("[data-currency-list]");
    const valueInput = form.querySelector<HTMLInputElement>("[data-currency-value]");
    if (!trigger || !list || !valueInput) return;

    const close = () => {
      list.hidden = true;
      trigger.setAttribute("aria-expanded", "false");
      form.classList.remove("is-open");
    };

    const open = () => {
      list.hidden = false;
      trigger.setAttribute("aria-expanded", "true");
      form.classList.add("is-open");
      list.querySelector<HTMLElement>(".is-selected")?.scrollIntoView({ block: "nearest" });
    };

    trigger.addEventListener("click", (ev) => {
      ev.stopPropagation();
      if (list.hidden) open();
      else close();
    });

    list.addEventListener("click", (ev) => {
      const btn = (ev.target as HTMLElement).closest<HTMLButtonElement>("[data-currency-option]");
      if (!btn) return;
      const code = btn.dataset.currencyOption;
      if (!code) return;
      close();
      if (code === valueInput.value) return;
      valueInput.value = code;
      form.submit();
    });

    document.addEventListener("click", (ev) => {
      if (!form.contains(ev.target as Node)) close();
    });

    form.addEventListener("keydown", (ev) => {
      if (ev.key === "Escape" && !list.hidden) {
        close();
        trigger.focus();
      }
    });
  });
}
