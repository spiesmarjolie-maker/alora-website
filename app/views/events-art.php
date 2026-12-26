<?php $l = '<path d="M0 0c9-13 25-16 36-10C29 3 12 8 0 0z"/>'; $petals = fn ($n) => implode('', array_map(fn ($i) => '<ellipse cx="0" cy="-15" rx="9" ry="15" transform="rotate(' . (360 / $n * $i) . ')"/>', range(0, $n - 1))); ?>
<svg viewBox="0 0 440 400" role="img" aria-label="A canvas with painted flowers on an easel, a glass of something sparkling, paint and brushes">
  <defs><filter id="ev-s" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="9" stdDeviation="9" flood-color="#4a3210" flood-opacity=".26"/></filter>
    <linearGradient id="ev-w" x1="0" x2="1"><stop offset="0" stop-color="#a9793f"/><stop offset=".5" stop-color="#cfa163"/><stop offset="1" stop-color="#8f6432"/></linearGradient>
    <linearGradient id="ev-d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f2c9bf"/><stop offset="1" stop-color="#d98d83"/></linearGradient></defs>
  <ellipse cx="220" cy="368" rx="196" ry="16" fill="#d9c39a" opacity=".5"/>
  <g filter="url(#ev-s)"><path d="M174 40l10 0 14 326h-12zM112 366l44-240 10 2-42 240zM262 366l-44-240-10 2 42 240z" fill="url(#ev-w)"/>
    <rect x="66" y="58" width="226" height="230" rx="3" fill="#fffdf7"/><rect x="66" y="58" width="226" height="230" rx="3" fill="none" stroke="#e6d9bd"/><rect x="52" y="286" width="254" height="14" rx="4" fill="url(#ev-w)"/></g>
  <g fill="none" stroke="#6d7a45" stroke-width="4" stroke-linecap="round"><path d="M176 266c2-46-14-76-40-104M178 266c0-60 8-96 24-146M180 266c4-34 22-58 48-74"/></g>
  <g fill="#7f8c55"><g transform="translate(158 200) rotate(150)"><?= $l ?></g><g transform="translate(190 168) rotate(10)"><?= $l ?></g><g transform="translate(182 214) rotate(-168)"><?= $l ?></g><g transform="translate(196 224) rotate(16)"><?= $l ?></g></g>
  <g fill="#e2a3a0" transform="translate(132 150)"><?= $petals(7) ?><circle r="8" fill="#c9a46a"/></g>
  <g fill="#e9c67c" transform="translate(204 108) scale(1.08)"><?= $petals(8) ?><circle r="8" fill="#8f6a38"/></g>
  <g fill="#a98cc0" transform="translate(236 184) scale(.86)"><?= $petals(6) ?><circle r="8" fill="#f1e1b8"/></g>
  <g filter="url(#ev-s)"><path d="M340 172h58c4 44-4 78-29 80-25-2-33-36-29-80z" fill="#fff" fill-opacity=".72" stroke="#d8c8a4" stroke-width="2"/><path d="M341 198h56c0 30-9 50-28 51-19-1-28-21-28-51z" fill="url(#ev-d)"/><path d="M369 252v96M344 352c6-6 44-6 50 0z" stroke="#d8c8a4" stroke-width="5" fill="#f4ead3" stroke-linecap="round"/></g>
  <g fill="#fff" fill-opacity=".85"><circle cx="360" cy="222" r="2.5"/><circle cx="374" cy="212" r="2"/><circle cx="380" cy="228" r="2.5"/><circle cx="366" cy="238" r="1.6"/></g><path d="M348 180c-1 20 0 34 4 46" stroke="#fff" stroke-width="4" stroke-linecap="round" fill="none" opacity=".8"/>
  <g filter="url(#ev-s)"><path d="M196 352c-4-26 34-42 72-38 34 3 52 18 46 34-4 12-20 8-26 12-7 5 0 12-12 15-30 6-76 0-80-23z" fill="#fbf1dc" stroke="#d8c09a"/><circle cx="226" cy="342" r="9.5" fill="#6d7a45"/><circle cx="250" cy="331" r="9.5" fill="#d98d83"/><circle cx="276" cy="331" r="9.5" fill="#e2b75f"/><circle cx="236" cy="361" r="8.5" fill="#8a6fa8"/><circle cx="296" cy="341" r="8" fill="#5f82a6"/>
    <path d="M250 366L330 292" stroke="#a9793f" stroke-width="6" stroke-linecap="round"/><path d="M250 366l9-8" stroke="#c9a46a" stroke-width="9"/><path d="M251 358c-10 2-17 9-20 18 10-1 18-4 24-12z" fill="#6d7a45"/></g>
</svg>
