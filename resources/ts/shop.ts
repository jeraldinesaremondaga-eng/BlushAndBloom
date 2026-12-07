import { gsap } from "gsap";
import { Flip } from "gsap/Flip";
import { headerHeight, prefersReducedMotion } from "./motion";

type Sort = "popular" | "latest" | "top-sales" | "price-asc" | "price-desc";

const VALID_SORTS: Sort[] = ["popular", "latest", "top-sales", "price-asc", "price-desc"];

function initCatalogue(): void {
  const grid = document.querySelector<HTMLElement>("[data-grid]");
  if (!grid) return;

  const cards = [...grid.querySelectorAll<HTMLElement>(".card")];
  const chips = [...document.querySelectorAll<HTMLButtonElement>("[data-filter]")];
  const sortButtons = [...document.querySelectorAll<HTMLButtonElement>("[data-sort-btn]")];
  const priceBtn = document.querySelector<HTMLButtonElement>("[data-sort-price]");
  const search = document.querySelector<HTMLInputElement>("[data-search]");
  const results = document.querySelector<HTMLElement>("[data-results]");
  const empty = document.querySelector<HTMLElement>("[data-empty]");
  const bar = document.querySelector<HTMLElement>("[data-shopbar]");
  const sentinel = document.querySelector<HTMLElement>("[data-shopbar-sentinel]");

  const state = { group: "all", query: "", sort: "popular" as Sort };

  const matches = (card: HTMLElement): boolean => {
    const inGroup = state.group === "all" || card.dataset.group === state.group;
    const text = card.dataset.name ?? "";
    const terms = state.query.toLowerCase().split(/\s+/).filter(Boolean);
    return inGroup && terms.every((term) => text.includes(term));
  };

  const compare = (a: HTMLElement, b: HTMLElement): number => {
    const num = (c: HTMLElement, key: "price" | "id" | "sales" | "popular" | "index") => Number(c.dataset[key] ?? 0);
    const byIndex = num(a, "index") - num(b, "index");
    switch (state.sort) {
      case "latest":
        return num(b, "id") - num(a, "id") || byIndex;
      case "top-sales":
        return num(b, "sales") - num(a, "sales") || num(b, "popular") - num(a, "popular") || byIndex;
      case "price-asc":
        return num(a, "price") - num(b, "price") || byIndex;
      case "price-desc":
        return num(b, "price") - num(a, "price") || byIndex;
      case "popular":
      default:
        return num(b, "popular") - num(a, "popular") || byIndex;
    }
  };

  const syncUrl = () => {
    const url = new URL(window.location.href);
    const set = (key: string, value: string, fallback: string) => (value === fallback ? url.searchParams.delete(key) : url.searchParams.set(key, value));
    set("g", state.group, "all");
    set("q", state.query.trim(), "");
    set("s", state.sort, "popular");
    window.history.replaceState({}, "", url);
  };

  const apply = (animate: boolean) => {
    const flip = animate && !prefersReducedMotion;
    if (flip) {
      Flip.killFlipsOf(cards, true);
      gsap.set(cards, { clearProps: "position,top,left,width,height,transform,opacity" });
    }
    const before = flip ? Flip.getState(cards) : null;

    [...cards].sort(compare).forEach((card) => grid.append(card));
    cards.forEach((card) => (card.hidden = !matches(card)));

    const shown = cards.filter((card) => !card.hidden).length;
    chips.forEach((chip) => {
      const active = chip.dataset.filter === state.group;
      chip.classList.toggle("is-active", active);
      chip.setAttribute("aria-pressed", String(active));
    });
    sortButtons.forEach((btn) => {
      const active = btn.dataset.sortBtn === state.sort;
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-pressed", String(active));
    });
    if (priceBtn) {
      const isAsc = state.sort === "price-asc";
      const isDesc = state.sort === "price-desc";
      const isPrice = isAsc || isDesc;
      priceBtn.classList.toggle("is-active", isPrice);
      priceBtn.setAttribute("aria-pressed", String(isPrice));
      if (isAsc) {
        priceBtn.dataset.dir = "asc";
        priceBtn.title = "Price: Low to High (click for High to Low)";
        priceBtn.setAttribute("aria-label", "Price: low to high, click for high to low");
      } else if (isDesc) {
        priceBtn.dataset.dir = "desc";
        priceBtn.title = "Price: High to Low (click for Low to High)";
        priceBtn.setAttribute("aria-label", "Price: high to low, click for low to high");
      } else {
        delete priceBtn.dataset.dir;
        priceBtn.title = "Sort by price";
        priceBtn.setAttribute("aria-label", "Sort by price");
      }
    }
    if (results) results.textContent = shown === cards.length ? `${shown} products` : `Showing ${shown} of ${cards.length}`;
    if (empty) empty.hidden = shown !== 0;
    syncUrl();

    if (before) {
      Flip.from(before, {
        duration: 0.45,
        ease: "power3.inOut",
        simple: true,
        absoluteOnLeave: true,
        onEnter: (els) => gsap.fromTo(els, { opacity: 0, scale: 0.94 }, { opacity: 1, scale: 1, duration: 0.4, ease: "power3.out", clearProps: "opacity,transform" }),
        onLeave: (els) => gsap.to(els, { opacity: 0, scale: 0.94, duration: 0.25, ease: "power2.in" }),
      });
    }

    // If the filter bar is stuck to the top, bring the first products back into view.
    if (animate && bar?.classList.contains("is-stuck")) {
      const top = (document.querySelector<HTMLElement>(".shop-results")?.getBoundingClientRect().top ?? 0) + window.scrollY;
      const target = top - headerHeight() - bar.offsetHeight - 8;
      if (window.scrollY > target) {
        gsap.to(window, { scrollTo: { y: target, autoKill: true }, duration: prefersReducedMotion ? 0 : 0.6, ease: "power3.inOut" });
      }
    }
  };

  chips.forEach((chip) =>
    chip.addEventListener("click", () => {
      state.group = chip.dataset.filter ?? "all";
      apply(true);
      chip.scrollIntoView({ inline: "center", block: "nearest", behavior: prefersReducedMotion ? "auto" : "smooth" });
    }),
  );

  sortButtons.forEach((btn) =>
    btn.addEventListener("click", () => {
      const next = btn.dataset.sortBtn as Sort | undefined;
      if (!next || !VALID_SORTS.includes(next)) return;
      state.sort = next;
      apply(true);
      btn.scrollIntoView({ inline: "center", block: "nearest", behavior: prefersReducedMotion ? "auto" : "smooth" });
    }),
  );

  priceBtn?.addEventListener("click", () => {
    state.sort = state.sort === "price-asc" ? "price-desc" : "price-asc";
    apply(true);
    priceBtn.scrollIntoView({ inline: "center", block: "nearest", behavior: prefersReducedMotion ? "auto" : "smooth" });
  });

  let timer = 0;
  search?.addEventListener("input", () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
      state.query = search.value;
      apply(true);
    }, 160);
  });

  document.querySelector("[data-clear]")?.addEventListener("click", () => {
    state.group = "all";
    state.query = "";
    if (search) search.value = "";
    apply(true);
  });

  // Start from whatever the address says, for example /shop?g=lips&s=top-sales
  const params = new URLSearchParams(window.location.search);
  const group = params.get("g");
  if (group && chips.some((chip) => chip.dataset.filter === group)) state.group = group;
  state.query = params.get("q") ?? "";
  if (search) search.value = state.query;
  const sort = params.get("s") as Sort | null;
  if (sort && VALID_SORTS.includes(sort)) {
    state.sort = sort;
  }
  apply(false);
  document.querySelector<HTMLElement>(".filters .is-active")?.scrollIntoView({ inline: "center", block: "nearest" });
  document.querySelector<HTMLElement>(".shopsort__options .is-active")?.scrollIntoView({ inline: "center", block: "nearest" });

  // Give the sticky bar a soft edge once it is stuck.
  if (bar && sentinel && "IntersectionObserver" in window) {
    new IntersectionObserver(
      ([entry]) => bar.classList.toggle("is-stuck", !entry.isIntersecting && entry.boundingClientRect.top < headerHeight()),
      { rootMargin: `-${headerHeight()}px 0px 0px 0px` },
    ).observe(sentinel);
  }
}

/** Product pictures rise like a curtain the first time they scroll into view. */
function initReveal(): void {
  if (prefersReducedMotion || !("IntersectionObserver" in window)) return;
  // Watch the whole card: the picture itself is clipped away until it is revealed, so it can't be observed.
  const items = [...document.querySelectorAll<HTMLElement>("[data-reveal] .card, [data-reveal] .tile")].filter(
    (item) => item.getBoundingClientRect().top > window.innerHeight * 0.9,
  );
  if (items.length === 0) return;
  const media = (item: Element) => item.querySelector<HTMLElement>(".card__media, .tile__media");
  gsap.set(items.map(media), { clipPath: "inset(100% 0% 0% 0%)" });
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        observer.unobserve(entry.target);
        gsap.to(media(entry.target), { clipPath: "inset(0% 0% 0% 0%)", duration: 1, ease: "power3.out", clearProps: "clipPath" });
      });
    },
    { threshold: 0.2 },
  );
  items.forEach((item) => observer.observe(item));
}

export function initShop(): void {
  initCatalogue();
  initReveal();
}
