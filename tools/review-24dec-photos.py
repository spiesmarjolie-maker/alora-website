"""Owner's iPad review 24 Dec: products off their white/grey/messy backgrounds and onto the shop's ivory.
   python tools/review-24dec-photos.py <folder with {name}-src.png and BiRefNet {name}-cut.png> <out folder> [names]"""
import sys, cv2, numpy as np
from PIL import Image
sys.path.insert(0, 'tools')
from photos import on_backdrop, backdrop, W, H
S, O = sys.argv[1], sys.argv[2]
rd = lambda n: np.asarray(Image.open(f'{S}/{n}.png').convert('RGB'))
cut = lambda n: np.asarray(Image.open(f'{S}/{n}-cut.png').convert('RGBA'))[..., 3].copy()
IV = np.array([248, 243, 233.]) / 255
def poly(shape, *ps, k=1.):
    m = np.zeros(shape[:2], np.uint8)
    for p in ps: cv2.fillPoly(m, [np.int32(np.array(p) * k)], 255, cv2.LINE_AA)
    return m
def grab(img, m, band=9, it=4):
    g = np.full(m.shape, cv2.GC_BGD, np.uint8); e = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (2 * band + 1,) * 2)
    g[cv2.dilate(m, e) > 127] = cv2.GC_PR_BGD; g[m > 127] = cv2.GC_PR_FGD; g[cv2.erode(m, e, borderValue=255) > 127] = cv2.GC_FGD
    cv2.grabCut(img[..., ::-1].copy(), g, None, np.zeros((1, 65)), np.zeros((1, 65)), it, cv2.GC_INIT_WITH_MASK)
    r = np.uint8((g == 1) | (g == 3)) * 255
    return cv2.morphologyEx(cv2.morphologyEx(r, cv2.MORPH_OPEN, np.ones((7, 7))), cv2.MORPH_CLOSE, np.ones((9, 9)))
soft = lambda a, shrink=1, s=1.1: cv2.GaussianBlur(cv2.erode(a, np.ones((2 * shrink + 1,) * 2, np.uint8), borderValue=255), (0, 0), s)
def rgba(rgb, a): return Image.fromarray(np.dstack([np.clip(rgb, 0, 255).astype('uint8'), a]))
def warm(rgb, gain=1.1, sat=.16):
    """grey, see-through plastic takes on the ivory it now stands on; coloured things keep their colour"""
    f = rgb.astype(float); mx, mn = f.max(2), f.min(2); s = (mx - mn) / np.maximum(mx, 1); w = (np.clip((sat - s) / sat * 2, 0, 1) * np.clip((mx - 70) / 60, 0, 1))[..., None]
    n = np.clip(f.mean(2, keepdims=True) * gain, 0, 255) * IV
    return f * (1 - w) + n * w
def frame(rgb, a, shadow=.22, dy=0):
    """same framing as the photo itself (things that run off the edge still do), on ivory"""
    im = rgba(rgb, a); s = W / im.width; im = im.resize((W, round(im.height * s)), Image.LANCZOS); bg = backdrop(); y = (H - im.height) // 2 + dy
    sh = Image.new('L', (W, H)); sh.paste(im.getchannel('A'), (10, y + 22)); sh = Image.fromarray(cv2.GaussianBlur(np.asarray(sh), (0, 0), 20)).point(lambda v: v * shadow)
    bg.paste(Image.new('RGB', (W, H), (120, 100, 70)), (0, 0), sh); bg.paste(im, (0, y), im); return bg
