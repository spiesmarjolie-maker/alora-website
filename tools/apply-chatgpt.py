"""Product photos the owner asked to be cleaned up (labels, cards, packaging removed) with ChatGPT image edit.

  Downloads/alora-{name}.png (ChatGPT result)  ->  storage/enhanced/chatgpt/{stem}.png   (kept as source)
                                               ->  storage/enhanced/cutout/{stem}.png    (Build a Box cut-out)
                                               ->  storage/enhanced/shop/{stem}.jpg      (shop photo, ivory backdrop)
Then: php -c dev/php.ini tools/apply-chatgpt.php  (web images)

  python -I tools/apply-chatgpt.py [stem ...]
"""
import shutil
import sys
from pathlib import Path
from PIL import Image, ImageFilter
from rembg import new_session, remove

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / 'tools'))
from photos import on_backdrop  # noqa: E402

DL = Path.home() / 'Downloads'
KEEP = ROOT / 'storage' / 'enhanced' / 'chatgpt'
CUT = ROOT / 'storage' / 'enhanced' / 'cutout'
SHOP = ROOT / 'storage' / 'enhanced' / 'shop'

# media stem (public/media/p/{stem}) : download name
EDITS = {
    'unsorted-u038-1': 'alora-u038-bows.png',          # bows without their cards
    'unsorted-u044-1': 'alora-u044-clips.png',         # claw clips without backing cards
    'unsorted-u045-1': 'alora-u045-flower-clips.png',  # flower clips without backing cards
    'unsorted-u085-1': 'alora-u085-lollipops.png',     # lollipops out of the pouch, lined up
    'bible-scripture-pen': 'alora-bible-pens.png',     # pens out of their sleeves
    'i-am-groot': 'alora-i-am-groot.png',              # earrings without the card
}
if (ROOT / 'storage' / 'enhanced' / 'chatgpt-earrings.txt').exists():
    for line in (ROOT / 'storage' / 'enhanced' / 'chatgpt-earrings.txt').read_text().split():
        EDITS[line] = f'alora-{line}.png'

session = new_session('birefnet-general')
only = set(sys.argv[1:])
for stem, name in EDITS.items():
    if only and stem not in only:
        continue
    src = KEEP / f'{stem}.png'
    if (DL / name).exists():
        shutil.copyfile(DL / name, src)
    if not src.exists():
        print('missing', stem)
        continue
    img = Image.open(src).convert('RGB')
    cut = remove(img, session=session).convert('RGBA')
    cut = cut.crop(cut.getchannel('A').point(lambda a: 255 if a > 40 else 0).getbbox())
    cut.save(CUT / f'{stem}.png')
    on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.2, percent=40, threshold=3)).save(SHOP / f'{stem}.jpg', quality=92)
    print(stem, cut.size, flush=True)
