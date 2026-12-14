# Home film: logo -> liquid gold -> olive branch -> satin (14 Dec 2026)

Outputs in `public/media/film/`: `alora-logo-film-1080.mp4` (computers), `alora-logo-film-phone.mp4` (720x1440, phones), two posters.
Sources in `storage/film/logo-morph/` (Flow, Veo 3.1 Lite, 720p): `take2` (logo melts, branch grows), `bridge` (ring uncoils to stem), `bend` (only its slim arc is used); `storage/film/clip2-1080.mp4` (branch -> light -> satin).

1. Frames: take2 -> `t2/`, bridge -> `br/`, bend -> `bd/`, clip2-1080 -> `c2in/` (`ffmpeg -i X dir/%04d.png`).
2. `warp.py bd/0134.png 11` -> `wp/` (bar bends into arc as one piece). `cleanclip.py` -> `c2out/` (mirrors clip 2, removes Flow's hard box edge).
3. Upscale x4 with realesr-animevideov3: take2 1-85 + 134-192 as `a_*` -> `up_out/`; bridge 2-66 step 2 `b_*`, warp `c_*`, bend 134-190 step 4 `d_*`, bridge 112-184 step 4 `e_*` -> `up_out2/`.
4. `compose.py` -> `fd/` (desktop) and `fp/` (phone, with its own slow camera move). 412 frames = 17.17 s; film times used in site.js: branch done 9.2, satin 15.3, end 17.1.
5. ffmpeg, 24 fps, `deband`, libx264 crf 22 (phone 23), `-g 1` so scroll can scrub.

`tools/build-film.ps1` made the previous film (2 Dec).
