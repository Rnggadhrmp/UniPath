import styles from "../css/pixel-welcome.css?inline";
import lightAssistant from "../images/campus-assistant/light-symbol.png";
import assistantUrl from "../images/campus-assistant/dark-symbol.png";
const template = document.getElementById("pixel-welcome");
if (template && document.documentElement.hasAttribute('data-pixel-pending')) {
  const host = document.createElement("div");
  const shadow = host.attachShadow({ mode: "open" });
  const css = document.createElement("style");
  css.textContent = styles;
  shadow.append(css, template.content.cloneNode(true));
  document.body.append(host);
  try {
    delete document.documentElement.dataset.pixelPending;
    mount(host, shadow);
  } catch (error) {
    host.remove();
    console.warn("Pengantar UniPath tidak tersedia.", error);
  }
}
function mount(host, shadow) {
  const $ = (id) => shadow.getElementById(id);
  const dialog = shadow.querySelector("dialog");
  const root = shadow.querySelector(".intro");
  const system = matchMedia("(prefers-color-scheme: dark)");
  const reduced = matchMedia("(prefers-reduced-motion: reduce)");
  const lifecycle = new AbortController();
  const on = (target, name, fn) => target.addEventListener(name, fn, { signal: lifecycle.signal });
  let paused = false;
  try {
    paused = localStorage.getItem("unipath.portal.paused") === "true";
  } catch {
  }
  const still = () => reduced.matches || paused;
  let disposed = false, leaving = false, exitFrame = 0;
  const steps = [
    ["Jelajahi Kampus", "Cari gedung dan ruang di direktori kampus berdasarkan nama atau kode.", "Direktori", "Lokasi"],
    ["Temukan Arah", "Pilih titik awal dan tujuan di Android. Dijkstra menghitung rute di dalam gedung.", "Denah", "Rute indoor"],
    ["Tetap Terhubung", "Lihat agenda kampus dan pilih tanggal di kalender untuk menemukan kegiatan.", "Agenda", "Kalender"],
    ["Akses Layanan", "Cari ruang, ajukan reservasi, laporkan kerusakan fasilitas atau barang hilang dan temuan.", "Ruang", "Pelaporan"],
    ["Asisten Kampus AI", "Tanyakan lokasi, agenda, atau ruang kosong dengan bahasa sehari-hari.", "Asisten", "Pencarian"]
  ];
  const two = (i) => String(i + 1).padStart(2, "0");
  let index = 0, position = 0, frame = 0, timer = 0, auto = false, gesture;
  const cards = steps.map(([name, description, first, second], i) => {
    const article = document.createElement("article");
    article.innerHTML = "<h2>" + name + "</h2><p>" + description + '</p><div class="tags">' + first + '<b aria-hidden="true">·</b>' + second + "</div>";
    $("copy").append(article);
    const buttons = ["tiles", "steps"].map((group) => {
      const button = document.createElement("button");
      button.setAttribute("aria-label", two(i) + " · " + name);
      if (group === "tiles") button.textContent = two(i);
      button.onclick = () => choose(i);
      $(group).append(button);
      return button;
    });
    return { article, tile: buttons[0], dot: buttons[1] };
  });
  let radius, spacing, size, origin, top;
  // Gunakan satu pusat untuk busur SVG dan transformasi ubin.
  function resize() {
    const width = $("stage").clientWidth;
    origin = width / 2;
    [radius, spacing, size, top] = width < 640 ? [Math.max(235, width * 0.66), 33, 44, 52] : width < 1024 ? [width * 0.48, 40, 46, 58] : [Math.min(570, width * 0.415), 44, 50, 62];
    radius = Math.round(radius);
    const point = (r, deg) => [origin + r * Math.sin(deg * Math.PI / 180), top + radius - r * Math.cos(deg * Math.PI / 180)].join(" ");
    for (const [id, r, d] of [["orbit", radius + 32, 82], ["inner", radius - 7, 82], ["outer", radius, 82], ["bowl", radius, 84]]) {
      $(id).setAttribute("d", "M" + point(r, -d) + " A" + r + " " + r + " 0 0 1 " + point(r, d));
    }
    let ticks = "";
    for (let i = -40; i <= 40; i++) ticks += "M" + point(radius + 9, i * 2) + "L" + point(radius + (i % 5 ? 13 : 19), i * 2);
    $("ticks").setAttribute("d", ticks);
    draw();
    scene();
  }
  function draw() {
    cards.forEach(({ tile }, i) => {
      const angle = (i - position) * spacing;
      const offset = radius * Math.sin(angle * Math.PI / 180);
      const show = Math.abs(angle) <= 68 && Math.abs(offset) + size / 2 < origin;
      tile.style.width = tile.style.height = size + "px";
      tile.style.transform = "translate3d(" + (origin - size / 2) + "px," + (top + radius - size / 2) + "px,0) rotate(" + angle + "deg) translateY(-" + radius + "px)";
      tile.style.opacity = Math.max(0, Math.min(1, (76 - Math.abs(angle)) / 22));
      tile.style.pointerEvents = show ? "auto" : "none";
      tile.tabIndex = show ? 0 : -1;
      tile.setAttribute("aria-hidden", String(!show));
    });
  }
  function select(n) {
    index = Math.min(4, Math.max(0, n));
    const focusTile = cards.some((c) => c.tile === shadow.activeElement);
    cards.forEach(({ article, tile, dot }, i) => {
      article.classList.toggle("active", i === index);
      article.setAttribute("aria-hidden", String(i !== index));
      for (const b of [tile, dot]) if (i === index) b.setAttribute("aria-current", "step");
      else b.removeAttribute("aria-current");
    });
    if (focusTile) cards[index].dot.focus({ preventScroll: true });
    $("num").textContent = two(index);
    $("prev").disabled = index === 0;
    $("next").disabled = index === 4;
    paintItem();
    cancelAnimationFrame(frame);
    const from = position, start2 = performance.now();
    function rotate(t) {
      const f = still() || document.hidden || from === index ? 1 : Math.min(1, Math.max(0, t - start2) / 590);
      position = index + (from - index) * (1 - f) ** 5;
      draw();
      if (f < 1) frame = requestAnimationFrame(rotate);
    }
    rotate(start2);
    if (index === 4) stop();
    player();
  }
  function player() {
    $("play").lastElementChild.textContent = auto ? "Jeda otomatis" : index === 4 ? "Putar ulang" : "Putar otomatis";
    $("playIcon").setAttribute("d", auto ? "M8 5v14m8-14v14" : "M7 4l12 8-12 8Z");
  }
  function stop() {
    clearTimeout(timer);
    auto = false;
    player();
  }
  function choose(n) {
    stop();
    select(n);
  }
  function start() {
    if (leaving) return;
    if (index === 4) select(0);
    auto = true;
    player();
    function advance() {
      if (!auto || leaving || document.hidden) return;
      select(index + 1);
      if (auto) timer = setTimeout(advance, 2800);
    }
    timer = setTimeout(advance, 2800);
  }
  $("play").onclick = () => auto ? stop() : start();
  $("prev").onclick = () => choose(index - 1);
  $("next").onclick = () => choose(index + 1);
  on(dialog, "keydown", (e) => {
    if (e.ctrlKey || e.altKey || e.metaKey) return;
    if (e.target !== $("play") || !["Enter", " "].includes(e.key)) stop();
    const n = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: 4 }[e.key];
    if (typeof n === "number") {
      e.preventDefault();
      select(n);
      if ($("steps").contains(e.target)) cards[index].dot.focus();
    }
  });
  on(dialog, "pointerdown", (e) => {
    if (!e.target.closest("#play")) stop();
  });
  $("stage").onpointerdown = (e) => {
    if (e.isPrimary && e.button === 0 && !e.target.closest("button")) {
      gesture = e;
      $("stage").setPointerCapture(e.pointerId);
    }
  };
  $("stage").onpointercancel = () => gesture = null;
  $("stage").onpointerup = (e) => {
    if (e.pointerId !== gesture?.pointerId) return;
    const dx = e.clientX - gesture.clientX, dy = e.clientY - gesture.clientY;
    gesture = null;
    if (Math.abs(dx) > Math.max(36, Math.abs(dy) * 1.2)) choose(index - Math.sign(dx));
  };
  const world = $("world"), land = $("land"), sky = $("sky"), actors = $("actors"), item = $("item");
  let W, H, unit, ground, night, small, ctx, seed, clock, step = -1;
  const brand = new Image();
  brand.onload = () => paintItem();
  function box(x, y, w, h, c) {
    ctx.fillStyle = c;
    ctx.fillRect(Math.round(x), Math.round(y), w, h);
  }
  function col(a, b) {
    return night ? b : a;
  }
  function rand() {
    seed = seed * 16807 % 2147483647;
    return seed / 2147483647;
  }
  function cloud(x, y, k) {
    for (let [a, b, w, h] of [[0, 0, 49, 2], [6, -3, 38, 4], [12, -6, 18, 5], [16, -9, 11, 3], [32, -5, 7, 4], [51, 0, 6, 1]]) box(x + a * k, y + b * k, w * k, h * k, col("#fffef2", "#605384"));
  }
  function tree(x, y, s) {
    const trunk = col("#684550", "#251e45");
    box(x - 2, y - s * 2, 4, s * 2, trunk);
    box(x, y - s, 1, s, col("#ac725e", "#584770"));
    const colors = night ? ["#211e47", "#333262", "#414676", "#52628b"] : ["#204d55", "#337967", "#65a96c", "#afd478"];
    for (let i = 0; i < 24; i++) {
      let dx = Math.sin(i * 2.4) * s * 0.56, dy = -s * 0.044 * i;
      for (let j = 0; j < 3; j++) {
        let r = Math.ceil(s * (0.46 - j * 0.085));
        box(x + dx - r - j, y - 1.1 * s + dy - r - j * 2, r * 2, r * 2, colors[j]);
      }
    }
    for (let i = 0; i < 40; i++) box(x + (rand() - 0.6) * s * 1.22, y - s * (1.4 + rand()), 2 + Math.floor(rand() * 3), 2, colors[rand() > 0.45 ? 3 : 1]);
  }
  function building(x, y, w, rows, tower) {
    let wall = col("#f4dbc1", "#534774"), shade = col("#c79d98", "#383360"), edge = col("#514366", "#211d43"), hi = col("#fff7db", "#8b75ac"), roof = col("#7565ac", "#45386e");
    let h = rows * 15 + 9, t = y - h;
    box(x - 1, t, w + 2, h, edge);
    box(x, t, w, h, wall);
    box(x + w - 8, t, 8, h, shade);
    for (let f = 0; f < rows; f++) {
      let v = t + 5 + f * 15;
      box(x, v - 2, w, 2, shade);
      for (let j = x + 4; j < x + w - 11; j += 10) {
        box(j, v, 7, 10, edge);
        let glow = night && rand() > 0.42;
        box(j + 1, v + 1, 5, 8, glow ? "#ffcb81" : col("#6a89b0", "#302d57"));
        box(j + 1, v + 1, 5, 3, glow ? "#fff0a8" : col("#b6d3dc", "#474174"));
        box(j + 3, v, 1, 10, edge);
        box(j - 1, v + 10, 9, 1, hi);
      }
      box(x - 1, v + 11, w + 2, 1, edge);
      box(x - 1, v + 12, w + 2, 1, hi);
    }
    box(x - 4, t - 2, w + 8, 3, edge);
    for (let k = 0; k < (tower ? 10 : 4); k++) box(x - 3 + k * 2, t - 4 - k * 2, w + 6 - 4 * k, 2, k % 2 ? roof : col("#9181c2", "#64558e"));
    box(x - 3, t - 2, w + 6, 1, hi);
    if (tower) {
      const m = x + Math.floor(w / 2);
      box(m, t - 37, 1, 17, edge);
      box(m + 1, t - 37, 10, 3, "#df5261");
      box(m + 1, t - 34, 10, 3, "#ffefe1");
      box(m - 9, t + 1, 18, h - 1, hi);
      box(m - 6, t + 4, 12, h - 4, shade);
      for (let j = -4; j < 6; j += 4) box(m + j, t + 6, 2, h - 11, col("#595381", "#ffd890"));
      box(m - 12, y - 16, 24, 3, edge);
      box(m - 7, y - 13, 14, 13, edge);
      box(m - 5, y - 11, 10, 11, col("#8778ac", "#ffe4a0"));
    }
  }
  // Gambar ulang latar hanya ketika ukuran atau tema berubah.
  function scene() {
    if (disposed) return;
    night = root.dataset.theme === "dark";
    small = innerWidth < 760;
    title();
    seed = 51;
    unit = small ? 1.5 : 3;
    W = Math.ceil(world.clientWidth / unit);
    H = Math.ceil(world.clientHeight / unit);
    ground = Math.round(H * (small ? 0.91 : 0.79));
    for (let layer of [sky, land, actors]) {
      layer.width = W;
      layer.height = H;
      layer.style.width = W * unit + "px";
      layer.style.height = H * unit + "px";
    }
    ctx = sky.getContext("2d");
    if (night) for (let i = 0; i < 94; i++) box(rand() * W, rand() * ground, 1, 1, i % 4 ? "#938abe" : "#fff4ce");
    const sunX = Math.floor(W * (small ? 0.91 : 0.81)), sunY = Math.floor(H * (small ? 0.129 : 0.19));
    for (let i = -11; i <= 11; i++) {
      let r = Math.round(Math.sqrt(127 - i * i));
      box(sunX - r, sunY + i, 2 * r, 1, night ? "#fff0cb" : "#ffe095");
    }
    if (night) for (let i = -12; i < 8; i++) {
      let r = Math.round(Math.sqrt(103 - (i + 2) ** 2));
      box(sunX - r + 5, sunY + i, r * 2, 1, "#312957");
    }
    cloud(W * (small ? -0.12 : 0.06), H * (small ? 0.125 : 0.21), 1);
    cloud(W * (small ? 0.98 : 0.77), H * 0.26, 1);
    cloud(-13, H * 0.32, 2);
    cloud(W * 0.89, H * 0.4, 1);
    for (let x = 0; x < W; x += 3) {
      let y2 = ground - (small ? 45 : 72) - Math.round(12 * Math.sin(x / 40) + 7 * Math.cos(x / 13) + rand() * 3);
      box(x, y2, 3, H - y2, col("#a2b6c6", "#4a4273"));
    }
    ctx = land.getContext("2d");
    box(0, ground, W, H - ground, col("#88b97b", "#343663"));
    for (let k = 0; k < 2; k++) {
      ctx.save();
      if (k) {
        ctx.translate(W, 0);
        ctx.scale(-1, 1);
      }
      let a = Math.floor(W * (small ? 0.12 : 0.105));
      building(a, ground - 5, 58, small ? 2 : 3, false);
      building(-10, ground, Math.max(41, a + 16), small ? 3 : 5, false);
      building(a - 15, ground, 44, small ? 2 : k ? 4 : 5, true);
      tree(a + 37, ground + 4, small ? 9 : 16);
      tree(4, ground + 5, small ? 13 : 22);
      for (let i = 0; i < 48; i++) box(rand() * W * 0.32, ground + 4 + rand() * 13, 3, 1, col("#d6de88", "#65608c"));
      ctx.restore();
    }
    let y = ground + 20;
    box(0, y - 2, W, 14, col("#ead1af", "#706287"));
    box(0, y - 3, W, 2, col("#fff1cf", "#a296bd"));
    box(0, y + 11, W, 2, col("#aa7e79", "#3d3259"));
    for (let i = 0; i < W; i += 12) box(i, y + 6, 10, 1, col("#d1ac98", "#5c537a"));
    for (let i = 0; i < W; i += 4) if (i < W * 0.2 || i > W * 0.8) {
      let h = Math.floor(rand() * 7);
      box(i, H - h - 7, 5, h + 7, col("#336865", "#222043"));
      box(i, H - h - 7, 5, 2, col("#84af67", "#555480"));
    }
    paintItem();
    motion();
  }
  function person(x, y, k) {
    let dark = "#251b41", accent = k ? "#eb9962" : "#7562dc";
    box(x - 5, y, 11, 1, "#46335f70");
    box(x - 3, y - 14, 7, 5, "#ffc390");
    box(x - 4, y - 15, 8, 3, dark);
    box(x - 2, y - 16, 5, 1, dark);
    box(x - 4, y - 13, 3, 4, dark);
    box(x + 2, y - 12, 1, 1, dark);
    box(x - 3, y - 9, 6, 6, "#fff3de");
    box(x - 5, y - 8, 4, 6, dark);
    box(x - 5, y - 7, 3, 4, accent);
    box(x - 2, y - 4, 5, 2, dark);
    box(x - 2 - k, y - 2, 2, 2, dark);
    box(x + 1 + k, y - 2, 3, 2, dark);
  }
  // Hanya lapisan karakter dan penunjuk arah yang bergerak.
  function animate() {
    if (index === 1) {
      paintItem();
    }
    ctx = actors.getContext("2d");
    ctx.clearRect(0, 0, W, H);
    let t = still() ? 0 : Math.floor(performance.now() / 140), y = ground + 22;
    for (let x = t % 8; x < W; x += 8) box(x, y + 2, 4, 1, col("#7852bf", "#fff0ac"));
    const d = Math.round((0.5 + 0.5 * Math.sin(t / 16)) * W * (small ? 0.042 : 0.09));
    person(8 + d, y, t % 2);
    person(W - 10 - d, y + 5, 1 - t % 2);
  }
  function motion() {
    clearInterval(clock);
    if (disposed || leaving || document.hidden) return;
    animate();
    if (!still()) clock = setInterval(animate, 140);
  }
  function paintItem() {
    ctx = item.getContext("2d");
    ctx.clearRect(0, 0, 48, 40);
    ctx.imageSmoothingEnabled = false;
    const ink = "#362659", lilac = "#ac9cff", purple = "#6551bf", cream = "#fff3cd", gold = "#ffae51";
    if (index === 0) {
      building(5, 38, 37, 1, false);
      box(24, 3, 10, 9, ink);
      box(26, 1, 6, 13, ink);
      box(25, 4, 8, 6, gold);
      box(27, 2, 4, 11, gold);
      box(28, 5, 3, 3, cream);
    }
    if (index === 1) {
      for (let x = 3; x < 44; x += 5) box(x, 30, 3, 2, purple);
      person(still() ? 14 : 7 + Math.floor(performance.now() / 210) % 22, 29, still() ? 1 : Math.floor(performance.now() / 210) % 2);
      box(34, 7, 2, 23, ink);
      box(29, 9, 14, 6, purple);
      box(42, 10, 3, 4, purple);
      box(31, 11, 8, 2, cream);
    }
    if (index === 2) {
      box(6, 6, 36, 30, ink);
      box(8, 8, 32, 26, cream);
      box(8, 8, 32, 7, purple);
      for (let x of [13, 32]) box(x, 3, 3, 9, ink);
      for (let x = 11; x < 38; x += 7) for (let y of [18, 26]) box(x, y, 5, 5, x === 25 && y === 18 ? gold : lilac);
    }
    if (index === 3) {
      for (let y of [24, 31]) {
        box(2, y, 26, 6, ink);
        box(3, y + 1, 23, 4, y === 24 ? gold : lilac);
        box(7, y + 2, 18, 2, cream);
      }
      box(23, 7, 14, 9, ink);
      box(25, 9, 10, 6, cream);
      box(16, 13, 28, 24, ink);
      box(18, 15, 24, 20, purple);
      box(21, 21, 18, 12, lilac);
      box(22, 24, 16, 2, ink);
      box(34, 25, 2, 4, gold);
    }
    if (index === 4 && brand.naturalWidth) ctx.drawImage(brand, 6, 2, 36, 36);
    if (step !== index && !still()) {
      item.animate([{ opacity: 0, transform: "translateY(6px)" }, { opacity: 1, transform: "none" }], { duration: 320, easing: "ease-out" });
      step = index;
    }
  }
  async function dissolve() {
    const veil = $("veil");
    veil.width = Math.ceil(innerWidth / 20);
    veil.height = Math.ceil(innerHeight / 20);
    const c = veil.getContext("2d");
    c.fillStyle = night ? "#17132b" : "#f8f7f4";
    let start2 = performance.now();
    await new Promise((done) => {
      function fill(t) {
        let u = (t - start2) / 350;
        for (let y = 0; y < veil.height; y++) for (let x = 0; x < veil.width; x++) if (0.48 * y / veil.height + 0.52 * ((x * 19 + y * 11 + x * y * 7) % 43) / 43 < u) c.fillRect(x, y, 1, 1);
        if (u < 1) exitFrame = requestAnimationFrame(fill);
        else done();
      }
      exitFrame = requestAnimationFrame(fill);
    });
  }
  function title() {
    const letters = ["4141414141414141221c", "0000007c424242424242", "08080008080808080808", "7e4141417e4040404040", "0000003c023e4242463a", "1010107c10101010120c", "4040407c424242424242"];
    const c = $("titleArt");
    c.width = 125;
    c.height = 24;
    ctx = c.getContext("2d");
    letters.forEach((glyph, j) => {
      for (let layer of [1, 0]) for (let i = 0; i < 10; i++) for (let k = 0; k < 7; k++) if (parseInt(glyph.slice(i * 2, i * 2 + 2), 16) & 64 >> k) {
        box(j * 18 + 2 * k + layer, i * 2 + layer * 2, 3, 3, layer ? col("#9689c8", "#5742a8") : j < 3 ? col("#2d204e", "#fff6db") : col("#5237b9", "#cbbbff"));
      }
    });
  }
  function theme() {
    const mode = document.documentElement.dataset.theme || (system.matches ? "dark" : "light");
    root.dataset.theme = mode;
    brand.src = mode === "dark" ? assistantUrl : lightAssistant;
    $("theme").setAttribute("aria-label", mode === "dark" ? "Gunakan tema terang" : "Gunakan tema gelap");
    scene();
  }
  $("theme").hidden = false;
  $("theme").onclick = () => document.querySelector(".portal-theme-toggle")?.click();
  const observer = new MutationObserver(theme);
  const watcher = new ResizeObserver(resize);
  // Kembalikan halaman asli, termasuk saat berpindah lewat cache navigasi.
  function terminate() {
    if (disposed) return;
    disposed = true;
    stop();
    clearInterval(clock);
    cancelAnimationFrame(frame);
    cancelAnimationFrame(exitFrame);
    brand.onload = null;
    watcher.disconnect();
    observer.disconnect();
    lifecycle.abort();
    dialog.close();
    host.remove();
    document.documentElement.style.overflow = previousOverflow;
  }
  async function enter() {
    if (leaving) return;
    leaving = true;
    stop();
    clearInterval(clock);
    try {
      if (!still()) {
        await dissolve();
        await dialog.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 180, fill: "forwards" }).finished;
      }
    } finally {
      terminate();
    }
  }
  const previousOverflow = document.documentElement.style.overflow;
  $("enter").onclick = enter;
  on(dialog, "cancel", (e) => {
    e.preventDefault();
    enter();
  });
  on(window, "pagehide", terminate);
  on(document, "visibilitychange", () => {
    root.classList.toggle("away", document.hidden);
    if (document.hidden) stop();
    motion();
  });
  on(reduced, "change", () => {
    stop();
    motion();
  });
  on(system, "change", theme);
  on(dialog, "pointermove", (e) => {
    if (!still() && !small && e.pointerType === "mouse") sky.style.transform = "translateX(" + Math.round((e.clientX / innerWidth - 0.5) * 12) + "px)";
  });
  try {
    root.toggleAttribute("data-paused", paused);
    dialog.showModal();
    document.documentElement.style.overflow = "hidden";
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme"] });
    theme();
    resize();
    select(0);
    watcher.observe($("stage"));
    root.classList.toggle("away", document.hidden);
    if (!still() && !document.hidden) start();
  } catch (error) {
    terminate();
    throw error;
  }
}
