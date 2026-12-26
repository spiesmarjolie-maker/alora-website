/* Alora photo studio: turns a phone photo into a shop photo, on the phone itself. Nothing is sent anywhere.
   1. find the product (IS-Net model), a second closer look when it is small in the frame
   2. clean the edges, correct the light and colour cast, sharpen
   3. place it on the shop's ivory backdrop with a soft shadow (same recipe as tools/photos.py), 1600 x 2000 */
const HERE = new URL('./', import.meta.url).href;
// The phone's graphics chip is much faster; phones without a usable one take the processor version.
const GPU = { ort: 'ort-1.31.1/ort.webgpu.min.mjs', wasm: 'ort-1.31.1/ort-gpu.wasm.gz', model: 'cutout-gpu-1.bin.gz', on: 'webgpu', look: 1024 };
const CPU = { ort: 'ort-1.31.1/ort.wasm.min.mjs', wasm: 'ort-1.31.1/ort-cpu.wasm.gz', model: 'cutout-cpu-1.onnx', on: 'wasm', look: 768 };
const FIRST = 512, W = 1600, H = 2000, MAX_SIDE = 4096, WORK = 2200;
const IVORY_TOP = [248, 244, 236], IVORY_BOTTOM = [236, 227, 211];
const photos = new Map();                                   // id -> { image, alpha, first, whole, light }
let ort, session, loading, kind;

const canvas = (w, h) => new OffscreenCanvas(Math.max(1, Math.round(w)), Math.max(1, Math.round(h)));
const ctx2d = (c) => c.getContext('2d', { willReadFrequently: true });
const clamp = (v, a, b) => (v < a ? a : v > b ? b : v);

/** Files for the studio: downloaded once, kept in the phone's cache, unpacked when packed. */
async function files(names, sizes) {
  const cache = await caches.open('alora-studio').catch(() => null), total = sizes.reduce((a, b) => a + b);
  let got = 0;
  const out = [];
  for (const [i, name] of names.entries()) {
    const url = HERE + name;
    let blob = await (await cache?.match(url))?.blob();
    if (!blob) {
      const res = await fetch(url), parts = [];
      if (!res.ok) throw new Error('The photo studio could not be downloaded. Please try again.');
      let mine = 0;
      for (const reader = res.body.getReader(); ;) {
        const { done, value } = await reader.read();
        if (done) break;
        parts.push(value); mine += value.length;
        postMessage({ type: 'download', part: Math.min(0.99, (got + Math.min(mine, sizes[i])) / total) });
      }
      blob = new Blob(parts);
      await cache?.put(url, new Response(blob)).catch(() => {});
    }
    got += sizes[i];
    // Some servers unpack .gz files on the way, so look at the bytes, not the name.
    const top = new Uint8Array(await blob.slice(0, 2).arrayBuffer());
    out.push(await (top[0] === 0x1f && top[1] === 0x8b ? new Response(blob.stream().pipeThrough(new DecompressionStream('gzip'))) : blob).arrayBuffer());
  }
  postMessage({ type: 'download', part: 1 });
  return out;
}

/** A number as a half-precision float (16 bits). */
const f32 = new Float32Array(1), u32 = new Uint32Array(f32.buffer);
function half(v) {
  f32[0] = v; const x = u32[0], sign = (x >>> 16) & 0x8000, e = ((x >>> 23) & 255) - 112, m = x & 0x7fffff;
  if (e >= 31) return sign | 0x7bff;
  if (e <= 0) return e < -10 ? sign : sign | (((m | 0x800000) >> (14 - e)) + 1 >> 1);
  return sign | (((e << 10) | (m >> 13)) + ((m >> 12) & 1));
}

/** Put the 8-bit weights back into the model as half-precision numbers (see tools/make-app-model.py). */
function unpack(buf) {
  const headLen = new DataView(buf).getUint32(0, true), head = JSON.parse(new TextDecoder().decode(new Uint8Array(buf, 4, headLen)));
  const model = new Uint8Array(buf, 4 + headLen, head.model), table = new Uint16Array(256);
  let at = 4 + headLen + head.model;
  for (const part of head.parts) {
    const q = new Uint8Array(buf, at, part.n), per = part.n / part.s.length;
    let o = part.at, i = 0;
    for (const s of part.s) {
      for (let v = 0; v < 256; v++) table[v] = half((v > 127 ? v - 256 : v) * s);
      for (let k = 0; k < per; k++) { const x = table[q[i++]]; model[o++] = x & 255; model[o++] = x >> 8; }
    }
    at += part.n;
  }
  return model;
}

async function start(k) {
  const [wasm, model] = await files([k.wasm, k.model], k === GPU ? [7.1e6, 39e6] : [3.8e6, 46.2e6]);
  ort = await import(HERE + k.ort);
  ort.env.logLevel = 'error';
  ort.env.wasm.wasmPaths = HERE + 'ort-1.31.1/';
  ort.env.wasm.wasmBinary = wasm;
  ort.env.wasm.numThreads = self.crossOriginIsolated ? clamp((navigator.hardwareConcurrency || 2) - 1, 1, 4) : 1;
  session = await ort.InferenceSession.create(k === GPU ? unpack(model) : model, { executionProviders: [k.on], graphOptimizationLevel: 'all' });
  kind = k;
}

// Some phones have a graphics chip that runs the model but gives nonsense back (25 Dec 2026: the owner's photo came out
// uncut). Such a phone is remembered and always takes the processor version.
const SLOW = HERE + 'use-processor';
const studioCache = () => caches.open('alora-studio').catch(() => null);

function load() {
  return loading ??= (async () => {
    const adapter = await navigator.gpu?.requestAdapter().catch(() => null);
    if (adapter?.features.has('shader-f16') && !await (await studioCache())?.match(SLOW)) {
      try { await start(GPU); if (await chipWorks()) return; } catch (e) { console.warn('Graphics chip not usable:', e); }
      return processor();
    }
    await start(CPU);
  })().catch((e) => { loading = null; throw e; });
}

