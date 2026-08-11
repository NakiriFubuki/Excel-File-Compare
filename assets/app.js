(() => {
  const state = { orders: null, income: null };
  const $ = (id) => document.getElementById(id);
  const statusEl = $("status");
  const btnCompare = $("btn-compare");
  const resultPanel = $("result-panel");

  function setStatus(msg, isError = false) {
    statusEl.textContent = msg || "";
    statusEl.classList.toggle("error", !!isError);
  }

  function normalizeLetter(value) {
    return String(value || "").trim().toUpperCase().replace(/[^A-Z]/g, "");
  }

  function looksLikeIncome(name) {
    return /income|released|结算|收入/i.test(name || "");
  }

  function looksLikeOrders(name) {
    return /order\.all|orders?\.all|^order[^a-z]|订单/i.test(name || "");
  }

  function updateSwapWarn(kind, filename) {
    if (kind === "orders") {
      $("orders-swap-warn").hidden = !looksLikeIncome(filename);
    } else {
      $("income-swap-warn").hidden = !looksLikeOrders(filename);
    }
  }

  function guessColumn(headers, patterns) {
    for (const p of patterns) {
      for (const h of headers) {
        const value = (h.value || "").toLowerCase().trim();
        if (value === p) return h.letter;
      }
    }
    for (const p of patterns) {
      for (const h of headers) {
        const value = (h.value || "").toLowerCase().trim();
        if (value.includes(p)) return h.letter;
      }
    }
    return headers[0]?.letter || "A";
  }

  function ensureColumnOption(select, letter) {
    if (Array.from(select.options).some((o) => o.value === letter)) return;
    const opt = document.createElement("option");
    opt.value = letter;
    opt.textContent = letter;
    select.appendChild(opt);
  }

  function fillColumnSelect(select, manualInput, headers, selectedLetter) {
    select.innerHTML = "";
    headers.forEach((h) => {
      const opt = document.createElement("option");
      opt.value = h.letter;
      const label = (h.value || "").trim();
      opt.textContent = label ? `${h.letter} — ${label}` : h.letter;
      if (h.letter === selectedLetter) opt.selected = true;
      select.appendChild(opt);
    });
    if (selectedLetter) {
      ensureColumnOption(select, selectedLetter);
      select.value = selectedLetter;
    }
    manualInput.value = select.value || selectedLetter || "";
  }

  function fillSheetSelect(select, sheets, current) {
    select.innerHTML = "";
    sheets.forEach((name) => {
      const opt = document.createElement("option");
      opt.value = name;
      opt.textContent = name;
      if (name === current) opt.selected = true;
      select.appendChild(opt);
    });
  }

  function bindColumnPair(selectId, manualId) {
    const select = $(selectId);
    const manual = $(manualId);
    select.addEventListener("change", () => {
      manual.value = select.value;
    });
    manual.addEventListener("input", () => {
      const letter = normalizeLetter(manual.value);
      manual.value = letter;
      if (!letter) return;
      ensureColumnOption(select, letter);
      select.value = letter;
    });
  }

  function resolvedColumn(selectId, manualId) {
    return normalizeLetter($(manualId).value) || normalizeLetter($(selectId).value);
  }

  function preferredIncomeSetup(sheets) {
    const serviceFee = sheets.find((s) => /service fee/i.test(s));
    if (serviceFee) return { sheet: serviceFee, headerRow: 2 };
    const income = sheets.find((s) => /^income$/i.test(s));
    if (income) return { sheet: income, headerRow: 3 };
    return { sheet: sheets[0] || "Sheet1", headerRow: 1 };
  }

  function updateCompareEnabled() {
    btnCompare.disabled = !(state.orders && state.income);
  }

  async function inspectFile(kind, file, sheet = null, headerRow = null, autoPrefer = true) {
    const form = new FormData();
    form.append("file", file);
    if (sheet) form.append("sheet", sheet);
    form.append("header_row", String(headerRow ?? 1));

    setStatus(kind === "orders" ? "正在读取订单表…" : "正在读取收入表…");
    const res = await fetch("api/inspect.php", { method: "POST", body: form });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || "读取失败");

    state[kind] = {
      file,
      token: data.token,
      stored_name: data.stored_name,
      original_name: data.file_name || data.original_name,
      sheets: data.sheets,
      sheet: data.sheet,
      header_row: data.header_row,
      headers: data.headers,
    };

    updateSwapWarn(kind, state[kind].original_name);

    if (kind === "orders") {
      $("orders-file-name").textContent = "已选：" + state[kind].original_name;
      $("orders-fields").hidden = false;
      fillSheetSelect($("orders-sheet"), data.sheets, data.sheet);
      $("orders-header-row").value = data.header_row;
      const idCol = guessColumn(data.headers, ["order id", "orderid", "order no", "order number"]);
      const statusCol = guessColumn(data.headers, ["order status", "status"]);
      fillColumnSelect($("orders-id-col"), $("orders-id-col-manual"), data.headers, idCol);
      fillColumnSelect($("orders-status-col"), $("orders-status-col-manual"), data.headers, statusCol);
      $("orders-hint").hidden = false;
      $("orders-hint").textContent = `已识别 ${data.headers.length} 个列名（第 ${data.header_row} 行）`;
    } else {
      $("income-file-name").textContent = "已选：" + state[kind].original_name;
      $("income-fields").hidden = false;
      fillSheetSelect($("income-sheet"), data.sheets, data.sheet);

      if (autoPrefer && !sheet) {
        const preferred = preferredIncomeSetup(data.sheets);
        if (preferred.sheet !== data.sheet || preferred.headerRow !== data.header_row) {
          return inspectFile("income", file, preferred.sheet, preferred.headerRow, false);
        }
      }

      $("income-header-row").value = data.header_row;
      const idCol = guessColumn(data.headers, ["order id", "orderid", "order no", "order number"]);
      fillColumnSelect($("income-id-col"), $("income-id-col-manual"), data.headers, idCol);
      $("income-hint").hidden = false;
      $("income-hint").textContent = `工作表「${data.sheet}」，表头第 ${data.header_row} 行，${data.headers.length} 列`;
    }

    setStatus("");
    updateCompareEnabled();
  }

  async function reinspect(kind) {
    const current = state[kind];
    if (!current?.file) return;
    const sheet = kind === "orders" ? $("orders-sheet").value : $("income-sheet").value;
    const headerRow = Number(kind === "orders" ? $("orders-header-row").value : $("income-header-row").value) || 1;
    try {
      await inspectFile(kind, current.file, sheet, headerRow, false);
    } catch (err) {
      setStatus(err.message || String(err), true);
    }
  }

  function bindDrop(inputId) {
    const input = $(inputId);
    const drop = document.querySelector(`[data-for="${inputId}"]`);
    if (!drop) return;
    drop.addEventListener("click", () => input.click());
    drop.addEventListener("dragover", (e) => {
      e.preventDefault();
      drop.classList.add("dragover");
    });
    drop.addEventListener("dragleave", () => drop.classList.remove("dragover"));
    drop.addEventListener("drop", (e) => {
      e.preventDefault();
      drop.classList.remove("dragover");
      if (!e.dataTransfer.files?.[0]) return;
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event("change"));
    });
  }

  $("orders-file").addEventListener("change", async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
      await inspectFile("orders", file, null, 1);
    } catch (err) {
      setStatus(err.message || String(err), true);
    }
  });

  $("income-file").addEventListener("change", async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
      await inspectFile("income", file, null, 1, true);
    } catch (err) {
      setStatus(err.message || String(err), true);
    }
  });

  ["orders-sheet", "orders-header-row"].forEach((id) => $(id).addEventListener("change", () => reinspect("orders")));
  ["income-sheet", "income-header-row"].forEach((id) => $(id).addEventListener("change", () => reinspect("income")));

  bindColumnPair("orders-id-col", "orders-id-col-manual");
  bindColumnPair("orders-status-col", "orders-status-col-manual");
  bindColumnPair("income-id-col", "income-id-col-manual");
  bindDrop("orders-file");
  bindDrop("income-file");

  btnCompare.addEventListener("click", async () => {
    if (!state.orders || !state.income) return;

    const ordersIdCol = resolvedColumn("orders-id-col", "orders-id-col-manual");
    const ordersStatusCol = resolvedColumn("orders-status-col", "orders-status-col-manual");
    const incomeIdCol = resolvedColumn("income-id-col", "income-id-col-manual");
    if (!ordersIdCol || !ordersStatusCol || !incomeIdCol) {
      setStatus("请选择 Order ID / 订单状态所在的列（例如 A、B）。", true);
      return;
    }

    const form = new FormData();
    form.append("orders_token", state.orders.token);
    form.append("income_token", state.income.token);
    form.append("orders_sheet", $("orders-sheet").value);
    form.append("orders_id_col", ordersIdCol);
    form.append("orders_status_col", ordersStatusCol);
    form.append("orders_header_row", $("orders-header-row").value);
    form.append("income_sheet", $("income-sheet").value);
    form.append("income_id_col", incomeIdCol);
    form.append("income_header_row", $("income-header-row").value);

    btnCompare.disabled = true;
    setStatus("正在比对… 收入表较大时可能需要约 1 分钟。");
    resultPanel.hidden = true;

    try {
      const res = await fetch("api/compare.php", { method: "POST", body: form });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "比对失败");

      $("stats").innerHTML = `
        <div class="stat"><span>订单总数</span><strong>${data.total}</strong></div>
        <div class="stat matched"><span>已找到</span><strong>${data.matched}</strong></div>
        <div class="stat missing"><span>未找到</span><strong>${data.missing}</strong></div>
      `;

      const downloadUrl = data.download_url || data.download || ("api/download.php?file=" + encodeURIComponent(data.output_name));
      $("btn-download").href = downloadUrl;
      $("btn-download").download = data.output_name;

      const tbody = $("preview-table").querySelector("tbody");
      tbody.innerHTML = "";
      (data.preview || []).forEach((row) => {
        const tr = document.createElement("tr");
        const matchClass = row.match === "MISSING" ? ' class="missing"' : "";
        tr.innerHTML = `<td>${escapeHtml(row.order_id)}</td><td${matchClass}>${escapeHtml(row.match)}</td><td>${escapeHtml(row.status)}</td>`;
        tbody.appendChild(tr);
      });

      resultPanel.hidden = false;
      setStatus(`完成。找到 ${data.matched} 个，未找到 ${data.missing} 个。`);
    } catch (err) {
      setStatus(err.message || String(err), true);
    } finally {
      updateCompareEnabled();
    }
  });

  function escapeHtml(str) {
    return String(str)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;");
  }
})();
