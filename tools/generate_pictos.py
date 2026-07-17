#!/usr/bin/env python3
"""Génère les brouillons SVG des bandes pictogrammes des cartes Duelly v2.

Sortie : files/Duelly/cartes_v2_picto/drafts/picto_<action>_<color>.svg
Bandes transparentes (600x300) destinées à être posées sur le panneau de bois
des cartes. Vocabulaire : doc/CARD_PICTOGRAMS.md.
"""

import os

OUT_DIR = os.path.join(os.path.dirname(__file__), '..',
                       'files', 'Duelly', 'cartes_v2_picto', 'drafts')

CREAM = '#f2e7d0'
OUTLINE = '#241505'
COLORS = {'red': '#c8402e', 'blue': '#4a93b4', 'black': '#3a3a3a'}


def wheel(cx, cy, r, color):
    """Volant 8 rayons, cerné de brun foncé comme dans la DA existante."""
    rim_r = r * 0.82
    rim_w = r * 0.36
    spoke_w = r * 0.26
    hub_r = r * 0.24
    spokes = []
    for i in range(8):
        angle = i * 45
        spokes.append(
            f'<line x1="{cx}" y1="{cy}" x2="{cx}" y2="{cy - rim_r}" '
            f'stroke-linecap="round" transform="rotate({angle} {cx} {cy})"/>')
    spokes = '\n    '.join(spokes)

    def pass_(stroke, extra):
        return f'''
  <g stroke="{stroke}" stroke-width="{rim_w + extra}" fill="none">
    <circle cx="{cx}" cy="{cy}" r="{rim_r}"/>
  </g>
  <g stroke="{stroke}" stroke-width="{spoke_w + extra}">
    {spokes}
  </g>
  <circle cx="{cx}" cy="{cy}" r="{hub_r + extra / 2}" fill="{stroke}"/>'''

    screw = (f'<circle cx="{cx}" cy="{cy}" r="{hub_r * 0.45}" fill="{CREAM}"/>')
    return pass_(OUTLINE, 9) + pass_(color, 0) + '\n  ' + screw


def cell(x, y, s, dashed=False):
    dash = f' stroke-dasharray="22 14"' if dashed else ''
    return (f'<rect x="{x}" y="{y}" width="{s}" height="{s}" rx="18" '
            f'fill="none" stroke="{CREAM}" stroke-width="10"{dash}/>')


def arrow(x1, y1, x2, y2):
    """Flèche épaisse crème cernée, de (x1,y1) vers (x2,y2)."""
    import math
    ang = math.atan2(y2 - y1, x2 - x1)
    # pointe
    head_l, head_w = 34, 40
    hx, hy = x2, y2
    bx, by = hx - head_l * math.cos(ang), hy - head_l * math.sin(ang)
    px, py = math.cos(ang + math.pi / 2), math.sin(ang + math.pi / 2)
    head = (f'{hx:.1f},{hy:.1f} {bx + px * head_w / 2:.1f},{by + py * head_w / 2:.1f} '
            f'{bx - px * head_w / 2:.1f},{by - py * head_w / 2:.1f}')
    sx, sy = bx - 4 * math.cos(ang), by - 4 * math.sin(ang)
    out = ''
    for stroke, extra in ((OUTLINE, 10), (CREAM, 0)):
        out += (f'<line x1="{x1}" y1="{y1}" x2="{sx:.1f}" y2="{sy:.1f}" '
                f'stroke="{stroke}" stroke-width="{16 + extra}" stroke-linecap="round"/>'
                f'<polygon points="{head}" fill="{stroke}" stroke="{stroke}" '
                f'stroke-width="{extra}" stroke-linejoin="round"/>')
    return out


def gauge(cx, cy, r):
    """Manomètre stylisé (bloqueur)."""
    ticks = ''
    import math
    for deg in (-135, -90, -45):
        a = math.radians(deg)
        x1, y1 = cx + (r - 8) * math.cos(a), cy + (r - 8) * math.sin(a)
        x2, y2 = cx + r * math.cos(a), cy + r * math.sin(a)
        ticks += (f'<line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" '
                  f'stroke="{CREAM}" stroke-width="4"/>')
    a = math.radians(-60)
    nx, ny = cx + (r - 12) * math.cos(a), cy + (r - 12) * math.sin(a)
    return (f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="none" stroke="{CREAM}" stroke-width="6"/>'
            f'{ticks}'
            f'<line x1="{cx}" y1="{cy}" x2="{nx:.1f}" y2="{ny:.1f}" stroke="{CREAM}" stroke-width="5" stroke-linecap="round"/>'
            f'<circle cx="{cx}" cy="{cy}" r="5" fill="{CREAM}"/>'
            f'<rect x="{cx - 7}" y="{cy + r}" width="14" height="10" fill="{CREAM}"/>')