def flat(im, w=.8, h=.76, shadow=.3):
    """lying flat, photographed from above: centred on ivory with a soft shadow all along its own outline"""
    im = im.crop(im.getchannel('A').point(lambda v: 255 * (v > 20)).getbbox()); k = min(W * w / im.width, H * h / im.height); im = im.resize((round(im.width * k), round(im.height * k)), Image.LANCZOS)
    x, y = (W - im.width) // 2, (H - im.height) // 2; bg = backdrop(); al = Image.new('L', (W, H)); al.paste(im.getchannel('A'), (x, y))
    for dx, dy, bl, st in ((8, 18, 22, shadow), (3, 5, 5, shadow * .7)):
        sh = Image.new('L', (W, H)); sh.paste(al, (dx, dy)); bg.paste(Image.new('RGB', (W, H), (112, 90, 58)), (0, 0), Image.fromarray(np.uint8(cv2.GaussianBlur(np.asarray(sh), (0, 0), bl) * st)))
    bg.paste(im, (x, y), im); flat.last = im; return bg
def tb1():
    r = rd('tb1-src'); lid = [(222, 357), (246, 640), (262, 848), (280, 884), (320, 894), (1330, 894), (1370, 880), (1396, 830), (1420, 357)]
    tray = [(275, 903), (250, 938), (236, 1050), (211, 1300), (186, 1640), (190, 1698), (216, 1721), (1430, 1721), (1446, 1700), (1438, 1600), (1414, 1150), (1400, 960), (1384, 912), (1340, 893), (300, 893)]
    return flat(rgba(warm(r, 1.17), soft(poly(r.shape, lid, tray))))
def tb2():
    r = rd('tb2-src'); lid = [(196, 345), (232, 612), (300, 640), (1390, 625), (1404, 345)]
    tray = [(262, 612), (240, 630), (226, 680), (197, 900), (161, 1340), (165, 1398), (205, 1413), (525, 1415), (1440, 1410), (1467, 1390), (1465, 1330), (1430, 1000), (1406, 700), (1394, 632), (1370, 610)]
    return flat(rgba(warm(r, 1.17), soft(poly(r.shape, lid, tray, [(214, 1437), (779, 1442), (771, 1703), (192, 1694)]))))
def zip():
    r = rd('zip-src'); a = cv2.morphologyEx(cut('zip'), cv2.MORPH_CLOSE, np.ones((9, 9), np.uint8)); c, _ = cv2.findContours(np.uint8(a > 100), cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_NONE)
    a = np.maximum(a, cv2.drawContours(np.zeros_like(a), [k for k in c if cv2.contourArea(k) > 3000], -1, 255, -1)); a = np.maximum(a, poly(r.shape, [(150, 560), (420, 560), (420, 1790), (96, 1790)])) if False else a
    return flat(rgba(warm(r, 1.28, .2), soft(a, 2)))
def beauty1(): r = rd('beauty1-src'); return flat(rgba(np.clip(255 * (r / 255.) ** .86, 0, 255), soft(cut('beauty1'))))
def cute2():
    r = rd('cute2-src'); f = r.astype(float); k = 1.2
    g = cv2.GaussianBlur(f[..., 1] - f[..., 2], (0, 0), 1.2); leaf = np.clip((g - 5) / 9, 0, 1); leaf = np.uint8(leaf * 255)
    n, lab, st, _ = cv2.connectedComponentsWithStats(cv2.morphologyEx(np.uint8(leaf > 90), cv2.MORPH_CLOSE, np.ones((11, 11)))); keep = np.isin(lab, [i for i in range(1, n) if st[i, 4] > 1800]); leaf[~cv2.dilate(np.uint8(keep), np.ones((5, 5))).astype(bool)] = 0
    leaf[(np.indices(leaf.shape)[0] > 2046)] = 0   # the loose loop of vine under the masks is left out
    boxes = poly(r.shape, [(708, 1197), (1100, 1200), (1334, 1210), (1318, 1560), (1305, 1666), (706, 1666), (706, 1400)], [(718, 938), (1258, 938), (1340, 933), (1340, 1080), (1338, 1215), (712, 1215)], [(716, 650), (1300, 546), (1300, 940), (716, 940)],
        [(168, 478), (288, 478), (292, 760), (308, 1000), (300, 1470), (285, 1482), (148, 1478), (152, 1300), (165, 700)], k=k)
    c = cut('cute2'); hole = poly(r.shape, [(200, 1000), (720, 1000), (720, 1080), (200, 1080)]); a = np.maximum(np.maximum(c, leaf), boxes)
    return frame(255 * (f / 255) ** .84, soft(a, 1), dy=75)
