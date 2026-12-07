import valid from "card-validator";
import {
  AsYouType,
  getCountryCallingCode,
  isSupportedCountry,
  parsePhoneNumberFromString,
  type CountryCode,
} from "libphonenumber-js";
import { postcodeValidator, postcodeValidatorExistsForCountry } from "postcode-validator";
import { formatMoney } from "./currency";

const STORAGE_KEY = "bloom-checkout";

interface CountryItem {
  iso: string;
  name: string;
  flag: string;
  phonecode: string;
  max_phone_digits: number;
  trunk_prefix: string;
  has_postcode: boolean;
}

const flagUrl = (iso: string) => `/images/flags/${iso.toLowerCase()}.svg`;

const POSTCODE_EXAMPLES: Record<string, string> = {
  US: "10001",
  PH: "1000",
  GB: "SW1A 1AA",
  CA: "K1A 0B1",
  AU: "2000",
  JP: "100-0001",
  SG: "018956",
  DE: "10115",
  FR: "75001",
  IN: "110001",
  MY: "50000",
  KR: "04524",
  NZ: "1010",
  NL: "1012 JS",
  ES: "28001",
  IT: "00118",
  BR: "01001-000",
};

const PHONE_EXAMPLES: Record<string, string> = {
  US: "+1 415 555 2671",
  PH: "+63 917 123 4567",
  GB: "+44 7911 123456",
  CA: "+1 416 555 0198",
  AU: "+61 412 345 678",
  JP: "+81 90 1234 5678",
  SG: "+65 9123 4567",
  DE: "+49 151 23456789",
  FR: "+33 6 12 34 56 78",
  IN: "+91 98765 43210",
};

// Preferred country when multiple territories share a calling code
const CALLING_CODE_DEFAULT: Record<string, CountryCode> = {
  "1": "US",
  "7": "RU",
  "39": "IT",
  "44": "GB",
  "47": "NO",
  "61": "AU",
  "63": "PH",
  "212": "MA",
  "262": "RE",
  "358": "FI",
  "590": "GP",
  "599": "CW",
};

const SENSITIVE_FIELDS = new Set(["_token", "card_number", "card_expiry", "card_cvc"]);

function remember(form: HTMLFormElement): void {
  const values: Record<string, string> = {};
  form.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>("input[name], textarea").forEach((field) => {
    if (SENSITIVE_FIELDS.has(field.name) || field.type === "radio") return;
    values[field.name] = field.value;
  });
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(values));
  } catch {
  }
}

