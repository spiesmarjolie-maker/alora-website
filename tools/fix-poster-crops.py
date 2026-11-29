import sys, math
from pathlib import Path
from PIL import Image, ImageDraw, ImageFilter, ImageOps
import numpy as np

ALORA = Path(r'C:\Users\Marjolie\Documents\Alora\alora')
sys.path.insert(0, str(ALORA / 'tools'))
from photos import backdrop, polish, upscale, W, H

try:
    import cv2
    HAS_CV2 = True
except ImportError:
    HAS_CV2 = False
print("HAS_CV2:", HAS_CV2)

SRC = ALORA / 'storage' / 'unsorted-src'
SHOP = ALORA / 'storage' / 'enhanced' / 'shop'
CUT = ALORA / 'storage' / 'enhanced' / 'cutout'
SCRATCH = Path(r'C:\Users\Marjolie\.gemini\antigravity\brain\d22bc8a7-1a92-4963-8b72-56ac3b677869\scratch')

def framed_on_backdrop(img_rgb: Image.Image, radius_ratio: float = 0.045) -> Image.Image:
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

def crop_norm(im: Image.Image, box):
    w, h = im.size
    return im.crop((round(box[0]*w), round(box[1]*h), round(box[2]*w), round(box[3]*h)))

def inpaint_corners(crop_im: Image.Image, br_box, bl_box=(0.0, 0.82, 0.16, 1.0)) -> Image.Image:
    w, h = crop_im.size
    arr = np.array(crop_im.convert('RGB'))
    mask = np.zeros((h, w), dtype=np.uint8)
    mask_pil = Image.fromarray(mask)
    d = ImageDraw.Draw(mask_pil)
    # Bottom-right pink price circle ellipse
    cx, cy, rx, ry = br_box[0]*w, br_box[1]*h, br_box[2]*w, br_box[3]*h
    d.ellipse([cx - rx, cy - ry, cx + rx, cy + ry], fill=255)
    # Bottom-left flower corner
    if bl_box:
        d.ellipse([bl_box[0]*w - 0.08*w, bl_box[1]*h, bl_box[2]*w, bl_box[3]*h + 0.08*h], fill=255)
    mask = np.array(mask_pil)
    if HAS_CV2:
        bgr = cv2.cvtColor(arr, cv2.COLOR_RGB2BGR)
        out = cv2.inpaint(bgr, mask, 9, cv2.INPAINT_TELEA)
        return Image.fromarray(cv2.cvtColor(out, cv2.COLOR_BGR2RGB))
    return crop_im

fixes = []

# Fix 1: lid-houbart framed whole without rembg eating the translucent lid edge
im3 = Image.open(SRC / 'u003-1.webp').convert('RGB')
lid_h = framed_on_backdrop(upscale(crop_norm(im3, (0.633, 0.182, 0.912, 0.462))), 0.06)
lid_h.save(SHOP / 'tb-lid-houbart.jpg', quality=92)
if (CUT / 'tb-lid-houbart.png').exists():
    (CUT / 'tb-lid-houbart.png').unlink()
fixes.append(('lid-houbart-v2', lid_h))

# Fix 2: All 4 Christmas DIY Kits framed cleanly as full gift boxes (no half-erased boxes, no bottom text!)
im118 = Image.open(SRC / 'u118-1.png').convert('RGB')
kits_118 = [
    ('xmas-cookie-decorating-kit', (0.035, 0.278, 0.488, 0.502)),
    ('xmas-paint-cookie-box',      (0.502, 0.278, 0.978, 0.518)),
    ('xmas-bauble-painting-kit',   (0.038, 0.626, 0.482, 0.786)),
    ('xmas-miniature-house-kit',   (0.512, 0.640, 0.968, 0.794)),
]
for slug, box in kits_118:
    crop = crop_norm(im118, box)
    up = upscale(crop)
    s = framed_on_backdrop(up, 0.05)
    s.save(SHOP / f'{slug}.jpg', quality=92)
    if (CUT / f'{slug}.png').exists():
        (CUT / f'{slug}.png').unlink()
    fixes.append((slug, s))

# Fix 3: 9 Everyday DIY Kits with seamless Telea inpainting on the price badge & corner flower!
im121 = Image.open(SRC / 'u121-1.png').convert('RGB')
kits_121 = [
    ('diy-rhinestone-paint-glass-kit', (0.044, 0.234, 0.324, 0.386), (0.94, 0.93, 0.30, 0.28)),
    ('diy-painted-glass-set',          (0.370, 0.234, 0.646, 0.386), (0.94, 0.93, 0.30, 0.28)),
    ('diy-rhinestone-glass-tumbler',   (0.682, 0.230, 0.966, 0.392), (0.94, 0.93, 0.30, 0.28)),
    ('diy-paint-cookie-box',           (0.038, 0.458, 0.330, 0.588), (0.94, 0.94, 0.29, 0.30)),
    ('diy-paint-your-plant-kit',       (0.368, 0.442, 0.658, 0.594), (0.94, 0.94, 0.29, 0.30)),
    ('diy-plaster-flower-kit',         (0.696, 0.444, 0.966, 0.598), (0.94, 0.94, 0.29, 0.30)),
    ('diy-miniature-house-kit',        (0.038, 0.660, 0.326, 0.800), (0.94, 0.94, 0.29, 0.30)),
    ('diy-cookie-decorating-kit',      (0.368, 0.654, 0.658, 0.800), (0.94, 0.94, 0.29, 0.30)),
    ('diy-canvas-painting-kit',        (0.696, 0.656, 0.962, 0.806), (0.94, 0.94, 0.29, 0.30)),
]
for slug, box, badge in kits_121:
    crop = crop_norm(im121, box)
    if slug == 'diy-rhinestone-glass-tumbler' and HAS_CV2:
        # Inpaint the old "JF Jolie Femme" text cleanly off the inner pink box card
        cw, ch = crop.size
        arr = np.array(crop)
        m = Image.new('L', (cw, ch), 0)
        ImageDraw.Draw(m).polygon([(0.68*cw, 0.11*ch), (0.91*cw, 0.15*ch), (0.88*cw, 0.31*ch), (0.65*cw, 0.27*ch)], fill=255)
        bgr = cv2.cvtColor(arr, cv2.COLOR_RGB2BGR)
        crop = Image.fromarray(cv2.cvtColor(cv2.inpaint(bgr, np.array(m), 5, cv2.INPAINT_TELEA), cv2.COLOR_BGR2RGB))
    inp = inpaint_corners(crop, badge)
    up = upscale(inp)
    s = framed_on_backdrop(up, 0.05)
    s.save(SHOP / f'{slug}.jpg', quality=92)
    fixes.append((slug, s))

cols = 5
rows = math.ceil(len(fixes) / cols)
tw, th = 260, 325
sheet = Image.new('RGB', (cols * tw, rows * (th + 26)), (255, 255, 255))
sd = ImageDraw.Draw(sheet)
for idx, (label, im) in enumerate(fixes):
    r, c = divmod(idx, cols)
    sheet.paste(im.resize((tw - 8, th - 8), Image.LANCZOS), (c * tw + 4, r * (th + 26) + 4))
    sd.text((c * tw + 8, r * (th + 26) + th - 2), label[:28], fill=(20, 20, 20))
out_sheet = SCRATCH / 'poster_fixes_check.jpg'
sheet.save(out_sheet, quality=85)
print("Fixed", len(fixes), "images ->", out_sheet)
