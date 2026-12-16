/*
 * Gambar kode QR di peramban (pustaka lokal qrcode-generator, MIT), tanpa layanan luar.
 * <div data-qr="ISI" data-qr-label="..." data-qr-size="220"></div>
 * <button data-qr-download="nama-berkas.png" data-qr-for="#id-kotak">  -> unduh PNG (latar putih, siap cetak)
 */
(function () {
  "use strict";
  if (typeof window.qrcode !== "function") return;
  var NS = "http://www.w3.org/2000/svg";
  var make = function (text) { var q = window.qrcode(0, "M"); q.addData(text); q.make(); return q; };
  document.querySelectorAll("[data-qr]").forEach(function (box) {
    var q = make(box.getAttribute("data-qr")), n = q.getModuleCount(), m = 4, size = box.getAttribute("data-qr-size") || "220";
    var svg = document.createElementNS(NS, "svg");
    svg.setAttribute("viewBox", "0 0 " + (n + m * 2) + " " + (n + m * 2));
    svg.setAttribute("width", size); svg.setAttribute("height", size);
    svg.setAttribute("role", "img"); svg.setAttribute("aria-label", box.getAttribute("data-qr-label") || "Kode QR");
    svg.setAttribute("shape-rendering", "crispEdges");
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
  });
  document.querySelectorAll("[data-qr-download]").forEach(function (btn) {
    var box = document.querySelector(btn.getAttribute("data-qr-for"));
    if (!box) { btn.hidden = true; return; }
    btn.hidden = false;
    btn.addEventListener("click", function () {
      var q = make(box.getAttribute("data-qr")), n = q.getModuleCount(), m = 4, s = 12, px = (n + m * 2) * s;
      var cv = document.createElement("canvas"); cv.width = px; cv.height = px;
      var cx = cv.getContext("2d"); cx.fillStyle = "#fff"; cx.fillRect(0, 0, px, px); cx.fillStyle = "#012456";
      for (var r = 0; r < n; r++) { for (var c = 0; c < n; c++) { if (q.isDark(r, c)) cx.fillRect((c + m) * s, (r + m) * s, s, s); } }
      var a = document.createElement("a"); a.download = btn.getAttribute("data-qr-download") || "qr.png"; a.href = cv.toDataURL("image/png");
      document.body.appendChild(a); a.click(); a.remove();
    });
  });
})();
