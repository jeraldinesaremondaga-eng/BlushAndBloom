declare module "bootstrap/js/dist/offcanvas" {
  export default class Offcanvas {
    static getOrCreateInstance(element: Element): Offcanvas;
    show(): void;
    hide(): void;
  }
}
