"""Cut out the owner's new product photos (29 Nov 2026 batch, still to be named and priced).

  storage/unsorted-src/manifest.json + u{NNN}-{k}.{jpg,png,webp}   copied from Downloads\\Alora Images
  -> storage/enhanced/cutout/unsorted-u{NNN}-{k}.png   background removed
  -> storage/enhanced/shop/unsorted-u{NNN}-{k}.jpg     on the ivory studio backdrop (shop)
Flyers and collages ("asis" in the manifest) are not cut out, only placed on the backdrop.
Then: php -c dev/php.ini tools/add-unsorted.php

  python -I tools/unsorted-cut.py [u001 ...]
"""
import json
import sys
from pathlib import Path
from PIL import Image, ImageFilter, ImageOps
from rembg import new_session, remove

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop  # noqa: E402

SRC = ROOT / 'storage' / 'unsorted-src'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'
for d in (CUT, SHOP):
    d.mkdir(parents=True, exist_ok=True)

only = set(sys.argv[1:])
session = new_session('birefnet-general')  # much better than isnet on busy backgrounds (tablecloths, pouches, towels)
for item in json.load(open(SRC / 'manifest.json')):
    for ph in item['photos']:
        stem = ph['stem']
        if only and stem.split('-')[0] not in only:
            continue
        img = ImageOps.exif_transpose(Image.open(SRC / ph['file'])).convert('RGB')
        if ph.get('rotate'):                               # photos taken sideways or upside down
            img = img.rotate(ph['rotate'], expand=True)
        if max(img.size) > 2048:
            img.thumbnail((2048, 2048), Image.LANCZOS)
        if ph['asis']:
            cut = img.convert('RGBA')
        else:
            cut = remove(img, session=session, post_process_mask=True)
            cut.save(CUT / f'unsorted-{stem}.png')
        shop = on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.4, percent=50, threshold=3))
        shop.save(SHOP / f'unsorted-{stem}.jpg', quality=92)
        print(stem, flush=True)
print('done')