/** Leave the graphics chip for good on this phone. */
async function processor() {
  console.warn('Using the processor from now on.');
  await session?.release?.().catch(() => {});
  await start(CPU);
  await (await studioCache())?.put(SLOW, new Response('1')).catch(() => {});
}

/** A dark box on light paper: the model must see the box and nothing else. */
async function chipWorks() {
  const c = canvas(FIRST, FIRST), g = ctx2d(c), at = (m, x, y) => m[y * FIRST + x];
  g.fillStyle = '#e9e4dc'; g.fillRect(0, 0, FIRST, FIRST); g.fillStyle = '#2f6f8f'; g.fillRect(176, 96, 160, 320); g.fillStyle = '#f2c14e'; g.fillRect(200, 200, 112, 80);
  const m = await findProduct(c, FIRST);
  return at(m, 256, 150) > 0.7 && at(m, 256, 360) > 0.7 && at(m, 40, 40) < 0.2 && at(m, 470, 470) < 0.2;
}

/** Run the model on a canvas at n x n. Returns a Float32Array, 0 = background, 1 = product. */
async function findProduct(src, n) {
  const c = canvas(n, n), g = ctx2d(c), N2 = n * n;
  g.imageSmoothingQuality = 'high';
  g.drawImage(src, 0, 0, n, n);
  const px = g.getImageData(0, 0, n, n).data, x = new Float32Array(3 * N2);
  let max = 1;
  for (let i = 0; i < px.length; i += 4) max = Math.max(max, px[i], px[i + 1], px[i + 2]);
  for (let i = 0, j = 0; j < N2; i += 4, j++) {
    x[j] = px[i] / max - 0.5; x[j + N2] = px[i + 1] / max - 0.5; x[j + 2 * N2] = px[i + 2] / max - 0.5;
  }
  const run = async () => { const out = await session.run({ [session.inputNames[0]]: new ort.Tensor('float32', x, [1, 3, n, n]) }); return out[session.outputNames[0]].data; };
  let raw;
  try { raw = await run(); } catch (e) {
    if (kind !== GPU) throw e;
    console.warn('Graphics chip stopped:', e);
    loading = processor(); await loading; raw = await run();
  }
  if (kind === GPU && raw.some((v) => !Number.isFinite(v))) { loading = processor(); await loading; raw = await run(); }
  let lo = Infinity, hi = -Infinity;
  for (const v of raw) { if (v < lo) lo = v; if (v > hi) hi = v; }
  const m = new Float32Array(N2), faint = new Float32Array(N2);
  for (let i = 0; i < N2; i++) { faint[i] = (raw[i] - lo) / (hi - lo + 1e-6); m[i] = clamp((faint[i] - 0.1) / 0.8, 0, 1); }
  return Object.assign(dropSpecks(m, n), { faint });         // faint: also the weak traces, such as clear plastic
}

/** Remove loose specks (glitter paper, dust): small or faint islands that are not part of the product. */
function dropSpecks(m, N) {
  const label = new Int32Array(N * N), stack = new Int32Array(N * N), keep = [false];
  let n = 0;
  for (let s = 0; s < m.length; s++) {
    if (m[s] < 0.12 || label[s]) continue;
    let top = 0, area = 0, solid = 0;
    label[s] = ++n; stack[top++] = s;
    while (top) {
      const p = stack[--top], px = p % N;
      area++; if (m[p] > 0.6) solid++;
      if (px > 0 && !label[p - 1] && m[p - 1] >= 0.12) { label[p - 1] = n; stack[top++] = p - 1; }
      if (px < N - 1 && !label[p + 1] && m[p + 1] >= 0.12) { label[p + 1] = n; stack[top++] = p + 1; }
      if (p >= N && !label[p - N] && m[p - N] >= 0.12) { label[p - N] = n; stack[top++] = p - N; }
      if (p < N * N - N && !label[p + N] && m[p + N] >= 0.12) { label[p + N] = n; stack[top++] = p + N; }
    }
    keep.push(solid > 220 * (N / 1024) ** 2 && solid > area * 0.25);
  }
  for (let i = 0; i < m.length; i++) if (!keep[label[i]]) m[i] = 0;
  return m;
}

/** Box around everything above `t`, in 0..1 of the frame, or null. */
function boxOf(m, w, h, t = 0.4) {
  let x0 = w, y0 = h, x1 = -1, y1 = -1, n = 0;
  for (let y = 0, i = 0; y < h; y++) for (let x = 0; x < w; x++, i++) if (m[i] > t) {
    n++; if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y;
  }
  return n ? { x0: x0 / w, y0: y0 / h, x1: (x1 + 1) / w, y1: (y1 + 1) / h, cover: n / (w * h) } : null;
}

/** Blur a Float32 plane with a (2r+1) box, both directions, edges clamped. */
function box(src, w, h, r) {
  const tmp = new Float32Array(src.length), out = new Float32Array(src.length), k = 1 / (2 * r + 1);
  for (let y = 0; y < h; y++) {
    const o = y * w; let s = 0;
    for (let x = -r; x <= r; x++) s += src[o + clamp(x, 0, w - 1)];
    for (let x = 0; x < w; x++) { tmp[o + x] = s * k; s += src[o + Math.min(w - 1, x + r + 1)] - src[o + Math.max(0, x - r)]; }
  }
  const sum = new Float32Array(w);
  for (let y = -r; y <= r; y++) { const o = clamp(y, 0, h - 1) * w; for (let x = 0; x < w; x++) sum[x] += tmp[o + x]; }
  for (let y = 0; y < h; y++) {
    const o = y * w, a = Math.min(h - 1, y + r + 1) * w, b = Math.max(0, y - r) * w;
    for (let x = 0; x < w; x++) { out[o + x] = sum[x] * k; sum[x] += tmp[a + x] - tmp[b + x]; }
  }
  return out;
}

