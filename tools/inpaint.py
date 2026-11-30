"""Remove things (price stickers, poster flowers) from a photo with LaMa, an AI fill model that runs locally.

Model: %LOCALAPPDATA%/alora-tools/models/lama_fp32.onnx (Carve/LaMa-ONNX on Hugging Face, 208 MB, fixed 512 x 512).
  fill(img uint8 HxWx3, hole bool HxW) -> uint8 HxWx3   (only the hole pixels change)
"""
import os
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter

MODEL = Path(os.environ['LOCALAPPDATA']) / 'alora-tools' / 'models' / 'lama_fp32.onnx'
_sess = None


def _session():
    global _sess
    if _sess is None:
        import onnxruntime as ort
        _sess = ort.InferenceSession(str(MODEL), providers=['CPUExecutionProvider'])
    return _sess


def fill(img: np.ndarray, hole: np.ndarray) -> np.ndarray:
    h, w, _ = img.shape
    s = _session()
    ins = s.get_inputs()
    rgb = np.asarray(Image.fromarray(img).resize((512, 512), Image.LANCZOS), np.float32) / 255
    m = np.asarray(Image.fromarray(hole.astype(np.uint8) * 255).resize((512, 512), Image.NEAREST), np.float32) / 255
    m = (m > 0.5).astype(np.float32)
    out = s.run(None, {ins[0].name: rgb.transpose(2, 0, 1)[None], ins[1].name: m[None, None]})[0][0]
    out = out.transpose(1, 2, 0)
    if out.max() <= 1.5:
        out = out * 255
    out = np.asarray(Image.fromarray(np.clip(out, 0, 255).astype(np.uint8)).resize((w, h), Image.LANCZOS), np.float32)
    # Paste back only inside the hole (slightly feathered), so the rest of the photo keeps full detail.
    a = np.asarray(Image.fromarray(hole.astype(np.uint8) * 255).filter(ImageFilter.MaxFilter(5)).filter(ImageFilter.GaussianBlur(2)), np.float32)[..., None] / 255
    return np.clip(img * (1 - a) + out * a, 0, 255).astype(np.uint8)
