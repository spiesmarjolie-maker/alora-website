"""v3 film: upright frames for iPads (1440x2160) and phones (1080x2160) from the sharp wide film + a fresh x4 of the logo part."""
import os,sys,numpy as np
from PIL import Image,ImageFilter
from concurrent.futures import ProcessPoolExecutor
N=412;MORPH=222;A=85;bar=A+33;stem=MORPH-59
CUT={'tab':(1440,2160,[(0,1.72,960,530,.41),(45,1.72,960,530,.41),(bar,1.12,960,540,.41),(stem,1.22,900,540,.41),(MORPH-1,1.5,872,540,.42),(MORPH+30,2.002,820,540,.5),(N,2.002,960,540,.5)]),
     'pho':(1080,2160,[(0,1.35,960,530,.42),(45,1.35,960,530,.42),(bar,.84,960,540,.42),(stem,.9,900,540,.42),(MORPH-1,1.14,870,540,.43),(MORPH+30,2.002,790,540,.5),(N,2.002,960,540,.5)])}
def cam(K,i):
    for p,q in zip(K,K[1:]):
        if i<=q[0]:
            t=(i-p[0])/max(1,q[0]-p[0]);t=t*t*(3-2*t);return [p[k]+(q[k]-p[k])*t for k in range(1,5)]
    return K[-1][1:]
def one(a):
    cut,i=a;PW,PH,K=CUT[cut]
    im=Image.open(f'up/{i+1:04d}.png' if i<A else f'../fr/w{i+1:04d}.png').convert('RGB')
    s,cx,cy,ay=cam(K,i);x0=cx-PW/2/s;y0=cy-PH*ay/s;up=im.size[0]/1920
    src=im
    if up/s>1.3: r=s/up*1.15;src=im.resize((round(im.size[0]*r),round(im.size[1]*r)),Image.LANCZOS);up=src.size[0]/1920
    p=src.transform((PW,PH),Image.AFFINE,(up/s,0,x0*up,0,up/s,y0*up),Image.BICUBIC,fillcolor=(0,0,0))
    p=p.filter(ImageFilter.UnsharpMask(1.8,60 if i<MORPH else 45,1))
    if i<MORPH+46:
        T=170;y=(np.arange(PH)+.5)/s+y0;yc=np.clip(y,T,1080-T);d=np.abs(y-yc);d0=im.resize((192,108),Image.BOX)
        X=np.clip(((np.arange(PW)+.5)/s+x0)/10-.5,0,190.99);k=X.astype(int);u=(X-k)[None,:,None]
        def samp(sm,Y):
            Y=np.clip(Y/10-.5,0,106.99);j=Y.astype(int);v=(Y-j)[:,None,None];g=lambda J,Q:sm[J][:,Q]
            return (g(j,k)*(1-u)+g(j,k+1)*u)*(1-v)+(g(j+1,k)*(1-u)+g(j+1,k+1)*u)*v
        bl=lambda r:np.asarray(d0.filter(ImageFilter.GaussianBlur(r))).astype(np.float32)
        low=samp(bl(11),yc)*np.exp(-(d/230)**2)[:,None,None];here=samp(bl(3),y)
        w=1-np.clip((i-MORPH-31)/14,0,1);m=np.clip(np.minimum(y,1080-y)/140,0,1);m=(1-w+w*m*m*(3-2*m))[:,None,None]
        z=np.clip(np.minimum(y,1080-y)/330,0,1)
        arr=np.asarray(p).astype(np.float32)*m+np.clip(low-here*m,0,None)*w*(1-z*z*(3-2*z))[:,None,None]
        p=Image.fromarray(np.clip(arr+np.random.default_rng(i).normal(0,.6,(PH,PW,1)),0,255).astype('uint8'))
    p.save(f'{cut}/{2*i:04d}.png',compress_level=1)
if __name__=='__main__':
    for c in CUT: os.makedirs(c,exist_ok=True)
    fr=[int(x) for x in sys.argv[1:]] or range(N)
    with ProcessPoolExecutor(8) as ex: list(ex.map(one,[(c,i) for c in CUT for i in fr],chunksize=4))
