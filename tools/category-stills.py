"""Category pictures for the home page rail: three real products (their cut-outs) standing together on one
warm ivory backdrop, so every category card looks like part of the same set.
  python -I tools/category-stills.py     -> storage/enhanced/cats/{slug}.jpg   (then tools/apply-category-stills.php)
"""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFilter

ROOT = Path(__file__).resolve().parent.parent
MEDIA = ROOT / 'public' / 'media' / 'p'
OUT = ROOT / 'storage' / 'enhanced' / 'cats'
OUT.mkdir(parents=True, exist_ok=True)
W, H = 900, 1200

# category slug: (back centre, front left, front right) product image stems
# One hero piece per category (a trio where three upright pieces look good together).
PICKS = {
    'accessories': ('gold-n-turquoise-bud',),
    'bath-body': ('velvet-petals-fantasy-2ml',),
    'christian-girlies': ('random-bible-verse-design-plastic-bookmark',),
    'creative-corner': ('paint-a-pot-kit',),
    'home-glow': ('pink-glass-floral-tumbler', 'purple-glass-fynbos-tumbler', 'blue-glass-floral-tumbler'),
    'nails': ('creamy-rose',),
    'ready-packed-gifts': ('orange-senorita-tumbler-scrunchie-and-bookmark-combo',),
    # stationary-lovers and digital-downloads: Flow photos (pen holder, laptop; owner 7 Dec) in storage/enhanced/cats-flow, not built here.
}


def backdrop():
    bg = Image.new('RGB', (W, H), '#efe4cf')
    glow = Image.new('L', (W, H), 0)
    ImageDraw.Draw(glow).ellipse((-250, -150, W + 250, H * .78), fill=255)
    bg.paste(Image.new('RGB', (W, H), '#fbf4e6'), (0, 0), glow.filter(ImageFilter.GaussianBlur(170)))
    floor = Image.new('L', (W, H), 0)                       # a soft table edge so things stand on something
    ImageDraw.Draw(floor).rectangle((0, int(H * .55), W, H), fill=70)
    bg.paste(Image.new('RGB', (W, H), '#e2d3b8'), (0, 0), floor.filter(ImageFilter.GaussianBlur(60)))
    return bg


def piece(stem):
    for size in (1600, 1200, 600):
        f = MEDIA / f'{stem}-cut-{size}.webp'
        if f.exists():
            im = Image.open(f).convert('RGBA')
            return im.crop(im.getchannel('A').point(lambda a: 255 if a > 120 else 0).getbbox())
    raise SystemExit(f'no cut-out for {stem}')


def place(bg, im, cx, base, max_h, max_w):
    s = min(max_h / im.height, max_w / im.width)
    im = im.resize((round(im.width * s), round(im.height * s)), Image.LANCZOS)
    x, y = round(cx - im.width / 2), round(base - im.height)
    sh = Image.new('L', (W, H), 0)                           # contact shadow on the table
    ImageDraw.Draw(sh).ellipse((x + im.width * .1, base - 14, x + im.width * .9, base + 16), fill=120)
    bg.paste(Image.new('RGB', (W, H), '#8a6f4a'), (0, 0), sh.filter(ImageFilter.GaussianBlur(16)))
    soft = im.getchannel('A').filter(ImageFilter.GaussianBlur(22)).point(lambda a: a * .25)
    bg.paste(Image.new('RGB', im.size, '#8a6f4a'), (x + 10, y + 18), soft)   # gentle drop shadow
    bg.paste(im, (x, y), im)


for slug, stems in PICKS.items():
    bg = backdrop()
    if len(stems) == 3:
        place(bg, piece(stems[0]), W * .5, H * .56, H * .40, W * .58)
        place(bg, piece(stems[1]), W * .27, H * .63, H * .27, W * .38)
        place(bg, piece(stems[2]), W * .73, H * .63, H * .27, W * .38)
    else:
        place(bg, piece(stems[0]), W * .5, H * .62, H * .44, W * .70)
    bg.save(OUT / f'{slug}.jpg', quality=90)
    print(slug)
