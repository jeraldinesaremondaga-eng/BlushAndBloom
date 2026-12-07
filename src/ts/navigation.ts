import { gsap } from "gsap";
import { headerHeight, prefersReducedMotion } from "./motion";

const FLAG = "bloom-nav";

function remember(on: boolean): void {
  try {
    if (on) sessionStorage.setItem(FLAG, "1");
    else sessionStorage.removeItem(FLAG);
  } catch {
    /* storage can be blocked */
  }
}

/** A dark curtain sweeps over the page when you follow a link, then lifts off the next one. */
function initPageTransitions(): void {
  const curtain = document.querySelector<HTMLElement>("[data-curtain]");
  const root = document.documentElement;
  if (!curtain || prefersReducedMotion) {
    root.classList.remove("is-entering");
    remember(false);
    return;
  }
  const distance = () => window.innerHeight * 1.02;

  const lift = () => {
    curtain.classList.add("is-leaving");
    gsap.fromTo(curtain, { y: 0 }, {
      y: -distance(),
      duration: 0.75,
      ease: "power3.inOut",
      onComplete: () => {
        root.classList.remove("is-entering");
        curtain.classList.remove("is-leaving");
        gsap.set(curtain, { clearProps: "all" });
        remember(false);
      },
    });
  };
  if (root.classList.contains("is-entering")) lift();

  window.addEventListener("pageshow", (event) => {
    if (!event.persisted) return;
    root.classList.remove("is-entering");
    gsap.killTweensOf(curtain);
    gsap.set(curtain, { clearProps: "all" });
    remember(false);
  });

  document.addEventListener("click", (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = (event.target as HTMLElement).closest<HTMLAnchorElement>("a[href]");
    if (!link || link.target === "_blank" || link.hasAttribute("download") || link.hasAttribute("data-bag-open")) return;
    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || url.pathname.startsWith("/admin")) return;
    const samePage = url.pathname === window.location.pathname && url.search === window.location.search;
    if (samePage) {
      // Links to a spot on this page glide there instead of jumping.
      const spot = url.hash.length > 1 ? document.getElementById(decodeURIComponent(url.hash.slice(1))) : null;
      if (spot) {
        event.preventDefault();
        gsap.to(window, { scrollTo: { y: spot, offsetY: headerHeight() + 16, autoKill: true }, duration: prefersReducedMotion ? 0 : 0.9, ease: "power3.inOut" });
        window.history.replaceState({}, "", url.hash);
      }
      return;
    }

    event.preventDefault();
    remember(true);
    curtain.classList.remove("is-leaving");
    gsap.fromTo(curtain, { y: distance() }, {
      y: 0,
      duration: 0.5,
      ease: "power3.inOut",
      onComplete: () => window.location.assign(url.href),
    });
    window.setTimeout(() => window.location.assign(url.href), 1200); // never get stuck
  });
}

function initBackToTop(): void {
  const button = document.querySelector<HTMLButtonElement>("[data-to-top]");
  if (!button) return;

  const update = () => button.classList.toggle("is-visible", window.scrollY > 600);
  window.addEventListener("scroll", update, { passive: true });
  update();

  button.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: prefersReducedMotion ? "auto" : "smooth" });
  });
}

/** Page titles settle in after the curtain lifts. */
function initTitles(): void {
  if (prefersReducedMotion) return;
  const delay = document.documentElement.classList.contains("is-entering") ? 0.4 : 0;
  gsap.from(".page-head__title, .product__name, .confirmed__title, .sent__title", {
    y: 28,
    opacity: 0,
    duration: 0.9,
    ease: "power3.out",
    delay,
    clearProps: "opacity,transform",
  });
  gsap.from(".product__stage", { clipPath: "inset(100% 0% 0% 0%)", duration: 1.1, ease: "power3.out", delay, clearProps: "clipPath" });
}

export function initNavigation(): void {
  initPageTransitions();
  initBackToTop();
  initTitles();
}
