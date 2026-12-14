import glob,os,sys
import numpy as np
from PIL import Image
from concurrent.futures import ProcessPoolExecutor
W,H=1920,1080; ys=np.arange(H)
def blur(a,s):
    sm=np.asarray(Image.fromarray(a.astype('float32'),mode='F').resize((240,135),Image.BOX)).astype(float); k=max(3,int(s/8)*2+1)
    for _ in range(3):
        for ax in (0,1):
            q=np.pad(sm,[(k//2,k//2) if i==ax else (0,0) for i in (0,1)],mode='edge'); c=np.cumsum(q,ax); c=np.concatenate([np.zeros_like(np.take(c,[0],ax)),c],ax)
            sm=(np.take(c,range(k,c.shape[ax]),ax)-np.take(c,range(0,c.shape[ax]-k),ax))/k
    return np.asarray(Image.fromarray(sm.astype('float32'),mode='F').resize((W,H),Image.BICUBIC)).astype(float)
def one(f):
    n=int(os.path.basename(f)[:4]); a=np.asarray(Image.open(f).convert('RGB')).astype(float)/255
    if n<=78:
        top,bot=133-int(min(n,48)*.55),948+int(min(n,48)*.48)
        t,b=top+48,bot-40; src=np.clip(ys,t,b); fall=np.ones(H); fall[:t]=np.exp(-((t-ys[:t])/105)**2); fall[b:]=np.exp(-((ys[b:]-b)/95)**2)
        m=np.clip((ys-t)/110,0,1)*np.clip((b-ys)/90,0,1); m=(m*m*(3-2*m))[:,None,None]
        ext=a[src]; low=np.stack([blur(ext[...,c],45) for c in range(3)],-1)
        o=ys.copy(); o[:t]=np.minimum(ys[:t],top-40); o[b:]=np.maximum(ys[b:],bot+40); outl=np.stack([blur(a[np.clip(o,0,H-1)][...,c],45) for c in range(3)],-1)
        out=low*fall[:,None,None]+np.minimum(outl,low)*(1-fall)[:,None,None]
        r=a*m+out*(1-m)
        sm=np.stack([blur(a[...,c],16) for c in range(3)],-1); ln=np.ones(H); ln[top-34:top+40]=0; ln[bot-40:bot+34]=0
        det=np.clip(a-sm-.06,0,1)*((1-m[:,0,0])*ln)[:,None,None]; r+=det
        k=np.clip((78-n)/18,0,1); r=r*k+a*(1-k)
        r+=np.random.default_rng(n).normal(0,.004,(H,W,1))
        a=np.clip(r,0,1)
    Image.fromarray((a*255+.5).astype('uint8')).transpose(Image.FLIP_LEFT_RIGHT).save(f.replace('c2in','c2out'),compress_level=1)
if __name__=='__main__':
    with ProcessPoolExecutor(6) as ex: list(ex.map(one,sorted(glob.glob('c2in/*.png'))))
