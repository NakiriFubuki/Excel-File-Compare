# 📊 **Excel File Compare**

A flexible **PHP Order ID Comparison Tool** for matching Order IDs between an **Orders** export and an **Income** export (e.g. Shopee).  
Column letters and worksheets are **user-configurable** — no hard-coded Excel layouts.

✨ Feel free to explore, contribute, and enhance the project! 🚀

---

## 🎬 **Project Demo Video**

📺 Watch the full demo (upload files, map columns, compare & download):

👉 **[Watch on Google Drive](https://drive.google.com/file/d/1fV6taeau5zhm1wTwwKfXfkrSRYSG7fTd/view?usp=sharing)**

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
| --- | --- |
| 🖥️ **Frontend** | HTML5, CSS3, Vanilla JavaScript |
| 🔙 **Backend** | PHP 8 (no Composer required) |
| 📗 **Excel I/O** | Native ZipArchive + XMLReader / lightweight XLSX writer |
| 🗂️ **Formats** | `.xlsx`, `.csv` |
| 🌐 **Server** | Apache / XAMPP (or any PHP-enabled web server) |

---

## 🖼️ **Project Screenshots**

<p align="center">
  <img src="docs/screenshots/01-home.png" alt="Home & How-to Guide" width="90%" />
  <br/>
  <em>🏠 Home — how-to guide and Orders upload</em>
</p>

<table>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/02-configure.png" alt="Upload & Column Mapping" width="100%" /><br/>
      <strong>⚙️ Configure</strong><br/>
      <sub>Pick sheets and column letters</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/03-results.png" alt="Comparison Results" width="100%" /><br/>
      <strong>📈 Results</strong><br/>
      <sub>Matched / MISSING preview + Excel download</sub>
    </td>
  </tr>
</table>

---

## 📋 **Requirements**

- 💻 PHP **8.0+** with extensions: `zip`, `xml`, `xmlreader`, `simplexml`  
- 🌐 Apache (XAMPP recommended on Windows)  
- ⚡ Modern browser with JavaScript enabled  

---

## 🚀 **Installation**

1. 📁 Clone the repository:
   ```bash
   git clone https://github.com/NakiriFubuki/Excel-File-Compare.git
   ```
2. 📦 Place the project in your web root, for example:
   ```text
   C:\xampp\htdocs\Excel-File-Compare
   ```
3. ▶️ Start **Apache** in XAMPP.
4. 🔑 Open the app:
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

### 📤 **Output columns**

| Order ID — Orders File | Matching Order ID — Income File | Order Status |
| --- | --- | --- |
| 100001 | 100001 | Completed |
| 100002 | **MISSING** | Completed |

---

## 📁 **Folder Structure**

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
├── docs/
│   └── screenshots/          # README screenshots
├── uploads/                  # Temporary uploads (blocked)
├── outputs/                  # Temporary results (blocked)
├── CONTRIBUTING.md
├── LICENSE
└── README.md
```

---

## 🤝 **Contributing**

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request.

💡 To contribute, check the guidelines and open a PR with a clear description of what you changed.

---

## 📝 **License**

This project is licensed under the [MIT License](LICENSE).

---

⭐ If you find this project helpful, don't forget to **star** the repository! 🌟

Happy coding! 💻🎉
