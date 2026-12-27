#!/usr/bin/env python3
"""Builds the homepage "trek camp" scene (original SVG artwork) as a Blade component."""
import math
import random
import sys

if len(sys.argv) < 2 or sys.argv[1] in ('-h', '--help'):
    print('Usage: python3 trek-camp.py OUTPUT.blade.php\n\nGenerates the "tea at high camp" scene (original SVG artwork: a twin-summit Himalayan '
          'peak at dawn, blue ridges, a chorten with prayer flags, a resting yak, a lit tent and three people sharing tea) as a Blade component.')
    sys.exit(0)

W, H = 1600, 560
NAVY, DEEP, BLUE, PALE = '#021131', '#082047', '#173e7e', '#8ca9d7'
TERRA, SAFF, GOLD, PAPER, SKIN = '#b5532e', '#ecc77e', '#d9a441', '#fbf9f5', '#c98f63'


def ridge(seed, base, bumps, rough, step=10):
    rnd, pts = random.Random(seed), []
    for x in range(0, W + step, step):
        y = base
        for px, ph, pw in bumps:
            d = abs(x - px) / pw
            if d < 1:
                y -= ph * (0.5 + 0.5 * math.cos(math.pi * d))
        y += math.sin(x / 47 + seed) * rough + math.sin(x / 17 + seed * 2) * rough * 0.35 + rnd.uniform(-rough * 0.25, rough * 0.25)
        pts.append((x, round(y, 1)))
    return pts


def area(pts):
    return 'M' + ' L'.join(f'{x},{y}' for x, y in pts) + f' L{W},{H} L0,{H} Z'


def at(pts, x):
    return min(pts, key=lambda p: abs(p[0] - x))[1]


def poly(*pts):
    return 'M' + ' L'.join(f'{x},{y}' for x, y in pts) + ' Z'


def flags(x1, y1, x2, y2, sag, n):  # small prayer flags, sized to match the figures
    cols = ['#2a549b', PAPER, '#b5342a', '#3f7d5c', GOLD]
    pts = [(x1 + (x2 - x1) * i / n, y1 + (y2 - y1) * i / n + math.sin(math.pi * i / n) * sag) for i in range(n + 1)]
    out = f'<path d="M{" L".join(f"{x:.1f},{y:.1f}" for x, y in pts)}" fill="none" stroke="{DEEP}" stroke-opacity=".55" stroke-width="1.4"/>'
    for i, (x, y) in enumerate(pts[1:-1]):
        out += f'<path d="M{x - 4:.1f},{y - .5:.1f} l8,.7 l-.7,9.5 l-6.6,-.7 Z" fill="{cols[i % 5]}"/>'
    return out


# ---------------------------------------------------------------- the peak: two summits joined by a saddle, off-centre
peak = [(250, 430), (330, 372), (392, 330), (440, 268), (486, 226), (520, 168), (548, 112), (566, 84), (584, 106), (604, 128), (628, 116),
        (650, 92), (664, 104), (690, 156), (730, 196), (768, 236), (826, 262), (880, 312), (960, 352), (1060, 430)]
shade = poly((566, 84), (584, 106), (604, 128), (596, 176), (620, 226), (604, 286), (640, 346), (628, 430), (1060, 430), (960, 352), (880, 312), (826, 262),
             (768, 236), (730, 196), (690, 156), (664, 104), (650, 92), (640, 140), (656, 190), (632, 176), (628, 116), (604, 128), (584, 106))
snow = ' '.join([
    poly((566, 84), (548, 112), (520, 168), (500, 206), (522, 192), (530, 216), (546, 178), (556, 206), (566, 158), (580, 186), (590, 140), (604, 128), (584, 106)),
    poly((650, 92), (628, 116), (632, 150), (642, 134), (650, 172), (660, 142), (674, 178), (680, 152), (704, 188), (690, 156), (664, 104)),
    poly((486, 226), (440, 268), (424, 290), (446, 282), (452, 302), (470, 262), (480, 274), (494, 240)),
    poly((768, 236), (716, 212), (752, 244), (768, 254), (784, 282), (796, 262), (826, 262)),
])
far = ridge(4, 372, [(120, 70, 190), (1180, 96, 240), (1430, 118, 210)], 5)
far_snow = poly((1398, 262), (1430, 246), (1462, 264), (1448, 270), (1436, 262), (1424, 274), (1412, 264))

