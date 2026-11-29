"""Split the owner's photo of four nurse tumblers (Unsorted 116) into one photo per wrap (Unsorted 34-37).
  python -I tools/nurse-jars.py   ->  storage/enhanced/shop/wrap-u034..u037.jpg (+ cutouts)
"""
import sys
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter
from rembg import new_session, remove
ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop, upscale  # noqa: E402

img = Image.open(ROOT / 'storage/unsorted-src/u116-1.png').convert('RGB')
a = np.array(img).astype(int)
# columns between the jars: where the photo is background (checkerboard: low saturation, light) top to bottom
sat = (a.max(2) - a.min(2)).mean(0)
w = img.width
cuts = [0]
for k in (1, 2, 3):
    lo, hi = int(w * (k / 4 - 0.06)), int(w * (k / 4 + 0.06))
    cuts.append(lo + int(np.argmin(sat[lo:hi])))
cuts.append(w)
session = new_session('birefnet-general')
# left to right in the photo: NURSE (34), "She works willingly" (37), Nurse Fuel (36), Patient/devoted nurse (35)
for (x0, x1), u in zip(zip(cuts, cuts[1:]), ['u034', 'u037', 'u036', 'u035']):
    crop = upscale(img.crop((x0, 0, x1, img.height)))
    cut = remove(crop, session=session, post_process_mask=True)
    cut.save(ROOT / f'storage/enhanced/cutout/wrap-{u}.png')
    on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3)).save(
        ROOT / f'storage/enhanced/shop/wrap-{u}.jpg', quality=92)
    print(u, x0, x1, flush=True)
