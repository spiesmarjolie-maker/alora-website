"""Coloured tumblers: give the straw the colour of the tumbler, as solid plastic instead of see-through glass.
   python tools/straw-colour.py <out folder>"""
import sys, os, cv2, numpy as np
from PIL import Image
# photo: straw colour, y where the lid starts, y where the straw goes into it (fractions of the height)
N = {'purple-glass-fynbos-tumbler': ('#8d4fc0', .215, 0.2183), 'blue-glass-floral-tumbler': ('#2fc3a4', .215, 0.2224), 'pink-glass-floral-tumbler': ('#f0a39a', .23, 0.2327),
     'holly-jolly-scrunchie-tumbler-combo': ('#1f9a63', .225, 0.2358), 'purple-floral-tumbler-and-hairclip': ('#9055cc', .222, 0.2347), 'camping-weekend-uv-dtf-2': ('#f2a49c', .21, 0.2204),
     'best-teacher-ever-floral-uv-dtf-2': ('#7b3fb8', .205, 0.2276), 'weekend-forecast-uv-dtf': ('#f07fb4', .2, 0.2204), 'teacher-nutrition-facts-uv-dtf-2': ('#2cbcc4', .2, 0.2194),
     'teacher-life-polka-dot-uv-dtf': ('#7d40b4', .205, 0.2235), 'teacher-life-pink-butterfly-uv-dtf-2': ('#7d40b4', .2, 0.2224), 'teacher-life-green-books-2': ('#2cbcc4', .2, 0.2194),
     'teacher-life-floral-uv-dtf': ('#f07fb4', .21, 0.2317), 'sit-by-the-campfire-uv-dtf': ('#f07fb4', .2, 0.2224), 'orange-pink-book-uv-dtf': ('#f07fb4', .19, 0.2132), 'wrap-u026': ('#b493dd', .145, 0.156)}
out = sys.argv[1]; show = []
def find(n):
    import glob
    g = [p for p in glob.glob(f'public/media/p/{n}*-1600.webp') if '-cut-' not in p and p[:-10].endswith(n)]
    return g[0][:-10]
