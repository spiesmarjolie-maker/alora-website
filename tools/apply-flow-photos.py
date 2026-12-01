"""Owner walk-through 1 Dec 2026: photos remade in Google Flow (storage/enhanced/flow-photos/{stem}.jpg).
  Tumblers (coloured lids) and DIY kits: the Flow photo is the shop photo as it is (+ a cut-out for tumblers).
  Keychains, earrings, soaps, bath salts: cut out and set on the shop's ivory backdrop like the other products.
  python -I tools/apply-flow-photos.py   then   php -c dev/php.ini tools/apply-flow-photos.php
"""
import shutil
import sys
from pathlib import Path
from PIL import Image, ImageFilter
from rembg import new_session, remove

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop  # noqa: E402

SRC = ROOT / 'storage' / 'enhanced' / 'flow-photos'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'
ON_BACKDROP = {'beehive-bath-salts', 'square-bath-salts', 'medium-heart-hand-soaps', 'cute-keychain', 'mom-keychain',
               'teacher-keychain', 'bollywood-brown-2'}
AS_IS_WITH_CUT = {'wrap-u026', 'best-teacher-ever-floral-uv-dtf-2', 'weekend-forecast-uv-dtf', 'teacher-nutrition-facts-uv-dtf-2',
                  'teacher-life-polka-dot-uv-dtf', 'teacher-life-pink-butterfly-uv-dtf-2', 'teacher-life-green-books-2',
                  'teacher-life-floral-uv-dtf', 'sit-by-the-campfire-uv-dtf', 'orange-pink-book-uv-dtf'}

session = new_session('birefnet-general')
for f in sorted(SRC.glob('*.jpg')):
    stem = f.stem
    img = Image.open(f).convert('RGB')
    if stem in ON_BACKDROP or stem in AS_IS_WITH_CUT:
        cut = remove(img, session=session).convert('RGBA')
        cut = cut.crop(cut.getchannel('A').point(lambda a: 255 if a > 40 else 0).getbbox())
        cut.save(CUT / f'{stem}.png')
    if stem in ON_BACKDROP:
        on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3)).save(SHOP / f'{stem}.jpg', quality=92)
    else:
        img.save(SHOP / f'{stem}.jpg', quality=93)
    if stem == 'bollywood-brown-2':           # keep tools/apply-chatgpt.php from bringing back the old photo
        shutil.copyfile(f, ROOT / 'storage' / 'enhanced' / 'chatgpt' / 'bollywood-brown-2.png')
    print(stem, flush=True)
