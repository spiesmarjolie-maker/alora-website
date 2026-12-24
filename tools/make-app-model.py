"""Make the phone app's cut-out models from rembg's isnet-general-use.onnx (170 MB, in ~/.u2net; IS-Net, Apache-2.0).
  cutout-gpu-1.bin.gz  half precision for the phone's graphics chip, weights packed to 8 bits (unpacked in studio-worker.js)
  cutout-cpu-1.onnx    8-bit version for phones whose graphics chip cannot be used (slower)
Needs: pip install onnx onnxruntime onnxconverter-common.   python tools/make-app-model.py [output folder]
The files are cached on phones for a year: give changed models a new number and update studio-worker.js."""
import gzip, json, struct, sys
from pathlib import Path

import numpy as np
import onnx
from onnx import numpy_helper
from onnxconverter_common import float16
from onnxruntime.quantization import QuantType, quantize_dynamic

OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else Path(__file__).resolve().parent.parent / 'public' / 'assets' / 'app'
m = onnx.load(Path.home() / '.u2net' / 'isnet-general-use.onnx')

# The enlarging steps have their sizes fixed for a 1024 picture. Turn each into "times 2" (or so), found by one test run.
import onnxruntime as ort
probe = onnx.ModelProto()
probe.CopyFrom(m)
resizes = [n for n in m.graph.node if n.op_type == 'Resize']
names = sorted({x for n in resizes for x in (n.input[0], n.output[0])})
have = {o.name for o in probe.graph.output}
probe.graph.output.extend(onnx.helper.make_tensor_value_info(x, onnx.TensorProto.FLOAT, None) for x in names if x not in have)
sess = ort.InferenceSession(probe.SerializeToString(), providers=['CPUExecutionProvider'])
sizes = dict(zip(names, (v.shape for v in sess.run(names, {m.graph.input[0].name: np.zeros((1, 3, 1024, 1024), np.float32)}))))
for i, n in enumerate(resizes):
    a, b = sizes[n.input[0]], sizes[n.output[0]]
    m.graph.initializer.append(numpy_helper.from_array(np.array([1, 1, b[2] / a[2], b[3] / a[3]], np.float32), f'scales_{i}'))
    keep_roi = n.input[1] if len(n.input) > 1 else ''
    del n.input[1:]
    n.input.extend([keep_roi, f'scales_{i}'])
print('enlarging steps:', sorted({sizes[n.output[0]][2] / sizes[n.input[0]][2] for n in resizes}))
del sess, probe

# Only the first output is used, and any picture size may go in (a small first look, a big second one).
del m.graph.output[1:]
for v in (m.graph.input[0], m.graph.output[0]):
    v.type.tensor_type.shape.dim[2].dim_param = 'h'
    v.type.tensor_type.shape.dim[3].dim_param = 'w'
del m.graph.value_info[:]
need, keep = {m.graph.output[0].name}, []
for n in reversed(m.graph.node):
    if need & set(n.output):
        keep.append(n); need |= set(n.input)
del m.graph.node[:]
m.graph.node.extend(reversed(keep))
inits = [i for i in m.graph.initializer if i.name in need]
del m.graph.initializer[:]
m.graph.initializer.extend(inits)

small = OUT / 'pruned.tmp.onnx'
onnx.save(m, small)
quantize_dynamic(small, OUT / 'cutout-cpu-1.onnx', weight_type=QuantType.QUInt8, per_channel=True,
                 op_types_to_quantize=['Conv'], extra_options={'DefaultTensorType': 1})
small.unlink()

half = float16.convert_float_to_float16(m, keep_io_types=True, disable_shape_infer=True)
packed, tensors, regions = [], [], []
for t in half.graph.initializer:
    a = numpy_helper.to_array(t)
    if a.dtype == np.float16 and a.ndim == 4 and a.size > 4000:
        f = a.astype(np.float32).reshape(a.shape[0], -1)
        scale = np.maximum(np.abs(f).max(1), 1e-8) / 127
        q = np.clip(np.round(f / scale[:, None]), -127, 127).astype(np.int8)
        tensors.append((a.tobytes(), q.tobytes(), scale))
raw = half.SerializeToString()
skeleton = bytearray(raw)
for before, q, scale in tensors:
    at = raw.find(before)
    assert at > 0 and raw.find(before, at + 1) < 0
    skeleton[at:at + len(before)] = bytes(len(before))
    regions.append({'at': at, 'n': len(q), 's': [float(f'{s:.7g}') for s in scale]})
    packed.append(q)
head = json.dumps({'model': len(skeleton), 'parts': regions}).encode()
head += b' ' * (-len(head) % 4)
(OUT / 'cutout-gpu-1.bin.gz').write_bytes(gzip.compress(struct.pack('<I', len(head)) + head + bytes(skeleton) + b''.join(packed), 9, mtime=0))
