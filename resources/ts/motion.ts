import { gsap } from "gsap";
import { Flip } from "gsap/Flip";
import { ScrollToPlugin } from "gsap/ScrollToPlugin";

gsap.registerPlugin(Flip, ScrollToPlugin);

export const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

export const headerHeight = () => document.querySelector<HTMLElement>(".site-header")?.offsetHeight ?? 68;