/** The model's soft mask, stretched to the photo's size and snapped to the real edges in the photo (guided filter). */
function refine(m, image) {
  const N = Math.sqrt(m.length);
  const { width: w, height: h } = image, small = canvas(N, N), g = ctx2d(small);
  const im = g.createImageData(N, N);
  for (let i = 0; i < m.length; i++) { im.data[i * 4 + 3] = 255; im.data[i * 4] = m[i] * 255; }
  g.putImageData(im, 0, 0);
  const big = canvas(w, h), b = ctx2d(big);
  b.imageSmoothingQuality = 'high'; b.drawImage(small, 0, 0, w, h);
  const up = b.getImageData(0, 0, w, h).data, px = ctx2d(image).getImageData(0, 0, w, h).data, n = w * h;
  const p = new Float32Array(n), I = new Float32Array(n), Ip = new Float32Array(n), II = new Float32Array(n);
  for (let i = 0, j = 0; i < n; i++, j += 4) {
    p[i] = up[j] / 255; I[i] = (px[j] * 0.299 + px[j + 1] * 0.587 + px[j + 2] * 0.114) / 255;
    Ip[i] = I[i] * p[i]; II[i] = I[i] * I[i];
  }
  const r = Math.max(2, Math.round(Math.max(w, h) / 500)), mi = box(I, w, h, r), mp = box(p, w, h, r), mip = box(Ip, w, h, r), mii = box(II, w, h, r);
  for (let i = 0; i < n; i++) { const a = (mip[i] - mi[i] * mp[i]) / (mii[i] - mi[i] * mi[i] + 4e-4); Ip[i] = a; II[i] = mp[i] - a * mi[i]; }
  const ma = box(Ip, w, h, r), mb = box(II, w, h, r), alpha = new Uint8ClampedArray(n);
  for (let i = 0; i < n; i++) {
    const edge = p[i] > 0.02 && p[i] < 0.98, v = edge ? 0.5 * p[i] + 0.5 * clamp(ma[i] * I[i] + mb[i], 0, 1) : p[i];
    alpha[i] = clamp((v - 0.18) / 0.7, 0, 1) * 255;         // pull the edge in a touch: no halo of the old background
  }
  return alpha;
}

/** What the light in the photo was like, from the paper or table around the product and from the product itself. */
function measure(image, alpha) {
  const { width: w, height: h } = image, px = ctx2d(image).getImageData(0, 0, w, h).data;
  const bg = [[], [], []], hist = new Uint32Array(256);
  let count = 0;
  for (let i = 0; i < alpha.length; i += 7) {
    const j = i * 4;
    if (alpha[i] < 4) { if (i % 5 === 0) for (let k = 0; k < 3; k++) bg[k].push(px[j + k]); }
    else if (alpha[i] > 200) { hist[Math.round(px[j] * 0.299 + px[j + 1] * 0.587 + px[j + 2] * 0.114)]++; count++; }
  }
  // A near-grey background shows the colour of the light: take that colour out (gently, at most 14%).
  let gain = [1, 1, 1];
  if (bg[0].length > 400) {
    const mid = bg.map((v) => v.sort((a, b) => a - b)[v.length >> 1]), avg = (mid[0] + mid[1] + mid[2]) / 3;
    if (avg > 70 && Math.max(...mid) - Math.min(...mid) < avg * 0.28) gain = mid.map((v) => clamp(1 + (avg / v - 1) * 0.8, 0.86, 1.14));
  }
  const at = (part) => { let s = 0; for (let v = 0; v < 256; v++) { s += hist[v]; if (s >= count * part) return v; } return 255; };
  const lo = count ? Math.min(20, at(0.005)) : 0, hi = count ? at(0.99) : 255, mid = count ? at(0.5) : 128;
  const scale = clamp(248 / Math.max(1, hi - lo), 1, 1.55);
  const gamma = clamp(1 - (105 - mid * scale) / 520, 0.84, 1);
  // The glare of a lamp is a few very bright spots in a photo that is dull everywhere else. Lift the rest without
  // washing out those spots; a product that is dark by itself is left dark.
  const light = count ? clamp((at(0.9) - lo) * scale / 255, 0, 0.99) ** gamma : 1;
  const lift = clamp(Math.log(0.2) / Math.log(1 - light), 1, 1 + 0.5 * clamp((light - 0.3) / 0.22, 0, 1));
  return { gain, lo, scale, gamma, lift };
}

/** How sharp the product is: average edge strength at a fixed size. */
function sharpness(image, alpha) {
  const k = Math.min(1, 900 / Math.max(image.width, image.height)), w = Math.round(image.width * k), h = Math.round(image.height * k);
  const c = canvas(w, h), g = ctx2d(c); g.drawImage(image, 0, 0, w, h);
  const px = g.getImageData(0, 0, w, h).data, l = new Float32Array(w * h), v = [];
  for (let i = 0; i < l.length; i++) l[i] = px[i * 4] * 0.299 + px[i * 4 + 1] * 0.587 + px[i * 4 + 2] * 0.114;
  for (let y = 2; y < h - 2; y += 2) for (let x = 2; x < w - 2; x += 2) {
    const i = y * w + x;
    if (alpha[Math.min(image.height - 1, Math.round(y / k)) * image.width + Math.min(image.width - 1, Math.round(x / k))] > 200) v.push(Math.abs(4 * l[i] - l[i - 1] - l[i + 1] - l[i - w] - l[i + w]));
  }
  v.sort((a, b) => a - b);
  return v.length > 50 ? v[Math.floor(v.length * 0.95)] : 99;
}

/** A small product on a white board or card (26 Dec 2026): the model takes the whole board for the product. When what it
    found is a plain, pale rectangle, look again at what lies on it, with everything around the board painted over.
    `sure`: one single thing on a plain white or grey surface. Earrings on their card come in pairs: the card stays. */
