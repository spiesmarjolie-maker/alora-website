"""Mystery Scoop play pieces (Flow images in storage/enhanced/flow) -> transparent webp in public/assets/img/scoop.
  python -I tools/scoop-sprites.py
"""
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter
from rembg import new_session, remove
from scipy import ndimage

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'storage' / 'enhanced' / 'flow'
OUT = ROOT / 'public' / 'assets' / 'img' / 'scoop'
OUT.mkdir(parents=True, exist_ok=True)
session = new_session('birefnet-general')


def cut(name):
    im = Image.open(SRC / f'{name}.png').convert('RGB')
    c = remove(im, session=session).convert('RGBA')
    return c.crop(c.getchannel('A').point(lambda a: 255 if a > 30 else 0).getbbox())


for name, width in [('olive-bowl', 760), ('mirror-tray', 900), ('gold-scoop', 520), ('gold-scoop-full', 520)]:
    c = cut(name)
    c = c.resize((width, round(c.height * width / c.width)), Image.LANCZOS)
    c.save(OUT / f'{name}.webp', quality=88, method=6)
    print(name, c.size)

# Single olives: cut the grid, split into separate olives.
c = cut('olives')
a = np.array(c.getchannel('A')) > 60
lab, n = ndimage.label(ndimage.binary_dilation(a, iterations=3))
k = 0
for sl in ndimage.find_objects(lab):
    h, w = sl[0].stop - sl[0].start, sl[1].stop - sl[1].start
    if h < 80 or w < 50:
        continue
    o = c.crop((sl[1].start, sl[0].start, sl[1].stop, sl[0].stop))
    al = o.getchannel('A').point(lambda v: 255 if v > 140 else 0).filter(ImageFilter.MinFilter(11)).filter(ImageFilter.GaussianBlur(.6))
    core = np.array(al) > 250
    core = ndimage.binary_erosion(core, iterations=2)
    rgb = np.array(o.convert('RGB'))
    _, (iy, ix) = ndimage.distance_transform_edt(~core, return_indices=True)
    rgb = rgb[iy, ix]                                     # edge pixels take the colour of the nearest olive pixel
    o = Image.fromarray(rgb).convert('RGBA')
    o.putalpha(al)                                        # trim the pale fringe left by the white background
    o = o.resize((round(o.width * 180 / o.height), 180), Image.LANCZOS)
    o.save(OUT / f'olive-{k}.webp', quality=90, method=6)
    k += 1
print('olives', k)
