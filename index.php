<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>订单比对工具 · Excel File Compare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Noto+Sans+SC:wght@400;500;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="ambient" aria-hidden="true">
    <span class="orb orb-a"></span>
    <span class="orb orb-b"></span>
    <span class="orb orb-c"></span>
    <span class="grid-fade"></span>
  </div>

  <div class="page">
    <header class="hero">
      <p class="brand">订单比对</p>
      <h1>Excel File Compare</h1>
      <p class="lede">把「订单表」和「收入表」里的 Order ID 对一下，找出收入表里没有的订单。列位置可自选，不用改代码。</p>
    </header>

    <section class="guide panel">
      <h2>怎么用（4 步）</h2>
      <ol class="guide-steps">
        <li>
          <strong>第 1 步：上传订单表</strong>
          <span>选 Shopee 导出的 <em>Order.all....xlsx</em>（文件名通常带 Order）</span>
        </li>
        <li>
          <strong>第 2 步：选订单表的列</strong>
          <span>Order ID 选「Order ID」那一列；订单状态选「Order Status」那一列</span>
        </li>
        <li>
          <strong>第 3 步：上传收入表</strong>
          <span>选 <em>Income.released....xlsx</em>，工作表选 <em>Service Fee Details</em></span>
        </li>
        <li>
          <strong>第 4 步：点「开始比对」</strong>
          <span>下载结果：能对上显示 Order ID；对不上显示红色 <em>MISSING</em></span>
        </li>
      </ol>
      <p class="guide-warn">注意：上面上传「订单表」，下面上传「收入表」，不要传反。</p>
    </section>

    <main class="workflow">
      <section class="panel" id="orders-panel">
        <div class="panel-head">
          <span class="step">1</span>
          <div>
            <h2>上传订单表（Orders）</h2>
            <p>主名单。系统会拿这里的每一个 Order ID，去收入表里找有没有。</p>
          </div>
        </div>

        <label class="file-drop" data-for="orders-file">
          <input type="file" id="orders-file" accept=".xlsx,.csv" hidden>
          <span class="file-drop-label">点这里选择订单表 Order.all....xlsx</span>
          <span class="file-drop-sub">也支持拖放 · .xlsx / .csv</span>
          <span class="file-name" id="orders-file-name"></span>
        </label>
        <p class="swap-warn" id="orders-swap-warn" hidden>这个文件名像是「收入表」。订单表一般叫 Order.all....xlsx，请换一个文件。</p>

        <div class="grid-fields" id="orders-fields" hidden>
          <label>
            <span class="field-title">Order ID 在哪一列？</span>
            <span class="field-help">选表头叫 Order ID 的那一列（常见是 A）</span>
            <div class="col-pick">
              <select id="orders-id-col"></select>
              <input type="text" id="orders-id-col-manual" class="col-manual" maxlength="3" placeholder="A" title="也可直接输入列字母" autocomplete="off" spellcheck="false">
            </div>
          </label>
          <label>
            <span class="field-title">订单状态在哪一列？</span>
            <span class="field-help">选表头叫 Order Status 的那一列（常见是 B）</span>
            <div class="col-pick">
              <select id="orders-status-col"></select>
              <input type="text" id="orders-status-col-manual" class="col-manual" maxlength="3" placeholder="B" title="也可直接输入列字母" autocomplete="off" spellcheck="false">
            </div>
          </label>

          <details class="advanced span-2">
            <summary>高级选项（一般不用改）</summary>
            <div class="advanced-grid">
              <label>
                <span class="field-title">工作表 Sheet</span>
                <span class="field-help">Excel 底部的页签名</span>
                <select id="orders-sheet"></select>
              </label>
              <label>
                <span class="field-title">表头在第几行</span>
                <span class="field-help">列名所在的行号，订单表通常是 1</span>
                <input type="number" id="orders-header-row" min="1" value="1">
              </label>
            </div>
          </details>
        </div>
        <div class="hint" id="orders-hint" hidden></div>
      </section>

      <section class="panel" id="income-panel">
        <div class="panel-head">
          <span class="step">2</span>
          <div>
            <h2>上传收入表（Income）</h2>
            <p>用来核对的表。请选含 Order ID 的工作表（推荐 Service Fee Details）。</p>
          </div>
        </div>

        <label class="file-drop" data-for="income-file">
          <input type="file" id="income-file" accept=".xlsx,.csv" hidden>
          <span class="file-drop-label">点这里选择收入表 Income.released....xlsx</span>
          <span class="file-drop-sub">也支持拖放 · .xlsx / .csv</span>
          <span class="file-name" id="income-file-name"></span>
        </label>
        <p class="swap-warn" id="income-swap-warn" hidden>这个文件名像是「订单表」。收入表一般叫 Income.released....xlsx，请换一个文件。</p>

        <div class="grid-fields" id="income-fields" hidden>
          <label>
            <span class="field-title">用哪个工作表？</span>
            <span class="field-help">推荐选 Service Fee Details（服务费明细）</span>
            <select id="income-sheet"></select>
          </label>
          <label>
            <span class="field-title">Order ID 在哪一列？</span>
            <span class="field-help">选表头叫 Order ID 的那一列（常见是 B）</span>
            <div class="col-pick">
              <select id="income-id-col"></select>
              <input type="text" id="income-id-col-manual" class="col-manual" maxlength="3" placeholder="B" title="也可直接输入列字母" autocomplete="off" spellcheck="false">
            </div>
          </label>

          <details class="advanced span-2">
            <summary>高级选项（一般不用改）</summary>
            <div class="advanced-grid">
              <label>
                <span class="field-title">表头在第几行</span>
                <span class="field-help">Service Fee Details 通常是第 2 行；Income 工作表通常是第 3 行</span>
                <input type="number" id="income-header-row" min="1" value="1">
              </label>
            </div>
          </details>
        </div>
        <div class="hint" id="income-hint" hidden></div>
      </section>

      <section class="panel action-panel">
        <div class="panel-head">
          <span class="step">3</span>
          <div>
            <h2>开始比对</h2>
            <p>以订单表为主。收入表找不到的订单会标成红色 MISSING。</p>
          </div>
        </div>
        <button type="button" class="btn-primary" id="btn-compare" disabled>开始比对 Order ID</button>
        <p class="status" id="status" role="status"></p>
      </section>

      <section class="panel result-panel" id="result-panel" hidden>
        <div class="stats" id="stats"></div>
        <div class="result-actions">
          <a class="btn-primary" id="btn-download" href="#">下载结果 Excel</a>
        </div>
        <div class="table-wrap">
          <table id="preview-table">
            <thead>
              <tr>
                <th>订单表 Order ID</th>
                <th>收入表是否找到</th>
                <th>订单状态</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </section>
    </main>

    <footer class="foot">
      支持 <code>.xlsx</code> / <code>.csv</code>。结果三列：订单 Order ID、收入是否匹配、订单状态。
    </footer>
  </div>
  <script src="assets/app.js"></script>
</body>
</html>