def plus(cx, cy, s):
    return (f'<g stroke="{CREAM}" stroke-width="16" stroke-linecap="round">'
            f'<line x1="{cx - s}" y1="{cy}" x2="{cx + s}" y2="{cy}"/>'
            f'<line x1="{cx}" y1="{cy - s}" x2="{cx}" y2="{cy + s}"/></g>')


def slash(cx, cy, s):
    return (f'<line x1="{cx - s * 0.55}" y1="{cy + s}" x2="{cx + s * 0.55}" y2="{cy - s}" '
            f'stroke="{CREAM}" stroke-width="7" stroke-linecap="round"/>')


def card_back(x, y, w, h):
    """Dos de carte avec badge « œil barré » (gardée secrète)."""
    cx, cy = x + w / 2, y + h * 0.42
    eye_cx, eye_cy = x + w - 6, y + h - 6
    eye = (f'<circle cx="{eye_cx}" cy="{eye_cy}" r="30" fill="{OUTLINE}" stroke="{CREAM}" stroke-width="5"/>'
           f'<path d="M {eye_cx - 17} {eye_cy} Q {eye_cx} {eye_cy - 15} {eye_cx + 17} {eye_cy} '
           f'Q {eye_cx} {eye_cy + 15} {eye_cx - 17} {eye_cy} Z" fill="{CREAM}"/>'
           f'<circle cx="{eye_cx}" cy="{eye_cy}" r="5.5" fill="{OUTLINE}"/>'
           f'<line x1="{eye_cx - 19}" y1="{eye_cy + 19}" x2="{eye_cx + 19}" y2="{eye_cy - 19}" '
           f'stroke="{CREAM}" stroke-width="6" stroke-linecap="round"/>')
    return (f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="12" '
            f'fill="none" stroke="{CREAM}" stroke-width="8"/>'
            + wheel(cx, cy, 26, CREAM) + eye)


def svg(body):
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 300">\n'
            f'{body}\n</svg>\n')


def coller(color):
    other = 'blue' if color == 'red' else 'red'
    s = 150
    body = (
        cell(150, 45, s) + wheel(225, 120, 52, COLORS[other])
        + cell(300, 45, s, dashed=True) + wheel(375, 120, 52, COLORS[color])
        + slash(175, 255, 22) + gauge(240, 252, 30)
    )
    return svg(body)


def deplacer(color):
    s = 170
    body = (
        cell(215, 65, s) + wheel(300, 150, 55, COLORS[color])
        + arrow(300, 52, 300, 10)
        + arrow(300, 248, 300, 290)
        + arrow(202, 150, 160, 150)
        + arrow(398, 150, 440, 150)
        + arrow(391, 59, 421, 29)
        + arrow(209, 59, 179, 29)
        + arrow(391, 241, 421, 271)
        + arrow(209, 241, 179, 271)
    )
    return svg(body)


def piocher(color):
    s = 170
    body = (
        cell(80, 65, s, dashed=True) + wheel(165, 150, 55, COLORS[color])
        + plus(325, 150, 30)
        + card_back(405, 60, 120, 180)
    )
    return svg(body)


def voler(color):
    # bande horizontale : le volant quitte sa case par le côté
    s = 160
    body = (
        cell(130, 70, s) + wheel(210, 150, 52, COLORS[color])
        + arrow(270, 130, 490, 85)
    )
    return svg(body)


ACTIONS = {'coller': coller, 'deplacer': deplacer,
           'piocher': piocher, 'voler': voler}


def main():
    os.makedirs(OUT_DIR, exist_ok=True)
    for action, fn in ACTIONS.items():
        for color in ('red', 'blue'):
            path = os.path.join(OUT_DIR, f'picto_{action}_{color}.svg')
            with open(path, 'w') as f:
                f.write(fn(color))
            print(f'écrit {os.path.relpath(path)}')


if __name__ == '__main__':
    main()
