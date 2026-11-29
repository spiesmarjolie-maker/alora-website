import os, sys, math
from pathlib import Path
from PIL import Image, ImageDraw, ImageFilter, ImageOps

ALORA = Path(r'C:\Users\Marjolie\Documents\Alora\alora')
sys.path.insert(0, str(ALORA / 'tools'))
from photos import on_backdrop, backdrop, polish, upscale, W, H
from rembg import new_session, remove

SRC = ALORA / 'storage' / 'unsorted-src'
SHOP = ALORA / 'storage' / 'enhanced' / 'shop'
CUT = ALORA / 'storage' / 'enhanced' / 'cutout'
SCRATCH = Path(r'C:\Users\Marjolie\.gemini\antigravity\brain\d22bc8a7-1a92-4963-8b72-56ac3b677869\scratch')
SHOP.mkdir(parents=True, exist_ok=True)
CUT.mkdir(parents=True, exist_ok=True)
SCRATCH.mkdir(parents=True, exist_ok=True)

session = new_session('isnet-general-use')

def framed_on_backdrop(img_rgb: Image.Image, radius_ratio: float = 0.045) -> Image.Image:
    """Place a rectangular flat-lay / box photo cleanly on the ivory studio backdrop with rounded corners and soft contact shadow."""
    img_rgb = polish(img_rgb.convert('RGB'))
    scale = min(W * 0.82 / img_rgb.width, H * 0.76 / img_rgb.height)
    nw, nh = round(img_rgb.width * scale), round(img_rgb.height * scale)
    resized = img_rgb.resize((nw, nh), Image.LANCZOS)
    mask = Image.new('L', (nw, nh), 0)
    r = round(min(nw, nh) * radius_ratio)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, nw - 1, nh - 1], radius=r, fill=255)
    rgba = resized.convert('RGBA')
    rgba.putalpha(mask)

    bg = backdrop()
    x, y = (W - nw) // 2, round(H * 0.51 - nh / 2)
    shadow = Image.new('L', (W, H), 0)
    sh_box = Image.new('L', (nw, nh), 0)
    ImageDraw.Draw(sh_box).rounded_rectangle([0, 0, nw - 1, nh - 1], radius=r, fill=95)
    shadow.paste(sh_box, (x, y + 18))
    shadow = shadow.filter(ImageFilter.GaussianBlur(30))
    bg.paste(Image.new('RGB', (W, H), (110, 92, 65)), (0, 0), shadow)
    bg.paste(rgba, (x, y), rgba)
    return bg

def cutout_on_backdrop(img_rgb: Image.Image, save_cut_stem: str | None = None, do_upscale: bool = True) -> Image.Image:
    if do_upscale and max(img_rgb.size) < 1200:
        img_rgb = upscale(img_rgb)
    if max(img_rgb.size) > 2200:
        img_rgb = img_rgb.copy()
        img_rgb.thumbnail((2200, 2200), Image.LANCZOS)
    cut = remove(img_rgb.convert('RGB'), session=session, post_process_mask=True)
    # Check alpha coverage: if rembg erased too much (<12% opaque) or left almost everything (>96%), fall back to clean rounded frame
    hist = cut.getchannel('A').histogram()
    opaque = sum(hist[128:]) / (cut.width * cut.height)
    if opaque < 0.12:
        return framed_on_backdrop(img_rgb)
    if save_cut_stem:
        cut.save(CUT / f'{save_cut_stem}.png')
    shop = on_backdrop(cut).filter(ImageFilter.UnsharpMask(radius=1.4, percent=50, threshold=3))
    return shop

def crop_norm(im: Image.Image, box):
    w, h = im.size
    return im.crop((round(box[0]*w), round(box[1]*h), round(box[2]*w), round(box[3]*h)))

def hide_badge_circle(crop_im: Image.Image, cx_rel: float, cy_rel: float, rx_rel: float, ry_rel: float):
    """For 121 cards where a pink price circle overlaps the bottom-right corner, make that corner transparent before cutout/framing or fill with warm neutral."""
    w, h = crop_im.size
    rgba = crop_im.convert('RGBA')
    mask = Image.new('L', (w, h), 255)
    d = ImageDraw.Draw(mask)
    cx, cy, rx, ry = cx_rel * w, cy_rel * h, rx_rel * w, ry_rel * h
    d.ellipse([cx - rx, cy - ry, cx + rx, cy + ry], fill=0)
    # Also trim tiny bottom-left flower corner if needed
    d.ellipse([-0.08*w, 0.84*h, 0.16*w, 1.12*h], fill=0)
    mask = mask.filter(ImageFilter.GaussianBlur(2))
    bg = Image.new('RGBA', (w, h), (246, 241, 232, 255))
    bg.paste(rgba, (0, 0), mask)
    return bg.convert('RGB')