def ruler():
    r = rd('ruler-src').astype(np.float32); q = 2400 / 1900; big = Image.new('RGBA', (2100, 2100)); lay = [([(292, 385), (1645, 378), (1688, 602), (240, 611)], 640), ([(226, 653), (1696, 636), (1744, 892), (178, 910)], 1060)]
    for p, y in lay:
        w, h = 1960, 360; M = cv2.getPerspectiveTransform(np.float32(p) * q, np.float32([(0, 0), (w, 0), (w, h), (0, h)])); t = cv2.warpPerspective(r, M, (w, h), flags=cv2.INTER_CUBIC, borderMode=cv2.BORDER_REPLICATE).clip(0, 255)
        t = cv2.bilateralFilter(t, 7, 40, 5); bg = np.dstack([cv2.GaussianBlur(cv2.medianBlur(cv2.dilate(t[..., c].astype('uint8'), np.ones((9, 9))), 71), (0, 0), 25) for c in range(3)]).astype(float)
        v = np.clip((t / np.maximum(bg, 1) - .22) / .42, 0, 1); body = np.array([244, 246, 246.]); out = body * v
        yy, xx = np.mgrid[0:h, 0:w]; d = np.minimum(np.minimum(xx, w - 1 - xx), np.minimum(yy, h - 1 - yy)); e = np.clip(1 - d / 5, 0, 1)[..., None]; out = out * (1 - e * .32); out = out + (255 - out) * (np.exp(-((d - 9) / 3.) ** 2) * .5)[..., None]
        m = np.zeros((h * 4, w * 4), np.uint8); cv2.rectangle(m, (40, 0), (w * 4 - 41, h * 4), 255, -1); cv2.rectangle(m, (0, 40), (w * 4, h * 4 - 41), 255, -1)
        for cx in (40, w * 4 - 41):
            for cy in (40, h * 4 - 41): cv2.circle(m, (cx, cy), 40, 255, -1)
        big.alpha_composite(rgba(out, np.uint8(cv2.resize(m, (w, h), interpolation=cv2.INTER_AREA) * .93)), (70, y))
    return flat(big.rotate(34, Image.BICUBIC, expand=True))
def cookies():
    r = rd('cookies-src'); k = 1 / 1.25; box = poly(r.shape, [(216, 60), (1244, 159), (1249, 182), (1249, 684), (1139, 833), (242, 762), (80, 577), (101, 470)], k=k)
    a = box
    for x, y, rx, ry in ((385, 1148, 160, 154), (735, 1112, 154, 154), (1128, 1182, 157, 161), (627, 1583, 166, 183), (1060, 1592, 170, 177)):
        m = np.zeros(box.shape, np.uint8); cv2.ellipse(m, (round(x * k), round(y * k)), (round(rx * k), round(ry * k)), 0, 0, 360, 255, -1); g = grab(r, m, 9); c, _ = cv2.findContours(g, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_NONE); h = cv2.convexHull(max(c, key=cv2.contourArea)); a = np.maximum(a, cv2.drawContours(np.zeros_like(a), [h], -1, 255, -1, cv2.LINE_AA))
    f = 255 * (r / 255.) ** .84 * np.array([1.0, 1.0, .97]); return flat(rgba(f, soft(a, 1)))
