import numpy as np, sys
from PIL import Image
L=lambda p:np.asarray(Image.open(p).convert('RGB')).astype(np.float32)
A=L('br/0066.png'); B=L(sys.argv[1]); N=int(sys.argv[2])
pl=np.median(np.stack([L(f'br/{n:04d}.png') for n in range(20,190,7)]+[L(f'bd/{n:04d}.png') for n in range(20,190,9)]),0)
H,W=720,1280; yy,xx=np.mgrid[0:H,0:W].astype(np.float32)
def smooth(v,k): q=np.pad(v,k,mode='edge'); return np.convolve(q,np.ones(2*k+1)/(2*k+1),'valid')
TA=[(217,620,632),(225,610,643),(250,600,644),(300,582,632),(350,565,612),(400,549,598),(450,528,584),(500,503,566),(550,479,543),(600,467,512),(650,456,484),(680,441,464),(700,430,459),(750,399,453),(800,358,427),(850,324,393),(900,292,361),(912,281,353),(920,258,346),(930,241,339),(950,229,323),(970,217,303),(980,212,286),(1000,198,270),(1020,177,234),(1050,154,203),(1065,157,191),(1071,167,179)]
TB=[(233,634,643),(240,615,650),(250,600,652),(262,586,646),(300,536,596),(350,479,539),(400,427,481),(450,389,424),(500,346,389),(550,304,348),(600,277,308),(650,231,281),(700,205,256),(750,181,227),(800,160,219),(850,148,201),(900,134,179),(950,122,159),(1000,109,147),(1030,105,142),(1050,109,136),(1060,118,124)]
def shape(T):
    T=np.array(T,float); s=np.linspace(0,1,1200); X=T[0,0]+s*(T[-1,0]-T[0,0]); t=np.interp(X,T[:,0],T[:,1]); b=np.interp(X,T[:,0],T[:,2])
    return T[0,0],T[-1,0],smooth((t+b)/2,8),smooth((b-t)/2,5)+1.5
def samp(F,x,y):
    x=np.clip(x,0,W-1.01); y=np.clip(y,0,H-1.01); i=x.astype(int); j=y.astype(int); u=(x-i)[...,None]; v=(y-j)[...,None]
    return (F[j,i]*(1-u)+F[j,i+1]*u)*(1-v)+(F[j+1,i]*(1-u)+F[j+1,i+1]*u)*v
a=shape(TA); b=shape(TB); sg=np.linspace(0,1,1200)
def clean(F,q):
    s=(xx-q[0])/(q[1]-q[0]); c=np.interp(s,sg,q[2]); h=np.interp(s,sg,q[3])
    dx=np.maximum(np.maximum(q[0]-xx,xx-q[1]),0); d=np.hypot(dx,np.maximum(np.abs(yy-c)-h,0)); k=np.clip((44-d)/26,0,1)[...,None]; return F*(1-k)+pl*k
ca,cb=clean(A,a),clean(B,b)
for i in range(1,N+1):
    t=i/(N+1); e=t*t*(3-2*t); x0=a[0]+(b[0]-a[0])*e; x1=a[1]+(b[1]-a[1])*e; C=a[2]+(b[2]-a[2])*e; Hf=a[3]+(b[3]-a[3])*e
    s=(xx-x0)/(x1-x0); sc=np.clip(s,0,1); c=np.interp(sc,sg,C); h=np.interp(sc,sg,Hf); v=(yy-c)/h
    r=lambda F,q:samp(F,q[0]+sc*(q[1]-q[0]),np.interp(sc,sg,q[2])+np.clip(v,-1.6,1.6)*np.interp(sc,sg,q[3]))
    # soft matte taken from the real edges of both ribbons
    col=r(A,a)*(1-e)+r(B,b)*e; bg=ca*(1-t)+cb*t
    al=np.clip((h+1-np.abs(yy-c))/3,0,1)*np.clip((xx-x0)/5,0,1)*np.clip((x1-xx)/5,0,1)
    Image.fromarray(np.clip(bg*(1-al[...,None])+col*al[...,None],0,255).astype('uint8')).save(f'wp/{i:04d}.png')
