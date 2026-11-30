"""Cut out the owner's DIY (paint-your-own) photos and split them into single pieces.

  storage/diy-src/{stem}.png  phone photos from WhatsApp (wood table background)
  -> storage/enhanced/cutout/diy-{stem}.png   whole kit (pieces + paints + brush), background removed (film)
  -> storage/enhanced/shop/diy-{stem}.jpg     the same on the ivory studio backdrop (shop)
  -> storage/enhanced/diy/pieces/{stem}-{n}.png + public/media/diy/{stem}-{n}.webp
                                               each separate piece in reading order, so customers can
                                               pick a flower or house design on /diy/
Then: php -c dev/php.ini tools/add-diy.php

  python -I tools/diy-cut.py [stem ...]
"""
import sys
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter
from rembg import new_session, remove
from scipy import ndimage

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop  # noqa: E402  (same ivory backdrop as every other product)

SRC = ROOT / 'storage' / 'diy-src'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'
PIECES = ROOT / 'storage' / 'enhanced' / 'diy' / 'pieces'
WEB = ROOT / 'public' / 'media' / 'diy'
for d in (CUT, SHOP, PIECES, WEB):
    d.mkdir(parents=True, exist_ok=True)
session = new_session('isnet-general-use')


def clean_mask(img: Image.Image, a: np.ndarray) -> np.ndarray:
    mask = a > 40
    rgb = np.array(img).astype(int)
    lum = rgb.mean(axis=2)
    # 1: table shadows stuck to the white plaster pieces (dark pixels inside a bright, colourless blob).
    lab, _ = ndimage.label(mask)
    for i, sl in enumerate(ndimage.find_objects(lab), 1):
        blob = lab[sl] == i
        px = rgb[sl][blob]
        colourful = ((px.max(axis=1) - px.min(axis=1)) > 70).mean()   # paint pots are colourful, plaster is not
        if np.median(lum[sl][blob]) > 165 and colourful < 0.08:
            mask[sl][blob & (lum[sl] < 95)] = False
    mask = ndimage.binary_opening(mask, iterations=1)
    # 2: thin strips (table edge, bits of brush handle).
    lab, _ = ndimage.label(mask)
    for i, sl in enumerate(ndimage.find_objects(lab), 1):
        blob = lab[sl] == i
        h, w = blob.shape
        area = blob.sum()
        long_thin = max(h, w) / max(1, min(h, w)) > 5 and min(h, w) < 45
        if area < 1500 or long_thin or (max(h, w) / max(1, min(h, w)) > 6 and area / (h * w) < 0.6) \
                or area / max(h, w) < 18:
            mask[sl][blob] = False
    # 3: leftover specks, much smaller than the typical piece.
    lab, n = ndimage.label(mask)
    if n:
        areas = ndimage.sum(mask, lab, range(1, n + 1))
        for i, ar in enumerate(areas, 1):
            if ar < np.median(areas) * 0.18:
                mask[lab == i] = False
    return mask


def white_balance(cut: Image.Image, mask: np.ndarray) -> Image.Image:
    """The plaster is white: make its average neutral and bright (phone light gives it a blue/green cast)."""
    px = np.array(cut.convert('RGB')).astype(float)
    spread = px.max(axis=2) - px.min(axis=2)
    lum = px.mean(axis=2)
    plaster = mask & (lum > np.percentile(lum[mask], 40)) & (spread < 45)
    if plaster.sum() < 500:
        return cut
    gain = 238 / px[plaster].mean(axis=0)
    out = np.clip(px * gain, 0, 255).astype('uint8')
    img = Image.fromarray(out)
    img.putalpha(cut.getchannel('A'))
    return img


# Brushes are thin and dark on a dark table, so the cut-out drops them: put them back in the whole-kit photo.
# Segments (x0, y0, x1, y1, width) in source px along handle, ferrule and bristles; table wood inside is still removed.
BRUSHES = {
    '01-flower-r50': [(762, 128, 788, 862, 18), (786, 860, 788, 1032, 34), (788, 1028, 790, 1106, 40)],
    '04-teddy-r30':  [(130, 1110, 1075, 1090, 22), (1070, 1090, 1275, 1088, 44), (1270, 1086, 1364, 1082, 46)],
}
# Degrees (counter-clockwise) to turn the whole-kit photo so it stands like the others (paints along the bottom).
TURN = {'01-flower-r50': 90}


