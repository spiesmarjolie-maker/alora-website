"""Frames -> desktop (1920x1080) and phone (720x1440) film frames. Phone: a slow camera move that keeps logo and branch whole."""
import glob,os
import numpy as np
from PIL import Image,ImageFilter
from concurrent.futures import ProcessPoolExecutor
S=sorted(glob.glob('up_out/*.png')); a=[f for f in S if int(f[-8:-4])<=85]; g=[f for f in S if int(f[-8:-4])>=134]
seq=a+sorted(glob.glob('up_out2/*.png'))+g; MORPH=len(seq); seq+=sorted(glob.glob('c2out/*.png'))
PW,PH=720,1440
# phone camera: frame -> (scale of a 1080-line picture, film x in the middle, film y of the anchor, where the anchor sits on the phone)
bar=len(a)+33; stem=MORPH-len(g)
K=[(0,.90,960,530,.42),(45,.90,960,530,.42),(bar,.56,960,540,.42),(stem,.60,900,540,.42),(MORPH-1,.76,870,540,.43),(MORPH+30,1.334,790,540,.5),(len(seq),1.334,960,540,.5)]
def cam(i):
    for p,q in zip(K,K[1:]):
        if i<=q[0]:
            t=(i-p[0])/max(1,q[0]-p[0]); t=t*t*(3-2*t); return [p[k]+(q[k]-p[k])*t for k in range(1,5)]
    return K[-1][1:]
def one(i):
    im=Image.open(seq[i]).convert('RGB'); up=im.size[0]/1920
    if i<84 or not os.path.exists(f'fd/{i:04d}.png'): d=im.resize((1920,1080),Image.LANCZOS)
    else: d=None
    if d and i<MORPH: d=d.filter(ImageFilter.UnsharpMask(1.6,55,0))
    if d and i<84:   # the logo opens a little smaller (clear of the words) and comes closer as it melts
        t=np.clip((i-16)/68,0,1); z=.8+.2*t*t*(3-2*t); q=d.transform((1920,1080),Image.AFFINE,(1/z,0,960-960/z,0,1/z,530-530/z),Image.BICUBIC,fillcolor=(0,0,0))
        yy=(np.arange(1080)+.5)/z+530-530/z; xx=(np.arange(1920)+.5)/z+960-960/z
        f=lambda v,L:np.clip(np.minimum(v,L-v)/130,0,1); my,mx=f(yy,1080),f(xx,1920); sm=lambda m:m*m*(3-2*m); k=(1-z)/.2; k=min(1,k*4)
        m=(sm(my)[:,None]*sm(mx)[None,:])[...,None]; d=Image.fromarray((np.asarray(q).astype(np.float32)*(1-k+k*m)).clip(0,255).astype('uint8'))
    if d: d.save(f'fd/{i:04d}.png',compress_level=1)
    s,cx,cy,ay=cam(i); x0=cx-PW/2/s; y0=cy-PH*ay/s
    src=im if i>=MORPH else im.resize((2880,1620),Image.LANCZOS); up=src.size[0]/1920
    p=src.transform((PW,PH),Image.AFFINE,(up/s,0,x0*up,0,up/s,y0*up),Image.BICUBIC,fillcolor=(0,0,0))
    if i<MORPH+46:
        # the light carries on past the film's top and bottom edge and dies away like real glow: no box
        T=170; y=(np.arange(PH)+.5)/s+y0; yc=np.clip(y,T,1080-T); d=np.abs(y-yc)
        d0=im.resize((192,108),Image.BOX); sm=np.asarray(d0.filter(ImageFilter.GaussianBlur(11))).astype(np.float32)
        X=np.clip(((np.arange(PW)+.5)/s+x0)/10-.5,0,190.99); Y=np.clip(yc/10-.5,0,106.99); j=Y.astype(int); k=X.astype(int); v=(Y-j)[:,None,None]; u=(X-k)[None,:,None]
        g=lambda J,K:sm[J][:,K]
        low=(g(j,k)*(1-u)+g(j,k+1)*u)*(1-v)+(g(j+1,k)*(1-u)+g(j+1,k+1)*u)*v
        low*=np.exp(-(d/230)**2)[:,None,None]
        # fill only where the film is darker than that natural glow (never a dip, never an edge); fades out once the film covers the phone
        sm3=np.asarray(d0.filter(ImageFilter.GaussianBlur(3))).astype(np.float32); Yf=np.clip(y/10-.5,0,106.99); J=Yf.astype(int); vf=(Yf-J)[:,None,None]
        q=lambda J,K:sm3[J][:,K]
        here=(q(J,k)*(1-u)+q(J,k+1)*u)*(1-vf)+(q(J+1,k)*(1-u)+q(J+1,k+1)*u)*vf
        w=1-np.clip((i-MORPH-31)/14,0,1); m=np.clip(np.minimum(y,1080-y)/140,0,1); m=(1-w+w*m*m*(3-2*m))[:,None,None]
        arr=np.asarray(p).astype(np.float32)*m; z=np.clip(np.minimum(y,1080-y)/330,0,1); dark=np.clip(low-here*m,0,None)*w*(1-z*z*(3-2*z))[:,None,None]
        arr=arr+dark+np.random.default_rng(i).normal(0,.7,(PH,PW,1)); p=Image.fromarray(np.clip(arr,0,255).astype('uint8'))
    if i<MORPH: p=p.filter(ImageFilter.UnsharpMask(1.2,45,0))
    p.save(f'fp/{i:04d}.png',compress_level=1)
if __name__=='__main__':
    os.makedirs('fd',exist_ok=True); os.makedirs('fp',exist_ok=True)
    print(len(a),len(g),'morph',MORPH,'total',len(seq),'seconds',len(seq)/24)
    with ProcessPoolExecutor(6) as ex: list(ex.map(one,range(len(seq)),chunksize=4))