for n, (hexc, lid, foot) in N.items():
    p = find(n); new26 = n == 'wrap-u026'   # redrawn by wrap-mockup.py
    im = np.asarray(Image.open('storage/enhanced/shop/wrap-u026.jpg' if new26 else p + '-1600.webp').convert('RGB')).astype(np.float32); H, W = im.shape[:2]
    top, pts = None, []
    soft = cv2.GaussianBlur(im, (0, 0), 1.5); x0, x1 = int(.36 * W), int(.8 * W)
    for y in range(0, int(lid * H) - int(.012 * H)):
        row = soft[y, x0:x1]; bg = np.linspace(row[:12].mean(0), row[-12:].mean(0), x1 - x0); d = np.abs(row - bg).sum(1)
        hit = np.flatnonzero(d > 26)
        if len(hit) > 4 and .025 * W < hit[-1] - hit[0] < .11 * W: pts.append((y, x0 + hit[0], x0 + hit[-1]))
    P = np.array(pts); P = P[(P[:, 0] > P[0, 0] + 12)] if len(P) > 60 else P; top = pts[0][0]
    def fit(col):
        a = P[:, 0].astype(float); b = P[:, col].astype(float); ok = np.ones(len(a), bool)
        for _ in range(6):
            k = np.polyfit(a[ok], b[ok], 1); r = np.abs(np.polyval(k, a) - b); ok = r < max(1.5, 2 * np.median(r))
        return k
    L, R = fit(1), fit(2); m = (L[0] + R[0]) / 2; mid = np.polyval(L, top) + np.polyval(R, top); wid = np.median(np.polyval(R, P[:, 0]) - np.polyval(L, P[:, 0]))
    # draw at 3x for smooth edges: u runs across the straw (-1..1), v down along it
    q = 3; hh = int(foot * H) + 4; yy, xx = np.mgrid[0:hh * q, x0 * q:x1 * q].astype(np.float32); yy = (yy + .5) / q; xx = (xx + .5) / q
    cx = mid / 2 + m * (yy - top); u = (xx - cx) / (wid / 2 + .8)
    rise = wid * .13                                               # the round end of the tube, seen a little from above
    arc = lambda s: s * rise * np.sqrt(np.clip(1 - u * u, 0, 1)) + m * 0
    tilt = -m * (xx - cx)                                          # the end is square to the straw, not to the photo
    v = yy - (top + rise) - tilt
    body = (np.abs(u) < 1) & (v > -arc(1)) & (yy < foot * H - rise * .8 + arc(.8)); mouth = (np.abs(u) < 1) & (np.abs(v) < arc(1)); inner = (np.abs(u) < .78) & (np.abs(v) < arc(1) - wid * .035)
    c = np.array([int(hexc[i:i + 2], 16) for i in (1, 3, 5)], np.float32)
    shade = .80 + .26 * np.exp(-((u + .28) / .38) ** 2) - .24 * np.clip(u, 0, 1) ** 2 - .10 * (np.abs(u) > .9)
    col = c * shade[..., None]; gl = (.55 * np.exp(-((u + .42) / .10) ** 2))[..., None]; col = col * (1 - gl) + 255 * gl * .97 + col * 0
    col[mouth] = np.clip(c * 1.12 + 14, 0, 255); col[inner] = c * .55
    near = np.clip((yy - (foot * H - .035 * H)) / (.035 * H), 0, 1)[..., None]; col *= 1 - .16 * near   # soft shade where it meets the lid
    a = body.astype(np.float32)[..., None]
    down = lambda z: cv2.resize(z, (x1 - x0, hh), interpolation=cv2.INTER_AREA)
    A = down(a); C = down(col * a) / np.maximum(A, 1e-4)[..., None]
    lay = np.zeros((H, W, 4), np.float32); lay[:hh, x0:x1, :3] = np.clip(C, 0, 255); lay[:hh, x0:x1, 3] = A
    new = im * (1 - lay[..., 3:]) + lay[..., :3] * lay[..., 3:]; b = os.path.basename(p); Image.fromarray(new.clip(0, 255).astype('uint8')).save(f'{out}/{b}.png')
    print(b, (W, H), 'top', top, 'w', round(wid), 'slope', round(m, 3), len(P))
    s = Image.fromarray(new.clip(0, 255).astype('uint8')).crop((int(.3 * W), 0, int(.85 * W), int(.36 * H))); show.append(s.resize((440, int(440 * s.height / s.width))))
    cutf = p + '-cut-1600.webp'
    if os.path.exists(cutf) and not new26:
        cut = np.asarray(Image.open(cutf).convert('RGBA')).copy(); ch, cw = cut.shape[:2]; al = cut[..., 3:] / 255.
        g = cv2.cvtColor(im.astype('uint8'), cv2.COLOR_RGB2GRAY); gc = cv2.cvtColor((cut[..., :3] * al + im[:8].mean((0, 1)) * (1 - al)).astype('uint8'), cv2.COLOR_RGB2GRAY)
        def match(k, q=.25):
            t = cv2.resize(gc, None, fx=k * q, fy=k * q, interpolation=cv2.INTER_AREA); z = cv2.resize(g, None, fx=q, fy=q, interpolation=cv2.INTER_AREA); z = cv2.copyMakeBorder(z, 20, 20, 20, 20, cv2.BORDER_REPLICATE)
            if t.shape[0] >= z.shape[0] or t.shape[1] >= z.shape[1]: return -1, 0, 0, k
            _, sc, _, o = cv2.minMaxLoc(cv2.matchTemplate(z, t, cv2.TM_CCOEFF_NORMED)); return sc, (o[0] - 20) / q, (o[1] - 20) / q, k
        best = max(match(k) for k in np.arange(.7, 1.75, .01)); best = max(match(k, .5) for k in np.arange(best[3] - .012, best[3] + .013, .002)); sc, px, py, k = best
        l2 = cv2.warpAffine(lay, np.float32([[1 / k, 0, -px / k], [0, 1 / k, -py / k]]), (cw, ch), flags=cv2.INTER_LINEAR)
        a2 = l2[..., 3:]; a0 = cut[..., 3:] / 255.; ao = a2 + a0 * (1 - a2); rgb = (l2[..., :3] * a2 + cut[..., :3] * a0 * (1 - a2)) / np.maximum(ao, 1e-4)
        Image.fromarray(np.dstack([rgb, ao * 255]).clip(0, 255).astype('uint8')).save(f'{out}/{b}-cut.png'); print('   cut', round(sc, 3), round(k, 3))
h = max(s.height for s in show); sh = Image.new('RGB', (440 * 6, h * 3), 'white')
for i, s in enumerate(show): sh.paste(s, (i % 6 * 440, i // 6 * h))
sh.save(out + '/_straws.jpg', quality=90)
