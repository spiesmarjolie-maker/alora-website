"""Press-on nail photos: take the white marble circle out of the middle of the nail ring, so only the plain background shows.
   python tools/nail-centres.py <out folder>   (reads public/media/p/{slug}-1600.webp and -cut-1200.webp)"""
import sys, cv2, numpy as np
from PIL import Image
from scipy import ndimage as nd
# slug: ring middle (x, y as a fraction), widest reach of the circle, darkest marble value, most colour the marble has
N = {'blue-marble-glitter': (.503, .714, .13, 150, 20), 'sassy-glitter-galore': (.49, .69, .13, 120, 22), 'culture-blue': (.46, .723, .1, 120, 16), 'sassy-drip': (.497, .68, .13, 120, 18),
     'petite-matt': (.49, .675, .19, 205, 14), 'creamy-gloss': (.503, .69, .16, 190, 14), 'poch-desire': (.49, .70, .105, 205, 12), 'creamy-rose': (.467, .70, .105, 185, 9),
     'poch-desire-2': (.515, .69, .125, 195, 9), 'sassy-matt': (.479, .383, .115, 130, 14), 'poch-desire-black': (.515, .694, .15, 205, 10), 'creamy-love-2': (.497, .36, .155, 130, 14), 'culture-gold': (.58, .69, .085, 150, 30)}
out = sys.argv[1]; rows = []; rows2 = []
for n, (fx, fy, R, v, c) in N.items():
    im = np.asarray(Image.open(f'public/media/p/{n}-1600.webp').convert('RGB')).copy(); H, W = im.shape[:2]
    cut = np.asarray(Image.open(f'public/media/p/{n}-cut-1600.webp').convert('RGBA')).copy()
    a = im.astype(int); ok = (a.min(2) >= v) & (np.ptp(a, axis=2) <= c)
    yy, xx = np.mgrid[:H, :W]; d = np.hypot(xx - fx * W, yy - fy * H); ok &= d < R * W
    ok = nd.binary_opening(ok, iterations=2) | (d < .02 * W)
    lab, _ = nd.label(ok); m = lab == lab[int(fy * H), int(fx * W)]
    m = nd.binary_fill_holes(nd.binary_closing(m, iterations=5)) ; m = nd.binary_dilation(m, iterations=2)
    s = cv2.GaussianBlur(m.astype(np.float32), (0, 0), (24 if n == 'culture-gold' else 1.6) * W / 1200)[..., None]
    bg = np.repeat(np.median(a[:, :int(.02 * W)], axis=1)[:, None], W, 1)      # the plain background, row by row
    new = (a * (1 - s) + bg * s).round().astype('uint8')
    Image.fromarray(new).save(f'{out}/{n}.png')
    ch, cw = cut.shape[:2]; print(n, (W, H), (cw, ch), int(m.sum()))
    # the cut-out (same nails, no background): find where it sits in the photo, then open the same hole in it
    g = cv2.cvtColor(im, cv2.COLOR_RGB2GRAY); al = cut[..., 3:] / 255.; fl = (cut[..., :3] * al + bg.mean((0, 1)) * (1 - al)).astype('uint8'); gc = cv2.cvtColor(fl, cv2.COLOR_RGB2GRAY)
    def match(k, q=.25):
        t = cv2.resize(gc, None, fx=k * q, fy=k * q, interpolation=cv2.INTER_AREA); b = cv2.resize(g, None, fx=q, fy=q, interpolation=cv2.INTER_AREA)
        if t.shape[0] >= b.shape[0] or t.shape[1] >= b.shape[1]: return -1, 0, 0, k
        _, sc, _, p = cv2.minMaxLoc(cv2.matchTemplate(b, t, cv2.TM_CCOEFF_NORMED)); return sc, p[0] / q, p[1] / q, k
    best = max(match(k) for k in np.arange(.7, 1.65, .01)); best = max(match(k, .5) for k in np.arange(best[3] - .012, best[3] + .013, .002)); sc, px, py, k = best
    hole = cv2.warpAffine(s[..., 0], np.float32([[1 / k, 0, -px / k], [0, 1 / k, -py / k]]), (cw, ch))
    cut[..., 3] = (cut[..., 3] * (1 - hole)).astype('uint8'); Image.fromarray(cut).save(f'{out}/{n}-cut.png'); print('  cut match', round(sc, 3), round(k, 3))
    r = int(W * .3); box = (int(fx * W) - r, int(fy * H) - r, int(fx * W) + r, int(fy * H) + r)
    rows.append(Image.fromarray(new).crop(box).resize((400, 400)))
    c2 = Image.fromarray(cut); c2.thumbnail((400, 400)); t = Image.new('RGB', (400, 400), '#4a3a22'); t.paste(c2, (0, 0), c2); rows2.append(t)
rows += [Image.new('RGB', (400, 400))] + rows2
sh = Image.new('RGB', (2800, 1600))
for k, i in enumerate(rows): sh.paste(i, (k % 7 * 400, k // 7 * 400))
sh.save(out + '/_nails.jpg', quality=90)
