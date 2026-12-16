/*
 * Pemindai QR Civil Bukber (petugas di pintu masuk).
 * - Kamera belakang; dekode dengan BarcodeDetector bila tersedia (cepat), selain itu jsQR (pustaka lokal, Apache-2.0).
 * - Setiap pindaian memakai request_id unik: tombol "Coba lagi" setelah sinyal putus mengirim id yang sama,
 *   sehingga server tidak pernah menghitung dua kali. Validasi kuota sepenuhnya di server (atomik).
 * - QR yang sama diabaikan beberapa detik agar tidak terkirim berulang saat kamera masih mengarah ke QR itu.
 */
(function () {
  "use strict";
  var root = document.querySelector("[data-scan]");
  if (!root) return;
  var $ = function (s) { return root.querySelector(s); };
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || "";
  var video = $("[data-video]"), canvas = $("[data-canvas]"), ctx = canvas.getContext("2d", { willReadFrequently: true });
  var resultBox = $("[data-result]"), statusEl = $("[data-status]");
  var detector = null, stream = null, running = false, busy = false, facing = "environment";
  var lastText = "", lastAt = 0, current = null, pending = null;

  /* ---------- Perangkat (nama gerbang/meja, disimpan di ponsel) ---------- */
  var devKey = "bukber.device";
  var device = localStorage.getItem(devKey) || "";
  var showDevice = function () { $("[data-device]").textContent = device || "belum diberi nama"; };
  showDevice();
  $("[data-device-edit]").addEventListener("click", function () {
    var v = window.prompt("Nama perangkat/gerbang (mis. Gerbang A, Meja 2):", device);
    if (v !== null) { device = v.trim().slice(0, 40); localStorage.setItem(devKey, device); showDevice(); }
  });
  var autoBox = $("[data-auto-group]");
  autoBox.checked = localStorage.getItem("bukber.auto") === "1";
  autoBox.addEventListener("change", function () { localStorage.setItem("bukber.auto", autoBox.checked ? "1" : "0"); });

  /* ---------- Umpan balik: bunyi & getar ---------- */
  var audio = null;
  var beep = function (ok) {
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      var o = audio.createOscillator(), g = audio.createGain();
      o.frequency.value = ok ? 880 : 220; o.type = ok ? "sine" : "square";
      g.gain.value = 0.08; o.connect(g); g.connect(audio.destination); o.start(); o.stop(audio.currentTime + (ok ? 0.12 : 0.35));
    } catch (e) { /* abaikan */ }
    if (navigator.vibrate) navigator.vibrate(ok ? 60 : [120, 60, 120]);
  };

  /* ---------- Server ---------- */
  var rid = function () {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID().replace(/-/g, "");
    var a = new Uint8Array(16); crypto.getRandomValues(a);
    return Array.prototype.map.call(a, function (b) { return ("0" + b.toString(16)).slice(-2); }).join("");
  };
  var post = function (url, data) {
    var body = new URLSearchParams(data);
    return fetch(url, { method: "POST", credentials: "same-origin", headers: { "X-CSRF-Token": csrf, "Accept": "application/json" }, body: body })
      .then(function (r) {
        if (r.status === 403 || r.status === 302) throw new Error("sesi");
        if (!r.ok) throw new Error("http");
        return r.json();
      });
  };

  /* ---------- Tampilan hasil ---------- */
  var show = function (state, msg) {
    resultBox.setAttribute("data-state", state);
    statusEl.textContent = msg;
  };
  var showGuest = function (inv) {
    var g = $("[data-guest]");
    if (!inv) { g.hidden = true; return; }
    g.hidden = false;
    $("[data-name]").textContent = inv.name;
    $("[data-meta]").textContent = [inv.code, inv.angkatan ? "Angkatan " + inv.angkatan : "", inv.kindLabel].filter(Boolean).join(" · ");
    $("[data-bar]").style.width = Math.min(100, Math.round(inv.checkedIn * 100 / Math.max(1, inv.quota))) + "%";
    $("[data-quota]").textContent = "Hadir " + inv.checkedIn + " dari " + inv.quota + " · sisa " + inv.remaining;
  };
  var hideControls = function () { $("[data-group]").hidden = true; $("[data-retry-row]").hidden = true; };
  var reset = function () { current = null; pending = null; hideControls(); showGuest(null); show("idle", "Siap memindai."); busy = false; };

  /* ---------- Alur: cek -> (kelompok: pilih jumlah) -> masuk ---------- */
  var checkin = function (inv, n, method) {
    pending = pending || { id: inv.id, jumlah: n, request_id: rid(), metode: method || "qr", perangkat: device };
    pending.jumlah = n;
    hideControls();
    show("wait", "Memproses…");
    post("/admin/bukber/pindai/masuk", pending).then(function (r) {
      pending = null;
      showGuest(r.invitation);
      show(r.ok ? "ok" : "bad", (r.ok ? "✓ " : "✕ ") + r.message + (r.duplicate ? " (sudah tercatat sebelumnya)" : ""));
      beep(r.ok);
      refresh();
      setTimeout(function () { if (!pending) busy = false; }, r.ok ? 1200 : 2500);
    }).catch(function (e) {
      show("bad", e.message === "sesi" ? "Sesi berakhir. Muat ulang halaman lalu masuk kembali." : "Gagal terhubung ke server. Periksa sinyal lalu tekan Coba lagi (tidak akan terhitung dua kali).");
      $("[data-retry-row]").hidden = false;
      beep(false);
    });
  };
  var handle = function (inv, method) {
    current = inv;
    showGuest(inv);
    // Ditolak (belum disetujui/dicabut/kuota habis): tetap diputuskan & dicatat server agar upaya penyalahgunaan terekam di riwayat.
    if (inv.status !== "approved" || inv.remaining <= 0) { checkin(inv, 1, method); return; }
    if (inv.quota === 1 || inv.remaining === 1 || autoBox.checked) { checkin(inv, inv.remaining, method); return; }
    var n = inv.remaining;
    var setN = function (v) { n = Math.max(1, Math.min(inv.remaining, v)); $("[data-n]").textContent = n; $("[data-n2]").textContent = n; };
    setN(n);
    $("[data-group]").hidden = false;
    show("ask", "Kelompok: " + inv.remaining + " orang lagi boleh masuk.");
    $("[data-minus]").onclick = function () { setN(n - 1); };
    $("[data-plus]").onclick = function () { setN(n + 1); };
    $("[data-confirm-in]").onclick = function () { checkin(inv, n, method); };
  };
  var lookupQr = function (text) {
    busy = true;
    show("wait", "Memeriksa QR…");
    post("/admin/bukber/pindai/cek", { qr: text, perangkat: device }).then(function (r) {
      if (!r.ok) { showGuest(null); show("bad", "✕ " + r.message); beep(false); setTimeout(function () { busy = false; }, 2000); return; }
      handle(r.invitation, "qr");
    }).catch(function () { show("bad", "Gagal terhubung ke server. Arahkan ulang kamera ke QR."); beep(false); setTimeout(function () { busy = false; }, 1500); });
  };
  root.querySelectorAll("[data-cancel]").forEach(function (b) { b.addEventListener("click", reset); });
  $("[data-retry]").addEventListener("click", function () { if (pending && current) checkin(current, pending.jumlah, pending.metode); });

  /* ---------- Kamera ---------- */
  var onText = function (text) {
    var now = Date.now();
    if (busy || (text === lastText && now - lastAt < 4000)) return;
    lastText = text; lastAt = now;
    lookupQr(text);
  };
  var tick = function () {
    if (!running) return;
    if (video.readyState >= 2 && !busy) {
      if (detector) {
        detector.detect(video).then(function (codes) { if (codes && codes[0]) onText(codes[0].rawValue); }).catch(function () {});
      } else if (window.jsQR) {
        var w = video.videoWidth, h = video.videoHeight, k = Math.min(1, 640 / Math.max(w, h));
        canvas.width = Math.round(w * k); canvas.height = Math.round(h * k);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        var img = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var code = window.jsQR(img.data, img.width, img.height, { inversionAttempts: "dontInvert" });
        if (code && code.data) onText(code.data);
      }
    }
    setTimeout(function () { requestAnimationFrame(tick); }, 120);
  };
  var start = function () {
    var err = $("[data-cam-error]");
    err.hidden = true;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      err.hidden = false; err.textContent = "Peramban ini tidak mendukung kamera. Gunakan Chrome/Safari terbaru, atau pakai pencarian nama di bawah.";
      return;
    }
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facing }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
      .then(function (s) {
        stream = s; video.srcObject = s; return video.play();
      })
      .then(function () {
        $("[data-start-panel]").hidden = true;
        $("[data-switch]").hidden = false;
        root.classList.add("is-live");
        if (!running) { running = true; tick(); }
      })
      .catch(function (e) {
        err.hidden = false;
        err.textContent = e && e.name === "NotAllowedError" ? "Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan peramban, lalu coba lagi." : "Kamera tidak dapat dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.";
      });
  };
  if ("BarcodeDetector" in window) {
    try {
      window.BarcodeDetector.getSupportedFormats().then(function (f) { if (f.indexOf("qr_code") >= 0) detector = new window.BarcodeDetector({ formats: ["qr_code"] }); }).catch(function () {});
    } catch (e) { detector = null; }
  }
  $("[data-start]").addEventListener("click", start);
  $("[data-switch]").addEventListener("click", function () { facing = facing === "environment" ? "user" : "environment"; start(); });
  document.addEventListener("visibilitychange", function () { if (document.hidden && stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; running = false; $("[data-start-panel]").hidden = false; root.classList.remove("is-live"); } });

  /* ---------- Pencarian manual ---------- */
  var search = $("[data-search]"), found = $("[data-found]"), timer = null;
  search.addEventListener("input", function () {
    clearTimeout(timer);
    var q = search.value.trim();
    if (q.length < 2) { found.textContent = ""; return; }
    timer = setTimeout(function () {
      fetch("/admin/bukber/pindai/cari?q=" + encodeURIComponent(q), { credentials: "same-origin", headers: { "Accept": "application/json" } })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          found.textContent = "";
          if (!r.items.length) { var li = document.createElement("li"); li.className = "muted"; li.textContent = "Tidak ditemukan."; found.appendChild(li); return; }
          r.items.forEach(function (it) {
            var li = document.createElement("li"), b = document.createElement("button");
            b.type = "button"; b.className = "scan__pick";
            var name = document.createElement("b"); name.textContent = it.name;
            var meta = document.createElement("small"); meta.textContent = [it.code, it.angkatan, it.statusLabel, "hadir " + it.checkedIn + "/" + it.quota].filter(Boolean).join(" · ");
            b.appendChild(name); b.appendChild(meta);
            b.addEventListener("click", function () { if (!busy) { busy = true; handle(it, "manual"); window.scrollTo({ top: 0, behavior: "smooth" }); } });
            li.appendChild(b); found.appendChild(li);
          });
        }).catch(function () {});
    }, 250);
  });

  /* ---------- Angka langsung & riwayat (semua petugas) ---------- */
  var recent = $("[data-recent]");
  var refresh = function () {
    fetch("/admin/bukber/statistik", { credentials: "same-origin", headers: { "Accept": "application/json" } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        $("[data-arrived]").textContent = d.stats.arrived;
        $("[data-people]").textContent = d.stats.people;
        recent.textContent = "";
        if (!d.recent.length) { var e = document.createElement("li"); e.className = "muted"; e.textContent = "Belum ada pindaian."; recent.appendChild(e); }
        d.recent.forEach(function (x) {
          var li = document.createElement("li"); li.setAttribute("data-r", x.result);
          var t = document.createElement("time"); t.textContent = x.at;
          var n = document.createElement("b"); n.textContent = x.name;
          var s = document.createElement("span"); s.textContent = x.label + (x.result === "ok" ? " · " + x.count + " org" : "") + (x.device ? " · " + x.device : "");
          li.appendChild(t); li.appendChild(n); li.appendChild(s); recent.appendChild(li);
        });
      }).catch(function () {});
  };
  refresh();
  setInterval(function () { if (!document.hidden) refresh(); }, 5000);
})();
