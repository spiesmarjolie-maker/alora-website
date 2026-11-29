import numpy as np, cv2
from PIL import Image
im=np.array(Image.open('storage/enhanced/chatgpt/2717.png').convert('RGB')).astype(float)
h,w,_=im.shape
lum=im.mean(2); sat=im.max(2)-im.min(2)
bad=(lum<200)|((sat>22)&(im[:,:,2]>im[:,:,1]+6))
bad=cv2.dilate(bad.astype(np.uint8),np.ones((7,7),np.uint8),iterations=2).astype(bool)
y0,y1,x0,x1=325,1290,280,810
out=im.copy()
prof=np.zeros((x1-x0,3))
for i,x in enumerate(range(x0,x1)):
    col=im[y0:y1,x]; ok=~bad[y0:y1,x]
    prof[i]=np.median(col[ok],axis=0) if ok.sum()>40 else np.median(col,axis=0)
# light smoothing across columns of the profile
prof=cv2.GaussianBlur(prof.reshape(1,-1,3).astype(np.float32),(3,1),0).reshape(-1,3)
fill=np.repeat(prof[None],y1-y0,axis=0)
a=np.ones(y1-y0); f=25; a[:f]=np.linspace(0,1,f); a[-f:]=np.linspace(1,0,f)
A=np.maximum(a[:,None],bad[y0:y1,x0:x1]*1.0)[:,:,None]; seg=out[y0:y1,x0:x1]; out[y0:y1,x0:x1]=seg*(1-A)+fill*A
o=np.clip(out,0,255).astype(np.uint8)
Image.fromarray(o).save('storage/mockup/glass-blank.png')
Image.fromarray(o).resize((561,701)).save('C:/Users/Marjolie/AppData/Local/Temp/claude/32737f30e2197668/88de08ec-28b6-4c3f-abb1-3ae3cc305bef/scratchpad/dupes/glass-blank.jpg')