def bouquet():
    r = rd('bouquet-src'); p = [(145, 785), (160, 790), (205, 860), (285, 912), (300, 868), (350, 612), (450, 400), (560, 190), (592, 152), (640, 176), (870, 290), (1060, 420), (1215, 580), (1290, 570), (1500, 526), (1500, 1105), (1400, 1250), (1350, 1285), (1400, 1330), (1455, 1400), (1470, 1540), (1500, 1700), (1500, 1875), (1165, 1875), (1150, 1850), (1160, 1826), (1230, 1832), (1256, 1810),
        (1250, 1745), (1180, 1820), (1080, 1815), (965, 1800), (840, 1845), (750, 1800), (710, 1875), (640, 1875), (570, 1800), (640, 1730), (500, 1735), (400, 1690), (388, 1655), (430, 1590), (495, 1548), (527, 1570), (500, 1500), (500, 1440), (440, 1335), (380, 1395), (250, 1480), (130, 1560), (0, 1665), (0, 1370), (110, 1320), (230, 1200), (320, 1145), (250, 980), (190, 870)]
    gap = [(1192, 1492), (1225, 1560), (1215, 1640), (1250, 1738), (1262, 1722), (1272, 1672), (1172, 1660), (1186, 1560)]; m = poly(r.shape, p, k=.8); m[poly(r.shape, gap, k=.8) > 127] = 0; m = np.maximum(m, poly(r.shape, [(1172, 1662), (1270, 1672), (1262, 1722), (1240, 1752), (1165, 1750)], k=.8))
    return frame(255 * (r / 255.) ** .85, soft(grab(r, m, 6), 1, 1.3))
