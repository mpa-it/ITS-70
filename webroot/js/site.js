/* Goes to 70th - perilaku situs publik. Tanpa pustaka, tanpa inline (CSP 'self').
   Semua gerak hanya bila html.motion (pengguna tidak meminta reduced-motion). Tanpa JS/motion konten tetap utuh. */
(function () {
  "use strict";
  var root = document.documentElement, body = document.body;
  root.classList.add("js");
  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var hasIO = "IntersectionObserver" in window;
  var motion = !reduce && hasIO;
  if (motion) root.classList.add("motion");
  var $ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };

  /* ---------- Menu overlay (mobile) ---------- */
  var header = document.querySelector(".site-header");
  var btn = document.querySelector(".nav-toggle"), nav = document.getElementById("site-nav");
  var setNav = function (open) {
    body.classList.toggle("nav-open", open);
    if (btn) { btn.setAttribute("aria-expanded", String(open)); btn.setAttribute("aria-label", open ? "Tutup menu" : "Buka menu"); }
  };
  if (btn && nav) {
    btn.addEventListener("click", function () { setNav(!body.classList.contains("nav-open")); });
    nav.addEventListener("click", function (e) { if (e.target.closest("a")) setNav(false); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape" && body.classList.contains("nav-open")) { setNav(false); btn.focus(); } });
    window.matchMedia("(min-width: 1021px)").addEventListener("change", function () { setNav(false); });
  }

  /* ---------- Hero video: hanya dimuat bila layak (poster saja untuk lainnya) ---------- */
  var video = document.querySelector("video[data-hero]");
  if (video) {
    var small = window.matchMedia("(max-width: 640px)").matches;
    var c = navigator.connection || {};
    var saver = c.saveData === true || /(^|-)2g$/.test(c.effectiveType || "");
    if (!reduce && !small && !saver) {
      [["webm", "video/webm"], ["mp4", "video/mp4"]].forEach(function (t) {
        var s = document.createElement("source");
        s.src = video.getAttribute("data-src-" + t[0]); s.type = t[1]; video.appendChild(s);
      });
      video.addEventListener("error", function () { video.remove(); }, true);
      video.muted = true; video.load();
      var p = video.play(); if (p && p.catch) p.catch(function () { video.remove(); });
    } else { video.remove(); }
  }

  /* ---------- Hitung mundur ke 20 Nov 2027 00.00 WIB (jam acara belum ditetapkan) ---------- */
  var cdReady = false;
  var pad = function (n) { return String(n).padStart(2, "0"); };
  $("[data-countdown]").forEach(function (cd) {
    var target = Date.parse(cd.getAttribute("data-countdown"));
    if (isNaN(target)) return;
    var els = { d: cd.querySelector("[data-d]"), h: cd.querySelector("[data-h]"), m: cd.querySelector("[data-m]"), s: cd.querySelector("[data-s]") };
    var set = function (el, v) { if (!el) return; if (el.textContent !== v) { el.textContent = v; if (cdReady && motion && el.classList.contains("countdown__num")) { el.classList.remove("roll"); void el.offsetWidth; el.classList.add("roll"); } } };
    var tick = function () {
      var t = Math.max(0, target - Date.now());
      set(els.d, String(Math.floor(t / 864e5))); set(els.h, pad(Math.floor(t / 36e5) % 24));
      set(els.m, pad(Math.floor(t / 6e4) % 60)); set(els.s, pad(Math.floor(t / 1e3) % 60));
    };
    tick(); setInterval(tick, 1000);
  });
  cdReady = true;

  /* ---------- Angka naik (count-up) ---------- */
  var countUp = function (el) {
    var end = parseInt(el.getAttribute("data-count"), 10), t0 = null, dur = 1800;
    var step = function (ts) {
      if (t0 === null) t0 = ts;
      var k = clamp((ts - t0) / dur, 0, 1), e = k === 1 ? 1 : 1 - Math.pow(2, -10 * k);
      el.textContent = String(Math.round(end * e));
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  /* ---------- Header + progres scroll + paralaks + kata-kata manifesto (satu loop rAF) ---------- */
  var bar = document.querySelector(".progress");
  var par = [], parVisible = new Set(), words = [], wordBox = null;
  var vh = window.innerHeight;
  var frame = false;
  var update = function () {
    frame = false;
    var y = window.scrollY || 0;
    if (header) header.classList.toggle("is-solid", y > 24);
    if (bar) { var max = document.documentElement.scrollHeight - vh; bar.style.setProperty("--prog", max > 0 ? (y / max).toFixed(4) : "0"); }
    if (motion) {
      parVisible.forEach(function (el) {
        var r = el.getBoundingClientRect(), speed = parseFloat(el.getAttribute("data-parallax")) || 0;
        el.style.transform = "translate3d(0," + ((r.top + r.height / 2 - vh / 2) * -speed).toFixed(1) + "px,0)";
      });
      if (wordBox && words.length) {
        var wr = wordBox.getBoundingClientRect();
        var prog = clamp((vh * 0.82 - wr.top) / (wr.height + vh * 0.28), 0, 1), lit = Math.round(prog * words.length);
        for (var i = 0; i < words.length; i++) words[i].classList.toggle("lit", i < lit);
      }
    }
  };
  var request = function () { if (!frame) { frame = true; requestAnimationFrame(update); } };
  window.addEventListener("scroll", request, { passive: true });
  window.addEventListener("resize", function () { vh = window.innerHeight; request(); });

  if (motion) {
    /* Paralaks: hanya elemen yang sedang terlihat dihitung ulang */
    par = $("[data-parallax]");
    var po = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) parVisible.add(e.target); else parVisible.delete(e.target); });
      request();
    }, { rootMargin: "20% 0px 20% 0px" });
    par.forEach(function (el) { po.observe(el); });

    /* Pecah judul per kata (label ARIA tetap utuh) */
    var splitInto = function (node, ctx) {
      Array.prototype.slice.call(node.childNodes).forEach(function (ch) {
        if (ch.nodeType === 3) {
          var frag = document.createDocumentFragment();
          ch.nodeValue.split(/(\s+)/).forEach(function (part) {
            if (part === "") return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(" ")); return; }
            var w = document.createElement("span"), inner = document.createElement("span");
            w.className = "w"; w.setAttribute("aria-hidden", "true"); inner.textContent = part;
            inner.style.setProperty("--i", String(ctx.i++)); w.appendChild(inner); frag.appendChild(w);
          });
          node.replaceChild(frag, ch);
        } else if (ch.nodeType === 1 && ch.nodeName !== "BR") { splitInto(ch, ctx); }
      });
    };
    $("[data-split]").forEach(function (h) {
      h.setAttribute("aria-label", h.textContent.replace(/\s+/g, " ").trim());
      splitInto(h, { i: 0 }); h.classList.add("split");
    });

    /* Manifesto: kata menyala mengikuti scroll */
    wordBox = document.querySelector("[data-words]");
    if (wordBox) {
      var txt = wordBox.textContent.replace(/\s+/g, " ").trim();
      wordBox.textContent = "";
      txt.split(" ").forEach(function (w, i, a) {
        var s = document.createElement("span"); s.className = "sw"; s.textContent = w;
        wordBox.appendChild(s); if (i < a.length - 1) wordBox.appendChild(document.createTextNode(" "));
      });
      words = $(".sw", wordBox);
    }

    /* Stagger otomatis untuk grup */
    $("[data-stagger]").forEach(function (g) {
      $("[data-reveal]", g).forEach(function (el, i) { el.style.setProperty("--d", String(i * 90)); });
    });

    /* Reveal saat masuk layar */
    var ro = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting || e.boundingClientRect.top < 0) {
          var t = e.target.__mask || e.target;
          t.classList.add("is-in");
          if (t.hasAttribute("data-count")) countUp(t);
          ro.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -6% 0px" });
    $("[data-count]").forEach(function (el) { el.textContent = "0"; });
    $("[data-reveal], .split, .span-graphic, .hero__span, [data-count]").forEach(function (el) {
      /* clip-path menyembunyikan target dari IntersectionObserver: amati induknya */
      if (el.getAttribute("data-reveal") === "mask" && el.parentElement) { el.parentElement.__mask = el; ro.observe(el.parentElement); }
      else ro.observe(el);
    });

    /* Jembatan agenda: urutan kemunculan simpul */
    $(".span-graphic").forEach(function (svg) {
      ["node", "hanger"].forEach(function (k) { $("." + k, svg).forEach(function (el, i) { el.style.setProperty("--i", String(i)); }); });
      $(".lbl", svg).forEach(function (el, i) { el.style.setProperty("--i", String(Math.floor(i / 2))); });
    });

    /* Kemiringan 3D halus pada logo hero (pointer halus saja) */
    var logo = document.querySelector(".hero__logo");
    if (logo && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
      var inner = logo.querySelector(".hero__logo-in");
      document.querySelector(".hero").addEventListener("pointermove", function (e) {
        var r = logo.getBoundingClientRect();
        var x = clamp((e.clientX - (r.left + r.width / 2)) / r.width, -1, 1), yy = clamp((e.clientY - (r.top + r.height / 2)) / r.height, -1, 1);
        inner.style.setProperty("--ry", (x * 7).toFixed(2) + "deg"); inner.style.setProperty("--rx", (-yy * 7).toFixed(2) + "deg");
      });
      document.querySelector(".hero").addEventListener("pointerleave", function () { inner.style.setProperty("--ry", "0deg"); inner.style.setProperty("--rx", "0deg"); });
    }
  } else if (!hasIO) {
    root.classList.add("reveal-all");
  }
  update();
})();

