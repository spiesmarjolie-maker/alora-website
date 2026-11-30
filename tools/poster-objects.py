"""Object-only product photos from the owner's price posters (replaces tools/extract-posters.py output).

Each kit is cropped out of its poster, the round price sticker that overlaps it is filled with the plain
box colour around it (no blur smears, no mirrored copies), the poster background around the kit is removed (BiRefNet) and the
kit is placed on the ivory studio backdrop. Small crops are upscaled with Real-ESRGAN first.

  storage/unsorted-src/u{NNN}-1.*  posters  ->  storage/enhanced/shop/{stem}.jpg + cutout/{stem}.png
  python -I tools/poster-objects.py [stem ...]      then: php -c dev/php.ini tools/apply-poster-objects.php
"""
import sys
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter
from rembg import new_session, remove

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop, upscale  # noqa: E402

SRC = ROOT / 'storage' / 'unsorted-src'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
DEBUG = ROOT / 'storage' / 'mockup' / 'posters'
DEBUG.mkdir(parents=True, exist_ok=True)

# stem: (poster file, crop box (x0, y0, x1, y1) in poster pixels, [price stickers (cx, cy, r)])
KITS = {
    # DIY Creative Kits poster (u121, 1024 x 1536)
    'diy-rhinestone-paint-glass-kit': ('u121-1.png', (40, 362, 348, 612), [(293, 560, 62)]),
    'diy-painted-glass-set':          ('u121-1.png', (372, 356, 668, 606), [(612, 565, 60)]),
    'diy-rhinestone-glass-tumbler':   ('u121-1.png', (690, 352, 1002, 604), [(940, 560, 62)]),
    'diy-paint-cookie-box':           ('u121-1.png', (32, 690, 348, 926), [(300, 885, 60)]),
    'diy-paint-your-plant-kit':       ('u121-1.png', (370, 680, 688, 928), [(632, 882, 60)]),
    'diy-plaster-flower-kit':         ('u121-1.png', (710, 684, 1002, 928), [(948, 882, 58)]),
    'diy-miniature-house-kit':        ('u121-1.png', (32, 1020, 348, 1252), [(300, 1215, 60)]),
    'diy-cookie-decorating-kit':      ('u121-1.png', (372, 1024, 688, 1254), [(632, 1220, 60)]),
    'diy-canvas-painting-kit':        ('u121-1.png', (714, 1020, 1002, 1254), [(952, 1220, 60)]),
    # Christmas DIY Kits poster (u118, 1024 x 1536)
    'xmas-cookie-decorating-kit':     ('u118-1.png', (8, 412, 502, 792), []),
    'xmas-paint-cookie-box':          ('u118-1.png', (512, 418, 1012, 800), []),
    'xmas-bauble-painting-kit':       ('u118-1.png', (36, 960, 500, 1212), []),
    'xmas-miniature-house-kit':       ('u118-1.png', (512, 972, 990, 1232), []),
    # Study Essential Set poster (u001), Notes to God poster (u005)
    'poster-study-essential-set':     ('u001-1.webp', (77, 605, 1519, 1653), []),
    'poster-notes-to-god-philippians': ('u005-1.png', (192, 807, 888, 1196), []),
    # Teachers Box: combo trays and painted lids (u003 poster, u006 collage)
    'tb-combo-1':                     ('u003-1.webp', (189, 275, 670, 738), []),
    'tb-combo-2':                     ('u006-1.jpg', (182, 1152, 1066, 1839), []),
    'tb-lid-houbart':                 ('u003-1.webp', (675, 288, 991, 758), []),
    'tb-lid-elma':                    ('u006-1.jpg', (1298, 42, 1882, 591), []),
    'tb-lid-spies':                   ('u006-1.jpg', (1298, 682, 1882, 1137), []),
    'tb-lid-inge':                    ('u006-1.jpg', (1298, 1298, 1882, 1839), []),
}


