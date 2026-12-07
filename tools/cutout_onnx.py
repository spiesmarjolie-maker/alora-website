"""Background removal without rembg: runs the BiRefNet model (~/.u2net/birefnet-general.onnx) with onnxruntime.
  from cutout_onnx import remove   ->  remove(PIL.Image) returns an RGBA cut-out (same size)."""
from pathlib import Path
import numpy as np
import onnxruntime as ort
from PIL import Image

_s = None


def remove(img: Image.Image) -> Image.Image:
    global _s
    if _s is None:
        _s = ort.InferenceSession(str(Path.home() / '.u2net' / 'birefnet-general.onnx'), providers=['CPUExecutionProvider'])
    rgb = img.convert('RGB')
    x = np.asarray(rgb.resize((1024, 1024), Image.BICUBIC), np.float32) / 255
    x = ((x - [0.485, 0.456, 0.406]) / [0.229, 0.224, 0.225]).transpose(2, 0, 1)[None].astype(np.float32)
    out = _s.run(None, {_s.get_inputs()[0].name: x})[0][0, 0]
    m = 1 / (1 + np.exp(-out))
    m = (m - m.min()) / (m.max() - m.min() + 1e-6)
    mask = Image.fromarray((m * 255).astype('uint8')).resize(rgb.size, Image.BICUBIC)
    cut = rgb.convert('RGBA'); cut.putalpha(mask)
    return cut
