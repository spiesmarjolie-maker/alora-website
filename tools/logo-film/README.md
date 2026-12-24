# Home film: logo -> liquid gold -> olive branch -> satin (14 Dec 2026)

Outputs in `public/media/film/`: `alora-logo-film-1080.mp4` (computers), `alora-logo-film-phone.mp4` (720x1440, phones), two posters.
Sources in `storage/film/logo-morph/` (Flow, Veo 3.1 Lite, 720p): `take2` (logo melts, branch grows), `bridge` (ring uncoils to stem), `bend` (only its slim arc is used); `storage/film/clip2-1080.mp4` (branch -> light -> satin).

1. Frames: take2 -> `t2/`, bridge -> `br/`, bend -> `bd/`, clip2-1080 -> `c2in/` (`ffmpeg -i X dir/%04d.png`).
2. `warp.py bd/0134.png 11` -> `wp/` (bar bends into arc as one piece). `cleanclip.py` -> `c2out/` (mirrors clip 2, removes Flow's hard box edge).
3. Upscale x4 with realesr-animevideov3: take2 1-85 + 134-192 as `a_*` -> `up_out/`; bridge 2-66 step 2 `b_*`, warp `c_*`, bend 134-190 step 4 `d_*`, bridge 112-184 step 4 `e_*` -> `up_out2/`.
4. `compose.py` -> `fd/` (desktop) and `fp/` (phone, with its own slow camera move). 412 frames = 17.17 s; film times used in site.js: branch done 9.2, satin 15.3, end 17.1.
5. ffmpeg, 24 fps, `deband`, libx264 preset slower crf 25, `-bf 0 -g 4 -sc_threshold 0` (a keyframe every 4 frames: scrubs smoothly at half the size of `-g 1`).

`tools/build-film.ps1` made the previous film (2 Dec).

Sharp screens: `compose1440.py` (after c2out -> `c2up/` with realesr-animevideov3 x2) -> `fq/` -> `alora-logo-film-1440.mp4` (crf 25, -g 4).
Slow lines start on `*-light.mp4` (still 1080p / 720 wide; crf 30 -g 12 and crf 28 -g 8); site.js then fetches the full one quietly. Never below 1080p on computers (owner, 14 Dec).

Sharp branch (14 Dec, evening; files `*-v2-*`): frame `fq/0221.png` redrawn in full focus (`storage/film/logo-morph/alora-tip.png`, `alora-low.png`, pasted into `plate.npy` at 1120,290-1870,790 and 560,300-1180,1230) -> `sharpbranch.py --track` follows the branch and puts it into frames 172-313 -> `fq2/`, `fd2/`, `fp2/` -> the same ffmpeg settings.

## v3 (24 Dec 2026)
`v3/`: the logo part upscaled x4 from take2.mp4 (Real-ESRGAN), an upright 1440x2160 cut for iPads, a 1080x2160 cut for phones, and
in-between pictures (24 -> 48 a second). Order: `wide.py`, `comp.py`, `mid.py wide tab pho`, then the encodes (`go.sh` does all). site.js picks the cut.