/* Galeri: penampil foto (lightbox) progresif; tanpa JS tautan membuka berkas foto besar. */
(function () {
  "use strict";
  var grid = document.querySelector("[data-lightbox]"), dlg = document.getElementById("lightbox");
  if (!grid || !dlg || typeof dlg.showModal !== "function") return;
  var links = Array.prototype.slice.call(grid.querySelectorAll("a[data-index]"));
  var img = dlg.querySelector("[data-lb-img]"), cap = dlg.querySelector("[data-lb-cap]"), cnt = dlg.querySelector("[data-lb-count]");
  var cur = 0, opener = null;
  var show = function (i) {
    cur = (i + links.length) % links.length;
    var a = links[cur], thumb = a.querySelector("img");
    img.src = a.getAttribute("href");
    img.alt = thumb ? thumb.alt : "";
    cap.textContent = a.getAttribute("data-caption") || "";
    cnt.textContent = (cur + 1) + " / " + links.length;
  };
  links.forEach(function (a, i) {
    a.addEventListener("click", function (e) { e.preventDefault(); opener = a; show(i); dlg.showModal(); });
  });
  dlg.querySelector("[data-lb-close]").addEventListener("click", function () { dlg.close(); });
  dlg.querySelector("[data-lb-prev]").addEventListener("click", function () { show(cur - 1); });
  dlg.querySelector("[data-lb-next]").addEventListener("click", function () { show(cur + 1); });
  dlg.addEventListener("keydown", function (e) { if (e.key === "ArrowLeft") show(cur - 1); if (e.key === "ArrowRight") show(cur + 1); });
  dlg.addEventListener("click", function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener("close", function () { img.removeAttribute("src"); if (opener) opener.focus(); });
  var x0 = null;
  dlg.addEventListener("touchstart", function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  dlg.addEventListener("touchend", function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 50) show(cur + (dx < 0 ? 1 : -1)); x0 = null; });
})();
