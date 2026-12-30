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

/* Kode QR digambar oleh /js/qr.js (dipakai bersama halaman 2FA, undangan admin, dan undangan publik). */

/* Menu tarik-turun (.menu): satu terbuka sekali; tutup saat klik di luar, Esc, atau memilih item. */
(function () {
  "use strict";
  var menus = function () { return Array.prototype.slice.call(document.querySelectorAll("details.menu")); };
  document.addEventListener("toggle", function (e) {
    if (!e.target.matches || !e.target.matches("details.menu") || !e.target.open) { return; }
    menus().forEach(function (m) { if (m !== e.target) { m.open = false; } });
  }, true);
  document.addEventListener("click", function (e) {
    menus().forEach(function (m) { if (m.open && !m.contains(e.target)) { m.open = false; } });
  });
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") { return; }
    menus().forEach(function (m) { if (m.open) { m.open = false; var s = m.querySelector("summary"); if (s) { s.focus(); } } });
  });
})();

/* Menu aksi baris (.menu--float): ditempatkan dengan posisi tetap agar tidak terpotong tabel/kartu bergulir. */
(function () {
  "use strict";
  function place(m) {
    var s = m.querySelector("summary"), l = m.querySelector(".menu__list");
    if (!s || !l) { return; }
    l.style.position = "fixed"; l.style.visibility = "hidden"; l.style.left = "0px"; l.style.top = "0px"; l.style.right = "auto";
    var r = s.getBoundingClientRect(), w = l.offsetWidth, h = l.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
    var left = Math.max(8, Math.min(r.right - w, vw - w - 8));
    var top = r.bottom + 6;
    if (top + h > vh - 8 && r.top - 6 - h > 8) { top = r.top - 6 - h; }
    l.style.left = left + "px"; l.style.top = top + "px"; l.style.visibility = "";
  }
  document.addEventListener("toggle", function (e) {
    var m = e.target;
    if (m && m.matches && m.matches("details.menu--float") && m.open) { place(m); }
  }, true);
  var closeFloat = function () {
    Array.prototype.slice.call(document.querySelectorAll("details.menu--float[open]")).forEach(function (m) { m.open = false; });
  };
  window.addEventListener("scroll", closeFloat, { passive: true, capture: true });
  window.addEventListener("resize", closeFloat);
})();

/* Pindah tab/halaman pada daftar yang sama: pertahankan posisi gulir agar tidak melompat ke atas. */
(function () {
  "use strict";
  var KEY = "adm.keepscroll";
  try {
    var saved = JSON.parse(window.sessionStorage.getItem(KEY) || "null");
    if (saved && saved.path === window.location.pathname && typeof saved.y === "number") {
      window.sessionStorage.removeItem(KEY);
      window.scrollTo(0, saved.y);
    }
  } catch (err) { /* sessionStorage tidak tersedia: abaikan */ }
  document.addEventListener("click", function (e) {
    var a = e.target && e.target.closest ? e.target.closest("a[data-keepscroll]") : null;
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
    try {
      var u = new URL(a.href, window.location.href);
      if (u.pathname === window.location.pathname) {
        window.sessionStorage.setItem(KEY, JSON.stringify({ path: u.pathname, y: window.scrollY }));
      }
    } catch (err) { /* abaikan */ }
  });
})();
