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
    # Teachers Box combos (real photos, u006 collage): the "Combo 1 R250" / "Combo 2 R300" lettering on the lid.
    'tb-combo-1':                     [(240, 70, 910, 210)],
    'tb-combo-2':                     [(236, 994, 952, 1160)],
    'diy-paint-cookie-box':           [(300, 885, 64), (46, 900, 64)],
    'diy-miniature-house-kit':        [(300, 1215, 64), (40, 1205, 72)],
    'diy-cookie-decorating-kit':      [(632, 1220, 64), (396, 1214, 62), (460, 1240, 32)],
}


def fill_holes(poster: np.ndarray, box, holes) -> None:
    """LaMa-fill the holes inside one kit's crop box (with 40 px of context around it)."""
    from inpaint import fill
    H, W, _ = poster.shape
    x0, y0, x1, y1 = box
    a, b, c, d = max(x0 - 40, 0), max(y0 - 40, 0), min(x1 + 40, W), min(y1 + 40, H)
    yy, xx = np.mgrid[b:d, a:c]
    hole = np.zeros((d - b, c - a), bool)
    for h in holes:
        if len(h) == 4:                                        # rectangle (x0, y0, x1, y1), e.g. lettering
            hole |= (xx >= h[0]) & (xx < h[2]) & (yy >= h[1]) & (yy < h[3])
        else:                                                  # circle (cx, cy, r), e.g. a price sticker
            cx, cy, r = h
            hole |= np.hypot(xx - cx, yy - cy) < r
    poster[b:d, a:c] = fill(poster[b:d, a:c].astype('uint8'), hole)


# The sticker hid the last paint pots of a row: finish the row with a real pot from the same row, recoloured.
# stem: (source pot box in poster px, [(dx, dy, PIL hue 0-255, brightness lift), ...])
POTS = {
    # Painted Glass Set: orange, yellow, green, + blue, purple (like the other glass kit)
    'diy-painted-glass-set':   ((553, 502, 591, 530), [(0, 26, 152, 1.25), (0, 52, 192, 1.05)]),
    # Miniature House kit: pink, yellow, green, blue, + purple, orange
    'diy-miniature-house-kit': ((205, 1189, 237, 1232), [(30, 0, 192, 1.1), (60, 0, 16, 1.15)]),
}


def add_pots(poster: np.ndarray, stem: str) -> None:
    from PIL import ImageDraw
    (x0, y0, x1, y1), copies = POTS[stem]
    pot = Image.fromarray(poster[y0:y1, x0:x1].astype('uint8'))
    hsv = np.array(pot.convert('HSV')).astype(int)
    paint = hsv[..., 1] > 60
    img = Image.fromarray(poster.astype('uint8'))
    m = Image.new('L', pot.size, 0)
    ImageDraw.Draw(m).rounded_rectangle([1, 1, pot.width - 2, pot.height - 2], radius=6, fill=255)
    m = m.filter(ImageFilter.GaussianBlur(1.2))
    for dx, dy, hue, lift in copies:
        h = hsv.copy()
        h[..., 0] = np.where(paint, hue, h[..., 0])
        h[..., 2] = np.where(paint, np.clip(h[..., 2] * lift, 0, 255), h[..., 2])
        img.paste(Image.fromarray(h.astype('uint8'), 'HSV').convert('RGB'), (x0 + dx, y0 + dy), m)
    poster[:] = np.asarray(img, float)


# Degrees to turn a framed photo (counter-clockwise) so it lies flat; Houbart's lid stands upright in its poster.
TURN = {'tb-lid-houbart': 92,
        'tb-lid-labuschagne': -90, 'tb-lid-houbart-2': 90, 'tb-lid-burger': 90, 'tb-lid-rulyn': -90, 'tb-lid-spies-2': -90}

