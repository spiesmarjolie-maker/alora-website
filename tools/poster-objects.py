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


# Kits whose price sticker covers part of the kit: the cut-out cannot separate them cleanly, so they are shown
# as a neat photo of the kit cropped short of the sticker (no sticker, no smears, no poster flowers).
FRAMED = {
    'diy-rhinestone-paint-glass-kit': ('u121-1.png', (44, 364, 346, 498)),
    'diy-painted-glass-set':          ('u121-1.png', (386, 358, 551, 604)),
    'diy-rhinestone-glass-tumbler':   ('u121-1.png', (706, 354, 877, 600)),
    'diy-paint-your-plant-kit':       ('u121-1.png', (374, 682, 686, 821)),
    'diy-plaster-flower-kit':         ('u121-1.png', (728, 686, 889, 912)),
    'diy-canvas-painting-kit':        ('u121-1.png', (718, 1022, 1000, 1159)),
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
    crop = upscale(Image.open(SRC / file).convert('RGB').crop((x0, y0, x1, y1)))
    framed(crop).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3)).save(SHOP / f'{stem}.jpg', quality=92)
    (CUT / f'{stem}.png').unlink(missing_ok=True)          # no cut-out for these
    print(stem, 'framed', flush=True)
KITS = {k: v for k, v in KITS.items() if k not in FRAMED}
session = new_session('birefnet-general')
for stem, (file, (x0, y0, x1, y1), stickers) in KITS.items():
    if only and stem not in only:
        continue
    poster = np.array(Image.open(SRC / file).convert('RGB')).astype(float)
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