blue = ridge(9, 432, [(70, 92, 330), (560, 26, 260), (1010, 34, 230), (1560, 96, 380)], 4)
mid = ridge(23, 470, [(300, 34, 260), (820, 20, 240), (1300, 52, 300)], 3.5)
front = ridge(37, 508, [(30, 74, 260), (390, 14, 200), (1180, 12, 240), (1600, 88, 300)], 1.6)


def place(x, inner, scale=1.0, flip=False, dy=3):
    return f'<g transform="translate({x},{at(front, x) + dy:.1f}) scale({-scale if flip else scale},{scale})">{inner}</g>'


chorten = (
    f'<path d="M-46,0 h92 v-14 h-92 Z M-38,-14 h76 v-12 h-76 Z M-30,-26 h60 v-10 h-60 Z" fill="{PAPER}"/><path d="M-46,-14 h92 M-38,-26 h76" stroke="{PALE}" stroke-width="2"/>'
    f'<path d="M-26,-36 C-32,-62 -18,-74 0,-74 C18,-74 32,-62 26,-36 Z" fill="{PAPER}"/><path d="M4,-36 C14,-50 14,-66 0,-74 C18,-74 32,-62 26,-36 Z" fill="{PALE}" opacity=".45"/>'
    f'<path d="M-10,-74 h20 v-12 h-20 Z" fill="{GOLD}"/><path d="M-8,-86 L8,-86 L1.5,-120 L-1.5,-120 Z" fill="{TERRA}"/><circle cy="-124" r="4" fill="{GOLD}"/>'
)
yak = (
    # shaggy body, hump, head lowered to graze, curved horns, woven saddle blanket
    f'<path d="M-52,-16 C-60,-38 -48,-56 -28,-58 C-14,-68 6,-66 16,-56 C32,-56 44,-46 48,-34 C58,-34 66,-26 66,-14 C66,-6 58,-4 54,-10 C50,-14 46,-16 42,-18 '
    f'L40,-8 L34,-14 L30,-5 L24,-12 L18,-4 L12,-12 L4,-4 L-2,-12 L-10,-4 L-16,-12 L-24,-4 L-30,-12 L-38,-5 L-42,-12 L-48,-6 Z" fill="#2b2320"/>'
    f'<path d="M-40,-12 v12 h7 v-12 Z M-24,-10 v10 h7 v-10 Z M14,-10 v10 h7 v-10 Z M30,-12 v12 h7 v-12 Z" fill="#1c1614"/>'
    f'<path d="M-50,-44 C-62,-38 -62,-20 -57,-10 C-53,-18 -52,-28 -46,-34 Z" fill="#1c1614"/>'
    f'<path d="M50,-46 C46,-56 51,-66 61,-67 C56,-61 55,-54 58,-47 Z M64,-44 C65,-55 74,-61 82,-58 C76,-54 72,-49 71,-41 Z" fill="{PAPER}"/>'
    f'<path d="M40,-48 C54,-54 70,-48 76,-34 C80,-22 76,-13 68,-13 C58,-13 48,-22 40,-28 Z" fill="#3d322c"/><path d="M67,-14 C74,-12 79,-18 77,-26 C71,-27 66,-22 67,-14 Z" fill="#cbb9a2"/><circle cx="66" cy="-34" r="1.8" fill="{PAPER}"/>'
    f'<path d="M-24,-59 C-14,-68 6,-66 14,-57 L16,-34 C4,-30 -14,-30 -26,-34 Z" fill="{TERRA}"/><path d="M-25,-48 C-12,-44 4,-44 15,-47 M-25,-41 C-12,-37 4,-37 16,-40" fill="none" stroke="{SAFF}" stroke-width="2.4"/>'
)
tent = (
    f'<path d="M-84,0 C-70,-46 -34,-78 6,-80 C46,-74 78,-42 92,0 Z" fill="{TERRA}"/><path d="M6,-80 C46,-74 78,-42 92,0 L40,0 C40,-34 28,-62 6,-80 Z" fill="#8a3a1e"/>'
    f'<path d="M6,-80 C-14,-56 -26,-28 -28,0 L30,0 C30,-30 22,-58 6,-80 Z" fill="{SAFF}"/><path d="M4,-62 C-8,-42 -14,-22 -15,0 L16,0 C17,-22 13,-44 4,-62 Z" fill="{PAPER}" opacity=".75"/>'
    f'<path d="M-84,0 l-16,5 M92,0 l16,5" stroke="{PAPER}" stroke-opacity=".5" stroke-width="1.6"/>'
)
# Guide standing with a mug, pointing out the peak.
guide = (
    f'<path d="M-9,-40 L-12,0 L-4,0 L0,-32 L5,0 L13,0 L9,-40 Z" fill="{PALE}"/><path d="M-13,0 h11 v-4 h-9 Z M4,0 h12 v-4 h-11 Z" fill="#6b4a35"/>'
    f'<path d="M-12,-74 C-6,-80 8,-80 12,-74 L11,-37 L-11,-37 Z" fill="{SAFF}"/><path d="M-11,-73 C-22,-70 -23,-46 -13,-42 Z" fill="{TERRA}"/>'
    f'<path d="M9,-71 L34,-86" stroke="{GOLD}" stroke-width="7" stroke-linecap="round"/><circle cx="37" cy="-88" r="3.6" fill="{SKIN}"/>'
    f'<circle cy="-86" r="8.5" fill="{SKIN}"/><path d="M-9.5,-87 C-10,-99 10,-99 9.5,-87 C4,-90 -4,-90 -9.5,-87 Z" fill="{TERRA}"/><circle cy="-98" r="2.8" fill="{PAPER}"/>'
)
# Cook kneeling, pouring from a kettle.
cook = (
    f'<path d="M-16,0 C-18,-14 -8,-24 2,-24 L20,-10 L22,0 Z" fill="#8f7f66"/>'
    f'<path d="M-14,-52 C-6,-60 8,-58 10,-50 L8,-20 L-14,-18 Z" fill="#3f7d5c"/><path d="M6,-48 L27,-34" stroke="#356b4e" stroke-width="7" stroke-linecap="round"/><circle cx="29" cy="-33" r="3.4" fill="{SKIN}"/>'
    f'<circle cx="0" cy="-64" r="8" fill="{SKIN}"/><path d="M-9,-64 C-9,-76 9,-76 9,-66 L13,-65 L-9,-63 Z" fill="{PAPER}"/>'
)
# Trekker seated on a pack, cup in both hands.
seated = (
    f'<path d="M-22,0 v-22 q0,-6 6,-6 h20 q6,0 6,6 v22 Z" fill="{GOLD}"/><path d="M-22,-14 h32" stroke="#9a6d1f" stroke-width="2"/>'
    f'<path d="M-10,-32 L20,-32 L27,0 L18,0 L12,-21 L-8,-20 Z" fill="{PALE}"/><path d="M16,0 h14 v-5 h-12 Z" fill="#2b2320"/>'
    f'<path d="M-13,-62 C-7,-68 6,-67 9,-60 L8,-28 L-12,-28 Z" fill="{PAPER}"/><path d="M-13,-46 L8,-45" stroke="{TERRA}" stroke-width="5"/>'
    f'<path d="M5,-57 L19,-44" stroke="#e9e1d3" stroke-width="6.5" stroke-linecap="round"/><rect x="18" y="-50" width="7" height="8" rx="1.5" fill="{TERRA}"/>'
    f'<circle cx="-1" cy="-75" r="8" fill="{SKIN}"/><path d="M-10,-73 C-12,-88 9,-88 8,-77 C2,-80 -4,-79 -6,-68 Z" fill="#2b2320"/>'
)
stove = (
    f'<ellipse cy="-4" rx="54" ry="13" fill="{SAFF}" opacity=".18"/><path d="M-13,0 l4,-14 M13,0 l-4,-14 M0,0 v-14" stroke="#5b4a3f" stroke-width="2.6"/>'
    f'<path class="camp-flame" d="M-7,-1 C-10,-9 -2,-10 -2,-17 C4,-12 9,-8 6,-1 Z" fill="{GOLD}"/>'
    f'<path d="M-13,-16 C-15,-30 15,-30 13,-16 Z" fill="#9fb0bf"/><path d="M12,-22 l10,-7" stroke="#9fb0bf" stroke-width="3.6" stroke-linecap="round"/><path d="M-9,-27 C-8,-39 8,-39 9,-27" fill="none" stroke="#9fb0bf" stroke-width="2.4"/>'
    f'<g fill="none" stroke="{PAPER}" stroke-width="2.4" stroke-linecap="round" opacity=".7"><path class="camp-steam" d="M20,-36 q-6,-9 0,-17 q6,-9 0,-17"/><path class="camp-steam" d="M29,-34 q-5,-7 0,-14 q5,-7 0,-14"/></g>'
)
cx = 480
cy = at(front, cx) + 3 - 120 * 0.88
flagline = flags(cx, cy, cx - 120, at(front, cx - 120) - 3, 16, 11) + flags(cx, cy, 668, at(front, 668) - 64, 24, 16)
pole = f'<path d="M668,{at(front, 668) + 4} V{at(front, 668) - 65:.1f}" stroke="#5b4a3f" stroke-width="2.2"/>'

