<?php /* The wrapped book, drawn: paper and ribbon take the chosen colour (--bd), the tag shows the genre. */
$leaf = '<path d="M0 0c9-13 25-16 36-10C29 3 12 8 0 0z"/>';
?>
<svg class="bd__svg" viewBox="0 0 480 520" role="img" aria-label="A book wrapped in patterned paper with a ribbon, a gold seal and a name tag">
  <defs>
    <pattern id="bd-print" width="92" height="92" patternUnits="userSpaceOnUse" patternTransform="rotate(-14)">
      <g fill="none" stroke="#fff8e8" stroke-opacity=".5" stroke-width="1.5" stroke-linecap="round"><path d="M10 78C24 58 34 42 40 16M58 90c8-18 18-30 30-40"/></g>
      <g fill="#fff8e8" fill-opacity=".42"><g transform="translate(23 58) rotate(-20) scale(.55)"><?= $leaf ?></g><g transform="translate(27 50) rotate(-122) scale(.55)"><?= $leaf ?></g><g transform="translate(34 36) rotate(-30) scale(.5)"><?= $leaf ?></g><g transform="translate(36 30) rotate(-130) scale(.5)"><?= $leaf ?></g><g transform="translate(66 74) rotate(8) scale(.5)"><?= $leaf ?></g><g transform="translate(72 66) rotate(-100) scale(.5)"><?= $leaf ?></g></g>
      <g fill="#e3c387"><circle cx="48" cy="54" r="3.6"/><circle cx="56" cy="59" r="3"/><circle cx="80" cy="20" r="3.4"/></g>
    </pattern>
    <linearGradient id="bd-light" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".28"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#2a1c08" stop-opacity=".22"/></linearGradient>
    <linearGradient id="bd-satin" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".12"/><stop offset=".35" stop-color="#fff" stop-opacity=".5"/><stop offset=".6" stop-color="#fff" stop-opacity=".08"/><stop offset="1" stop-color="#1d1204" stop-opacity=".25"/></linearGradient>
    <radialGradient id="bd-gold" cx=".38" cy=".3" r=".8"><stop offset="0" stop-color="#f4dca6"/><stop offset=".5" stop-color="#c9a46a"/><stop offset="1" stop-color="#8f6a38"/></radialGradient>
    <filter id="bd-soft" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="16" stdDeviation="14" flood-color="#4a3210" flood-opacity=".32"/></filter>
    <filter id="bd-near" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#33220a" flood-opacity=".35"/></filter>
    <clipPath id="bd-cover"><rect x="104" y="66" width="272" height="396" rx="7"/></clipPath>
  </defs>
  <g transform="rotate(-5 240 264)">
    <g filter="url(#bd-soft)"><path d="M376 74l12 8v378l-12 6z" fill="#efe3cb"/><path d="M380 78v384M384 81v380" stroke="#cdb990" stroke-width="1"/><rect x="104" y="66" width="272" height="396" rx="7" fill="#fbf5e8"/></g>
    <!-- the treats that peek out of the pocket -->
    <g clip-path="url(#bd-cover)"><rect x="104" y="66" width="272" height="396" fill="var(--bd)"/><rect x="104" y="66" width="272" height="396" fill="#1d1204" opacity=".28"/></g>
    <g filter="url(#bd-near)">
      <g transform="translate(150 44) rotate(-8)"><rect width="92" height="190" rx="4" fill="#fffaf0"/><text x="46" y="26" class="bd__small" text-anchor="middle">READING LIST</text><g stroke="#cbb68d" stroke-width="1.4"><path d="M14 44h64M14 60h64M14 76h64M14 92h64M14 108h64"/></g></g>
      <g transform="translate(240 36) rotate(5)"><rect width="46" height="200" rx="5" fill="#c9a46a"/><rect x="5" y="5" width="36" height="190" rx="3" fill="none" stroke="#fff3d6" stroke-width="1.2"/><g transform="translate(13 74) rotate(-60) scale(.8)" fill="#fff3d6"><?= $leaf ?></g><g transform="translate(28 100) rotate(-100) scale(.8)" fill="#fff3d6"><?= $leaf ?></g><circle cx="23" cy="14" r="4" fill="#fbf5e8"/><path d="M23 12c-6-22 8-26 2-44" fill="none" stroke="var(--bd)" stroke-width="3" stroke-linecap="round"/></g>
      <g transform="translate(304 62) rotate(12)"><rect width="13" height="170" rx="6" fill="#2b2723"/><rect x="-1" y="38" width="15" height="6" fill="#c9a46a"/><rect x="10" y="8" width="4" height="40" rx="2" fill="#c9a46a"/></g>
      <g transform="translate(330 84) rotate(16)"><rect width="22" height="150" rx="5" fill="#e9d3a6"/><rect y="0" width="22" height="42" rx="5" fill="#d8b878"/></g>
    </g>
    <!-- the paper pocket, folded across -->
    <g filter="url(#bd-near)"><path d="M104 176L376 286V455q0 7-7 7H111q-7 0-7-7z" fill="var(--bd)"/></g>
    <path d="M104 176L376 286V455q0 7-7 7H111q-7 0-7-7z" fill="url(#bd-print)"/><path d="M104 176L376 286V455q0 7-7 7H111q-7 0-7-7z" fill="url(#bd-light)"/>
    <path d="M104 176L376 286" stroke="#fff" stroke-opacity=".5" stroke-width="2"/>
    <!-- satin ribbon and bow -->
    <g filter="url(#bd-near)"><path d="M104 340h272v30H104z" fill="#fbf1dc"/><path d="M104 340h272v30H104z" fill="url(#bd-satin)"/></g>
    <g filter="url(#bd-near)" fill="#fbf1dc">
      <path id="bd-t1" d="M232 358c-18 26-34 52-62 78l28-2 12 22c18-34 30-62 36-96z"/><path d="M248 358c16 28 34 50 60 70l-26 4-8 24c-22-30-34-60-40-96z"/>
      <path d="M238 356c-34-44-84-52-104-34-12 14 4 46 26 52 28 8 58-4 78-18z"/><path d="M242 356c34-44 84-52 104-34 12 14-4 46-26 52-28 8-58-4-78-18z"/>
    </g>
    <g fill="none" stroke="#a98a54" stroke-opacity=".55" stroke-width="2" stroke-linecap="round"><path d="M226 352c-24-18-50-26-74-22M224 358c-20 2-40 6-56 4M254 352c24-18 50-26 74-22M256 358c20 2 40 6 56 4M228 376c-8 18-18 32-28 44M252 376c8 16 16 28 26 40"/></g>
    <!-- gold seal -->
    <g filter="url(#bd-near)"><path d="M240 324c12-3 20 3 27 9 9 6 11 14 9 24 1 12-5 20-14 25-9 7-19 7-29 3-12-2-19-9-22-20-4-11-1-20 6-28 6-8 13-13 23-13z" fill="url(#bd-gold)"/></g>
    <circle cx="241" cy="355" r="21" fill="none" stroke="#7d5a28" stroke-opacity=".5" stroke-width="1.5"/><text x="241" y="366" class="bd__seal" text-anchor="middle">A</text>
    <!-- the tag -->
    <g transform="translate(300 380) rotate(9)" filter="url(#bd-near)"><path d="M-46 -14C-30-22-14-16 0 4" fill="none" stroke="#b08a4e" stroke-width="2"/><path d="M0 0h104q6 0 6 6v72q0 6-6 6H0L-22 62V22z" fill="#fffaf0"/><path d="M4 6h96v72H4L-15 60V24z" fill="none" stroke="#c9a46a" stroke-width="1"/><circle cx="-8" cy="42" r="4.5" fill="#b08a4e"/>
      <text x="50" y="26" class="bd__small" text-anchor="middle">BLIND DATE</text><text x="50" y="46" class="bd__tag" text-anchor="middle" data-blind-tag>Romance</text><text x="50" y="66" class="bd__small" text-anchor="middle">WITH A BOOK</text></g>
  </g>
</svg>
