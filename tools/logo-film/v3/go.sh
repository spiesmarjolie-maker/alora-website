V="$1"; "$V" wide.py && "$V" comp.py && "$V" mid.py wide tab pho && echo frames ok
e(){ ffmpeg -v error -y -framerate 48 -i $1/%04d.png -vf "$2deband=1thr=0.012:2thr=0.012:3thr=0.012:range=12,format=yuv420p" -c:v libx264 -preset slow -crf $3 -bf 0 -g $4 -sc_threshold 0 -movflags +faststart -an out/$5.mp4; }
mkdir -p out; N=alora-logo-film-v3
e wide "" 26 6 $N-1440 & e tab "" 26 6 $N-tablet & wait
e wide "scale=1920:1080:flags=lanczos," 26 6 $N-1080 & e pho "" 27 6 $N-phone & wait
e wide "scale=1920:1080:flags=lanczos," 31 12 $N-1080-light & e tab "scale=1080:1620:flags=lanczos," 30 12 $N-tablet-light & e pho "scale=720:1440:flags=lanczos," 29 12 $N-phone-light & wait
ls -la out; echo ALLDONE
