import { gsap } from "gsap";
import { Flip } from "gsap/Flip";
import { headerHeight, prefersReducedMotion } from "./motion";

type Sort = "featured" | "price-asc" | "price-desc" | "name";

function initCatalogue(): void {
  const grid = document.querySelector<HTMLElement>("[data-grid]");
  if (!grid) return;

  const cards = [...grid.querySelectorAll<HTMLElement>(".card")];
  const chips = [...document.querySelectorAll<HTMLButtonElement>("[data-filter]")];
  const search = document.querySelector<HTMLInputElement>("[data-search]");
  const sortSelect = document.querySelector<HTMLSelectElement>("[data-sort]");
  const results = document.querySelector<HTMLElement>("[data-results]");
  const empty = document.querySelector<HTMLElement>("[data-empty]");
  const bar = document.querySelector<HTMLElement>("[data-shopbar]");
  const sentinel = document.querySelector<HTMLElement>("[data-shopbar-sentinel]");

  const state = { group: "all", query: "", sort: "featured" as Sort };

  const matches = (card: HTMLElement): boolean => {
    const inGroup = state.group === "all" || card.dataset.group === state.group;
    const text = card.dataset.name ?? "";
    const terms = state.query.toLowerCase().split(/\s+/).filter(Boolean);
    return inGroup && terms.every((term) => text.includes(term));
  };

  const compare = (a: HTMLElement, b: HTMLElement): number => {
    const price = (c: HTMLElement) => Number(c.dataset.price);
    switch (state.sort) {
      case "price-asc": return price(a) - price(b);
      case "price-desc": return price(b) - price(a);
      case "name": return (a.querySelector(".card__name")?.textContent ?? "").localeCompare(b.querySelector(".card__name")?.textContent ?? "");
      default: return Number(a.dataset.index) - Number(b.dataset.index);
    }
  };

  const syncUrl = () => {
    const url = new URL(window.location.href);
    const set = (key: string, value: string, fallback: string) => (value === fallback ? url.searchParams.delete(key) : url.searchParams.set(key, value));
    set("g", state.group, "all");
    set("q", state.query.trim(), "");
    set("s", state.sort, "featured");
    window.history.replaceState({}, "", url);
  };

  const apply = (animate: boolean) => {
    const flip = animate && !prefersReducedMotion;
    if (flip) Flip.killFlipsOf(cards);
    const before = flip ? Flip.getState(cards) : null;

    [...cards].sort(compare).forEach((card) => grid.append(card));
    cards.forEach((card) => (card.hidden = !matches(card)));

    const shown = cards.filter((card) => !card.hidden).length;
    chips.forEach((chip) => {
      const active = chip.dataset.filter === state.group;
      chip.classList.toggle("is-active", active);
      chip.setAttribute("aria-pressed", String(active));
    });
    if (results) results.textContent = shown === cards.length ? `${shown} products` : `Showing ${shown} of ${cards.length}`;
    if (empty) empty.hidden = shown !== 0;
    syncUrl();

    if (before) {
      Flip.from(before, {
        duration: 0.65,
        ease: "power3.inOut",
        stagger: 0.015,
        absolute: true,
        onEnter: (els) => gsap.fromTo(els, { opacity: 0, scale: 0.92 }, { opacity: 1, scale: 1, duration: 0.5, ease: "power3.out", clearProps: "opacity,transform" }),
        onLeave: (els) => gsap.to(els, { opacity: 0, scale: 0.92, duration: 0.3, ease: "power2.in" }),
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

  let timer = 0;
  search?.addEventListener("input", () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
      state.query = search.value;
      apply(true);
    }, 160);
  });

  sortSelect?.addEventListener("change", () => {
    state.sort = sortSelect.value as Sort;
    apply(true);
  });

  document.querySelector("[data-clear]")?.addEventListener("click", () => {
    state.group = "all";
    state.query = "";
    if (search) search.value = "";
    apply(true);
  });

  // Start from whatever the address says, for example /shop?g=lips
  const params = new URLSearchParams(window.location.search);
  const group = params.get("g");
  if (group && chips.some((chip) => chip.dataset.filter === group)) state.group = group;
  state.query = params.get("q") ?? "";
  if (search) search.value = state.query;
  const sort = params.get("s") as Sort | null;
  if (sort && ["price-asc", "price-desc", "name"].includes(sort)) {
    state.sort = sort;
    if (sortSelect) sortSelect.value = sort;
  }
  apply(false);
  document.querySelector<HTMLElement>(".filters .is-active")?.scrollIntoView({ inline: "center", block: "nearest" });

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