results = []

# 1. Study Essential Set (u001-1.webp): crop clean wooden flat-lay inside banners
im1 = Image.open(SRC / 'u001-1.webp').convert('RGB')
c1 = crop_norm(im1, (0.048, 0.253, 0.952, 0.691))
s1 = framed_on_backdrop(c1, 0.05)
s1.save(SHOP / 'poster-study-essential-set.jpg', quality=92)
results.append(('study-essential', s1))

# 2. Teacher Marking Kit (from raw un-postered u019-1.jpg!)
im19 = ImageOps.exif_transpose(Image.open(SRC / 'u019-1.jpg')).convert('RGB')
# Trim outer dark floor edges around the white glitter mat
c19 = crop_norm(im19, (0.03, 0.14, 0.97, 0.87))
s19 = framed_on_backdrop(c19, 0.045)
s19.save(SHOP / 'poster-teacher-marking-kit.jpg', quality=92)
results.append(('marking-kit', s19))

# 3. Teachers Box Combo 1 (R250), Combo 2 (R300), and 4 painted lids (from u003 & u006)
im3 = Image.open(SRC / 'u003-1.webp').convert('RGB')
im6 = Image.open(SRC / 'u006-1.jpg').convert('RGB')

# Combo 1 open tray (high-res from u006 tray area without the text on top lid, or u003 top-left with open clean lid)
tb_c1 = cutout_on_backdrop(crop_norm(im3, (0.175, 0.170, 0.620, 0.456)), 'tb-combo-1', do_upscale=True)
tb_c1.save(SHOP / 'tb-combo-1.jpg', quality=92)
results.append(('tb-combo-1', tb_c1))

# Combo 2 open tray + butterfly flags (from u006 bottom-left below text: y=0.600..0.965, x=0.08..0.56)
tb_c2 = cutout_on_backdrop(crop_norm(im6, (0.095, 0.600, 0.555, 0.958)), 'tb-combo-2', do_upscale=False)
tb_c2.save(SHOP / 'tb-combo-2.jpg', quality=92)
results.append(('tb-combo-2', tb_c2))

# Painted lids for Teachers Box real gallery
lid_houbart = cutout_on_backdrop(crop_norm(im3, (0.625, 0.178, 0.918, 0.468)), 'tb-lid-houbart', do_upscale=True)
lid_houbart.save(SHOP / 'tb-lid-houbart.jpg', quality=92)
results.append(('lid-houbart', lid_houbart))

lid_elma = framed_on_backdrop(crop_norm(im6, (0.676, 0.022, 0.980, 0.308)), 0.05)
lid_elma.save(SHOP / 'tb-lid-elma.jpg', quality=92)
results.append(('lid-elma', lid_elma))

lid_spies = framed_on_backdrop(crop_norm(im6, (0.676, 0.355, 0.980, 0.592)), 0.05)
lid_spies.save(SHOP / 'tb-lid-spies.jpg', quality=92)
results.append(('lid-spies', lid_spies))

lid_inge = framed_on_backdrop(crop_norm(im6, (0.676, 0.676, 0.980, 0.958)), 0.05)
lid_inge.save(SHOP / 'tb-lid-inge.jpg', quality=92)
results.append(('lid-inge', lid_inge))

# 4. Fix u093 (rotate 90 deg CW so Faith Hope Love is upright!) & u098 (rotate 180 deg so Galatians 6:9 is upright!)
im93 = ImageOps.exif_transpose(Image.open(SRC / 'u093-1.jpg')).convert('RGB').rotate(-90, expand=True)
s93 = cutout_on_backdrop(im93, 'unsorted-u093-1', do_upscale=False)
s93.save(SHOP / 'unsorted-u093-1.jpg', quality=92)
results.append(('u093-fixed', s93))

im98 = ImageOps.exif_transpose(Image.open(SRC / 'u098-1.jpg')).convert('RGB').rotate(180, expand=True)
c98 = crop_norm(im98, (0.04, 0.08, 0.96, 0.88))
s98 = framed_on_backdrop(c98, 0.05)
s98.save(SHOP / 'unsorted-u098-1.jpg', quality=92)
results.append(('u098-fixed', s98))