async function onBoard(full, m) {
  const N = FIRST, NN = N * N, on = m.map((v) => (v > 0.5 ? 1 : 0)), out = outside(on, N), whole = on.map((_, i) => (out[i] ? 0 : 1));
  const area = whole.reduce((a, v) => a + v, 0);
  if (area < NN * 0.08 || squareness(whole, N, full.width / full.height) < 0.85) return null;
  const edge = Math.max(5, Math.round(Math.sqrt(area) * 0.03)), board = shrink(whole, edge), inner = shrink(board, edge);
  const c = canvas(N, N), g = ctx2d(c); g.imageSmoothingQuality = 'high'; g.drawImage(full, 0, 0, N, N);
  const px = g.getImageData(0, 0, N, N).data, rim = [];
  for (let i = 0; i < NN; i++) if (board[i] && !inner[i]) rim.push(i);
  if (rim.length < 200) return null;
  const pale = [0, 1, 2].map((k) => middle(rim.map((i) => px[i * 4 + k])));
  const far = (d, i) => Math.max(...pale.map((v, k) => Math.abs(d[i * 4 + k] - v)));
  if (Math.min(...pale) < 105 || Math.max(...pale) - Math.min(...pale) > 42 || rim.filter((i) => far(px, i) < 45).length < rim.length * 0.85) return null;

  const b = boxOf(board, N, N), x = b.x0 * full.width, y = b.y0 * full.height, w = (b.x1 - b.x0) * full.width, h = (b.y1 - b.y0) * full.height;
  const hole = canvas(N, N), hg = ctx2d(hole), im = hg.createImageData(N, N);
  for (let i = 0; i < NN; i++) im.data[i * 4 + 3] = board[i] * 255;
  hg.putImageData(im, 0, 0);
  const cut = canvas(w, h), cg = ctx2d(cut);
  cg.imageSmoothingQuality = 'high'; cg.drawImage(hole, b.x0 * N, b.y0 * N, (b.x1 - b.x0) * N, (b.y1 - b.y0) * N, 0, 0, cut.width, cut.height);
  cg.globalCompositeOperation = 'source-in'; cg.drawImage(full, x, y, w, h, 0, 0, cut.width, cut.height);
  // Let the board's own colours run out over what was around it, so no edge is left for the model to see.
  let from = cut; const runs = [48, 24, 12, 6, 3, 1].map((n) => { const t = canvas(n, n), tg = ctx2d(t); tg.imageSmoothingQuality = 'high'; tg.drawImage(from, 0, 0, n, n); return from = t; });
  cg.globalCompositeOperation = 'destination-over';
  for (const t of runs) for (let i = 0; i < 3; i++) cg.drawImage(t, 0, 0, cut.width, cut.height);
  cg.fillStyle = `rgb(${pale.join()})`; cg.fillRect(0, 0, cut.width, cut.height);

  const m2 = await findProduct(cut, N), b2 = boxOf(m2, N, N);
  if (!b2 || b2.cover < 0.004 || b2.cover > 0.6 || Math.min(b2.x0, b2.y0, 1 - b2.x1, 1 - b2.y1) < 0.02) return null;
  g.drawImage(cut, 0, 0, N, N);
  const px2 = g.getImageData(0, 0, N, N).data, item = m2.map((v) => (v > 0.3 ? 1 : 0));
  let bold = 0, size = 0;
  for (let i = 0; i < NN; i++) {
    if (item[i]) { size++; if (far(px2, i) > 30) bold++; }
  }
  if (bold < size * 0.2) return null;
  const { label, count } = patchesOf(item, N), sizes = new Array(count + 1).fill(0);
  for (const l of label) if (l) sizes[l]++;
  const one = Math.max(...sizes) > size * 0.9, plain = Math.max(...pale) - Math.min(...pale) < 24;
  return { full: cut, m: m2, b: b2, sure: one && plain && b2.cover > 0.02 && b2.cover < 0.4 };
}

