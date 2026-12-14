"""Teacher box lids: the whole lid, straightened, on the ivory background (owner, 14 Dec: no side cut off).
   python tools/lid-photos.py <out folder> <folder with the owner's photos> <photo list>"""
import sys, cv2, numpy as np
from PIL import Image, ImageOps
sys.path.insert(0, 'tools')
from cutout_onnx import remove
from photos import on_backdrop, upscale
out, A, lst = sys.argv[1:4]; L = dict(l.split(' ', 1) for l in open(lst, encoding='utf-8').read().split('\n') if ' ' in l)
U = 'storage/unsorted-src/'
# name: photo, part of the photo to look at (fractions), quarter turns to the left so the name reads
J = {'tb-lid-burger': (U + 'tb-lid-burger.png', (.1, .02, .95, .99), 1), 'tb-lid-houbart-2': (U + 'tb-lid-houbart-2.png', (.2, .2, .9, .95), 1),
     'tb-lid-labuschagne': (U + 'tb-lid-labuschagne.png', (.27, .26, .72, .72), -1), 'tb-lid-rulyn': (U + 'tb-lid-rulyn.png', (.36, .12, .72, .78), -1),
     'tb-lid-spies-2': (U + 'tb-lid-spies-2.png', (.4, .07, .78, .82), -1), 'tb-lid-houbart': (A + L['312'], (.08, .01, .94, .99), 1),
     'tb-lid-spies': (A + L['299'], (0, 0, 1, .9), 0), 'tb-lid-inge': (A + L['301'], (0, 0, 1, 1), 1)}
# see-through box: its outline is given by hand (fractions of the photo, clockwise from the top left)
HAND = {'tb-lid-inge': [(.0885, .0008), (.9585, .0008), (.9825, .997), (.0475, .992)]}
only = sys.argv[4].split(',') if len(sys.argv) > 4 else J
for n in only:
    f, (a, b, c, d), turn = J[n]; im = ImageOps.exif_transpose(Image.open(f)).convert('RGB'); W, H = im.size; im = im.crop((int(a * W), int(b * H), int(c * W), int(d * H)))
    if max(im.size) < 1400: im = upscale(im)
    im.thumbnail((2400, 2400)); r = np.asarray(remove(im) if n not in HAND else im.convert('RGBA')).copy()
    if n in HAND: p = np.int32([(x * im.width, y * im.height) for x, y in HAND[n]]); z = np.zeros(r.shape[:2], np.uint8); cv2.fillPoly(z, [p], 255); e = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (111, 111)); pad = cv2.copyMakeBorder(z, 60, 60, 60, 60, cv2.BORDER_CONSTANT); r[..., 3] = cv2.morphologyEx(pad, cv2.MORPH_OPEN, e)[60:-60, 60:-60]
    m = np.uint8(r[..., 3] > 110) * 255
    k, lab, st, _ = cv2.connectedComponentsWithStats(m); m = np.uint8(lab == 1 + np.argmax(st[1:, 4])) * 255
    cs, _ = cv2.findContours(m, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE); h = cv2.convexHull(max(cs, key=cv2.contourArea)); q = h
    for e in np.arange(.01, .2, .004):                                   # the four corners of the lid
        q = cv2.approxPolyDP(h, e * cv2.arcLength(h, True), True)
        if len(q) <= 4: break
    if len(q) != 4: q = cv2.boxPoints(cv2.minAreaRect(h)).reshape(-1, 1, 2)
    q = q.reshape(-1, 2).astype(np.float32); q = q[np.argsort(np.arctan2(*(q - q.mean(0)).T[::-1]))]; q = np.roll(q, -int(np.argmin(q.sum(1))), 0)
    w = int(max(np.linalg.norm(q[1] - q[0]), np.linalg.norm(q[2] - q[3]))); hh = int(max(np.linalg.norm(q[3] - q[0]), np.linalg.norm(q[2] - q[1]))); g = 90
    M = cv2.getPerspectiveTransform(q, np.float32([[g, g], [g + w, g], [g + w, g + hh], [g, g + hh]])); al = np.where(cv2.dilate(m, np.ones((5, 5))) > 0, r[..., 3], 0).astype('uint8')
    R = cv2.warpPerspective(np.asarray(im), M, (w + 2 * g, hh + 2 * g), flags=cv2.INTER_CUBIC); X = cv2.warpPerspective(al, M, (w + 2 * g, hh + 2 * g))
    lo, hi = np.percentile(R[X > 200].mean(1), (1, 98.5)); R = np.clip((R.astype(np.float32) - lo * .6) * (238 / (hi - lo * .6)), 0, 255); R = np.uint8(255 * (R / 255) ** .92)
    cut = Image.fromarray(np.dstack([np.rot90(R, turn), np.rot90(X, turn)])); on_backdrop(cut).convert('RGB').save(f'{out}/{n}.png'); print(n, cut.size, 'corners', len(q))