# Shown as a neat framed photo instead of a cut-out.
FRAMED = {
    # Boxed DIY kits (sticker and poster flowers removed first, see FILL): a cut-out keeps only the glass or pot
    # and drops the box, so the whole kit photo is shown, cropped tight to the box.
    'diy-rhinestone-paint-glass-kit': ('u121-1.png', (40, 362, 348, 614)),
    'diy-painted-glass-set':          ('u121-1.png', (374, 358, 666, 608)),
    'diy-rhinestone-glass-tumbler':   ('u121-1.png', (690, 352, 1002, 606)),
    'diy-paint-your-plant-kit':       ('u121-1.png', (372, 680, 688, 928)),
    'diy-canvas-painting-kit':        ('u121-1.png', (716, 1020, 1002, 1256)),
    'tb-combo-1':                     ('u006-1.jpg', (200, 24, 1050, 940)),
    'tb-combo-2':                     ('u006-1.jpg', (190, 990, 1010, 1846)),
    'diy-paint-cookie-box':           ('u121-1.png', (28, 688, 350, 930)),
    'diy-miniature-house-kit':        ('u121-1.png', (28, 1018, 350, 1256)),
    'diy-cookie-decorating-kit':      ('u121-1.png', (370, 1020, 690, 1258)),
    # Painted Teachers Box lids: the lid is clear plastic, so a cut-out keeps only floating paint. Show the lid photo.
    # Valentine's boxes (owner: up the quality or remove): the cut-outs dropped masks, games and balloons, so the
    # real photos are shown whole (everything that is in the box).
    'unsorted-u020-1':                ('u020-1.jpg', (90, 120, 2910, 3880)),
    'unsorted-u021-1':                ('u021-1.jpg', (90, 120, 2910, 3880)),
    'unsorted-u022-1':                ('u022-1.jpg', (58, 78, 1886, 2514)),
    'unsorted-u023-1':                ('u023-1.jpg', (90, 120, 2910, 3880)),
    'unsorted-u024-1':                ('u024-1.jpg', (90, 120, 2910, 3880)),
    # Christmas DIY kits (owner: "include the box"): the whole kit in its box, cropped above the poster titles.
    'xmas-cookie-decorating-kit':     ('u118-1.png', (18, 418, 512, 772)),
    'xmas-paint-cookie-box':          ('u118-1.png', (512, 420, 1008, 802)),
    'xmas-bauble-painting-kit':       ('u118-1.png', (40, 955, 498, 1204)),
    'xmas-miniature-house-kit':       ('u118-1.png', (514, 975, 1012, 1220)),
    # Unsorted photos where the cut-out ate detail (clear plastic, prints): the real photo, cropped to the item.
    'unsorted-u069-1':                ('u069-1.jpg', (30, 420, 3000, 3360)),
    'unsorted-u079-1':                ('u079-1.jpg', (300, 650, 3750, 2000)),
    'unsorted-u087-1':                ('u087-1.jpg', (40, 620, 3000, 3400)),
    'tb-lid-houbart':                 ('u003-1.webp', (678, 292, 988, 754)),
    # Starter Set: the owner's own flat-lay of what is in the set (WhatsApp 30 Nov, replaces the flyer crop).
    'tb-starter':                     ('tb-starter-2.png', (295, 655, 805, 1290)),
    # New painted lids the owner sent on WhatsApp (30 Nov), for the lids carousel.
    'tb-lid-labuschagne':             ('tb-lid-labuschagne.png', (350, 450, 870, 1260)),
    'tb-lid-rulyn':                   ('tb-lid-rulyn.png', (610, 215, 1150, 940)),
    'tb-lid-spies-2':                 ('tb-lid-spies-2.png', (650, 110, 1240, 830)),
    'tb-lid-houbart-2':               ('tb-lid-houbart-2.png', (330, 350, 1040, 1395)),
    'tb-lid-burger':                  ('tb-lid-burger.png', (190, 20, 1150, 1595)),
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
        if stem in POTS:
            add_pots(poster, stem)
    crop = Image.fromarray(np.clip(poster[y0:y1, x0:x1], 0, 255).astype('uint8'))
    if stem in TURN:                                       # lay it flat like the others
        crop = crop.rotate(TURN[stem], resample=Image.BICUBIC, expand=True)
        w, h = crop.size
        crop = crop.crop((int(w * .035), int(h * .05), int(w * .965), int(h * .95)))   # drop the rotation corners
    crop = upscale(crop)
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
        if stem in POTS:
            add_pots(poster, stem)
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