/** `board`: true = take the board away, false = keep it, not given = decide by the photo. */
async function open(id, file, board) {
  let bmp;
  try { bmp = await createImageBitmap(file); } catch { throw new Error('This file is not a photo the phone can open. Please use a JPG or PNG.'); }
  const k = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
  let full = canvas(bmp.width * k, bmp.height * k);
  const g = ctx2d(full); g.imageSmoothingQuality = 'high'; g.drawImage(bmp, 0, 0, full.width, full.height); bmp.close();

  await load();
  postMessage({ type: 'step', id, text: 'Finding the product' });
  let m = await findProduct(full, FIRST), b = boxOf(m, FIRST, FIRST);
  if (!b && kind === GPU) {                                 // nothing found: let the processor look before giving up
    loading = processor(); await loading;
    m = await findProduct(full, FIRST); b = boxOf(m, FIRST, FIRST);
  }
  const all = full, lies = b && board !== false ? await onBoard(full, m) : null, off = !!lies && (board || lies.sure);
  if (off) ({ full, m, b } = lies);
  const notes = [];
  let fill = null, missing = 0;
  // Cut the photo down to the product with some room around it, and look again when it was small in the frame.
  let image = full, rect = { x: 0, y: 0, w: full.width, h: full.height };
  if (b) {
    if (b.x0 < 0.004 || b.y0 < 0.004 || b.x1 > 0.996 || b.y1 > 0.996) notes.push('The product touches the edge of the photo. Step back a little so all of it shows.');
    const mx = (b.x1 - b.x0) * 0.14 + 0.02, my = (b.y1 - b.y0) * 0.14 + 0.02;
    const x0 = Math.max(0, b.x0 - mx) * full.width, y0 = Math.max(0, b.y0 - my) * full.height;
    rect = { x: x0, y: y0, w: Math.min(1, b.x1 + mx) * full.width - x0, h: Math.min(1, b.y1 + my) * full.height - y0 };
    const f = Math.min(1, WORK / Math.max(rect.w, rect.h));
    image = canvas(rect.w * f, rect.h * f);
    const c = ctx2d(image); c.imageSmoothingQuality = 'high';
    c.drawImage(full, rect.x, rect.y, rect.w, rect.h, 0, 0, image.width, image.height);
    // The first look was quick and rough; this careful one only sees the product.
    postMessage({ type: 'step', id, text: 'Cutting it out' });
    const n = kind.look, m2 = await findProduct(image, n), b2 = boxOf(m2, n, n);
    // It only counts when it agrees with the first one.
    const m1 = cropMask(m, rect, full);
    const trace = cropMask(m.faint, rect, full);
    m = b2 && b2.cover > 0.5 * b.cover * (full.width * full.height) / (rect.w * rect.h) ? agree(m2, m1) : m1;
    ({ m, fill, missing } = both(m, trace, image));
    if (missing > 0.25) notes.push('Parts of the product may be missing. If it is see-through or pale, tick "Clear item" below.');
    if (Math.max(b.x1 - b.x0, 0) * full.width < 650 && Math.max(b.y1 - b.y0, 0) * full.height < 650) notes.push('The product is small in this photo. Move closer for a sharper picture.');
  } else notes.push('No product was found. Try a plain background, or use the photo as it is.');
  postMessage({ type: 'step', id, text: 'Setting the light' });
  const alpha = b ? refine(m, image) : new Uint8ClampedArray(image.width * image.height).fill(255);
  if (b && sharpness(image, alpha) < 9) notes.push('This photo looks blurry. Hold the phone still and tap the product to focus.');
  // A smaller copy of the whole photo for "use the photo as it is".
  const wk = Math.min(1, 2000 / Math.max(all.width, all.height)), whole = canvas(all.width * wk, all.height * wk), wg = ctx2d(whole);
  wg.imageSmoothingQuality = 'high'; wg.drawImage(all, 0, 0, whole.width, whole.height);
  photos.set(id, { image, alpha, first: alpha.slice(), whole, light: measure(image, alpha), soft: b && m, fill, file });
  return { notes, found: !!b, chip: kind === GPU, board: lies || board === false ? off : null };
}

/** Drop parts that only the second look kept and the first saw as plain background (like the middle of a ring of nails).
    Only whole patches well away from what the first look found: edges and thin pieces stay. */
function agree(m2, m1) {
  const n = Math.sqrt(m2.length), n1 = Math.sqrt(m1.length), near = box(m1, n1, n1, Math.round(n1 * 0.02)), k = n1 / n;
  const doubt = new Float32Array(m2.length);
  for (let y = 0, i = 0; y < n; y++) for (let x = 0; x < n; x++, i++) if (m2[i] > 0.12 && near[((y * k) | 0) * n1 + ((x * k) | 0)] < 0.03) doubt[i] = 1;
  const patches = dropSpecks(doubt, n), soft = box(patches, n, n, 3);
  for (let i = 0; i < m2.length; i++) m2[i] *= 1 - clamp(soft[i] * 2, 0, 1);
  return dropSpecks(m2, n);
}

const grow = (a, r) => box(a, FIRST, FIRST, r).map((v) => (v > 0.5 / (2 * r + 1) ** 2 ? 1 : 0));
const shrink = (a, r) => box(a, FIRST, FIRST, r).map((v) => (v > 1 - 0.5 / (2 * r + 1) ** 2 ? 1 : 0));
const middle = (v) => v.sort((a, b) => a - b)[v.length >> 1] ?? 0;

/** Give every separate patch of `on` its own number (1, 2, ...). `from`: only the patches these points are in. */
function patchesOf(on, n, from = null) {
  const label = new Int32Array(n * n), stack = [], count = { n: 0 };
  const fill = (s) => {
    label[s] = count.n; stack.push(s);
    while (stack.length) {
      const p = stack.pop(), x = p % n;
      for (const q of [x > 0 ? p - 1 : -1, x < n - 1 ? p + 1 : -1, p - n, p + n]) if (q >= 0 && q < on.length && on[q] && !label[q]) { label[q] = count.n; stack.push(q); }
    }
  };
  if (from) { count.n = 1; for (const s of from) if (on[s] && !label[s]) fill(s); } else for (let s = 0; s < on.length; s++) if (on[s] && !label[s]) { count.n++; fill(s); }
  return { label, count: count.n };
}

/** Everything the outside of the frame can reach without crossing `wall`. */
function outside(wall, n) {
  const rim = [];
  for (let i = 0; i < n; i++) rim.push(i, n * n - 1 - i, i * n, i * n + n - 1);
  return patchesOf(wall.map((v) => (v ? 0 : 1)), n, rim).label;
}

/** A square map drawn at another size. */
function resized(a, to) {
  const n = Math.sqrt(a.length), c = canvas(n, n), g = ctx2d(c), im = g.createImageData(n, n), d = canvas(to, to), dg = ctx2d(d);
  for (let i = 0; i < a.length; i++) { im.data[i * 4] = a[i] * 255; im.data[i * 4 + 3] = 255; }
  g.putImageData(im, 0, 0); dg.imageSmoothingQuality = 'high'; dg.drawImage(c, 0, 0, to, to);
  const px = dg.getImageData(0, 0, to, to).data, out = new Float32Array(to * to);
  for (let i = 0; i < out.length; i++) out[i] = px[i * 4] / 255;
  return out;
}

/** The careful look often loses clear plastic and pale parts that the first look did see (`trace`). Put whole patches of
    those back. Also gives `fill`, the product with every gap closed, for "Clear item", and how much still seems missing. */