rnd = random.Random(8)
stars = ''.join(f'<path d="M{x:.0f},{at(front, x) + rnd.uniform(16, 44):.0f} q{rnd.uniform(8, 18):.0f},-{rnd.uniform(5, 10):.0f} {rnd.uniform(22, 40):.0f},0 Z"/>' for x in (rnd.uniform(0, W) for _ in range(22)))
svg = '<svg viewBox="0 0 1600 560" preserveAspectRatio="xMidYMax slice" class="absolute inset-x-0 bottom-0 h-full w-full">'

blade = f'''{{{{-- "Tea at high camp": homepage trip-of-the-month scene. Original SVG artwork — no third-party licence.
     Generated by resources/art/trek-camp.py. The ground is navy-900, so it runs into a navy section below. --}}}}
<div {{{{ $attributes->class('pointer-events-none relative h-[250px] overflow-hidden sm:h-[380px] lg:h-[520px]') }}}} aria-hidden="true">
    <div class="absolute inset-0" data-parallax="0.06">
        {svg}
            <defs>
                <linearGradient id="camp-peak" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#b9cbe6"/><stop offset="1" stop-color="#dfe8f2"/></linearGradient>
                <radialGradient id="camp-sun"><stop offset="0" stop-color="{SAFF}" stop-opacity=".75"/><stop offset="1" stop-color="{SAFF}" stop-opacity="0"/></radialGradient>
            </defs>
            <circle cx="1190" cy="236" r="230" fill="url(#camp-sun)"/><circle cx="1190" cy="236" r="44" fill="{SAFF}"/>
            <path d="{area(far)}" fill="#cfdbec"/><path d="{far_snow}" fill="{PAPER}"/>
            <g transform="translate(190,0)"><path d="{poly(*peak)}" fill="url(#camp-peak)"/><path d="{shade}" fill="{PALE}" opacity=".5"/><path d="{snow}" fill="{PAPER}"/></g>
        </svg>
    </div>
    <div class="absolute inset-0" data-parallax="0.03">{svg}<path d="{area(blue)}" fill="#2a549b"/></svg></div>
    {svg}
        <path d="{area(mid)}" fill="{BLUE}"/>
        <path d="{area(front)}" fill="{NAVY}"/>
        <g fill="{DEEP}">{stars}</g>
        {pole}{flagline}{place(cx, chorten, 0.88)}
        {place(250, yak, 0.9, flip=True)}
        {place(1040, tent, 0.92)}
        {place(735, guide, 0.98)}{place(822, cook, 0.98)}{place(869, stove, 0.92)}{place(932, seated, 0.98, flip=True)}
    </svg>
</div>
'''
with open(sys.argv[1], 'w') as fh:
    fh.write(blade)
print(len(blade))
