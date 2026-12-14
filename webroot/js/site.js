/* Mockup JS - tanpa pustaka, tanpa inline script (siap CSP nonce / 'self'). */
(function () {
  "use strict";
  var root = document.documentElement;
  root.classList.add("js");

  /* Header: transparan di atas hero, solid setelah scroll */
  var header = document.querySelector(".site-header");
  if (header && !header.classList.contains("site-header--solid")) {
    var onScroll = function () { header.classList.toggle("is-solid", window.scrollY > 24); };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* Menu mobile */
  var btn = document.querySelector(".nav-toggle"), nav = document.getElementById("site-nav");
  if (btn && nav) {
    btn.addEventListener("click", function () {
      var open = nav.classList.toggle("is-open");
      btn.setAttribute("aria-expanded", String(open));
      btn.setAttribute("aria-label", open ? "Tutup menu" : "Buka menu");
      if (header) header.classList.toggle("is-solid", open || window.scrollY > 24);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && nav.classList.contains("is-open")) { btn.click(); btn.focus(); }
    });
  }

  /* Hero video: hanya dimuat bila layak. Selain itu poster saja (tanpa unduhan video). */
  var video = document.querySelector("video[data-hero]");
  if (video) {
    var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var small = window.matchMedia("(max-width: 640px)").matches;
    var c = navigator.connection || {};
    var saver = c.saveData === true || /(^|-)2g$/.test(c.effectiveType || "");
    if (!reduce && !small && !saver) {
      [["webm", "video/webm"], ["mp4", "video/mp4"]].forEach(function (t) {
        var s = document.createElement("source");
        s.src = video.getAttribute("data-src-" + t[0]); s.type = t[1];
        video.appendChild(s);
      });
      video.addEventListener("error", function () { video.remove(); }, true); // gagal -> poster tetap tampil
      video.muted = true; video.load();
      var p = video.play(); if (p && p.catch) p.catch(function () { video.remove(); });
    } else { video.remove(); }
  }

  /* Hitung mundur ke 20 Nov 2027 00.00 WIB (jam acara belum ditetapkan) */
  var cd = document.querySelector("[data-countdown]");
  if (cd) {
    var target = Date.parse(cd.getAttribute("data-countdown"));
    var els = { d: cd.querySelector("[data-d]"), h: cd.querySelector("[data-h]"), m: cd.querySelector("[data-m]"), s: cd.querySelector("[data-s]") };
    var pad = function (n) { return String(n).padStart(2, "0"); };
    var tick = function () {
      var t = Math.max(0, target - Date.now()), d = Math.floor(t / 864e5);
      els.d.textContent = d; els.h.textContent = pad(Math.floor(t / 36e5) % 24);
      els.m.textContent = pad(Math.floor(t / 6e4) % 60); els.s.textContent = pad(Math.floor(t / 1e3) % 60);
    };
    tick(); setInterval(tick, 1000);
  }

  /* HANYA UNTUK PRATINJAU MOCKUP: ?winner=1 menyalakan blok kredit pemenang (di produksi: flag admin, default mati) */
  if (/[?&]winner=1\b/.test(location.search)) {
    document.querySelectorAll(".winner-block").forEach(function (el) { el.hidden = false; });
  }
})();
