"""Build the digital-download PDFs and their shop photos from tools/digital/products.json.

  python tools/make-digital.py ["C:/Users/Marjolie/Pictures/Alora digital"]

Per product:
  storage/digital/{slug}.pdf                  the paid file (A4 portrait, Alora cover + her pages in order). Never in git.
  storage/originals/digital/{slug}-cover.png  shop photo 1: the cover
  storage/originals/digital/{slug}-inside.png shop photo 2: small watermarked peek inside (too small to print)
"""
import json, os, sys
from PIL import Image, ImageDraw, ImageFilter, ImageFont, ImageOps

ROOT = os.path.join(os.path.dirname(__file__), '..')
SRC = sys.argv[1] if len(sys.argv) > 1 else os.path.expanduser('~/Pictures/Alora digital')
OUT_PDF = os.path.join(ROOT, 'storage', 'digital')
OUT_IMG = os.path.join(ROOT, 'storage', 'originals', 'digital')
FONTS = os.path.join(ROOT, 'public', 'assets', 'fonts')
LOGO = os.path.join(ROOT, 'public', 'assets', 'img', 'alora-logo-gold.webp')

DPI = 150
A4 = (1240, 1754)                        # A4 portrait at 150 dpi
IVORY, GOLD, INK, SOFT = (248, 244, 236), (176, 141, 60), (26, 22, 18), (107, 96, 79)
DEEP_GOLD, LABEL = (128, 94, 30), (58, 48, 36)   # cover words: darker so they read clearly (owner, 7 Dec)


def font(name, size):
    return ImageFont.truetype(os.path.join(FONTS, name + '.woff2'), size)


