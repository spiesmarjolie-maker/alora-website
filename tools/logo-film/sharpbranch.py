"""Put the sharp branch (plate.npy, matte.png: frame 221 redrawn in full focus) into every film frame that shows the branch.
Follows the branch with optical flow, keeps each frame's own light, and only acts where the branch is really there."""
import os,sys,cv2,numpy as np
from concurrent.futures import ProcessPoolExecutor
A,B=172,314; W,H=2560,1440
F=None
def load():
    global F,P,M,Fl,IF
    if F is None:
        F=cv2.imread('fq/0221.png').astype(np.float32); P=np.load('plate.npy')[...,::-1].astype(np.float32); m=cv2.imread('matte.png',0)
        m=cv2.dilate(m,cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(17,17))); M=cv2.GaussianBlur(m.astype(np.float32)/255,(0,0),4)
        Fl=F.mean(2); IF=norm(Fl)
G=lambda z,s:cv2.GaussianBlur(z,(0,0),s)
def norm(l):
    l=cv2.resize(l,(W//2,H//2),interpolation=cv2.INTER_AREA); mu=G(l,14); sd=np.sqrt(np.clip(G((l-mu)**2,14),0,None)); return np.clip(128+42*(l-mu)/(sd+1.5),0,255).astype('uint8')
def track(i):
    load(); I=cv2.imread(f'fq/{i:04d}.png').astype(np.float32); l=I.mean(2); d=cv2.DISOpticalFlow_create(cv2.DISOPTICAL_FLOW_PRESET_MEDIUM); d.setFinestScale(1)
    It=norm(l); fl=d.calc(It,IF,None)
    k=cv2.resize(M,(W//2,H//2))+.02; fl=np.dstack([G(fl[...,c]*k,12)/G(k,12) for c in (0,1)])
    fl=cv2.resize(fl,(W,H))*2; yy,xx=np.mgrid[0:H,0:W].astype(np.float32); mx,my=xx+fl[...,0],yy+fl[...,1]
    Fw=cv2.remap(Fl,mx,my,cv2.INTER_LINEAR); s=16; a,b=G(l,s),G(Fw,s); va,vb,c=G(l*l,s)-a*a,G(Fw*Fw,s)-b*b,G(l*Fw,s)-a*b
    ncc=c/np.sqrt(np.clip(va*vb,0,None)+4); g=np.sqrt(np.clip(va,0,None)/(vb+2))
    q=lambda z:cv2.resize(z,(W//8,H//8),interpolation=cv2.INTER_AREA).astype(np.float32)
    np.savez(f'trk/{i}.npz',fl=cv2.resize(fl,(W//4,H//4)).astype(np.float16),ncc=q(ncc),g=q(g)); return i,float((ncc*M).sum()/M.sum()),float(np.abs(fl).max())
def cam_of(i):
    import compose as C
    s,cx,cy,ay=C.cam(i); return s,cx-C.PW/2/s,cy-C.PH*ay/s
def affines():
    load(); Mq=cv2.resize(M,(W//8,H//8)); T=[]; keep=[]
    for i in range(206,292):
        z=np.load(f'trk/{i}.npz'); fl=cv2.resize(z['fl'].astype(np.float32),(W//8,H//8)); ys,xs=np.where((z['ncc']>.8)&(Mq>.5))
        if len(ys)<150: continue
        a=np.float32(np.c_[xs*8+4,ys*8+4]); b=a+fl[ys,xs]; m,inl=cv2.estimateAffine2D(a,b,ransacReprojThreshold=2.5,maxIters=4000)
        if m is None or inl.mean()<.3: continue
        keep.append(i); T.append(m.ravel())
    keep=np.array(keep,float); T=np.array(T); t=(keep-250)/50; out={}
    for c in range(6):                                                 # slow drift only: a smooth curve through all frames, outliers dropped
        w=np.ones(len(t))
        for _ in range(8): k=np.polyfit(t,T[:,c],6,w=w); r=np.abs(np.polyval(k,t)-T[:,c]); w=1/(1+(r/(np.median(r)*2+1e-9))**2)
        for i in range(A,B): out.setdefault(i,[]).append(np.polyval(k,(np.clip(i,206,keep[-1])-250)/50))
    np.save('aff.npy',np.float32([out[i] for i in range(A,B)]).reshape(-1,2,3)); print('affine from',len(keep),'frames, last',keep[-1],'typical error',np.abs(T-np.array([out[int(i)] for i in keep]))[:,[2,5]].mean().round(2))
def lock(i,I):
    m=np.load('aff.npy')[i-A]; R=lambda z:cv2.warpAffine(z,m,(W,H),flags=cv2.INTER_CUBIC|cv2.WARP_INVERSE_MAP,borderMode=cv2.BORDER_REPLICATE)
    Pw,Fw=R(P),R(F); m0=cv2.imread('matte.png',0); e=lambda n:cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(n,n))
    big=cv2.dilate(m0,e(25)); tip=cv2.dilate(m0,e(95)); tip[:,:1380]=0; big=R(G(np.maximum(big,tip).astype(np.float32)/255,1)).clip(0,1)
    k=(1-np.clip(big*1.5,0,1))+1e-3; bg=G(I*k[...,None],30)/G(k,30)[...,None]                    # the glow behind, without the old soft leaves
    base=I+(bg-I)*G(big,6)[...,None]
    l,fl=I.mean(2),Fw.mean(2); s=22; va=G(l*l,s)-G(l,s)**2; vb=G(fl*fl,s)-G(fl,s)**2; g=G(np.clip(np.sqrt(np.clip(va,0,None)/(vb+2)),0,1.1),14)
    fb=G(Pw*k[...,None],30)/G(k,30)[...,None]                                                    # same glow in the sharp picture
    fg=bg+g[...,None]*(Pw-fb); a=G(R(cv2.erode(cv2.dilate(m0,e(7)),e(5)).astype(np.float32)/255),1.3).clip(0,1)[...,None]
    return base+(fg-base)*a
def apply(i):
    load(); t=[np.load(f'trk/{j}.npz') for j in range(max(A,i-3),min(B,i+4))]; w=np.mean([z['ncc'] for z in t],0); g=np.median([z['g'] for z in t],0); me=np.load(f'trk/{i}.npz')
    fl=np.mean([np.load(f'trk/{j}.npz')['fl'].astype(np.float32) for j in range(max(A,i-1),min(B,i+2))],0); fl=cv2.resize(fl,(W,H)); w=cv2.resize(np.minimum(w,me['ncc']+.15),(W,H)); g=cv2.resize(g,(W,H))
    w=np.clip((w-.42)/.3,0,1); w=w*w*(3-2*w); w*=np.clip((B-8-i)/18,0,1)*np.clip((i-A)/6,0,1); g=np.clip(g,0,1.12)
    yy,xx=np.mgrid[0:H,0:W].astype(np.float32); mx,my=xx+fl[...,0],yy+fl[...,1]; R=lambda z:cv2.remap(z,mx,my,cv2.INTER_CUBIC,borderMode=cv2.BORDER_REPLICATE)
    I=cv2.imread(f'fq/{i:04d}.png').astype(np.float32); Pw,Fw,m=R(P),R(F),R(M).clip(0,1)
    new=G(I,16)+g[...,None]*(Pw-G(Fw,16)); D=(new-I)*(m*w)[...,None]
    if i>=204: z=np.clip((i-203)/10,0,1)*np.clip((300-i)/14,0,1); L=lock(i,I); D=D*(1-z)+(L-I)*z
    out=(I+D).clip(0,255); D=out-I; cv2.imwrite(f'fq2/{i:04d}.png',out.astype('uint8'),[cv2.IMWRITE_PNG_COMPRESSION,1])
    d=cv2.imread(f'fd/{i:04d}.png').astype(np.float32)+cv2.resize(D,(1920,1080),interpolation=cv2.INTER_AREA); cv2.imwrite(f'fd2/{i:04d}.png',d.clip(0,255).astype('uint8'),[cv2.IMWRITE_PNG_COMPRESSION,1])
    s,x0,y0=cam_of(i); r=W/1920; p=cv2.imread(f'fp/{i:04d}.png').astype(np.float32); k=r/s
    Ds=G(D,max(.01,.45*(k-1))) if k>1.2 else D
    p+=cv2.warpAffine(Ds,np.float32([[k,0,x0*r],[0,k,y0*r]]),(p.shape[1],p.shape[0]),flags=cv2.INTER_LINEAR|cv2.WARP_INVERSE_MAP); cv2.imwrite(f'fp2/{i:04d}.png',p.clip(0,255).astype('uint8'),[cv2.IMWRITE_PNG_COMPRESSION,1]); return i
if __name__=='__main__':
    for d in ('trk','fq2','fd2','fp2'): os.makedirs(d,exist_ok=True)
    with ProcessPoolExecutor(5) as ex:
        if '--track' in sys.argv: list(ex.map(track,range(A,B)))
        affines()
        for r in ex.map(apply,range(A,B)): pass
