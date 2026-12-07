import { toast } from "./ui";

export function initAdmin(): void {
  const root = document.querySelector<HTMLElement>("[data-admin-root]");
  const tabBar = document.querySelector<HTMLElement>("[data-admin-tabs]");
  if (!root || !tabBar) return;

  const tabs = Array.from(tabBar.querySelectorAll<HTMLButtonElement>("[data-tab]"));
  const panes = Array.from(root.querySelectorAll<HTMLElement>("[data-pane]"));

  function activateTab(name: string, updateHash = true): void {
    const valid = tabs.some((t) => t.dataset.tab === name) ? name : "overview";
    tabs.forEach((t) => {
      const active = t.dataset.tab === valid;
      t.classList.toggle("is-active", active);
      t.setAttribute("aria-selected", active ? "true" : "false");
    });
    panes.forEach((p) => {
      p.hidden = p.dataset.pane !== valid;
    });
    if (updateHash && window.location.hash !== `#${valid}`) {
      history.replaceState(null, "", `#${valid}`);
    }
  }

  tabs.forEach((tab) => {
    tab.addEventListener("click", () => activateTab(tab.dataset.tab ?? "overview"));
  });

  const initialHash = window.location.hash.replace(/^#/, "");
  if (initialHash) {
    activateTab(initialHash, false);
  }
  window.addEventListener("hashchange", () => {
    const h = window.location.hash.replace(/^#/, "");
    if (h) activateTab(h, false);
  });

  function toggleDetailRow(key: string, forceOpen?: boolean): void {
    const detail = root?.querySelector<HTMLElement>(`[data-detail-for="${key}"]`);
    const btn = root?.querySelector<HTMLButtonElement>(`[data-row-toggle="${key}"]`);
    const mainRow = root?.querySelector<HTMLElement>(`[data-row-id="${key}"]`);
    if (!detail) return;
    const willOpen = forceOpen !== undefined ? forceOpen : detail.hidden;
    detail.hidden = !willOpen;
    mainRow?.classList.toggle("is-expanded", willOpen);
    if (btn) {
      btn.setAttribute("aria-expanded", willOpen ? "true" : "false");
      if (!btn.dataset.closedLabel) btn.dataset.closedLabel = btn.textContent ?? "View";
      btn.textContent = willOpen ? "Close" : btn.dataset.closedLabel;
    }
  }

  function syncDetailVisibility(row: HTMLElement, show: boolean): void {
    row.hidden = !show;
    const key = row.dataset.rowId;
    if (!key) return;
    if (!show) {
      toggleDetailRow(key, false);
    }
  }

  const orderSearch = root.querySelector<HTMLInputElement>("[data-order-search]");
  const orderStatusBtns = Array.from(root.querySelectorAll<HTMLButtonElement>("[data-order-status]"));
  const orderPayment = root.querySelector<HTMLSelectElement>("[data-order-payment]");
  const orderRows = Array.from(root.querySelectorAll<HTMLElement>("[data-order-row]"));
  const orderEmpty = root.querySelector<HTMLElement>("[data-order-empty]");
  let activeOrderStatus = "all";

  function filterOrders(): void {
    const q = (orderSearch?.value ?? "").trim().toLowerCase();
    const pay = orderPayment?.value ?? "all";
    let visible = 0;
    for (const row of orderRows) {
      const stOk = activeOrderStatus === "all" || row.dataset.status === activeOrderStatus;
      const payOk = pay === "all" || row.dataset.payment === pay;
      const qOk = q === "" || (row.dataset.search ?? "").includes(q);
      const show = stOk && payOk && qOk;
      syncDetailVisibility(row, show);
      if (show) visible++;
    }
    if (orderEmpty) orderEmpty.hidden = visible > 0 || orderRows.length === 0;
  }

  orderSearch?.addEventListener("input", filterOrders);
  orderPayment?.addEventListener("change", filterOrders);
  orderStatusBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      activeOrderStatus = btn.dataset.orderStatus ?? "all";
      orderStatusBtns.forEach((b) => b.classList.toggle("is-active", b === btn));
      filterOrders();
    });
  });

  const custSearch = root.querySelector<HTMLInputElement>("[data-customer-search]");
  const custBtns = Array.from(root.querySelectorAll<HTMLButtonElement>("[data-customer-filter]"));
  const custRows = Array.from(root.querySelectorAll<HTMLElement>("[data-customer-row]"));
  const custEmpty = root.querySelector<HTMLElement>("[data-customer-empty]");
  let activeCustFilter = "all";

  function filterCustomers(): void {
    const q = (custSearch?.value ?? "").trim().toLowerCase();
    let visible = 0;
    for (const row of custRows) {
      const seg = row.dataset.segment ?? "";
      const segOk =
        activeCustFilter === "all" ||
        (activeCustFilter === "repeat" && seg === "repeat") ||
        (activeCustFilter === "buyers" && (seg === "buyer" || seg === "repeat")) ||
        (activeCustFilter === "leads" && seg === "lead");
      const qOk = q === "" || (row.dataset.search ?? "").includes(q);
      const show = segOk && qOk;
      syncDetailVisibility(row, show);
      if (show) visible++;
    }
    if (custEmpty) custEmpty.hidden = visible > 0 || custRows.length === 0;
  }

  custSearch?.addEventListener("input", filterCustomers);
  custBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      activeCustFilter = btn.dataset.customerFilter ?? "all";
      custBtns.forEach((b) => b.classList.toggle("is-active", b === btn));
      filterCustomers();
    });
  });

  const inboxSearch = root.querySelector<HTMLInputElement>("[data-inbox-search]");
  const inboxBtns = Array.from(root.querySelectorAll<HTMLButtonElement>("[data-inbox-status]"));
  const inboxRows = Array.from(root.querySelectorAll<HTMLElement>("[data-inbox-row]"));
  const inboxEmpty = root.querySelector<HTMLElement>("[data-inbox-empty]");
  let activeInboxStatus = "all";

  function filterInbox(): void {
    const q = (inboxSearch?.value ?? "").trim().toLowerCase();
    let visible = 0;
    for (const row of inboxRows) {
      const stOk = activeInboxStatus === "all" || row.dataset.status === activeInboxStatus;
      const qOk = q === "" || (row.dataset.search ?? "").includes(q);
      const show = stOk && qOk;
      syncDetailVisibility(row, show);
      if (show) visible++;
    }
    if (inboxEmpty) inboxEmpty.hidden = visible > 0 || inboxRows.length === 0;
  }

  inboxSearch?.addEventListener("input", filterInbox);
  inboxBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      activeInboxStatus = btn.dataset.inboxStatus ?? "all";
      inboxBtns.forEach((b) => b.classList.toggle("is-active", b === btn));
      filterInbox();
    });
  });

  const prodSearch = root.querySelector<HTMLInputElement>("[data-product-search]");
  const prodBtns = Array.from(root.querySelectorAll<HTMLButtonElement>("[data-product-group]"));
  const prodRows = Array.from(root.querySelectorAll<HTMLElement>("[data-product-row]"));
  const prodEmpty = root.querySelector<HTMLElement>("[data-product-empty]");
  let activeProdGroup = "all";

  function filterProducts(): void {
    const q = (prodSearch?.value ?? "").trim().toLowerCase();
    let visible = 0;
    for (const row of prodRows) {
      const grpOk = activeProdGroup === "all" || row.dataset.group === activeProdGroup;
      const qOk = q === "" || (row.dataset.search ?? "").includes(q);
      const show = grpOk && qOk;
      row.hidden = !show;
      if (show) visible++;
    }
    if (prodEmpty) prodEmpty.hidden = visible > 0 || prodRows.length === 0;
  }

  prodSearch?.addEventListener("input", filterProducts);
  prodBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      activeProdGroup = btn.dataset.productGroup ?? "all";
      prodBtns.forEach((b) => b.classList.toggle("is-active", b === btn));
      filterProducts();
    });
  });

  const uploadField = root.querySelector<HTMLElement>("[data-upload-field]");
  const uploadInput = uploadField?.querySelector<HTMLInputElement>("[data-upload-input]");
  const uploadPreview = uploadField?.querySelector<HTMLImageElement>("[data-upload-preview]");
  const uploadName = uploadField?.querySelector<HTMLElement>("[data-upload-name]");
  const uploadClear = uploadField?.querySelector<HTMLButtonElement>("[data-upload-clear]");
  let previewUrl = "";

  function resetUpload(): void {
    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
      previewUrl = "";
    }
    if (uploadInput) uploadInput.value = "";
    if (uploadPreview) {
      uploadPreview.src = "";
      uploadPreview.hidden = true;
    }
    if (uploadName) uploadName.textContent = "Choose image file";
    if (uploadClear) uploadClear.hidden = true;
  }

  uploadInput?.addEventListener("change", () => {
    const file = uploadInput.files?.[0];
    if (!file) {
      resetUpload();
      return;
    }
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = URL.createObjectURL(file);
    if (uploadPreview) {
      uploadPreview.src = previewUrl;
      uploadPreview.hidden = false;
    }
    if (uploadName) uploadName.textContent = file.name;
    if (uploadClear) uploadClear.hidden = false;
  });

  uploadClear?.addEventListener("click", resetUpload);

  root.addEventListener("click", (ev) => {
    const target = ev.target as HTMLElement;

    const toggleBtn = target.closest<HTMLButtonElement>("[data-row-toggle]");
    if (toggleBtn) {
      toggleDetailRow(toggleBtn.dataset.rowToggle ?? "");
      return;
    }

    const jumpTab = target.closest<HTMLElement>("[data-jump-tab]");
    if (jumpTab) {
      activateTab(jumpTab.dataset.jumpTab ?? "overview");
      return;
    }

    const jumpStatus = target.closest<HTMLElement>("[data-jump-status]");
    if (jumpStatus) {
      const st = jumpStatus.dataset.jumpStatus ?? "all";
      activateTab("orders");
      activeOrderStatus = st;
      orderStatusBtns.forEach((b) => b.classList.toggle("is-active", b.dataset.orderStatus === st));
      filterOrders();
      return;
    }

    const jumpOrder = target.closest<HTMLElement>("[data-jump-order]");
    if (jumpOrder) {
      const query = jumpOrder.dataset.jumpOrder ?? "";
      activateTab("orders");
      activeOrderStatus = "all";
      orderStatusBtns.forEach((b) => b.classList.toggle("is-active", b.dataset.orderStatus === "all"));
      if (orderSearch) orderSearch.value = query;
      filterOrders();
      return;
    }

    const copyBtn = target.closest<HTMLElement>("[data-copy]");
    if (copyBtn) {
      const text = copyBtn.dataset.copy ?? "";
      const label = copyBtn.dataset.copyLabel ?? "Copied to clipboard!";
      if (navigator.clipboard?.writeText) {
        void navigator.clipboard.writeText(text).then(() => toast(label, "success"));
      } else {
        window.prompt("Copy this link:", text);
      }
    }
  });

  root.querySelectorAll<HTMLFormElement>("[data-ticket-form]").forEach((form) => {
    const textarea = form.querySelector<HTMLTextAreaElement>("[data-reply-text]");
    const mailBtn = form.querySelector<HTMLAnchorElement>("[data-mailto-btn]");
    if (!textarea || !mailBtn) return;
    const email = form.dataset.email ?? "";
    const subject = form.dataset.subject ?? "";
    textarea.addEventListener("input", () => {
      mailBtn.href = `mailto:${encodeURIComponent(email)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(textarea.value)}`;
    });
  });
}
