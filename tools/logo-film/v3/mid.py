"""In-between pictures (24 -> 48 a second): each half-way frame follows the movement both ways; where that is unsure it is a soft mix."""
import sys,cv2,numpy as np
from concurrent.futures import ProcessPoolExecutor
def one(a):
    c,i=a;cv2.setNumThreads(1);A=cv2.imread(f'{c}/{2*i:04d}.png');B=cv2.imread(f'{c}/{2*i+2:04d}.png');h,w=A.shape[:2];s=.4
    g=lambda x:cv2.cvtColor(cv2.resize(x,None,fx=s,fy=s,interpolation=cv2.INTER_AREA),cv2.COLOR_BGR2GRAY)
    a,b=g(A),g(B);d=cv2.DISOpticalFlow_create(cv2.DISOPTICAL_FLOW_PRESET_MEDIUM)
    f=d.calc(a,b,None);r=d.calc(b,a,None);yy,xx=np.mgrid[0:h,0:w].astype(np.float32);up=lambda z:cv2.resize(cv2.GaussianBlur(z,(0,0),1.5),(w,h))/s
    F,Q=up(f),up(r)
    P=cv2.remap(A,xx-F[...,0]/2,yy-F[...,1]/2,cv2.INTER_CUBIC,borderMode=cv2.BORDER_REPLICATE).astype(np.float32);N=cv2.remap(B,xx-Q[...,0]/2,yy-Q[...,1]/2,cv2.INTER_CUBIC,borderMode=cv2.BORDER_REPLICATE).astype(np.float32)
    e=cv2.GaussianBlur(np.abs(P-N).max(2),(0,0),4);k=np.clip((e-14)/26,0,1)[...,None]
    out=(P+N)/2*(1-k)+(A.astype(np.float32)+B)/2*k;cv2.imwrite(f'{c}/{2*i+1:04d}.png',out.clip(0,255).astype('uint8'),[cv2.IMWRITE_PNG_COMPRESSION,1])
if __name__=='__main__':
    with ProcessPoolExecutor(9) as ex: list(ex.map(one,[(c,i) for c in sys.argv[1:] for i in range(411)],chunksize=4))