def cover_sticker(px: np.ndarray, cx: int, cy: int, r: int) -> None:
    """Paint over a round price sticker with the mirror image of the box just left of it (feathered edge)."""
    h, w, _ = px.shape
    yy, xx = np.mgrid[0:h, 0:w]
    d = np.hypot(xx - cx, yy - cy)
    a = np.clip((r + 6 - d) / 8, 0, 1)                    # 1 inside the sticker, fading out over 8 px
    ring = (d > r + 8) & (d < r + 22)
    colour = np.median(px[ring], axis=0)                  # plain box colour around it, so the cut-out drops it
    px[:] = px * (1 - a[..., None]) + colour * a[..., None]


# Kits whose price sticker covers part of the kit: the sticker and the poster flowers on the kit are removed with
# LaMa (tools/inpaint.py, local AI fill), so the whole kit is shown. Holes are (cx, cy, r) in poster pixels.
FILL = {
    'diy-rhinestone-paint-glass-kit': [(298, 565, 66), (58, 576, 66)],
    'diy-painted-glass-set':          [(612, 565, 66), (398, 580, 60)],
    'diy-rhinestone-glass-tumbler':   [(942, 562, 68), (708, 600, 58)],
    'diy-paint-your-plant-kit':       [(632, 882, 66), (362, 922, 26)],
    'diy-plaster-flower-kit':         [(948, 882, 64), (718, 900, 40)],
    'diy-canvas-painting-kit':        [(952, 1222, 66), (720, 1230, 62)],
}


def fill_holes(poster: np.ndarray, box, holes) -> None:
    """LaMa-fill the holes inside one kit's crop box (with 40 px of context around it)."""
    from inpaint import fill
    H, W, _ = poster.shape
    x0, y0, x1, y1 = box
    a, b, c, d = max(x0 - 40, 0), max(y0 - 40, 0), min(x1 + 40, W), min(y1 + 40, H)
    yy, xx = np.mgrid[b:d, a:c]
    hole = np.zeros((d - b, c - a), bool)
    for cx, cy, r in holes:
        hole |= np.hypot(xx - cx, yy - cy) < r
    poster[b:d, a:c] = fill(poster[b:d, a:c].astype('uint8'), hole)


def add_pots(poster: np.ndarray) -> None:
    """Painted Glass Set: the sticker hid the last two paint pots; finish the row with the green pot recoloured
    blue and purple (the set's paints run orange, yellow, green, blue, purple like the other glass kit)."""
    from PIL import ImageDraw
    x0, y0, x1, y1 = 553, 502, 591, 530                        # green pot with its side tabs (poster px)
    pot = Image.fromarray(poster[y0:y1, x0:x1].astype('uint8'))
    hsv = np.array(pot.convert('HSV')).astype(int)
    paint = hsv[..., 1] > 60
    img = Image.fromarray(poster.astype('uint8'))
    m = Image.new('L', pot.size, 0)
    ImageDraw.Draw(m).rounded_rectangle([1, 1, pot.width - 2, pot.height - 2], radius=6, fill=255)
    m = m.filter(ImageFilter.GaussianBlur(1.2))
    for k, (hue, lift) in enumerate(((152, 1.25), (192, 1.05)), 1):
        h = hsv.copy()
        h[..., 0] = np.where(paint, hue, h[..., 0])
        h[..., 2] = np.where(paint, np.clip(h[..., 2] * lift, 0, 255), h[..., 2])
        img.paste(Image.fromarray(h.astype('uint8'), 'HSV').convert('RGB'), (x0, y0 + 26 * k), m)
    poster[:] = np.asarray(img, float)


