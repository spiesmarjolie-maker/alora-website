"""Show each UV DTF cup wrap on a clear glass can tumbler (bamboo lid + glass straw).

  wrap sheet photo  storage/unsorted-src/u{NNN}-1.*  +  its cut-out  storage/enhanced/cutout/unsorted-u{NNN}-1.png
  plain glass       storage/mockup/glass-blank.png  (made by tools/glass-blank.py from the Senorita tumbler photo)
  -> storage/enhanced/shop/wrap-u{NNN}.jpg        the wrap on the glass, on the ivory backdrop

The sheet is straightened, its white backing is made see-through (UV DTF is clear apart from the print), and the
design is wrapped around the front of the glass with the back of the wrap showing faintly through the glass.

  python -I tools/wrap-mockup.py [u007 ...]
"""
import sys
from pathlib import Path
import cv2
import numpy as np
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'storage' / 'unsorted-src'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'
DBG = ROOT / 'storage' / 'mockup' / 'wraps'
DBG.mkdir(parents=True, exist_ok=True)

WRAPS = ['u007', 'u008', 'u009', 'u010', 'u011', 'u012', 'u013', 'u014',
         'u025', 'u026', 'u027', 'u028', 'u029', 'u030', 'u031', 'u032', 'u033']
GLASS = np.array(Image.open(ROOT / 'storage' / 'mockup' / 'glass-blank.png').convert('RGB')).astype(float)
CX, R = 543.0, 246.0            # glass centre column and radius (px) in glass-blank.png
TOP, BOTTOM = 345, 1275         # straight part of the glass body
IVORY_TOP, IVORY_BOTTOM = np.array([248, 244, 236.]), np.array([236, 227, 211.])


