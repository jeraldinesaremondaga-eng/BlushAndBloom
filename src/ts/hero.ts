import { gsap } from "gsap";
import { prefersReducedMotion } from "./motion";

function luminance(hex: string): number {
  const n = parseInt(hex.replace("#", ""), 16);
  const channel = (v: number) => {
    const s = v / 255;
    return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
  };
  return 0.2126 * channel((n >> 16) & 255) + 0.7152 * channel((n >> 8) & 255) + 0.0722 * channel(n & 255);
}

function readableOn(hex: string): string {
  const ink = "#2a0e22";
  const paper = "#fff5f3";
  const contrast = (a: number, b: number) => (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
  const l = luminance(hex);
  return contrast(l, luminance(ink)) >= contrast(l, luminance(paper)) ? ink : paper;
}

export function initHero(): void {
  const hero = document.querySelector<HTMLElement>("[data-hero]");
  if (!hero) return;

  // The page's one big moment: the headline rises, then the five arches grow up from the bottom edge.
  if (!prefersReducedMotion) {
    const tl = gsap.timeline({ defaults: { ease: "power3.out" } });
    tl.from(".hero__title .line > span", { yPercent: 115, duration: 1, stagger: 0.12 })
      .from(".hero__lede, .hero__cta", { opacity: 0, y: 18, duration: 0.7, stagger: 0.1 }, "-=0.55")
      .from(".shade__arch", { yPercent: 105, duration: 1.1, stagger: 0.09 }, 0.15);
  }

  // Hovering or focusing a shade tints the whole hero in that product's color.
  const shades = hero.querySelectorAll<HTMLElement>(".shade");
  const reset = () => {
    hero.style.removeProperty("--hero-bg");
    hero.style.removeProperty("--hero-fg");
  };
  shades.forEach((shade) => {
    const tint = () => {
      const tone = getComputedStyle(shade).getPropertyValue("--tone").trim();
      if (!tone) return;
      hero.style.setProperty("--hero-bg", tone);
      hero.style.setProperty("--hero-fg", readableOn(tone));
    };
    shade.addEventListener("pointerenter", tint);
    shade.addEventListener("focus", tint);
    shade.addEventListener("pointerleave", reset);
    shade.addEventListener("blur", reset);
  });
}