def pray():
    r = rd('pray-src'); f = r.astype(np.float32); k = .8; n = r.shape; L = cv2.cvtColor(r, cv2.COLOR_RGB2GRAY).astype(np.float32)
    glass = poly(n, [(338, 500), (319, 560), (319, 650), (346, 900), (371, 1250), (386, 1500), (396, 1600), (430, 1690), (500, 1738), (600, 1763), (700, 1767), (850, 1750), (930, 1700), (975, 1640), (1000, 1500), (1015, 1200), (1030, 900), (1040, 650), (1040, 560), (1024, 500)], k=k)
    glass = np.uint8(np.clip((cv2.GaussianBlur(cv2.copyMakeBorder(glass, 0, 60, 0, 0, cv2.BORDER_CONSTANT).astype(np.float32), (0, 0), 16)[:n[0]] - 118) / 20, 0, 1) * 255)      # a round outline, no corners
    straw = poly(n, [(717, 0), (752, 385), (824, 385), (803, 0)], k=k); lid = np.zeros(n[:2], np.uint8); cv2.ellipse(lid, (549, 344), (289, 48), 0, 180, 360, 255, -1); lid = np.maximum(lid, poly(n, [(325, 430), (328, 470), (372, 505), (372, 535), (395, 575), (400, 605), (480, 630), (600, 645), (760, 640), (930, 610), (975, 570), (1000, 530), (1003, 505), (1045, 470), (1047, 430)], k=k))
    a = np.maximum(np.maximum(cv2.GaussianBlur(glass, (0, 0), 1.5), lid), straw)
    ink = np.clip((122 - cv2.GaussianBlur(cv2.morphologyEx(L, cv2.MORPH_OPEN, np.ones((7, 7))), (0, 0), .7)) / 34, 0, 1); ink = np.minimum(ink, np.clip((128 - L) / 34, 0, 1) + .75 * (ink > .9)); ink[poly(n, [(300, 480), (398, 480), (398, 960), (300, 960)], k=k) > 0] = 0; ink[poly(n, [(940, 480), (1060, 480), (1060, 1080), (985, 1080), (985, 700)], k=k) > 0] = 0; near = cv2.GaussianBlur(cv2.erode(cv2.dilate(L, np.ones((5, 5))), np.ones((5, 5))), (0, 0), 2)
    d = cv2.distanceTransform(np.uint8(np.maximum(glass, 0) > 127), cv2.DIST_L2, 5); sat = (f.max(2) - f.min(2)) / np.maximum(f.max(2), 1)
    white = np.clip((L - 205) / 35, 0, 1) * np.clip((.17 - sat) / .08, 0, 1)                    # printed white flowers and real reflections
    base = 236 - 34 * np.exp(-d / 9) - 12 * np.exp(-d / 40); yy = np.mgrid[0:n[0], 0:n[1]][0]; base -= 14 * np.exp(-((yy - 1385) / 26.) ** 2); base += 5 * np.sin(yy / 260)
    wood = cv2.GaussianBlur(L, (0, 0), 14); base += np.clip(wood - cv2.GaussianBlur(L, (0, 0), 60), -14, 14) * .35
    band = (yy > 1050) & (yy < 1125); ink = np.where(band, ink * np.clip((92 - cv2.GaussianBlur(L, (0, 0), 2.5)) / 22, 0, 1), ink)       # the bark line behind the glass
    c, lab, st, _ = cv2.connectedComponentsWithStats(np.uint8(ink > .25)); ink[np.isin(lab, [i for i in range(1, c) if st[i, 4] < 45])] = 0
    ink[yy > 1296] = 0; white = np.where(yy > 1296, white * .4, white)
    g = base[..., None] * IV * np.array([1, 1.004, 1.01]); g = g * (1 - white[..., None] * .8) + 254 * white[..., None] * .8; sh = cv2.GaussianBlur(white, (0, 0), 2.2) * (1 - white); g *= 1 - .16 * sh[..., None]
    g = g * (1 - ink[..., None]) + np.array([38, 32, 30.]) * ink[..., None]
    ds = cv2.distanceTransform(np.uint8(straw > 127), cv2.DIST_L2, 5); st = (240 - 52 * np.exp(-((ds - 3) / 2.6) ** 2))[..., None] * IV; st = st + (255 - st) * np.exp(-((ds - 12) / 3.) ** 2)[..., None] * .7
    out = np.where(straw[..., None] > 127, st, g); lm = cv2.GaussianBlur(lid, (0, 0), 1)[..., None] / 255.; hole = np.zeros(n[:2], np.uint8); cv2.ellipse(hole, (632, 329), (66, 14), 0, 0, 360, 255, -1); hv = cv2.GaussianBlur(hole, (0, 0), 1)[..., None] / 255.
    keep = f * (1 - hv) + (L[..., None] * IV * 1.03) * hv; out = out * (1 - lm) + keep * lm
    y0 = 300; s2 = (straw > 127) & (yy < y0); out = np.where(s2[..., None], st, out)
    see = np.clip(.30 + .6 * np.exp(-d / 14) + ink + white * .8, 0, 1); a = np.where((lid > 60) | (straw > 60), np.where((straw > 60) & (lid < 60), a * np.clip(.35 + .65 * np.exp(-ds / 7), 0, 1), a), a * see).astype('uint8')   # clear glass: the ivory shows through
    return frame(out, a, .3)
def kit():
    r = rd('kit-src'); h, s, v = [c.astype(float) for c in cv2.split(cv2.cvtColor(r, cv2.COLOR_RGB2HSV))]; lab = cv2.cvtColor(np.float32(r / 255.), cv2.COLOR_RGB2LAB); L, A, B = cv2.split(lab)
    A0, B0 = A, B; bl = cv2.GaussianBlur(np.dstack([A, B]), (0, 0), 7); q = np.clip((np.hypot(A, B) - 5) / 6, 0, 1); A, B = A * q + bl[..., 0] * (1 - q), B * q + bl[..., 1] * (1 - q)     # smooth colour in the whites (no blocks)
    pk = np.clip((A - 1.2) / 3.5, 0, 1) * np.clip((A * 1.35 - B + 2) / 6, 0, 1); C = np.hypot(A, B)        # pinks (and lilac): redder than they are yellow
    lil = np.clip((-B - 1) / 5, 0, 1) * np.clip((A - 2) / 4, 0, 1); pk = np.maximum(pk, lil); pk = cv2.GaussianBlur(pk.astype(np.float32), (0, 0), .8)
    L = np.clip(L + 13 * lil.astype(np.float32) * (C > 10), 0, 100); deep = np.clip(C * .95, 0, 34); nA = deep * .2 + .8; nB = np.clip(deep * .78 + 3, 0, 30); L = np.clip(L + 5 * pk, 0, 100)                       # the same depth of colour, but champagne gold
    o = cv2.merge([L + 1.0 * pk, (A * (1 - pk) + nA * pk).astype(np.float32), (B * (1 - pk) + nB * pk).astype(np.float32)]).astype(np.float32)
    calm = np.clip((9 - np.hypot(o[..., 1], o[..., 2])) / 5, 0, 1) * np.clip((L - 55) / 20, 0, 1); calm = cv2.GaussianBlur(calm.astype(np.float32), (0, 0), 2); o[..., 1] = o[..., 1] * (1 - calm) + .6 * calm; o[..., 2] = o[..., 2] * (1 - calm) + 6 * calm; o[..., 0] = np.clip(o[..., 0] + 2.5 * calm, 0, 100)     # whites become ivory
    return Image.fromarray((cv2.cvtColor(o, cv2.COLOR_LAB2RGB).clip(0, 1) * 255).astype('uint8'))