def flat_design(u: str) -> np.ndarray:
    """RGBA design, straightened and laid out landscape, backing paper made transparent."""
    src = next(SRC.glob(f'{u}-1.*'))
    img = np.array(ImageOps.exif_transpose(Image.open(src)).convert('RGB'))
    cut = Image.open(CUT / f'unsorted-{u}-1.png')
    cut = np.array(cut.resize((img.shape[1], img.shape[0])))[:, :, 3]
    # The cut-out is made from a downsized copy; scale back to the photo.
    mask = (cut > 128).astype(np.uint8)
    cnts, _ = cv2.findContours(mask, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    c = max(cnts, key=cv2.contourArea)
    box = cv2.boxPoints(cv2.minAreaRect(c))
    # order corners tl, tr, br, bl
    s, d = box.sum(1), np.diff(box, axis=1).ravel()
    tl, br, tr, bl = box[np.argmin(s)], box[np.argmax(s)], box[np.argmin(d)], box[np.argmax(d)]
    w = int(max(np.linalg.norm(tr - tl), np.linalg.norm(br - bl)))
    h = int(max(np.linalg.norm(bl - tl), np.linalg.norm(br - tr)))
    M = cv2.getPerspectiveTransform(np.float32([tl, tr, br, bl]), np.float32([[0, 0], [w, 0], [w, h], [0, h]]))
    sheet = cv2.warpPerspective(img, M, (w, h)).astype(float)
    inset = int(min(w, h) * 0.05)                         # skip the sheet edge (table, clear film border)
    sheet = sheet[inset:h - inset, inset:w - inset]
    if sheet.shape[0] > sheet.shape[1]:
        sheet = np.rot90(sheet, 1)
    # Backing colour: the brightest common colour of the sheet (paper), measured per region to undo uneven light.
    lum = sheet.mean(2)
    paper = cv2.dilate(sheet.astype(np.float32), np.ones((71, 71), np.uint8))   # local max ~ paper colour (wide: big leaves)
    paper = cv2.GaussianBlur(paper, (0, 0), 45)
    dist = np.linalg.norm(sheet - paper, axis=2)
    alpha = np.clip((dist - 18) / 40, 0, 1)
    alpha = cv2.GaussianBlur(alpha.astype(np.float32), (0, 0), 0.8)
    # Lift the print colours a touch (the photo is darker than the print).
    rgb = np.clip(sheet * (235 / np.maximum(np.percentile(paper, 60, axis=(0, 1)), 1)), 0, 255)
    out = np.dstack([rgb, alpha * 255]).astype(np.uint8)
    Image.fromarray(out).save(DBG / f'{u}-flat.png')
    return out.astype(float)


# Wraps sold on a coloured glass (owner): glass tint as RGB.
TINT = {'u026': (150, 105, 205)}


def mockup(design: np.ndarray, tint=None) -> np.ndarray:
    gh, gw, _ = GLASS.shape
    dh, dw, _ = design.shape
    circ = 2 * np.pi * R
    scale = circ / dw                                     # across: the wrap goes once round the glass
    # Up: the design starts at the bottom of the glass and runs up it (owner, 30 Nov), stretched up to 35% taller
    # so short wraps still cover most of the glass; very tall wraps are squeezed to fit.
    want = (BOTTOM - TOP) * 0.93
    sy = scale * min(max(want / (dh * scale), 1.0), 1.35) if dh * scale < want else want / dh
    height = dh * sy
    y0 = BOTTOM - 6 - height
    out = GLASS.copy()
    ys, xs = np.mgrid[0:gh, 0:gw].astype(float)
    dx = (xs - CX) / R
    if tint is not None:                                  # coloured glass: tint the body, darker at the edges
        fade = np.clip((ys - (TOP - 58)) / 26, 0, 1) * np.clip(((BOTTOM + 58) - ys) / 26, 0, 1)
        edge = np.clip((0.975 - np.abs(dx)) * 40, 0, 1) * np.clip(1 - np.maximum(ys - BOTTOM, 0) / 70 * np.abs(dx) * 2, 0, 1)
        k = ((0.55 + 0.25 * (1 - np.sqrt(np.clip(1 - dx ** 2, 0, 1)))) * fade * edge)[..., None]
        out = out * (1 - k) + (out * np.array(tint) / 255) * k
    inside = (np.abs(dx) < 0.995) & (ys >= y0) & (ys < y0 + height)
    theta = np.arcsin(np.clip(dx, -1, 1))
    v = (ys - y0) / sy
    for back in (True, False):
        # back of the wrap is seen mirrored through the glass, faint; front on top
        ang = (np.pi - theta) if back else theta
        u = (dw / 2 + ang / (2 * np.pi) * dw) % dw
        mapx, mapy = u.astype(np.float32), v.astype(np.float32)
        samp = cv2.remap(design.astype(np.float32), mapx, mapy, cv2.INTER_LINEAR, borderMode=cv2.BORDER_WRAP)
        a = samp[:, :, 3:] / 255 * inside[..., None]
        shade = (0.80 + 0.20 * np.cos(theta))[..., None]
        if back:
            a = a * 0.22
            shade = shade * 0.92
        a = a * np.clip((1 - np.abs(dx)) * 12, 0, 1)[..., None]       # soft at the glass edges
        out = out * (1 - a) + samp[:, :, :3] * shade * a
    # glass highlights stay on top of the print
    hl = np.clip(GLASS - cv2.GaussianBlur(GLASS, (0, 0), 9), 0, 255)
    out = np.clip(out + hl * 0.9, 0, 255)
    # recolour the photo's beige studio to the shop's ivory, row by row
    for y in range(gh):
        row_bg = np.median(np.concatenate([GLASS[y, :60], GLASS[y, -60:]]), axis=0)
        t = max(0.0, (y / gh - 0.45) / 0.55)
        target = IVORY_TOP + (IVORY_BOTTOM - IVORY_TOP) * t
        out[y] = out[y] * (target / np.maximum(row_bg, 1))
    return np.clip(out, 0, 255).astype(np.uint8)


only = set(sys.argv[1:])
for u in WRAPS:
    if only and u not in only:
        continue
    d = flat_design(u)
    if u in TINT:                                         # photo glare on the sheet: bright colourless spots are not print
        rgb = d[..., :3]
        glare = (rgb.min(2) > 205) & (rgb.max(2) - rgb.min(2) < 28)
        d[..., 3] = np.where(glare, 0, d[..., 3])
    img = Image.fromarray(mockup(d, TINT.get(u))).resize((1600, 2000), Image.LANCZOS)
    img.save(SHOP / f'wrap-{u}.jpg', quality=92)
    print(u, flush=True)