function restore(form: HTMLFormElement): void {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? "null") as Record<string, string> | null;
    if (!saved) return;
    form.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>("input[name], textarea").forEach((field) => {
      if (SENSITIVE_FIELDS.has(field.name) || field.type === "radio") return;
      if (field.value === "" && saved[field.name]) field.value = saved[field.name];
    });
  } catch {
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

function setFieldError(fieldWrap: HTMLElement | null, message: string): void {
  if (!fieldWrap) return;
  const input = fieldWrap.querySelector<HTMLInputElement | HTMLTextAreaElement>("input, textarea");
  let errEl = fieldWrap.querySelector<HTMLElement>(".field__error");

  if (!errEl && input) {
    errEl = document.createElement("p");
    errEl.className = "field__error";
    errEl.id = `${input.id}-error`;
    fieldWrap.appendChild(errEl);
  }

  if (message) {
    fieldWrap.classList.add("has-error");
    if (errEl) {
      errEl.textContent = message;
      errEl.hidden = false;
    }
    if (input && errEl) {
      input.setAttribute("aria-invalid", "true");
      input.setAttribute("aria-describedby", errEl.id);
    }
  } else {
    fieldWrap.classList.remove("has-error");
    if (errEl) {
      errEl.textContent = "";
      errEl.hidden = true;
    }
    if (input) {
      input.removeAttribute("aria-invalid");
      input.removeAttribute("aria-describedby");
    }
  }
}

export function initCheckout(): void {
  const form = document.querySelector<HTMLFormElement>("form[data-checkout]");
  if (form) {
    setupCheckoutForm(form);
  }

  if (document.querySelector("[data-clear-checkout]")) {
    try {
      sessionStorage.removeItem(STORAGE_KEY);
    } catch {
      /* ignore */
    }
  }
}

function setupCheckoutForm(form: HTMLFormElement): void {
  restore(form);
  updateTotals(form);

  form.addEventListener("input", () => remember(form));
  form.addEventListener("change", () => {
    updateTotals(form);
    remember(form);
  });

  // --- Shared country state ---
  let countries: CountryItem[] = [];
  const countriesByIso = new Map<string, CountryItem>();
  const countriesByLowerName = new Map<string, CountryItem>();
  const callingCodeToCountry = new Map<string, CountryCode>();

  let selectedCountry: CountryItem | null = null;
  let phoneCountry: CountryCode = "US";

  // City query & exact validation caches
  const citySearchCache = new Map<string, string[]>();
  const cityExactCache = new Map<string, string | null>();

  // --- DOM elements ---
  const phoneField = form.querySelector<HTMLElement>("[data-phone-field]");
  const phoneWrap = form.querySelector<HTMLElement>("[data-phone-wrap]");
  const phoneTrigger = form.querySelector<HTMLButtonElement>("[data-phone-trigger]");
  const phoneFlagImg = form.querySelector<HTMLImageElement>("[data-phone-flag]");
  const phoneDialEl = form.querySelector<HTMLElement>("[data-phone-dial]");
  const phoneMenu = form.querySelector<HTMLElement>("[data-phone-menu]");
  const phoneSearch = form.querySelector<HTMLInputElement>("[data-phone-search]");
  const phoneList = form.querySelector<HTMLUListElement>("[data-phone-list]");
  const phoneInput = form.querySelector<HTMLInputElement>("[data-phone-input]");

  const countryField = form.querySelector<HTMLElement>('[data-combobox="country"]');
  const countryInput = countryField?.querySelector<HTMLInputElement>("[data-combo-input]") ?? null;
  const countryList = countryField?.querySelector<HTMLUListElement>("[data-combo-list]") ?? null;
  const countryToggle = countryField?.querySelector<HTMLButtonElement>("[data-combo-toggle]") ?? null;

  const cityField = form.querySelector<HTMLElement>('[data-combobox="city"]');
  const cityInput = cityField?.querySelector<HTMLInputElement>("[data-combo-input]") ?? null;
  const cityList = cityField?.querySelector<HTMLUListElement>("[data-combo-list]") ?? null;
  const cityToggle = cityField?.querySelector<HTMLButtonElement>("[data-combo-toggle]") ?? null;

  const postcodeField = form.querySelector<HTMLElement>("[data-postcode-field]");
  const postcodeInput = form.querySelector<HTMLInputElement>("[data-postcode-input]");
  const postcodeOpt = form.querySelector<HTMLElement>("[data-postcode-opt]");

  // --- Phone logic (libphonenumber-js + SVG flag picker + per-country digit cap) ---
  function updatePhoneCountryUI(iso: CountryCode): void {
    phoneCountry = iso;
    const dial = isSupportedCountry(iso) ? getCountryCallingCode(iso) : "";
    if (phoneFlagImg) {
      phoneFlagImg.src = flagUrl(iso);
      phoneFlagImg.alt = iso;
    }
    if (phoneDialEl && dial) {
      phoneDialEl.textContent = `+${dial}`;
    }
    if (phoneTrigger) {
      const name = countriesByIso.get(iso)?.name ?? iso;
      phoneTrigger.setAttribute("aria-label", `Country calling code: ${name} (+${dial})`);
    }
    if (phoneInput) {
      const ex = PHONE_EXAMPLES[iso];
      if (ex) {
        phoneInput.placeholder = ex;
      } else if (dial) {
        phoneInput.placeholder = `+${dial} ...`;
      }
    }
  }

  function closePhoneMenu(): void {
    if (!phoneMenu || !phoneTrigger) return;
    phoneMenu.hidden = true;
    phoneTrigger.setAttribute("aria-expanded", "false");
    phoneWrap?.classList.remove("is-open");
  }

  function renderPhoneCountries(query: string): void {
    if (!phoneList) return;
    const q = query.trim().toLowerCase().replace(/^\+/, "");
    const matches: CountryItem[] = [];

    for (const c of countries) {
      if (!isSupportedCountry(c.iso as CountryCode)) continue;
      const dial = getCountryCallingCode(c.iso as CountryCode);
      if (
        !q ||
        c.name.toLowerCase().includes(q) ||
        c.iso.toLowerCase() === q ||
        dial.startsWith(q)
      ) {
        matches.push(c);
      }
    }

    phoneList.innerHTML = "";
    if (matches.length === 0) {
      const empty = document.createElement("li");
      empty.className = "combo__empty";
      empty.textContent = "No matching country";
      phoneList.appendChild(empty);
      return;
    }

    const frag = document.createDocumentFragment();
    for (const c of matches.slice(0, 80)) {
      const dial = getCountryCallingCode(c.iso as CountryCode);
      const li = document.createElement("li");
      li.setAttribute("role", "option");
      const isSelected = phoneCountry === c.iso;
      li.setAttribute("aria-selected", isSelected ? "true" : "false");

      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "phone-menu__item" + (isSelected ? " is-selected" : "");

      const img = document.createElement("img");
      img.className = "flag-img";
      img.src = flagUrl(c.iso);
      img.alt = "";
      img.loading = "lazy";

      const nameSpan = document.createElement("span");
      nameSpan.className = "phone-menu__name";
      nameSpan.textContent = c.name;

      const dialSpan = document.createElement("span");
      dialSpan.className = "phone-menu__dial";
      dialSpan.textContent = `+${dial}`;

      btn.append(img, nameSpan, dialSpan);
      btn.addEventListener("click", () => {
        const nextIso = c.iso as CountryCode;
        updatePhoneCountryUI(nextIso);
        closePhoneMenu();
        if (phoneInput) {
          const val = phoneInput.value.trim();
          if (val === "" || /^\+\d{1,4}$/.test(val)) {
            phoneInput.value = `+${dial} `;
          } else {
            phoneInput.value = applyPhoneDigitCap(phoneInput.value, nextIso);
            validatePhoneField(false);
          }
          phoneInput.focus();
        }
      });

      li.appendChild(btn);
      frag.appendChild(li);
    }
    phoneList.appendChild(frag);
  }

  function applyPhoneDigitCap(raw: string, country: CountryCode): string {
    // Allow only a single leading '+' and phone punctuation/digits
    const hasPlus = raw.trimStart().startsWith("+");
    const digitsOnly = raw.replace(/\D/g, "");
    if (!digitsOnly) return hasPlus ? "+" : "";

    const info = countriesByIso.get(country);
    const maxNational = info?.max_phone_digits && info.max_phone_digits > 0 ? info.max_phone_digits : 15;
    const trunk = info?.trunk_prefix ?? "";
    const dial = isSupportedCountry(country) ? getCountryCallingCode(country) : "";

    let maxTotal = 15;
    if (hasPlus) {
      if (dial && digitsOnly.startsWith(dial)) {
        maxTotal = dial.length + maxNational;
      }
    } else if (digitsOnly.startsWith("00")) {
      if (dial && digitsOnly.slice(2).startsWith(dial)) {
        maxTotal = 2 + dial.length + maxNational;
      }
    } else if (trunk && digitsOnly.startsWith(trunk)) {
      maxTotal = trunk.length + maxNational;
    } else {
      maxTotal = maxNational;
    }

    const cappedDigits = digitsOnly.slice(0, maxTotal);
    return (hasPlus ? "+" : "") + cappedDigits;
  }

  function detectCountryFromPhone(raw: string): CountryCode | undefined {
    const trimmed = raw.trim();
    if (!trimmed) return undefined;

    const normalized = trimmed.startsWith("00") ? `+${trimmed.slice(2)}` : trimmed;
    const parsed = parsePhoneNumberFromString(normalized, normalized.startsWith("+") ? undefined : phoneCountry);
    if (parsed?.country) return parsed.country;

    if (normalized.startsWith("+")) {
      const typer = new AsYouType();
      typer.input(normalized);
      const fromTyper = typer.getCountry();
      if (fromTyper) return fromTyper;

      const code = typer.getCallingCode();
      if (code) {
        if (CALLING_CODE_DEFAULT[code]) return CALLING_CODE_DEFAULT[code];
        const mapped = callingCodeToCountry.get(code);
        if (mapped) return mapped;
      }

      // Check digit prefix directly for 1..3 digit calling codes as the user types +63, +44, +81, etc.
      const digits = normalized.slice(1).replace(/\D/g, "");
      for (const len of [3, 2, 1]) {
        const prefix = digits.slice(0, len);
        if (prefix.length === len) {
          if (CALLING_CODE_DEFAULT[prefix]) return CALLING_CODE_DEFAULT[prefix];
          const mapped = callingCodeToCountry.get(prefix);
          if (mapped) return mapped;
        }
      }
    }

    return undefined;
  }

  function validatePhoneField(formatIfValid = false): boolean {
    if (!phoneInput) return true;
    const raw = phoneInput.value.trim();
    if (!raw) {
      setFieldError(phoneField, "Phone is required.");
      return false;
    }

    const normalized = raw.startsWith("00") ? `+${raw.slice(2)}` : raw;
    const defaultIso = normalized.startsWith("+") ? undefined : phoneCountry;
    const parsed = parsePhoneNumberFromString(normalized, defaultIso);

    if (parsed?.country) {
      updatePhoneCountryUI(parsed.country);
    }

    if (!parsed || !parsed.isValid()) {
      const detected = parsed?.country ?? detectCountryFromPhone(raw) ?? phoneCountry;
      const countryName = countriesByIso.get(detected)?.name ?? "";
      const example = PHONE_EXAMPLES[detected];
      const hint = example ? ` (e.g. ${example})` : "";
      setFieldError(
        phoneField,
        countryName
          ? `Enter a valid ${countryName} phone number${hint}.`
          : "Enter a valid phone number with country code (e.g. +63 917 123 4567)."
      );
      return false;
    }

    if (formatIfValid) {
      phoneInput.value = parsed.formatInternational();
    }
    updatePhoneCountryUI(parsed.country ?? phoneCountry);
    setFieldError(phoneField, "");
    return true;
  }

  if (phoneInput) {
    let lastRaw = phoneInput.value;
    phoneInput.addEventListener("input", () => {
      const current = phoneInput.value;
      const isDeleting = current.length < lastRaw.length;

      const trimmed = current.trim();
      if (!trimmed) {
        lastRaw = current;
        return;
      }

      const detected = detectCountryFromPhone(trimmed);
      if (detected) {
        updatePhoneCountryUI(detected);
      }
      const activeIso = detected ?? phoneCountry;

      // Enforce per-country max digit cap (e.g. PH: +63 + 10 digits or 0 + 10 digits)
      const capped = applyPhoneDigitCap(trimmed, activeIso);
      const rawDigits = trimmed.replace(/\D/g, "");
      const cappedDigits = capped.replace(/\D/g, "");
      const wasTruncated = cappedDigits.length < rawDigits.length;

      if (wasTruncated || !isDeleting) {
        const normalized = capped.startsWith("00") ? `+${capped.slice(2)}` : capped;
        const typer = normalized.startsWith("+") ? new AsYouType() : new AsYouType(activeIso);
        const formatted = typer.input(normalized);
        if (
          formatted &&
          formatted !== phoneInput.value &&
          (wasTruncated || phoneInput.selectionStart === phoneInput.value.length)
        ) {
          phoneInput.value = formatted;
        } else if (wasTruncated) {
          phoneInput.value = capped;
        }
      }
      lastRaw = phoneInput.value;

      // Clear error live once valid
      const finalVal = phoneInput.value.trim();
      const normalized = finalVal.startsWith("00") ? `+${finalVal.slice(2)}` : finalVal;
      const parsed = parsePhoneNumberFromString(normalized, normalized.startsWith("+") ? undefined : activeIso);
      if (parsed?.isValid()) {
        setFieldError(phoneField, "");
        if (parsed.country) updatePhoneCountryUI(parsed.country);
      }
    });

    phoneInput.addEventListener("blur", () => {
      if (phoneInput.value.trim() !== "") {
        validatePhoneField(true);
      }
    });
  }

  if (phoneTrigger && phoneMenu) {
    phoneTrigger.addEventListener("click", async (ev) => {
      ev.stopPropagation();
      if (!phoneMenu.hidden) {
        closePhoneMenu();
        return;
      }
      await countriesReady;
      if (phoneSearch) phoneSearch.value = "";
      renderPhoneCountries("");
      phoneMenu.hidden = false;
      phoneTrigger.setAttribute("aria-expanded", "true");
      phoneWrap?.classList.add("is-open");
      phoneSearch?.focus();
    });

    phoneSearch?.addEventListener("input", () => {
      renderPhoneCountries(phoneSearch.value);
    });

    phoneMenu.addEventListener("keydown", (ev) => {
      if (ev.key === "Escape") {
        closePhoneMenu();
        phoneTrigger.focus();
      }
    });

    document.addEventListener("click", (ev) => {
      if (phoneWrap && !phoneWrap.contains(ev.target as Node)) {
        closePhoneMenu();
      }
    });
  }

  // --- Postcode validation (postcode-validator) ---
  function updatePostcodeUI(): void {
    if (!postcodeInput) return;
    const iso = selectedCountry?.iso ?? "";
    const requiresPostcode = iso ? postcodeValidatorExistsForCountry(iso) : true;

    postcodeInput.required = requiresPostcode;
    if (postcodeOpt) postcodeOpt.hidden = requiresPostcode;

    if (!requiresPostcode) {
      postcodeInput.placeholder = "Not required";
      if (postcodeInput.value.trim() === "") {
        setFieldError(postcodeField, "");
      }
    } else {
      const ex = POSTCODE_EXAMPLES[iso];
      postcodeInput.placeholder = ex ? `e.g. ${ex}` : "Enter postcode";
    }
  }

  function validatePostcodeField(): boolean {
    if (!postcodeInput) return true;
    const raw = postcodeInput.value.trim();
    if (!selectedCountry) {
      if (!raw) {
        setFieldError(postcodeField, "Postcode is required.");
        return false;
      }
      return true;
    }

    const iso = selectedCountry.iso;
    const hasRule = postcodeValidatorExistsForCountry(iso);

    if (!hasRule) {
      if (raw !== "" && !/^[A-Za-z0-9\s-]{2,16}$/.test(raw)) {
        setFieldError(postcodeField, `Enter a valid postcode for ${selectedCountry.name}.`);
        return false;
      }
      setFieldError(postcodeField, "");
      return true;
    }

    if (!raw) {
      setFieldError(postcodeField, `Postcode is required for ${selectedCountry.name}.`);
      return false;
    }

    // Uppercase letters for case-sensitive patterns (like CA/GB/NL/IE)
    const normalized = raw.toUpperCase();
    const valid = postcodeValidator(raw, iso) || postcodeValidator(normalized, iso);
    if (!valid) {
      const ex = POSTCODE_EXAMPLES[iso];
      const hint = ex ? ` (e.g. ${ex})` : "";
      setFieldError(postcodeField, `'${raw}' is not a valid postcode format for ${selectedCountry.name}${hint}.`);
      return false;
    }

    if (/[a-z]/.test(raw) && postcodeValidator(normalized, iso)) {
      postcodeInput.value = normalized;
    }
    setFieldError(postcodeField, "");
    return true;
  }

  postcodeInput?.addEventListener("blur", () => {
    if (postcodeInput.value.trim() !== "" || postcodeField?.classList.contains("has-error")) {
      validatePostcodeField();
    }
  });
  postcodeInput?.addEventListener("input", () => {
    if (postcodeField?.classList.contains("has-error")) {
      validatePostcodeField();
    }
  });

  // --- Country combobox ---
  let countryActiveIndex = -1;
  let countryFiltered: CountryItem[] = [];

  function closeList(input: HTMLInputElement | null, list: HTMLUListElement | null): void {
    if (list) list.hidden = true;
    input?.setAttribute("aria-expanded", "false");
  }

  function renderCountryOptions(query: string): void {
    if (!countryList || !countryInput) return;
    const q = query.trim().toLowerCase();
    const starts: CountryItem[] = [];
    const contains: CountryItem[] = [];

    for (const c of countries) {
      const lower = c.name.toLowerCase();
      if (!q) {
        starts.push(c);
      } else if (lower.startsWith(q) || c.iso.toLowerCase() === q) {
        starts.push(c);
      } else if (lower.includes(q)) {
        contains.push(c);
      }
    }

    countryFiltered = [...starts, ...contains].slice(0, 60);
    countryActiveIndex = countryFiltered.length > 0 ? 0 : -1;
    countryList.innerHTML = "";

    if (countryFiltered.length === 0) {
      const empty = document.createElement("li");
      empty.className = "combo__empty";
      empty.textContent = "No matching country found";
      countryList.appendChild(empty);
    } else {
      countryFiltered.forEach((c, idx) => {
        const li = document.createElement("li");
        li.className = "combo__item" + (idx === countryActiveIndex ? " is-active" : "");
        li.setAttribute("role", "option");
        li.setAttribute("aria-selected", selectedCountry?.iso === c.iso ? "true" : "false");
        li.dataset.iso = c.iso;

        const flag = document.createElement("img");
        flag.className = "flag-img";
        flag.src = flagUrl(c.iso);
        flag.alt = "";
        flag.loading = "lazy";

        const label = document.createElement("span");
        label.textContent = c.name;

        const meta = document.createElement("span");
        meta.className = "combo__meta";
        meta.textContent = c.iso;

        li.append(flag, label, meta);
        li.addEventListener("mousedown", (ev) => {
          ev.preventDefault();
          selectCountry(c, true);
          closeList(countryInput, countryList);
        });
        countryList.appendChild(li);
      });
    }

    countryList.hidden = false;
    countryInput.setAttribute("aria-expanded", "true");
  }

  function selectCountry(c: CountryItem, userTriggered: boolean): void {
    const changed = selectedCountry?.iso !== c.iso;
    selectedCountry = c;
    if (countryInput) countryInput.value = c.name;
    setFieldError(countryField, "");
    updatePostcodeUI();

    if (changed && userTriggered) {
      if (cityInput) {
        cityInput.value = "";
        setFieldError(cityField, "");
      }
      if (postcodeInput && postcodeInput.value.trim() !== "") {
        validatePostcodeField();
      }
      if (phoneInput && phoneInput.value.trim() === "" && isSupportedCountry(c.iso as CountryCode)) {
        updatePhoneCountryUI(c.iso as CountryCode);
      }
      remember(form);
    }
  }

  function validateCountryField(): boolean {
    if (!countryInput) return true;
    const raw = countryInput.value.trim();
    if (!raw) {
      selectedCountry = null;
      setFieldError(countryField, "Country is required.");
      return false;
    }
    const found = countriesByLowerName.get(raw.toLowerCase()) ?? countriesByIso.get(raw.toUpperCase()) ?? null;
    if (!found) {
      selectedCountry = null;
      setFieldError(countryField, `'${raw}' is not a valid country. Choose a country from the list.`);
      return false;
    }
    selectCountry(found, false);
    return true;
  }

  function highlightItem(list: HTMLUListElement | null, index: number): void {
    if (!list) return;
    const items = list.querySelectorAll<HTMLLIElement>(".combo__item");
    items.forEach((item, i) => {
      item.classList.toggle("is-active", i === index);
      if (i === index) item.scrollIntoView({ block: "nearest" });
    });
  }

  if (countryInput && countryList) {
    const openCountries = async (showAll = false) => {
      await countriesReady;
      if (countries.length > 0) {
        renderCountryOptions(showAll ? "" : countryInput.value);
      }
    };

    countryInput.addEventListener("focus", () => {
      void openCountries(false);
    });
    countryInput.addEventListener("click", () => {
      if (countryList.hidden) void openCountries(false);
    });
    countryToggle?.addEventListener("mousedown", (ev) => {
      ev.preventDefault();
      if (!countryList.hidden) {
        closeList(countryInput, countryList);
      } else {
        countryInput.focus();
        void openCountries(true);
      }
    });
    countryInput.addEventListener("input", () => {
      const exact = countriesByLowerName.get(countryInput.value.trim().toLowerCase());
      if (exact) {
        selectCountry(exact, true);
      } else {
        selectedCountry = null;
      }
      if (countries.length > 0) renderCountryOptions(countryInput.value);
    });
    countryInput.addEventListener("keydown", (ev) => {
      if (countryList.hidden) {
        if (ev.key === "ArrowDown" && countries.length > 0) {
          ev.preventDefault();
          renderCountryOptions(countryInput.value);
        }
        return;
      }
      if (ev.key === "ArrowDown") {
        ev.preventDefault();
        if (countryFiltered.length > 0) {
          countryActiveIndex = (countryActiveIndex + 1) % countryFiltered.length;
          highlightItem(countryList, countryActiveIndex);
        }
      } else if (ev.key === "ArrowUp") {
        ev.preventDefault();
        if (countryFiltered.length > 0) {
          countryActiveIndex = (countryActiveIndex - 1 + countryFiltered.length) % countryFiltered.length;
          highlightItem(countryList, countryActiveIndex);
        }
      } else if (ev.key === "Enter" && countryActiveIndex >= 0 && countryFiltered[countryActiveIndex]) {
        ev.preventDefault();
        selectCountry(countryFiltered[countryActiveIndex], true);
        closeList(countryInput, countryList);
      } else if (ev.key === "Escape") {
        closeList(countryInput, countryList);
      }
    });
    countryInput.addEventListener("blur", () => {
      setTimeout(() => {
        closeList(countryInput, countryList);
        validateCountryField();
      }, 120);
    });
  }

  // --- City combobox ---
  let cityActiveIndex = -1;
  let cityOptions: string[] = [];
  let cityTimer = 0;

  async function fetchCities(iso: string, query: string): Promise<string[]> {
    const key = `${iso}:${query.trim().toLowerCase()}`;
    const cached = citySearchCache.get(key);
    if (cached) return cached;

    const url = `/api/locations/cities?country=${encodeURIComponent(iso)}&q=${encodeURIComponent(query.trim())}&limit=60`;
    const res = await fetch(url);
    if (!res.ok) return [];
    const data = (await res.json()) as { cities?: string[] };
    const list = data.cities ?? [];
    citySearchCache.set(key, list);
    return list;
  }

  async function verifyCityExact(iso: string, name: string): Promise<string | null> {
    const trimmed = name.trim();
    if (!trimmed) return null;
    const key = `${iso}:${trimmed.toLowerCase()}`;
    if (cityExactCache.has(key)) return cityExactCache.get(key) ?? null;

    const url = `/api/locations/cities?country=${encodeURIComponent(iso)}&exact=${encodeURIComponent(trimmed)}`;
    const res = await fetch(url);
    if (!res.ok) return null;
    const data = (await res.json()) as { valid?: boolean; canonical?: string | null };
    const canonical = data.valid && data.canonical ? data.canonical : null;
    cityExactCache.set(key, canonical);
    return canonical;
  }

  function renderCityList(items: string[], countryName: string): void {
    if (!cityList || !cityInput) return;
    cityOptions = items;
    cityActiveIndex = items.length > 0 ? 0 : -1;
    cityList.innerHTML = "";

    if (items.length === 0) {
      const empty = document.createElement("li");
      empty.className = "combo__empty";
      empty.textContent = countryName
        ? `No matching city found in ${countryName}`
        : "Select a valid country first";
      cityList.appendChild(empty);
    } else {
      items.forEach((name, idx) => {
        const li = document.createElement("li");
        li.className = "combo__item" + (idx === cityActiveIndex ? " is-active" : "");
        li.setAttribute("role", "option");
        li.setAttribute("aria-selected", cityInput.value.trim().toLowerCase() === name.toLowerCase() ? "true" : "false");
        li.textContent = name;
        li.addEventListener("mousedown", (ev) => {
          ev.preventDefault();
          cityInput.value = name;
          if (selectedCountry) {
            cityExactCache.set(`${selectedCountry.iso}:${name.toLowerCase()}`, name);
          }
          setFieldError(cityField, "");
          closeList(cityInput, cityList);
          remember(form);
        });
        cityList.appendChild(li);
      });
    }

    cityList.hidden = false;
    cityInput.setAttribute("aria-expanded", "true");
  }

  async function openCityDropdown(showAll = false): Promise<void> {
    if (!cityInput || !cityList) return;
    await countriesReady;

    if (!selectedCountry && countryInput && countryInput.value.trim()) {
      const matched =
        countriesByLowerName.get(countryInput.value.trim().toLowerCase()) ??
        countriesByIso.get(countryInput.value.trim().toUpperCase()) ??
        null;
      if (matched) selectedCountry = matched;
    }

    if (!selectedCountry) {
      renderCityList([], "");
      return;
    }
    const iso = selectedCountry.iso;
    const name = selectedCountry.name;
    const query = showAll ? "" : cityInput.value;
    const cacheKey = `${iso}:${query.trim().toLowerCase()}`;

    if (!citySearchCache.has(cacheKey)) {
      cityList.innerHTML = `<li class="combo__empty">Loading cities…</li>`;
      cityList.hidden = false;
      cityInput.setAttribute("aria-expanded", "true");
    }

    try {
      const list = await fetchCities(iso, query);
      if (selectedCountry?.iso === iso) {
        renderCityList(list, name);
      }
    } catch {
      renderCityList([], name);
    }
  }

  async function validateCityField(): Promise<boolean> {
    if (!cityInput) return true;
    const raw = cityInput.value.trim();
    if (!raw) {
      setFieldError(cityField, "City is required.");
      return false;
    }
    if (!selectedCountry) {
      setFieldError(cityField, "Select a valid country before choosing a city.");
      return false;
    }
    const canonical = await verifyCityExact(selectedCountry.iso, raw);
    if (!canonical) {
      setFieldError(
        cityField,
        `'${raw}' was not found in ${selectedCountry.name}. Choose a valid city from the list.`
      );
      return false;
    }
    cityInput.value = canonical;
    setFieldError(cityField, "");
    return true;
  }

  if (cityInput && cityList) {
    cityInput.addEventListener("focus", () => {
      void openCityDropdown(false);
    });
    cityInput.addEventListener("click", () => {
      if (cityList.hidden) void openCityDropdown(false);
    });
    cityToggle?.addEventListener("mousedown", (ev) => {
      ev.preventDefault();
      if (!cityList.hidden) {
        closeList(cityInput, cityList);
      } else {
        cityInput.focus();
        void openCityDropdown(true);
      }
    });
    cityInput.addEventListener("input", () => {
      window.clearTimeout(cityTimer);
      cityTimer = window.setTimeout(() => {
        void openCityDropdown(false);
      }, 120);
    });
    cityInput.addEventListener("keydown", (ev) => {
      if (cityList.hidden) {
        if (ev.key === "ArrowDown") {
          ev.preventDefault();
          void openCityDropdown();
        }
        return;
      }
      if (ev.key === "ArrowDown") {
        ev.preventDefault();
        if (cityOptions.length > 0) {
          cityActiveIndex = (cityActiveIndex + 1) % cityOptions.length;
          highlightItem(cityList, cityActiveIndex);
        }
      } else if (ev.key === "ArrowUp") {
        ev.preventDefault();
        if (cityOptions.length > 0) {
          cityActiveIndex = (cityActiveIndex - 1 + cityOptions.length) % cityOptions.length;
          highlightItem(cityList, cityActiveIndex);
        }
      } else if (ev.key === "Enter" && cityActiveIndex >= 0 && cityOptions[cityActiveIndex]) {
        ev.preventDefault();
        const chosen = cityOptions[cityActiveIndex];
        cityInput.value = chosen;
        if (selectedCountry) {
          cityExactCache.set(`${selectedCountry.iso}:${chosen.toLowerCase()}`, chosen);
        }
        setFieldError(cityField, "");
        closeList(cityInput, cityList);
        remember(form);
      } else if (ev.key === "Escape") {
        closeList(cityInput, cityList);
      }
    });
    cityInput.addEventListener("blur", () => {
      setTimeout(() => {
        closeList(cityInput, cityList);
        if (cityInput.value.trim() !== "") {
          void validateCityField();
        }
      }, 120);
    });
  }

  // --- Standard required fields validation ---
  const firstNameInput = form.querySelector<HTMLInputElement>("#co-first_name");
  const lastNameInput = form.querySelector<HTMLInputElement>("#co-last_name");
  const emailInput = form.querySelector<HTMLInputElement>("#co-email");
  const addressInput = form.querySelector<HTMLInputElement>("#co-address");

  function validateTextRequired(input: HTMLInputElement | null, label: string): boolean {
    if (!input) return true;
    const wrap = input.closest<HTMLElement>(".field");
    if (input.value.trim() === "") {
      setFieldError(wrap, `${label} is required.`);
      return false;
    }
    setFieldError(wrap, "");
    return true;
  }

  function validateEmailField(): boolean {
    if (!emailInput) return true;
    const wrap = emailInput.closest<HTMLElement>(".field");
    const val = emailInput.value.trim();
    if (!val) {
      setFieldError(wrap, "Email is required.");
      return false;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
      setFieldError(wrap, "Email must be a valid address, like name@gmail.com.");
      return false;
    }
    setFieldError(wrap, "");
    return true;
  }

  firstNameInput?.addEventListener("blur", () => validateTextRequired(firstNameInput, "First name"));
  lastNameInput?.addEventListener("blur", () => validateTextRequired(lastNameInput, "Last name"));
  addressInput?.addEventListener("blur", () => validateTextRequired(addressInput, "Street address"));
  emailInput?.addEventListener("blur", () => {
    if (emailInput.value.trim() !== "") validateEmailField();
  });

  // --- Load countries from backend API ---
  const countriesReady = (async () => {
    try {
      const res = await fetch("/api/locations/countries");
      if (!res.ok) return;
      const data = (await res.json()) as { countries?: CountryItem[] };
      countries = data.countries ?? [];
      countriesByIso.clear();
      countriesByLowerName.clear();
      callingCodeToCountry.clear();

      for (const c of countries) {
        countriesByIso.set(c.iso.toUpperCase(), c);
        countriesByLowerName.set(c.name.toLowerCase(), c);
        if (isSupportedCountry(c.iso as CountryCode)) {
          const code = getCountryCallingCode(c.iso as CountryCode);
          if (!callingCodeToCountry.has(code)) {
            callingCodeToCountry.set(code, c.iso as CountryCode);
          }
        }
      }

      // Match initial delivery country
      if (countryInput && countryInput.value.trim()) {
        const initial =
          countriesByLowerName.get(countryInput.value.trim().toLowerCase()) ??
          countriesByIso.get(countryInput.value.trim().toUpperCase()) ??
          null;
        if (initial) {
          selectedCountry = initial;
          updatePostcodeUI();
          if (isSupportedCountry(initial.iso as CountryCode)) {
            updatePhoneCountryUI(initial.iso as CountryCode);
          }
        }
      }

      // Re-detect phone country if restored from session/old input
      if (phoneInput && phoneInput.value.trim()) {
        const detected = detectCountryFromPhone(phoneInput.value);
        if (detected) updatePhoneCountryUI(detected);
      }
    } catch {
      /* server-side validation still enforces everything */
    }
  })();

  // --- Realistic order processing progress overlay ---
  const PAYMENT_STAGE_COPY: Record<string, string> = {
    gcash: "Connecting to GCash wallet…",
    maya: "Authorizing payment with Maya…",
    paypal: "Confirming PayPal authorization…",
    gpay: "Verifying Google Pay token…",
    apple_pay: "Verifying Apple Pay token…",
    card: "Authorizing card securely…",
    cod: "Confirming Cash on Delivery booking…",
  };

  async function runOrderProcessing(): Promise<void> {
    const overlay = document.querySelector<HTMLElement>("[data-processing-overlay]");
    if (!overlay) return;

    const bar = overlay.querySelector<HTMLElement>("[data-proc-bar]");
    const sub = overlay.querySelector<HTMLElement>("[data-proc-sub]");
    const heading = overlay.querySelector<HTMLElement>("[data-proc-heading]");
    const payLabel = overlay.querySelector<HTMLElement>("[data-proc-pay-label]");
    const shipLabel = overlay.querySelector<HTMLElement>("[data-proc-ship-label]");
    const stepEls = Array.from(overlay.querySelectorAll<HTMLLIElement>("[data-proc-step]"));

    const chosenPay = form.querySelector<HTMLInputElement>('input[name="payment"]:checked')?.value ?? "card";
    const chosenShip = form.querySelector<HTMLInputElement>('input[name="delivery"]:checked')?.dataset.label ?? "Standard";
    const city = cityInput?.value.trim() || "your city";
    const country = countryInput?.value.trim() || "";
    const dest = country ? `${city}, ${country}` : city;

    if (payLabel) payLabel.textContent = PAYMENT_STAGE_COPY[chosenPay] ?? "Authorizing payment method…";
    if (shipLabel) shipLabel.textContent = `Scheduling ${chosenShip} delivery to ${dest}…`;

    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const wait = (ms: number) => new Promise<void>((r) => window.setTimeout(r, reduced ? Math.min(ms, 180) : ms));

    const stages = [
      { pct: 24, delay: 650, sub: "Checking your contact info and shipping address…" },
      { pct: 56, delay: 900, sub: PAYMENT_STAGE_COPY[chosenPay] ?? "Authorizing your selected payment…" },
      { pct: 84, delay: 800, sub: `Reserving ${chosenShip.toLowerCase()} courier pickup for ${dest}…` },
      { pct: 100, delay: 600, sub: "Almost done — preparing your order confirmation…" },
    ];

    overlay.hidden = false;
    requestAnimationFrame(() => overlay.classList.add("is-visible"));

    for (let i = 0; i < stages.length; i++) {
      stepEls.forEach((el, idx) => {
        el.classList.toggle("is-done", idx < i);
        el.classList.toggle("is-active", idx === i);
        const icon = el.querySelector<HTMLElement>(".proc-step__icon");
        if (icon) icon.textContent = idx < i ? "✓" : String(idx + 1);
      });
      if (sub) sub.textContent = stages[i].sub;
      if (bar) bar.style.width = `${stages[i].pct}%`;
      await wait(stages[i].delay);
    }

    stepEls.forEach((el) => {
      el.classList.remove("is-active");
      el.classList.add("is-done");
      const icon = el.querySelector<HTMLElement>(".proc-step__icon");
      if (icon) icon.textContent = "✓";
    });
    if (heading) heading.textContent = "Order confirmed!";
    if (sub) sub.textContent = "Taking you to your receipt and tracking details…";
    await wait(380);
  }

  const cardPanel = form.querySelector<HTMLElement>("[data-card-panel]");
  const cardNameInput = form.querySelector<HTMLInputElement>("[data-card-name]");
  const cardNumberInput = form.querySelector<HTMLInputElement>("[data-card-number]");
  const cardExpiryInput = form.querySelector<HTMLInputElement>("[data-card-expiry]");
  const cardCvcInput = form.querySelector<HTMLInputElement>("[data-card-cvc]");
  const cardCvcLabel = form.querySelector<HTMLElement>("[data-card-cvc-label]");
  const cardBrandOut = form.querySelector<HTMLElement>("[data-card-brand]");
  const brandPills = Array.from(form.querySelectorAll<HTMLElement>("[data-brand-pill]"));
  const paymentRadios = Array.from(form.querySelectorAll<HTMLInputElement>('input[name="payment"]'));
  const GENERIC_CARD_SVG =
    '<svg viewBox="0 0 28 20" width="28" height="20" fill="none" aria-hidden="true"><rect x="1" y="1" width="26" height="18" rx="3" stroke="currentColor" stroke-width="1.5"/><path d="M1 7h26" stroke="currentColor" stroke-width="1.5"/><path d="M5 14h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';

  let expectedCvcSize = 3;
  let expectedCvcName = "CVC";

  const isCardSelected = (): boolean =>
    form.querySelector<HTMLInputElement>('input[name="payment"]:checked')?.value === "card";

  function syncCardPanel(): void {
    const active = isCardSelected();
    if (cardPanel) cardPanel.hidden = !active;
    [cardNameInput, cardNumberInput, cardExpiryInput, cardCvcInput].forEach((el) => {
      if (!el) return;
      el.required = active;
      if (!active) setFieldError(el.closest<HTMLElement>(".field"), "");
    });
  }

  const CARD_BRAND_ICONS: Record<string, string> = {
    visa: "/images/payment/visa.svg",
    mastercard: "/images/payment/mastercard.svg",
    "american-express": "/images/payment/amex.svg",
    discover: "/images/payment/discover.svg",
    jcb: "/images/payment/jcb.svg",
  };
  const cardBrandsWrap = form.querySelector<HTMLElement>("[data-card-brands]");

  function renderCardBrand(cardType: string | null, niceType: string | null): void {
    const hasMatch = cardType !== null && brandPills.some((pill) => pill.dataset.brandPill === cardType);
    cardBrandsWrap?.classList.toggle("has-detected", hasMatch);
    brandPills.forEach((pill) => {
      pill.classList.toggle("is-detected", cardType !== null && pill.dataset.brandPill === cardType);
    });
    if (!cardBrandOut) return;
    if (!cardType || !niceType) {
      cardBrandOut.innerHTML = GENERIC_CARD_SVG;
      return;
    }
    const iconSrc = CARD_BRAND_ICONS[cardType];
    if (iconSrc) {
      cardBrandOut.innerHTML = `<img class="card-input__logo" src="${iconSrc}" alt="${niceType}">`;
      return;
    }
    cardBrandOut.innerHTML = `<span class="card-input__badge card-input__badge--other">${niceType.toUpperCase()}</span>`;
  }

  function formatCardNumberValue(raw: string): string {
    const digitsOnly = raw.replace(/\D/g, "");
    const check = valid.number(digitsOnly);
    const card = check.card;
    const maxLen = card ? Math.max(...card.lengths) : 16;
    const gaps = card?.gaps ?? [4, 8, 12];
    const clipped = digitsOnly.slice(0, maxLen);

    expectedCvcSize = card?.code.size ?? 3;
    expectedCvcName = card?.code.name ?? "CVC";
    if (cardCvcLabel) cardCvcLabel.textContent = expectedCvcName;
    if (cardCvcInput) {
      cardCvcInput.maxLength = expectedCvcSize;
      cardCvcInput.placeholder = expectedCvcSize === 4 ? "1234" : "123";
      if (cardCvcInput.value.length > expectedCvcSize) {
        cardCvcInput.value = cardCvcInput.value.slice(0, expectedCvcSize);
      }
    }
    renderCardBrand(card?.type ?? null, card?.niceType ?? null);

    let out = "";
    for (let i = 0; i < clipped.length; i++) {
      if (gaps.includes(i)) out += " ";
      out += clipped[i];
    }
    return out;
  }

  function formatExpiryValue(raw: string, deleting: boolean): string {
    let digits = raw.replace(/\D/g, "").slice(0, 4);
    if (digits.length === 1 && Number(digits) > 1) {
      digits = `0${digits}`;
    } else if (digits.length >= 2) {
      const month = Number(digits.slice(0, 2));
      if (month === 0) {
        digits = "01" + digits.slice(2);
      } else if (month > 12) {
        digits = digits[0] === "1" ? `12${digits.slice(2)}` : `0${digits[0]}${digits.slice(1, 3)}`;
      }
    }
    if (digits.length > 2) {
      return `${digits.slice(0, 2)} / ${digits.slice(2)}`;
    }
    if (digits.length === 2 && !deleting) {
      return `${digits} / `;
    }
    return digits;
  }

  function validateCardNumberField(): boolean {
    if (!isCardSelected() || !cardNumberInput) return true;
    const wrap = cardNumberInput.closest<HTMLElement>(".field");
    const digits = cardNumberInput.value.replace(/\D/g, "");
    if (!digits) {
      setFieldError(wrap, "Card number is required.");
      return false;
    }
    const res = valid.number(digits);
    if (!res.isValid) {
      setFieldError(wrap, "Enter a valid card number.");
      return false;
    }
    setFieldError(wrap, "");
    return true;
  }

  function validateCardExpiryField(): boolean {
    if (!isCardSelected() || !cardExpiryInput) return true;
    const wrap = cardExpiryInput.closest<HTMLElement>(".field");
    const raw = cardExpiryInput.value.trim();
    if (!raw) {
      setFieldError(wrap, "Expiry date is required.");
      return false;
    }
    const res = valid.expirationDate(raw);
    if (!res.isValid) {
      setFieldError(wrap, "Enter a valid future expiry date (MM / YY).");
      return false;
    }
    setFieldError(wrap, "");
    return true;
  }

  function validateCardCvcField(): boolean {
    if (!isCardSelected() || !cardCvcInput) return true;
    const wrap = cardCvcInput.closest<HTMLElement>(".field");
    const digits = cardCvcInput.value.replace(/\D/g, "");
    if (!digits) {
      setFieldError(wrap, `${expectedCvcName} is required.`);
      return false;
    }
    const res = valid.cvv(digits, expectedCvcSize);
    if (!res.isValid) {
      setFieldError(wrap, `Enter a valid ${expectedCvcSize}-digit ${expectedCvcName}.`);
      return false;
    }
    setFieldError(wrap, "");
    return true;
  }

  paymentRadios.forEach((radio) => radio.addEventListener("change", syncCardPanel));
  syncCardPanel();

  cardNameInput?.addEventListener("blur", () => {
    if (isCardSelected()) validateTextRequired(cardNameInput, "Name on card");
  });
  cardNameInput?.addEventListener("input", () => {
    if (cardNameInput.value.trim()) setFieldError(cardNameInput.closest<HTMLElement>(".field"), "");
  });

  cardNumberInput?.addEventListener("input", () => {
    const prevPos = cardNumberInput.selectionStart ?? cardNumberInput.value.length;
    const digitsBefore = cardNumberInput.value.slice(0, prevPos).replace(/\D/g, "").length;
    const formatted = formatCardNumberValue(cardNumberInput.value);
    cardNumberInput.value = formatted;

    let newPos = formatted.length;
    if (digitsBefore === 0) {
      newPos = 0;
    } else {
      let seen = 0;
      for (let i = 0; i < formatted.length; i++) {
        if (/\d/.test(formatted[i])) seen++;
        if (seen === digitsBefore) {
          newPos = i + 1;
          break;
        }
      }
    }
    cardNumberInput.setSelectionRange(newPos, newPos);

    const digits = formatted.replace(/\D/g, "");
    if (valid.number(digits).isValid) {
      setFieldError(cardNumberInput.closest<HTMLElement>(".field"), "");
    }
  });
  cardNumberInput?.addEventListener("blur", validateCardNumberField);

  let prevExpiryLen = 0;
  cardExpiryInput?.addEventListener("input", () => {
    const deleting = cardExpiryInput.value.length < prevExpiryLen;
    cardExpiryInput.value = formatExpiryValue(cardExpiryInput.value, deleting);
    prevExpiryLen = cardExpiryInput.value.length;
    if (valid.expirationDate(cardExpiryInput.value).isValid) {
      setFieldError(cardExpiryInput.closest<HTMLElement>(".field"), "");
    }
  });
  cardExpiryInput?.addEventListener("blur", validateCardExpiryField);

  cardCvcInput?.addEventListener("input", () => {
    cardCvcInput.value = cardCvcInput.value.replace(/\D/g, "").slice(0, expectedCvcSize);
    if (valid.cvv(cardCvcInput.value, expectedCvcSize).isValid) {
      setFieldError(cardCvcInput.closest<HTMLElement>(".field"), "");
    }
  });
  cardCvcInput?.addEventListener("blur", validateCardCvcField);

  let submitting = false;
  form.addEventListener("submit", async (ev) => {
    if (submitting) return;
    ev.preventDefault();

    await countriesReady;

    const okFirst = validateTextRequired(firstNameInput, "First name");
    const okLast = validateTextRequired(lastNameInput, "Last name");
    const okPhone = validatePhoneField(true);
    const okEmail = validateEmailField();
    const okAddress = validateTextRequired(addressInput, "Street address");
    const okCountry = validateCountryField();
    const okCity = okCountry ? await validateCityField() : (validateTextRequired(cityInput, "City"), false);
    const okPostcode = validatePostcodeField();
    const okCardName = isCardSelected() ? validateTextRequired(cardNameInput, "Name on card") : true;
    const okCardNumber = validateCardNumberField();
    const okCardExpiry = validateCardExpiryField();
    const okCardCvc = validateCardCvcField();

    const allOk =
      okFirst &&
      okLast &&
      okPhone &&
      okEmail &&
      okAddress &&
      okCountry &&
      okCity &&
      okPostcode &&
      okCardName &&
      okCardNumber &&
      okCardExpiry &&
      okCardCvc;
    if (!allOk) {
      form.querySelector<HTMLElement>(".has-error input, .has-error textarea")?.focus({ preventScroll: false });
      return;
    }

    remember(form);
    submitting = true;
    const submitBtn = form.querySelector<HTMLButtonElement>("[data-submit]");
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Processing order…";
    }
    await runOrderProcessing();
    form.submit();
  });

  // Take the visitor to the first problem when the server sends the form back.
  form.querySelector<HTMLElement>(".has-error input, .has-error textarea")?.focus({ preventScroll: false });
}