def two(n, body, ell):
    """bottle on its round white stand: bottle outline + stand (ellipse top, straight sides, ellipse bottom), grey glass warmed"""
    r = np.asarray(Image.open(f'{S}/{n}-x.png').convert('RGB')); m = poly(r.shape, body); cx, y1, y2, rx, ry = ell
    st = np.zeros(m.shape, np.uint8); cv2.ellipse(st, (cx, y1), (rx, ry), 0, 0, 360, 255, -1); cv2.ellipse(st, (cx, y2), (rx, ry), 0, 0, 360, 255, -1); cv2.rectangle(st, (cx - rx, y1), (cx + rx, y2), 255, -1)
    L = cv2.GaussianBlur(cv2.cvtColor(r, cv2.COLOR_RGB2GRAY).astype(np.float32), (0, 0), 6)[..., None]; stand = (212 + L / 255 * 40) * IV * np.array([1.02, 1.02, 1.0])      # its hard black side becomes a soft ivory one
    b = soft(m, 3, 2)[..., None] / 255.; glass = 255 * (warm(r, 1.1, .12) / 255) ** .9
    return on_backdrop(rgba(glass * b + stand * (1 - b), soft(np.maximum(m, st), 2, 1.6)))
def chai(): return two('chai', [(1322, 195), (1778, 195), (1782, 780), (1790, 1200), (1775, 1300), (1775, 1800), (1762, 1890), (1690, 1930), (1580, 1945), (1470, 1932), (1390, 1900), (1347, 1830), (1328, 1300), (1318, 1200), (1320, 780)], (1565, 1830, 2385, 930, 200))
def waves(): return two('waves', [(790, 190), (1240, 206), (1235, 830), (1228, 1200), (1220, 1300), (1205, 1800), (1190, 1890), (1110, 1932), (1000, 1945), (890, 1932), (815, 1895), (770, 1830), (765, 1300), (755, 1150), (765, 830)], (1004, 1830, 2385, 930, 200))
ALL = {'tb-combo-1': tb1, 'tb-combo-2': tb2, 'unsorted-u069-1': zip, 'cute-beauty-combo-1': beauty1, 'cute-combo-2': cute2, 'unsorted-u079-1': ruler, 'printed-cookies': cookies, 'chocolate-bouquet': bouquet, 'pray-tumbler': pray, 'diy-cookie-decorating-kit': kit, 'chai-latte-2ml': chai, 'walking-on-the-waves-2ml': waves}
if __name__ == '__main__':
    for n in (sys.argv[3].split(',') if len(sys.argv) > 3 else ALL):
        ALL[n]().convert('RGB').save(f'{O}/{n}.png')
        if getattr(flat, 'last', None): flat.last.save(f'{O}/{n}-cut.png'); flat.last = None
        print(n, flush=True)
