/*
 * Efek kedalaman: kemiringan 3D halus pada kartu saat kursor di atasnya (hanya perangkat dengan mouse,
 * dan hanya bila "kurangi gerakan" tidak aktif). Satu pendengar per kartu, diperbarui lewat requestAnimationFrame.
 */
(function () {
  "use strict";
  if (!window.matchMedia("(hover: hover) and (pointer: fine)").matches) return;
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  var MAX = 6;
  var sel = ".tl__card, .newscard, .albumcard__img, .variant .plate, .ticket, .nextcard, .agprog, .tiers__item";
  document.querySelectorAll(sel).forEach(function (el) {
    // Elemen dengan animasi muncul memakai transform yang sama: dilewati agar tidak saling menimpa.
    if (el.hasAttribute("data-reveal") || el.closest("[data-reveal]") === el) return;
    el.classList.add("d3");
    var raf = 0, rect = null;
    var move = function (e) {
      rect = rect || el.getBoundingClientRect();
      var x = (e.clientX - rect.left) / rect.width, y = (e.clientY - rect.top) / rect.height;
      if (raf) return;
      raf = requestAnimationFrame(function () {
        raf = 0;
        el.style.setProperty("--ry", ((x - 0.5) * 2 * MAX).toFixed(2) + "deg");
        el.style.setProperty("--rx", ((0.5 - y) * 2 * MAX).toFixed(2) + "deg");
        el.style.setProperty("--gx", (x * 100).toFixed(1) + "%");
        el.style.setProperty("--gy", (y * 100).toFixed(1) + "%");
      });
    };
    el.addEventListener("pointerenter", function () { rect = el.getBoundingClientRect(); el.classList.add("is-tilting"); });
    el.addEventListener("pointermove", move);
    el.addEventListener("pointerleave", function () {
      if (raf) { cancelAnimationFrame(raf); raf = 0; }
      rect = null; el.classList.remove("is-tilting");
      el.style.setProperty("--rx", "0deg"); el.style.setProperty("--ry", "0deg");
    });
  });
})();