function both(m, trace, image) {
  const N = FIRST, NN = N * N, big = Math.sqrt(m.length), small = resized(m, N), solid = small.map((v) => (v > 0.4 ? 1 : 0));
  const c = canvas(N, N), g = ctx2d(c);
  g.imageSmoothingQuality = 'high'; g.drawImage(image, 0, 0, N, N);
  const px = g.getImageData(0, 0, N, N).data;
  const colour = (test) => { const v = [[], [], []]; for (let i = 0; i < NN; i++) if (test(i)) for (let k = 0; k < 3; k++) v[k].push(px[i * 4 + k]); return v[0].length > 60 ? v.map(middle) : null; };
  const ground = colour((i) => small[i] < 0.05 && trace[i] < 0.03);
  const apart = (a) => (ground && a ? Math.max(...a.map((v, k) => Math.abs(v - ground[k]))) : 99);
  // The hard shadow of a phone's flash is dark and warm brown next to the table: never bring that back.
  g.filter = 'blur(3px)'; g.drawImage(c, 0, 0); g.filter = 'none';
  const calm = g.getImageData(0, 0, N, N).data;
  const shadow = (i) => {
    if (!ground) return false;
    const [r, gr, b] = ground.map((v, k) => calm[i * 4 + k] / Math.max(1, v));
    return r < 0.65 && r > gr && gr > b && r - b > 0.35 * r && r - b < 0.66 * r;
  };
  trace = trace.map((v, i) => (v > 0.05 && small[i] < 0.5 && shadow(i) ? 0 : v));
  const lift = trace.map((v) => clamp((v - 0.12) / 0.3, 0, 1));
  const core = shrink(lift.map((v, i) => (v > 0.5 && small[i] < 0.5 ? 1 : 0)), 4), wide = grow(core, 8);
  const { label, count } = patchesOf(wide.map((v, i) => (v && lift[i] > 0.05 ? 1 : 0)), N);
  const near = grow(solid, 6), open = outside(grow(solid, 5), N), yes = new Float32Array(NN);
  const st = Array.from({ length: count + 1 }, () => ({ n: 0, rim: 0, near: 0, open: 0, seen: [] }));
  for (let i = 0; i < NN; i++) if (label[i]) {
    const s = st[label[i]], x = i % N, y = (i / N) | 0;
    s.n++; s.near += near[i]; if (open[i]) s.open++; if (core[i]) s.seen.push(trace[i]);
    if (x < 3 || y < 3 || x >= N - 3 || y >= N - 3) s.rim++;
  }
  const size = solid.reduce((a, v) => a + v, 0), shade = new Set();
  const good = st.map((s, k) => {
    if (!k || !s.seen.length) return false;
    const sure = middle(s.seen), touch = s.near / s.n;
    // Something else lying at the edge of the photo is not the product.
    if (sure < 0.45 || touch < 0.02 || (s.rim > 3 && (touch < 0.4 || sure < 0.7))) return false;
    // A small strip along the outside that is darker than the table in every colour is a shadow, also when the product
    // tints it (red below a red bottle). Nearly black is a real part, such as the tip of a pen.
    const c = ground && s.open > s.n * 0.38 && s.n < size * 0.1 && colour((i) => label[i] === k && core[i]);
    const light = c ? Math.max(...c.map((v, q) => v / Math.max(1, ground[q]))) : 1;
    if (light > 0.22 && light < 0.97) { shade.add(k); return false; }
    // A closed-in patch with the colour of the table is the table (the middle of a ring of nails).
    return s.open > s.n * 0.02 || apart(colour((i) => label[i] === k && core[i])) >= 14;
  });
  for (let i = 0; i < NN; i++) if (good[label[i]]) yes[i] = 1;
  const add = grow(yes, 6).map((v, i) => (v ? lift[i] : 0)), now = small.map((v, i) => (Math.max(v, add[i]) > 0.4 ? 1 : 0));
  // Close the gaps: include weak traces close by, then everything that is shut in.
  const by = grow(now, 70), weak = grow(shrink(trace.map((v) => (v > 0.05 ? 1 : 0)), 1), 1).map((v, i) => (now[i] || (v && by[i]) ? 1 : 0));
  const R = 26, P = N + 2 * R + 4, pad = new Float32Array(P * P), o = R + 2;
  for (let y = 0; y < N; y++) pad.set(weak.subarray(y * N, y * N + N), (y + o) * P + o);
  const wideP = box(pad, P, P, R).map((v) => (v > 0.5 / (2 * R + 1) ** 2 ? 1 : 0)), shut = box(wideP, P, P, R).map((v) => (v > 1 - 0.5 / (2 * R + 1) ** 2 ? 1 : 0)), out = outside(shut, P);
  const fill = new Float32Array(NN), gap = new Float32Array(NN);
  let area = 0, missing = 0;
  for (let y = 0, i = 0; y < N; y++) for (let x = 0; x < N; x++, i++) { fill[i] = weak[i] || !out[(y + o) * P + x + o] ? 1 : 0; gap[i] = fill[i] && !now[i] ? 1 : 0; area += now[i]; }
  const deep = shrink(gap, 3);
  for (let i = 0; i < NN; i++) {
    if (shade.has(label[i])) continue;
    if (gap[i] && trace[i] > 0.05) missing++;
    if (deep[i] && ground && !shadow(i) && apart([px[i * 4], px[i * 4 + 1], px[i * 4 + 2]]) > 25) missing++;
  }
  const up = resized(add, big), whole = boxed(now, N), all = whole && resized(whole, big);
  if (whole) missing = 0;
  return { m: m.map((v, i) => Math.max(v, up[i], all ? all[i] : 0)), fill, missing: missing / Math.max(1, area) };
}

/** A box has no holes: white print the colour of the table was cut out of it (26 Dec 2026, a striped perfume box).
    When the outline is a rectangle, seen a little from the side or not, gives everything just inside it. A ring or a
    pair of hoops fills far less of its rectangle (a circle 79%), so their open middles stay open. */
function boxed(now, n) {
  const out = outside(now, n), full = now.map((_, i) => (out[i] ? 0 : 1));
  return full.reduce((a, v) => a + v, 0) >= n * n * 0.02 && squareness(full, n) > 0.85 ? box(shrink(full, 4), n, n, 1) : null;
}