def brush_mask(img: Image.Image, segs) -> np.ndarray:
    from PIL import ImageDraw
    m = Image.new('L', img.size, 0)
    d = ImageDraw.Draw(m)
    for x0, y0, x1, y1, w in segs:
        d.line([(x0, y0), (x1, y1)], fill=255, width=w)
        for x, y in ((x0, y0), (x1, y1)):
            d.ellipse([x - w / 2, y - w / 2, x + w / 2, y + w / 2], fill=255)
    rgb = np.array(img).astype(int)
    r, g, b = rgb[..., 0], rgb[..., 1], rgb[..., 2]
    lum = rgb.mean(axis=2)
    wood = (r - b > 14) & (r - g > 2) & (lum < 120) & (b > r * .25)   # reddish-brown table; black handle, silver, orange tip are not
    keep = (np.array(m) > 0) & ~wood
    return ndimage.binary_closing(keep, iterations=2) & (np.array(m) > 0)


stems = sys.argv[1:] or [p.stem for p in sorted(SRC.glob('*.png'))]
for stem in stems:
    img = Image.open(SRC / f'{stem}.png').convert('RGB')
    cut = remove(img, session=session).convert('RGBA')
    mask = clean_mask(img, np.array(cut.getchannel('A')))
    cut.putalpha(Image.fromarray(np.where(mask, np.array(cut.getchannel('A')), 0).astype('uint8')))
    cut = white_balance(cut, mask)
    kit = cut
    kmask = mask
    if stem in BRUSHES:                                    # whole-kit photo only; pieces below stay brush-free
        bm = brush_mask(img, BRUSHES[stem])
        kmask = mask | bm
        rgb = np.array(cut.convert('RGB'))
        rgb[bm] = np.array(img)[bm]                        # brush pixels straight from the photo
        alpha = np.where(mask, np.array(cut.getchannel('A')), 0)
        alpha[bm] = 255
        a_img = Image.fromarray(alpha.astype('uint8')).filter(ImageFilter.GaussianBlur(0.6))
        kit = Image.fromarray(rgb)
        kit.putalpha(a_img)
    box = Image.fromarray((kmask * 255).astype('uint8')).getbbox()
    whole = kit.crop(box)
    if stem in TURN:
        whole = whole.rotate(TURN[stem], expand=True)
    whole.save(CUT / f'diy-{stem}.png')
    on_backdrop(whole).filter(ImageFilter.UnsharpMask(radius=1.4, percent=50, threshold=3)) \
        .save(SHOP / f'diy-{stem}.jpg', quality=92)
    # Separate pieces: connected blobs, reading order (120 px rows, then left to right).
    lab, _ = ndimage.label(mask)
    found = [(sl, i) for i, sl in enumerate(ndimage.find_objects(lab), 1) if sl is not None]
    found.sort(key=lambda f: (f[0][0].start // 120, f[0][1].start))
    for k, (sl, i) in enumerate(found, 1):
        piece = cut.crop((sl[1].start, sl[0].start, sl[1].stop, sl[0].stop))
        alpha = np.array(piece.getchannel('A'))
        alpha[lab[sl] != i] = 0          # drop neighbours that poke into the box
        piece.putalpha(Image.fromarray(alpha))
        pad = 12
        canvas = Image.new('RGBA', (piece.width + 2 * pad, piece.height + 2 * pad), (0, 0, 0, 0))
        canvas.paste(piece, (pad, pad))
        canvas.save(PIECES / f'{stem}-{k}.png')
        canvas.thumbnail((480, 480), Image.LANCZOS)
        canvas.save(WEB / f'{stem}-{k}.webp', quality=82)
    print(stem, 'kit', whole.size, 'pieces', len(found))

# The paint pots on their own (photo for the "DIY Paint Pot" product): the pot strip from the heart-houses photo.
pots = PIECES / '09-small-houses-b-3.png'
if pots.exists():
    strip = Image.open(pots).rotate(90, expand=True)
    box = strip.getchannel('A').getbbox()
    strip = strip.crop(box)
    strip.save(CUT / 'diy-paints.png')
    on_backdrop(strip).filter(ImageFilter.UnsharpMask(radius=1.4, percent=50, threshold=3)) \
        .save(SHOP / 'diy-paints.jpg', quality=92)
    print('paints', strip.size)