# Shown as a neat framed photo instead of a cut-out.
FRAMED = {
    # Boxed DIY kits (sticker and poster flowers removed first, see FILL): a cut-out keeps only the glass or pot
    # and drops the box, so the whole kit photo is shown, cropped tight to the box.
    'diy-rhinestone-paint-glass-kit': ('u121-1.png', (40, 362, 348, 614)),
    'diy-painted-glass-set':          ('u121-1.png', (374, 358, 666, 608)),
    'diy-rhinestone-glass-tumbler':   ('u121-1.png', (690, 352, 1002, 606)),
    'diy-paint-your-plant-kit':       ('u121-1.png', (372, 680, 688, 928)),
    'diy-canvas-painting-kit':        ('u121-1.png', (716, 1020, 1002, 1256)),
    # Painted Teachers Box lids: the lid is clear plastic, so a cut-out keeps only floating paint. Show the lid photo.
    'tb-lid-elma':                    ('u006-1.jpg', (1302, 42, 1878, 598)),
    'tb-lid-spies':                   ('u006-1.jpg', (1302, 686, 1878, 1136)),
    'tb-lid-inge':                    ('u006-1.jpg', (1302, 1300, 1878, 1856)),
}


def framed(img: Image.Image) -> Image.Image:
    """The kit photo with rounded corners and a soft shadow on the ivory backdrop."""
    from PIL import ImageDraw
    from photos import backdrop, W, H
    scale = min(W * 0.84 / img.width, H * 0.70 / img.height)
    img = img.resize((round(img.width * scale), round(img.height * scale)), Image.LANCZOS)
    r = round(min(img.size) * 0.04)
    mask = Image.new('L', img.size, 0)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, img.width - 1, img.height - 1], radius=r, fill=255)
    bg = backdrop()
    x, y = (W - img.width) // 2, round(H * 0.52 - img.height / 2)
    sh = Image.new('L', (W, H), 0)
    ImageDraw.Draw(sh).rounded_rectangle([x, y + 22, x + img.width, y + img.height + 22], radius=r, fill=90)
    bg.paste(Image.new('RGB', (W, H), (110, 92, 65)), (0, 0), sh.filter(ImageFilter.GaussianBlur(30)))
    bg.paste(img, (x, y), mask)
    return bg


only = set(sys.argv[1:])
for stem, (file, (x0, y0, x1, y1)) in FRAMED.items():
    if only and stem not in only:
        continue
    poster = np.array(Image.open(SRC / file).convert('RGB')).astype(float)
    if stem in FILL:
        fill_holes(poster, (x0, y0, x1, y1), FILL[stem])
        if stem == 'diy-painted-glass-set':
            add_pots(poster)
    crop = upscale(Image.fromarray(np.clip(poster[y0:y1, x0:x1], 0, 255).astype('uint8')))
    framed(crop).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3)).save(SHOP / f'{stem}.jpg', quality=92)
    (CUT / f'{stem}.png').unlink(missing_ok=True)          # no cut-out for these
    print(stem, 'framed', flush=True)
KITS = {k: v for k, v in KITS.items() if k not in FRAMED}
session = new_session('birefnet-general')
for stem, (file, (x0, y0, x1, y1), stickers) in KITS.items():
    if only and stem not in only:
        continue
    poster = np.array(Image.open(SRC / file).convert('RGB')).astype(float)
    if stem in FILL:
        fill_holes(poster, (x0, y0, x1, y1), FILL[stem])
        if stem == 'diy-painted-glass-set':
            add_pots(poster)
    else:
        for cx, cy, r in stickers:
            cover_sticker(poster, cx, cy, r)
    crop = Image.fromarray(np.clip(poster[y0:y1, x0:x1], 0, 255).astype('uint8'))
    crop = upscale(crop)                                   # x4 Real-ESRGAN (crops are ~300 px)
    crop.save(DEBUG / f'{stem}-crop.jpg', quality=90)
    cut = remove(crop, session=session, post_process_mask=True)
    cut.save(CUT / f'{stem}.png')
    shop = on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3))
    shop.save(SHOP / f'{stem}.jpg', quality=92)
    print(stem, crop.size, flush=True)
print('done')
