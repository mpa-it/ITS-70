/* Panel admin 70th: perilaku progresif. Tanpa pustaka, tanpa inline (CSP 'self').
   Semua fitur tetap berfungsi tanpa JavaScript (tautan/formulir biasa). */
(function () {
  "use strict";
  var $ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var root = document.documentElement;
  root.classList.add("js");

  /* Jam WIB */
  var t = document.querySelector("[data-clock-time]"), d = document.querySelector("[data-clock-date]");
  if (t && window.Intl) {
    var ft = new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", hour: "2-digit", minute: "2-digit", hour12: false });
    var fd = new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", weekday: "short", day: "numeric", month: "short", year: "numeric" });
    var tick = function () { var n = new Date(); t.textContent = ft.format(n).replace(".", ":"); if (d) d.textContent = fd.format(n); };
    tick(); setInterval(tick, 15000);
  }

  /* Sidebar: ciutkan (desktop, diingat) dan laci (mobile) */
  var KEY = "adm-collapsed", body = document.body;
  var col = document.querySelector("[data-collapse]");
  try { if (localStorage.getItem(KEY) === "1") body.classList.add("is-collapsed"); } catch (e) { /* abaikan */ }
  if (col) {
    col.setAttribute("aria-pressed", String(body.classList.contains("is-collapsed")));
    col.addEventListener("click", function () {
      var on = body.classList.toggle("is-collapsed");
      col.setAttribute("aria-pressed", String(on));
      try { localStorage.setItem(KEY, on ? "1" : "0"); } catch (e) { /* abaikan */ }
    });
  }
  var drawer = document.querySelector("[data-drawer]"), scrim = document.querySelector("[data-scrim]");
  var setDrawer = function (open) {
    body.classList.toggle("drawer-open", open);
    if (drawer) drawer.setAttribute("aria-expanded", String(open));
    if (scrim) scrim.hidden = !open;
  };
  if (drawer) drawer.addEventListener("click", function () { setDrawer(!body.classList.contains("drawer-open")); });
  if (scrim) scrim.addEventListener("click", function () { setDrawer(false); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape" && body.classList.contains("drawer-open")) { setDrawer(false); if (drawer) drawer.focus(); } });

  /* Menu pengguna: tutup saat klik di luar */
  var menu = document.querySelector(".adm-user");
  document.addEventListener("click", function (e) { if (menu && menu.open && !menu.contains(e.target)) menu.open = false; });

  /* Konfirmasi untuk aksi berisiko: <form data-confirm="..."> */
  var dlg = document.getElementById("dlg-confirm");
  $("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (f.dataset.confirmed === "1" || !dlg || typeof dlg.showModal !== "function") return;
      e.preventDefault();
      dlg.querySelector("[data-confirm-text]").textContent = f.getAttribute("data-confirm");
      dlg.returnValue = "";
      dlg.showModal();
      dlg.addEventListener("close", function once() {
        dlg.removeEventListener("close", once);
        if (dlg.returnValue === "ok") { f.dataset.confirmed = "1"; f.requestSubmit ? f.requestSubmit() : f.submit(); }
      });
    });
  });

  /* Pilihan yang langsung menyimpan (mis. status): tombol simpan disembunyikan bila JS aktif */
  $("[data-autosubmit]").forEach(function (sel) {
    sel.addEventListener("change", function () { if (sel.form) sel.form.submit(); });
  });

  /* Dialog: buka dengan [data-dialog-open="id"], isi tanggal dari data-date */
  $("[data-dialog-open]").forEach(function (b) {
    b.addEventListener("click", function (e) {
      var dl = document.getElementById(b.getAttribute("data-dialog-open"));
      if (!dl || typeof dl.showModal !== "function") return;
      e.preventDefault();
      var date = b.getAttribute("data-date");
      if (date) { var inp = dl.querySelector("input[type=date]"); if (inp) inp.value = date; }
      dl.showModal();
      var first = dl.querySelector("input:not([type=hidden]):not([type=date]), select, textarea");
      if (first) first.focus();
    });
  });
  $("[data-dialog-close]").forEach(function (b) {
    b.addEventListener("click", function () { var dl = b.closest("dialog"); if (dl) dl.close(); });
  });

  /* Tombol cetak */
  $("[data-print]").forEach(function (b) { b.addEventListener("click", function () { window.print(); }); });

  /* Pesan flash: dapat ditutup */
  $(".flash").forEach(function (f) {
    var x = document.createElement("button");
    x.type = "button"; x.className = "flash__x"; x.setAttribute("aria-label", "Tutup pesan"); x.textContent = "×";
    x.addEventListener("click", function () { f.remove(); });
    f.appendChild(x);
  });
})();

/* Kode QR 2FA: dibuat di peramban dari URI otpauth (pustaka lokal qrcode-generator, MIT), tanpa layanan luar. */
(function () {
  "use strict";
  var box = document.querySelector("[data-qr]");
  if (!box || typeof window.qrcode !== "function") return;
  var q = window.qrcode(0, "M");
  q.addData(box.getAttribute("data-qr"));
  q.make();
  var n = q.getModuleCount(), m = 4, NS = "http://www.w3.org/2000/svg";
  var svg = document.createElementNS(NS, "svg");
  svg.setAttribute("viewBox", "0 0 " + (n + m * 2) + " " + (n + m * 2));
  svg.setAttribute("width", "220"); svg.setAttribute("height", "220");
  svg.setAttribute("role", "img"); svg.setAttribute("aria-label", "Kode QR untuk aplikasi autentikator");
  var bg = document.createElementNS(NS, "rect");
  bg.setAttribute("width", "100%"); bg.setAttribute("height", "100%"); bg.setAttribute("fill", "#fff");
  svg.appendChild(bg);
  var d = "";
  for (var r = 0; r < n; r++) { for (var c = 0; c < n; c++) { if (q.isDark(r, c)) d += "M" + (c + m) + " " + (r + m) + "h1v1h-1z"; } }
  var path = document.createElementNS(NS, "path");
  path.setAttribute("d", d); path.setAttribute("fill", "#012456");
  svg.appendChild(path);
  box.textContent = "";
  box.appendChild(svg);
})();
