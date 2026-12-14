"""Clean cut-outs from the owner's own photos (walk-through 14 Dec): hand cream without the hand, the whole perfume pouch,
   the spa kit turned the right way.   python tools/owner-cutouts.py <out folder>"""
import sys, cv2, numpy as np
from PIL import Image, ImageOps
sys.path.insert(0, 'tools')
from cutout_onnx import remove
from photos import on_backdrop, upscale
out = sys.argv[1]; src = 'storage/originals/'
def grab(img, poly, band=7, it=6):
    """outline drawn by hand, the last few pixels found by GrabCut"""
    m = np.full(img.shape[:2], cv2.GC_BGD, np.uint8); p = np.int32([poly]); k = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (2 * band + 1,) * 2)
    f = np.zeros(img.shape[:2], np.uint8); cv2.fillPoly(f, p, 1)
    m[cv2.dilate(f, k) > 0] = cv2.GC_PR_BGD; m[f > 0] = cv2.GC_PR_FGD; m[cv2.erode(f, k) > 0] = cv2.GC_FGD
    cv2.grabCut(cv2.cvtColor(img, cv2.COLOR_RGB2BGR), m, None, np.zeros((1, 65)), np.zeros((1, 65)), it, cv2.GC_INIT_WITH_MASK)
    r = np.uint8((m == 1) | (m == 3)) * 255; r = cv2.morphologyEx(cv2.morphologyEx(r, cv2.MORPH_OPEN, np.ones((5, 5))), cv2.MORPH_CLOSE, np.ones((9, 9)))
    return r
def save(name, rgb, a, soft=1.2, shrink=2):
    a = cv2.GaussianBlur(cv2.erode(a, np.ones((shrink * 2 + 1,) * 2, np.uint8)), (0, 0), soft)
    im = Image.fromarray(np.dstack([rgb, a])); im = im.crop(im.getchannel('A').point(lambda v: 255 * (v > 20)).getbbox()); im.save(f'{out}/{name}-cut.png'); on_backdrop(im).convert('RGB').save(f'{out}/{name}.png'); print(name, im.size)

def hand_cream():
    g = 1.0627; im = Image.open(src + '1376.jpg').convert('RGB')
    P = [(82,62),(100,50),(505,42),(548,62),(550,200),(548,420),(540,640),(522,860),(505,1060),(493,1230),(487,1340),(470,1385),(412,1402),(408,1440),(438,1468),(438,1515),(400,1552),(308,1560),(235,1540),(232,1470),(245,1455),(242,1412),(215,1395),(175,1372),(155,1230),(140,1000),(118,700),(95,330),(78,110)]
    big = np.asarray(upscale(im.crop((480, 70, 820, 920)))); s = big.shape[1] / 340
    poly = [(x * g / 2 * s, y * g / 2 * s) for x, y in P]; a = grab(big, poly, int(5 * s / 2) + 2)
    b = big.astype(float); red = np.clip((b[..., 0] - b[..., 2]) - 26, 0, None)[..., None]       # take the warm glow of the lights off the black
    lum = b.mean(2, keepdims=True); k = np.clip((120 - lum) / 70, 0, 1) * np.clip(red / 14, 0, 1); b = b * (1 - k) + lum * .9 * k
    save('hand-cream', b.clip(0, 255).astype('uint8'), a)
def pouch():
    im = ImageOps.exif_transpose(Image.open(src + 'unsorted-u099-1.jpg')).convert('RGB'); A = np.asarray(im); H, W = A.shape[:2]; a = np.zeros((H, W), np.uint8)
    cv2.fillPoly(a, np.int32([[(822, 958), (1500, 975), (1838, 984), (1841, 1090), (1818, 1900), (1772, 3313), (1600, 3308), (1000, 3330), (812, 3340), (822, 2900), (822, 2500), (845, 2000), (828, 1400)]]), 255)
    cv2.circle(a, (2109, 1086), 146, 255, -1); cv2.circle(a, (2109, 1086), 104, 0, -1); cv2.fillPoly(a, np.int32([[(1800, 985), (1866, 990), (1900, 1035), (1975, 1052), (1975, 1095), (1900, 1090), (1850, 1160), (1820, 1160)]]), 255)
    A = np.clip(255 * (A / 255.) ** .82 * np.array([1.06, 1.06, 1.04]), 0, 255).astype('uint8')
    save('unsorted-u099-1', np.rot90(A).copy(), np.rot90(a).copy(), 1.5, 1)
def spa():
    im = ImageOps.exif_transpose(Image.open(src + 'unsorted-u089-1.jpg')).convert('RGB').rotate(90, expand=True); a = np.asarray(remove(im))[..., 3]
    A = np.clip(255 * (np.asarray(im) / 255.) ** .9 * np.array([1.09, 1.0, .95]), 0, 255).astype('uint8'); save('unsorted-u089-1', A, a)
for f in (hand_cream, pouch, spa): f()