# 5. Notes to God Combo — Philippians 4:13 (Sunflower) from u005-1.png bottom oval
im5 = Image.open(SRC / 'u005-1.png').convert('RGB')
c5 = crop_norm(im5, (0.178, 0.598, 0.822, 0.886))
s5 = framed_on_backdrop(c5, 0.08)
s5.save(SHOP / 'poster-notes-to-god-philippians.jpg', quality=92)
results.append(('notes-phil413', s5))

# 6. Christmas DIY Kits (u118-1.png — 4 kits)
im118 = Image.open(SRC / 'u118-1.png').convert('RGB')
kits_118 = [
    ('xmas-cookie-decorating-kit', (0.025, 0.275, 0.492, 0.512)),
    ('xmas-paint-cookie-box',      (0.498, 0.275, 0.982, 0.526)),
    ('xmas-bauble-painting-kit',   (0.032, 0.624, 0.486, 0.795)),
    ('xmas-miniature-house-kit',   (0.506, 0.638, 0.975, 0.802)),
]
for slug, box in kits_118:
    crop = crop_norm(im118, box)
    up = upscale(crop)
    s = cutout_on_backdrop(up, slug, do_upscale=False)
    s.save(SHOP / f'{slug}.jpg', quality=92)
    results.append((slug, s))

# 7. Everyday DIY Creative Kits (u121-1.png — 9 kits)
im121 = Image.open(SRC / 'u121-1.png').convert('RGB')
kits_121 = [
    ('diy-rhinestone-paint-glass-kit', (0.042, 0.232, 0.326, 0.388), (0.95, 0.94, 0.28, 0.26)),
    ('diy-painted-glass-set',          (0.368, 0.232, 0.648, 0.388), (0.95, 0.94, 0.28, 0.26)),
    ('diy-rhinestone-glass-tumbler',   (0.680, 0.228, 0.968, 0.395), (0.95, 0.94, 0.28, 0.26)),
    ('diy-paint-cookie-box',           (0.035, 0.456, 0.332, 0.590), (0.95, 0.95, 0.27, 0.28)),
    ('diy-paint-your-plant-kit',       (0.365, 0.440, 0.660, 0.596), (0.95, 0.95, 0.27, 0.28)),
    ('diy-plaster-flower-kit',         (0.695, 0.442, 0.968, 0.600), (0.95, 0.95, 0.27, 0.28)),
    ('diy-miniature-house-kit',        (0.036, 0.658, 0.328, 0.802), (0.95, 0.95, 0.27, 0.28)),
    ('diy-cookie-decorating-kit',      (0.365, 0.652, 0.660, 0.802), (0.95, 0.95, 0.27, 0.28)),
    ('diy-canvas-painting-kit',        (0.695, 0.655, 0.964, 0.808), (0.95, 0.95, 0.27, 0.28)),
]
for slug, box, badge in kits_121:
    crop = crop_norm(im121, box)
    if slug == 'diy-rhinestone-glass-tumbler':
        # Cover old "JF Jolie Femme" text on the inner box lid tag (rel x: 0.66..0.90, y: 0.12..0.31) with clean blush card fill
        d = ImageDraw.Draw(crop)
        cw, ch = crop.size
        d.polygon([(0.68*cw, 0.11*ch), (0.91*cw, 0.15*ch), (0.88*cw, 0.31*ch), (0.65*cw, 0.27*ch)], fill=(247, 222, 229))
    cleaned = hide_badge_circle(crop, *badge)
    up = upscale(cleaned)
    s = framed_on_backdrop(up, 0.055)
    s.save(SHOP / f'{slug}.jpg', quality=92)
    results.append((slug, s))

# Build a compact verification sheet
cols = 6
rows = math.ceil(len(results) / cols)
tw, th = 260, 325
sheet = Image.new('RGB', (cols * tw, rows * (th + 26)), (255, 255, 255))
sd = ImageDraw.Draw(sheet)
for idx, (label, im) in enumerate(results):
    r, c = divmod(idx, cols)
    thumb = im.resize((tw - 8, th - 8), Image.LANCZOS)
    sheet.paste(thumb, (c * tw + 4, r * (th + 26) + 4))
    sd.text((c * tw + 8, r * (th + 26) + th - 2), label[:28], fill=(20, 20, 20))
sheet_path = SCRATCH / 'poster_extracts_check.jpg'
sheet.save(sheet_path, quality=85)
print('Saved', len(results), 'images and check sheet ->', sheet_path)