/** How much of the tightest rectangle around it (at any angle) a shape fills. `wide`: width / height of the real photo. */
function squareness(full, n, wide = 1) {
  const ends = [];
  let area = 0, least = Infinity;
  for (let y = 0; y < n; y++) {
    let a = -1, b = -1;
    for (let x = 0; x < n; x++) if (full[y * n + x]) { area++; b = x; if (a < 0) a = x; }
    if (a >= 0) ends.push([a * wide, y], [(b + 1) * wide, y], [a * wide, y + 1], [(b + 1) * wide, y + 1]);
  }
  for (let t = 0; t < 90; t++) {
    const c = Math.cos(t * Math.PI / 180), s = Math.sin(t * Math.PI / 180), u = ends.map(([x, y]) => x * c + y * s), v = ends.map(([x, y]) => y * c - x * s);
    least = Math.min(least, (Math.max(...u) - Math.min(...u)) * (Math.max(...v) - Math.min(...v)));
  }
  return area * wide / least;
}

/** "Clear item": keep everything inside the outline of the product, or go back to the normal cut-out. */
function clear(id, on) {
  const p = photos.get(id);
  if (!p.fill) return;
  let m = p.soft;
  if (on) { const f = resized(box(p.fill, FIRST, FIRST, 2), Math.sqrt(m.length)); m = m.map((v, i) => Math.max(v, f[i])); }
  p.alpha = refine(m, p.image); p.first = p.alpha.slice(); p.light = measure(p.image, p.alpha);
}

function cropMask(m, r, full) {
  const N = FIRST;
  const a = canvas(N, N), g = ctx2d(a), im = g.createImageData(N, N);
  for (let i = 0; i < m.length; i++) { im.data[i * 4] = m[i] * 255; im.data[i * 4 + 3] = 255; }
  g.putImageData(im, 0, 0);
  const c = canvas(N, N), d = ctx2d(c), kx = N / full.width, ky = N / full.height;
  d.imageSmoothingQuality = 'high'; d.drawImage(a, r.x * kx, r.y * ky, r.w * kx, r.h * ky, 0, 0, N, N);
  const px = d.getImageData(0, 0, N, N).data, out = new Float32Array(N * N);
  for (let i = 0; i < out.length; i++) out[i] = px[i * 4] / 255;
  return out;
}

/** The product with corrected light, clean edge colours and its cut-out, on a transparent canvas. */
function cutout(p, bright) {
  const { image, alpha, light } = p, { width: w, height: h } = image;
  const src = ctx2d(image).getImageData(0, 0, w, h), d = src.data;
  // Edge pixels still carry a little of the old background. Take their colour from just inside the product.
  const inner = canvas(w, h), ig = ctx2d(inner), solid = new ImageData(new Uint8ClampedArray(d), w, h);
  for (let i = 0; i < alpha.length; i++) solid.data[i * 4 + 3] = alpha[i] > 245 ? 255 : 0;
  ig.putImageData(solid, 0, 0);
  const spread = canvas(w, h), sg = ctx2d(spread);
  sg.filter = `blur(${Math.max(2, Math.round(Math.max(w, h) / 420))}px)`; sg.drawImage(inner, 0, 0);
  const s = sg.getImageData(0, 0, w, h).data;
  // Depth: print and shapes stand out more against what is around them (not at the edges, so no bright rim).
  const wide = canvas(w, h), wg = ctx2d(wide);
  wg.filter = `blur(${Math.max(6, Math.round(Math.max(w, h) / 90))}px)`; wg.drawImage(inner, 0, 0);
  const far = wg.getImageData(0, 0, w, h).data;
  const table = [0, 1, 2].map((k) => Uint8ClampedArray.from({ length: 256 }, (_, v) => {
    const t = 1 - (1 - clamp((v * light.gain[k] - light.lo) * light.scale / 255, 0, 1) ** (light.gamma * 2 ** (-bright * 0.9))) ** light.lift;
    return (t + (t - 0.5) * 0.04 * 4 * t * (1 - t)) * 255;   // a touch of contrast in the mid-tones
  }));
  for (let i = 0, j = 0; i < alpha.length; i++, j += 4) {
    const a = alpha[i];
    if (!a) { d[j + 3] = 0; continue; }
    const mix = a < 250 && s[j + 3] > 12 ? 1 - a / 255 : 0;
    const deep = a > 245 && far[j + 3] > 40 ? clamp(((d[j] - far[j]) * 0.299 + (d[j + 1] - far[j + 1]) * 0.587 + (d[j + 2] - far[j + 2]) * 0.114) * 0.2, -16, 16) : 0;
    for (let k = 0; k < 3; k++) d[j + k] = table[k][clamp(Math.round((mix ? d[j + k] + (s[j + k] - d[j + k]) * mix : d[j + k]) + deep), 0, 255)];
    d[j + 3] = a;
  }
  const out = canvas(w, h); ctx2d(out).putImageData(src, 0, 0);
  return out;
}

function turned(src, deg) {
  if (!deg) return src;
  const r = deg * Math.PI / 180, c = Math.abs(Math.cos(r)), s = Math.abs(Math.sin(r));
  const out = canvas(src.width * c + src.height * s, src.width * s + src.height * c), g = ctx2d(out);
  g.imageSmoothingQuality = 'high'; g.translate(out.width / 2, out.height / 2); g.rotate(r); g.drawImage(src, -src.width / 2, -src.height / 2);
  return out;
}

function backdrop(g) {
  const f = g.createLinearGradient(0, 0, 0, H), css = (c) => `rgb(${c.join()})`;
  f.addColorStop(0, css(IVORY_TOP)); f.addColorStop(0.45, css(IVORY_TOP)); f.addColorStop(1, css(IVORY_BOTTOM));
  g.fillStyle = f; g.fillRect(0, 0, W, H);
}

