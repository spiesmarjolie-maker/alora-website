"""Wide (2560x1440) frames: the logo part redrawn from the fresh x4, the rest straight from the sharp v2 film."""
import os,shutil,numpy as np
from PIL import Image,ImageFilter
from concurrent.futures import ProcessPoolExecutor
W,H=2560,1440;R=W/1920
def one(i):
    if i>=85: shutil.copyfile(f'../fr/w{i+1:04d}.png',f'wide/{2*i:04d}.png');return
    d=Image.open(f'up/{i+1:04d}.png').convert('RGB').resize((W,H),Image.LANCZOS).filter(ImageFilter.UnsharpMask(1.6,60,1))
    t=np.clip((i-16)/68,0,1);z=.8+.2*t*t*(3-2*t);cx,cy=960*R,530*R
    if z<1:
        src=Image.open(f'up/{i+1:04d}.png').convert('RGB');u=src.size[0]/W
        q=src.transform((W,H),Image.AFFINE,(u/z,0,u*(cx-cx/z),0,u/z,u*(cy-cy/z)),Image.BICUBIC,fillcolor=(0,0,0)).filter(ImageFilter.UnsharpMask(1.6,60,1))
        yy=(np.arange(H)+.5)/z+cy-cy/z;xx=(np.arange(W)+.5)/z+cx-cx/z
        f=lambda v,L:np.clip(np.minimum(v,L-v)/(130*R),0,1);sm=lambda m:m*m*(3-2*m);k=min(1,(1-z)/.2*4)
        m=(sm(f(yy,H))[:,None]*sm(f(xx,W))[None,:])[...,None];d=Image.fromarray((np.asarray(q).astype(np.float32)*(1-k+k*m)).clip(0,255).astype('uint8'))
    d.save(f'wide/{2*i:04d}.png',compress_level=1)
if __name__=='__main__':
    os.makedirs('wide',exist_ok=True)
    with ProcessPoolExecutor(5) as ex: list(ex.map(one,range(412)))