def edge_colour(im):
    """Average colour of the page border, used to fill the A4 margins so they blend in."""
    w, h = im.size
    strip = [im.crop((0, 0, w, 6)), im.crop((0, h - 6, w, h)), im.crop((0, 0, 6, h)), im.crop((w - 6, 0, w, h))]
    px = [s.resize((1, 1), Image.LANCZOS).getpixel((0, 0)) for s in strip]
    return tuple(sum(c[i] for c in px) // len(px) for i in range(3))


def on_a4(path):
    im = Image.open(path).convert('RGB')
    page = Image.new('RGB', A4, edge_colour(im))
    fit = ImageOps.contain(im, A4, Image.LANCZOS)
    page.paste(fit, ((A4[0] - fit.width) // 2, (A4[1] - fit.height) // 2))
    return page


def centred(d, y, text, f, fill):
    w = d.textlength(text, font=f)
    d.text(((A4[0] - w) / 2, y), text, font=f, fill=fill)


def cover(p, pages, named=True):
    """The cover. named=False is the shop picture: no product name on it (owner, 6 Dec: the shop shows the name)."""
    c = Image.new('RGB', A4, IVORY)
    d = ImageDraw.Draw(c)
    d.rectangle((40, 40, A4[0] - 41, A4[1] - 41), outline=GOLD, width=3)
    d.rectangle((56, 56, A4[0] - 57, A4[1] - 57), outline=GOLD, width=1)
    logo = Image.open(LOGO).convert('RGBA')
    logo = ImageOps.contain(logo, (430, 430), Image.LANCZOS)
    c.paste(logo, ((A4[0] - logo.width) // 2, 110), logo)
    y = 110 + logo.height + 30
    title = font('cormorant-600', 108)
    words, lines, line = p['name'].split(), [], ''
    for w in words:                                    # wrap the title to fit the page
        t = (line + ' ' + w).strip()
        if d.textlength(t, font=title) > A4[0] - 220 and line:
            lines.append(line)
            line = w
        else:
            line = t
    lines.append(line)
    if not named:
        lines, y = [], y + 60
    for ln in lines:
        centred(d, y, ln, title, INK)
        y += 118
    centred(d, y + 2, p['sub'], font('great-vibes-400', 88), DEEP_GOLD)
    y += 132
    d.line((A4[0] / 2 - 90, y, A4[0] / 2 + 90, y), fill=DEEP_GOLD, width=3)
    centred(d, y + 24, f'PRINTABLE PDF  ·  {len(pages)} A4 PAGES', font('jost-600', 40), LABEL)
    # A fan of the first pages at the bottom.
    fan = [Image.open(os.path.join(SRC, f)).convert('RGB') for f in pages[:3]]
    tw = 330
    spots = [(-7, -330), (0, 0), (7, 330)] if len(fan) == 3 else [(-5, -180), (5, 180)][:len(fan)] if len(fan) > 1 else [(0, 0)]
    base_y = A4[1] - 140
    for (ang, dx), im in sorted(zip(spots, fan), key=lambda s: abs(s[0][1]), reverse=True):
        t = ImageOps.contain(im, (tw, int(tw * 1.5)), Image.LANCZOS)
        card = Image.new('RGBA', (t.width + 60, t.height + 60), (0, 0, 0, 0))
        sh = Image.new('RGBA', card.size, (0, 0, 0, 0))
        ImageDraw.Draw(sh).rectangle((34, 38, 34 + t.width, 38 + t.height), fill=(60, 45, 20, 70))
        card = Image.alpha_composite(card, sh.filter(ImageFilter.GaussianBlur(10)))
        card.paste(t, (30, 30))
        card = card.rotate(ang, resample=Image.BICUBIC, expand=True)
        c.paste(card, (int(A4[0] / 2 + dx - card.width / 2), base_y - card.height), card)
    return c


def peek(p, pages):
    """Four small pages with a watermark: enough to see the style, too small and marked to print."""
    picks = [pages[i * (len(pages) - 1) // 3] for i in range(4)] if len(pages) >= 4 else pages
    if p.get('preview'):
        picks = [p['preview']]
    tw = 560 if len(picks) > 1 else 1000
    thumbs = [ImageOps.contain(Image.open(os.path.join(SRC, f)).convert('RGB'), (tw, int(tw * 1.5)), Image.LANCZOS) for f in picks]
    cols = 2 if len(thumbs) > 1 else 1
    rows = (len(thumbs) + cols - 1) // cols
    cw, ch = max(t.width for t in thumbs), max(t.height for t in thumbs)
    g = 40
    out = Image.new('RGB', (cols * cw + (cols + 1) * g, rows * ch + (rows + 1) * g), IVORY)
    for i, t in enumerate(thumbs):
        out.paste(t, (g + (i % cols) * (cw + g), g + (i // cols) * (ch + g)))
    mark = Image.new('RGBA', out.size, (0, 0, 0, 0))
    md = ImageDraw.Draw(mark)
    f = font('jost-600', 46)
    for y in range(-out.height, out.height * 2, 260):
        for x in range(-out.width, out.width * 2, 520):
            md.text((x, y), 'ALORA · PREVIEW', font=f, fill=(176, 141, 60, 70))
    mark = mark.rotate(30, resample=Image.BICUBIC)
    out = Image.alpha_composite(out.convert('RGBA'), mark).convert('RGB')
    return ImageOps.contain(out, (1100, 1600), Image.LANCZOS)


def main():
    spec = json.load(open(os.path.join(ROOT, 'tools', 'digital', 'products.json'), encoding='utf-8'))
    os.makedirs(OUT_PDF, exist_ok=True)
    os.makedirs(OUT_IMG, exist_ok=True)
    for p in spec:
        pages = p['pages']
        front = cover(p, pages)
        body = [on_a4(os.path.join(SRC, f)) for f in pages]
        pdf = os.path.join(OUT_PDF, p['slug'] + '.pdf')
        front.save(pdf, 'PDF', resolution=DPI, save_all=True, append_images=body, quality=88,
                   title=p['name'], author='Alora', subject=p['sub'])
        cover(p, pages, named=False).save(os.path.join(OUT_IMG, p['slug'] + '-cover.png'))
        peek(p, pages).save(os.path.join(OUT_IMG, p['slug'] + '-inside.png'))
        print(f"{p['slug']}: {len(pages)} pages + cover, {os.path.getsize(pdf) / 1048576:.1f} MB")


main()