/** Radius 1.6, only where there is real detail (not the grain of a phone photo), and never so much that edges glow. */
function sharpen(c) {
  const g = ctx2d(c), im = g.getImageData(0, 0, W, H), soft = canvas(W, H), sg = ctx2d(soft);
  sg.filter = 'blur(1.6px)'; sg.drawImage(c, 0, 0);
  const d = im.data, s = sg.getImageData(0, 0, W, H).data;
  for (let i = 0; i < d.length; i++) if ((i & 3) !== 3) { const v = d[i] - s[i]; if (v > 3 || v < -3) d[i] += clamp(v * 0.95, -34, 34); }
  g.putImageData(im, 0, 0);
}

async function compose(id, o) {
  const p = photos.get(id), c = canvas(W, H), g = ctx2d(c);
  g.imageSmoothingQuality = 'high';
  if (o.plain) {
    // The photo as it is: the whole photo, framed to the shop's 4:5 shape.
    const t = turned(p.whole, o.turn), k = Math.max(W / t.width, H / t.height) * (o.size ?? 1);
    backdrop(g);
    if (o.bright) g.filter = `brightness(${1 + o.bright * 0.35})`;
    g.drawImage(t, (W - t.width * k) / 2, (H - t.height * k) / 2, t.width * k, t.height * k);
    g.filter = 'none';
  } else {
    const t = turned(cutout(p, o.bright), o.turn), a = ctx2d(t).getImageData(0, 0, t.width, t.height).data, m = new Float32Array(t.width * t.height);
    for (let i = 0; i < m.length; i++) m[i] = a[i * 4 + 3] / 255;
    const b = boxOf(m, t.width, t.height, 0.08);
    if (!b) throw new Error('Everything was wiped out. Tap Undo.');
    const bx = b.x0 * t.width, by = b.y0 * t.height, bw = (b.x1 - b.x0) * t.width, bh = (b.y1 - b.y0) * t.height;
    const k = Math.min(W * 0.78 / bw, H * 0.74 / bh) * (o.size ?? 1), dw = bw * k, dh = bh * k, x = (W - dw) / 2, y = H * 0.53 - dh / 2;
    backdrop(g);
    // Soft shadow under the product.
    const shape = canvas(W, H), sg = ctx2d(shape), flat = dh / 10;
    sg.drawImage(t, bx, by, bw, bh, x, y + dh - flat / 2, dw, flat);
    sg.globalCompositeOperation = 'source-in'; sg.fillStyle = 'rgb(120,100,70)'; sg.fillRect(0, 0, W, H);
    g.filter = 'blur(28px)'; g.globalAlpha = 0.28; g.drawImage(shape, 0, 0); g.filter = 'none'; g.globalAlpha = 1;
    g.drawImage(t, bx, by, bw, bh, x, y, dw, dh);
  }
  sharpen(c);
  return c.convertToBlob({ type: 'image/jpeg', quality: 0.93 });
}

/** For the touch-up screen: the photo and its cut-out at a size the screen can handle. */
async function forBrush(id) {
  const { image, alpha } = photos.get(id), k = Math.min(1, 1100 / Math.max(image.width, image.height));
  const c = canvas(image.width * k, image.height * k), g = ctx2d(c); g.drawImage(image, 0, 0, c.width, c.height);
  const mask = canvas(image.width, image.height), mg = ctx2d(mask), im = mg.createImageData(image.width, image.height);
  for (let i = 0; i < alpha.length; i++) im.data[i * 4 + 3] = alpha[i];
  mg.putImageData(im, 0, 0);
  const small = canvas(c.width, c.height); ctx2d(small).drawImage(mask, 0, 0, c.width, c.height);
  return { photo: c.transferToImageBitmap(), mask: small.transferToImageBitmap() };
}

/** Finger strokes from the touch-up screen: points are 0..1 of the photo, size is 0..1 of its width. */
function brush(id, strokes) {
  const p = photos.get(id), { width: w, height: h } = p.image, c = canvas(w, h), g = ctx2d(c), im = g.createImageData(w, h);
  for (let i = 0; i < p.alpha.length; i++) im.data[i * 4 + 3] = p.alpha[i];
  g.putImageData(im, 0, 0);
  g.lineCap = g.lineJoin = 'round';
  for (const s of strokes) {
    g.globalCompositeOperation = s.erase ? 'destination-out' : 'source-over';
    g.lineWidth = s.size * w; g.filter = `blur(${Math.max(0.5, s.size * w * 0.04)}px)`;
    g.beginPath(); s.points.forEach(([x, y], i) => (i ? g.lineTo(x * w, y * h) : g.moveTo(x * w, y * h)));
    if (s.points.length === 1) g.lineTo(s.points[0][0] * w + 0.1, s.points[0][1] * h);
    g.stroke();
  }
  const a = g.getImageData(0, 0, w, h).data;
  for (let i = 0; i < p.alpha.length; i++) p.alpha[i] = a[i * 4 + 3];
  p.light = measure(p.image, p.alpha);
}

const jobs = {
  load,
  open: ({ id, file }) => open(id, file),
  board: ({ id, off }) => open(id, photos.get(id).file, off),
  compose: async ({ id, look }) => ({ blob: await compose(id, look) }),
  forBrush: ({ id }) => forBrush(id),
  brush: ({ id, strokes }) => brush(id, strokes),
  clear: ({ id, on }) => clear(id, on),
  resetBrush: ({ id }) => { const p = photos.get(id); p.alpha = p.first.slice(); p.light = measure(p.image, p.alpha); },
  close: ({ id }) => { photos.delete(id); },
};
let queue = Promise.resolve();                              // one job at a time: phones have little memory
onmessage = ({ data }) => {
  queue = queue.then(async () => {
    try { postMessage({ type: 'done', job: data.job, result: await jobs[data.do](data) }); }
    catch (e) { postMessage({ type: 'done', job: data.job, error: e?.message || String(e) }); }
  });
};
