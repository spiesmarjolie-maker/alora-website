"""2560x1440 desktop frames for sharp screens: same film as compose.py, from the x4 (morph) and x2 (satin) upscales."""
import os
import numpy as np
from PIL import Image,ImageFilter
from concurrent.futures import ProcessPoolExecutor
import compose as C
W,H=2560,1440; R=W/1920
seq=C.seq[:C.MORPH]+[f.replace('c2out','c2up') for f in C.seq[C.MORPH:]]
def one(i):
    d=Image.open(seq[i]).convert('RGB').resize((W,H),Image.LANCZOS)
    d=d.filter(ImageFilter.UnsharpMask(2 if i<C.MORPH else 1.6,60 if i<C.MORPH else 35,0))
    if i<84:
        t=np.clip((i-16)/68,0,1); z=.8+.2*t*t*(3-2*t); cx,cy=960*R,530*R
        q=d.transform((W,H),Image.AFFINE,(1/z,0,cx-cx/z,0,1/z,cy-cy/z),Image.BICUBIC,fillcolor=(0,0,0))
        yy=(np.arange(H)+.5)/z+cy-cy/z; xx=(np.arange(W)+.5)/z+cx-cx/z
        f=lambda v,L:np.clip(np.minimum(v,L-v)/(130*R),0,1); sm=lambda m:m*m*(3-2*m); k=min(1,(1-z)/.2*4)
        m=(sm(f(yy,H))[:,None]*sm(f(xx,W))[None,:])[...,None]
        d=Image.fromarray((np.asarray(q).astype(np.float32)*(1-k+k*m)).clip(0,255).astype('uint8'))
    d.save(f'fq/{i:04d}.png',compress_level=1)
if __name__=='__main__':
    with ProcessPoolExecutor(6) as ex: list(ex.map(one,range(len(seq)),chunksize=4))
