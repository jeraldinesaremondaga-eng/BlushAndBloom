import "@fontsource/gloock/latin-400.css";
import "@fontsource/hanken-grotesk/latin-400.css";
import "@fontsource/hanken-grotesk/latin-600.css";
import "@fontsource/hanken-grotesk/latin-700.css";
import "../css/theme.css";

import { initAdmin } from "./admin";
import { initCart } from "./cart";
import { initCheckout } from "./checkout";
import { initCurrency } from "./currency";
import { initHero } from "./hero";
import { initNavigation } from "./navigation";
import { initShop } from "./shop";
import { initUi } from "./ui";

initNavigation();
initUi();
initCurrency();
initCart();
initHero();
initShop();
initCheckout();
initAdmin();
