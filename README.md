# 📊 **Excel File Compare**

A flexible **PHP Order ID Comparison Tool** for matching Order IDs between an **Orders** export and an **Income** export (e.g. Shopee).  
Column letters and worksheets are **user-configurable** — no hard-coded Excel layouts.

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)](https://developer.mozilla.org/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)](https://developer.mozilla.org/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/docs/Web/JavaScript)
[![License: MIT](https://img.shields.io/badge/License-MIT-22C55E?style=for-the-badge)](./LICENSE)

---

## ✨ **Features**

- 📁 **Flexible uploads** — Accepts `.xlsx` and `.csv` for both Orders and Income files
- 🔤 **Choose your columns** — Pick Order ID / Order Status by column letter (`A`, `B`, `D`…) every time you upload
- 📑 **Sheet picker** — Select the correct Income worksheet (e.g. `Service Fee Details`)
- 🧭 **Smart defaults** — Auto-detects common headers and preferred Shopee sheets
- 🔴 **MISSING highlight** — Unmatched Order IDs show as **MISSING** with a red background in the Excel export
- 📥 **Downloadable result** — 3-column workbook: Orders ID · Matching Income ID · Order Status
- 🛡️ **Safer uploads** — Temporary upload/output folders are blocked from direct web access

---

## 🏗️ **Tech Stack**

| **Category** | **Technology** |
|---|---|
| 🖥️ **Frontend** | HTML5, CSS3, Vanilla JavaScript |
| 🔙 **Backend** | PHP 8 (no Composer required) |
| 📗 **Excel I/O** | Native ZipArchive + XMLReader / lightweight XLSX writer |
| 🗂️ **Formats** | `.xlsx`, `.csv` |
| 🌐 **Server** | Apache / XAMPP (or any PHP-enabled web server) |

---

## 🖼️ **Project Screenshots**

### 🏠 Home & How-to Guide
<img src="docs/screenshots/screenshot-01-home.png" alt="Home screen" width="100%" />

### ⚙️ Upload & Column Mapping
<img src="docs/screenshots/screenshot-02-configure.png" alt="Configure columns" width="100%" />

### 📈 Comparison Results
<img src="docs/screenshots/screenshot-03-results.png" alt="Compare results" width="100%" />

---

## 🚀 **Getting Started**

### ✅ Requirements
- PHP **8.0+** with extensions: `zip`, `xml`, `xmlreader`, `simplexml`
- Apache (XAMPP recommended on Windows)

### 📦 Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/NakiriFubuki/Excel-File-Compare.git
   ```

2. **Place it under your web root** (XAMPP example)
   ```text
   C:\xampp\htdocs\Excel-File-Compare
   ```

3. **Start Apache** in XAMPP

4. **Open the app**
   ```text
   http://localhost/Excel-File-Compare/
   ```

---

## 🧭 **How to Use**

1. 📤 **Upload Orders file** (master list) — e.g. `Order.all....xlsx`
2. 🔠 **Select columns** — Order ID + Order Status (or type letters like `A` / `B`)
3. 📤 **Upload Income file** — e.g. `Income.released....xlsx`
4. 📑 **Pick sheet + Order ID column** — recommended: `Service Fee Details`
5. ▶️ **Click Compare** and download the Excel result

> ⚠️ Don’t swap the two files. Orders go on top, Income goes below.

### 📤 Output columns

| Order ID — Orders File | Matching Order ID — Income File | Order Status |
|---|---|---|
| 100001 | 100001 | Completed |
| 100002 | **MISSING** | Completed |

---

## 📁 **Project Structure**

```text
Excel-File-Compare/
├── index.php                 # UI
├── assets/
│   ├── style.css
│   └── app.js
├── api/
│   ├── inspect.php           # Upload + inspect sheets/headers
│   ├── compare.php           # Run comparison
│   └── download.php          # Download result Excel
├── lib/
│   ├── helpers.php
│   ├── SpreadsheetReader.php
│   ├── OrderComparer.php
│   └── XlsxWriter.php
├── docs/screenshots/         # README screenshots
├── uploads/                  # Temporary uploads (blocked)
├── outputs/                  # Temporary results (blocked)
├── CONTRIBUTING.md
├── LICENSE
└── README.md
```

---

## 🤝 **Contributing**

✨ Feel free to explore, contribute, and enhance the project! 🚀

💡 Please read **[CONTRIBUTING.md](./CONTRIBUTING.md)** before opening a pull request.

⭐ If you find this project helpful, don’t forget to **star** the repository! 🌟

---

## 📄 **License**

This project is licensed under the **MIT License** — see the [LICENSE](./LICENSE) file for details.
