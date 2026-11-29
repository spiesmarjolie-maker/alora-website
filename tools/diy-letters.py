"""Plaster letter tiles A-Z for the live name preview on /diy/ (matches the owner's ALORA plaster letters:
chunky condensed block letters, off-white chalky plaster, a deep side edge and a soft shadow).

  -> public/media/diy/letters/{A..Z}.webp   (transparent, 300 px tall)
  python -I tools/diy-letters.py
"""
from pathlib import Path
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / 'public' / 'media' / 'diy' / 'letters'
OUT.mkdir(parents=True, exist_ok=True)
FONT = ImageFont.truetype('C:/Windows/Fonts/impact.ttf', 520)
S = 2                                    # draw at 2x, then downsample for clean edges
DEPTH = 26                               # side edge depth (px at 2x)
rng = np.random.default_rng(7)


def tile(ch: str) -> Image.Image:
    l, t, r, b = FONT.getbbox(ch)
    w, h = r - l + DEPTH + 80, b - t + DEPTH + 80
    mask = Image.new('L', (w, h), 0)
    ImageDraw.Draw(mask).text((40 - l, 40 - t), ch, font=FONT, fill=255)
    m = np.asarray(mask).astype(float) / 255
    # Side edge: the letter pushed back down and to the right, in shaded plaster.
    side = np.zeros_like(m)
    for k in range(1, DEPTH + 1):
        side = np.maximum(side, np.roll(np.roll(m, k, 0), k // 2, 1))
    side = np.clip(side - m, 0, 1)
    # Chalky plaster face: warm off-white with fine grain and a soft light from the top left.
    yy, xx = np.mgrid[0:h, 0:w]
    light = 1 - 0.05 * (yy / h) - 0.03 * (xx / w)
    grain = np.asarray(Image.fromarray((rng.normal(128, 40, (h, w))).clip(0, 255).astype('uint8'))
                       .filter(ImageFilter.GaussianBlur(1.2))).astype(float) / 255 - 0.5
    face = np.array([241, 238, 231.])[None, None] * (light + grain * 0.05)[..., None]
    # Bevel: brighter just inside the top-left rim, a touch darker inside the bottom-right rim.
    blur = np.asarray(mask.filter(ImageFilter.GaussianBlur(5))).astype(float) / 255
    bevel = (np.roll(blur, -3, 0) - np.roll(blur, 3, 0) + np.roll(blur, -3, 1) - np.roll(blur, 3, 1)) * 0.5
    face = face * (1 - 0.10 * np.clip(-bevel, 0, 1)[..., None]) + 18 * np.clip(bevel, 0, 1)[..., None]
    side_col = np.array([192, 184, 170.])[None, None] * (0.92 + 0.08 * light[..., None]) * (1 + grain[..., None] * 0.04)
    rgb = side_col * side[..., None] + face * m[..., None]
    a = np.clip(m + side, 0, 1)
    # Soft contact shadow under the letter.
    sh = Image.fromarray((a * 255).astype('uint8')).filter(ImageFilter.GaussianBlur(14))
    sh = np.roll(np.asarray(sh).astype(float) / 255, 10, 0) * 0.28
    alpha = a + sh * (1 - a)
    shadow_rgb = np.array([120, 104, 82.])
    rgb = (rgb * a[..., None] + shadow_rgb * (sh * (1 - a))[..., None]) / np.maximum(alpha, 1e-6)[..., None]
    img = Image.fromarray(np.dstack([rgb.clip(0, 255), alpha * 255]).astype('uint8'), 'RGBA')
    img = img.crop(img.getchannel('A').point(lambda v: 255 if v > 6 else 0).getbbox())
    return img.resize((round(img.width * 300 / img.height), 300), Image.LANCZOS)


for c in 'ABCDEFGHIJKLMNOPQRSTUVWXYZ':
    tile(c).save(OUT / f'{c}.webp', quality=88, method=6)
print('done', len(list(OUT.glob('*.webp'))))
