#!/usr/bin/env python3
"""Construit les visuels finaux des cartes Duelly v2 (pictogrammes).

Pipeline par carte :
  1. charge le PNG source (files/Duelly/cartes/, 768x1146) ;
  2. recouvre l'intérieur des panneaux (titre + texte de règle) d'une planche
     de bois propre générée procéduralement — couleur moyenne échantillonnée
     dans des zones « donneuses » du panneau d'origine, grain, vignettage,
     bords fondus — le cadre dessiné du panneau est conservé ;
  3. colle la bande pictogramme (drafts SVG rasterisés via rsvg-convert)
     centrée dans le grand panneau ;
  4. écrit files/Duelly/cartes_v2_picto/cards/Duelly_<action>_<C>.png.

Usage :
  uv run --with pillow python tools/build_final_cards.py [--debug] [--only coller_red]

--debug : ne modifie rien, trace les zones (rouge = à recouvrir,
vert = donneurs de couleur, bleu = zone picto).
"""

import argparse
import os
import random
import subprocess
import sys

from PIL import Image, ImageChops, ImageDraw, ImageFilter

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
SRC = os.path.join(ROOT, 'files', 'Duelly', 'cartes')
DRAFTS = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto', 'drafts')
OUT = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto', 'cards')
PLATE = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto', 'plate.png')
MASKS = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto', 'masks')

SRC_NAMES = {
    ('coller', 'red'): 'Duelly_coller_R_x3.png',
    ('coller', 'blue'): 'Duelly_coller_B_x3.png',
    ('deplacer', 'red'): 'Duelly_deplacer_R_x2.png',
    ('deplacer', 'blue'): 'Duelly_deplacer_B_x2.png',
    ('piocher', 'red'): 'Duelly_piocher_R_x3.png',
    ('piocher', 'blue'): 'Duelly_piocher_B_x3.png',
    ('voler', 'red'): 'Duelly_voler_R_x2.png',
    ('voler', 'blue'): 'Duelly_voler_B_x2.png',
}

# Coordonnées en pixels sur les sources 768x1146.
# clean : zones à recouvrir ; donors : zones sans texte où échantillonner la
# couleur du bois ; angle : inclinaison du panneau (degrés, sens PIL) ;
# picto : boîte d'implantation de la bande pictogramme.
GEOM = {
    'coller': {
        'clean': [
            {'box': (289, 758, 485, 833),               # titre « Coller »
             'donors': [(256, 778, 296, 846), (490, 778, 520, 846)]},
            {'box': (141, 868, 602, 1053),              # texte (gauche de la main)
             'donors': [(118, 875, 162, 985), (610, 875, 654, 985)]},
            {'box': (584, 894, 646, 1053),              # queue des lignes, sous la main
             'donors': [(610, 875, 654, 985)]},
        ],
        'picto': (170, 862, 620, 1040),
    },
    'deplacer': {
        'clean': [
            {'box': (288, 92, 561, 192), 'angle': -3,   # titre « Déplacer »
             'donors': [(556, 95, 586, 175)]},
            {'box': (188, 197, 627, 368), 'angle': -3,  # texte de règle
             'donors': [(128, 218, 178, 360), (628, 222, 668, 358)]},
        ],
        'picto': (175, 215, 630, 355),
    },
    'piocher': {
        'clean': [
            {'box': (276, 671, 507, 744),               # titre « Piocher »
             'donors': [(260, 682, 284, 744), (500, 682, 516, 744)]},
            {'box': (131, 780, 661, 1022),              # texte de règle
             'donors': [(105, 880, 152, 1008), (632, 835, 660, 1000),
                        (142, 1024, 644, 1042)]},
        ],
        'picto': (150, 785, 640, 1015),
    },
    'voler': {
        'clean': [
            {'box': (304, 628, 478, 702),               # titre « Voler »
             'donors': [(262, 634, 306, 704), (472, 634, 514, 704)]},
            {'box': (122, 739, 644, 845),               # texte de règle
             'donors': [(108, 742, 225, 786), (532, 742, 655, 786)]},
        ],
        'picto': (150, 720, 625, 842),
    },
}


def feather_mask(w, h, feather):
    mask = Image.new('L', (w, h), 0)
    d = ImageDraw.Draw(mask)
    d.rectangle((feather, feather, w - feather, h - feather), fill=255)
    return mask.filter(ImageFilter.GaussianBlur(max(1, feather / 2)))


def sample_color(source, donors):
    """Couleur moyenne des zones donneuses (échantillonnées en petit)."""
    r = g = b = n = 0
    for box in donors:
        crop = source.crop(box).resize((8, 8))
        for pr, pg, pb in crop.getdata():
            r, g, b, n = r + pr, g + pg, b + pb, n + 1
    return (r // n, g // n, b // n)


def wood_layer(w, h, base, seed):
    """Planche de bois procédurale : couleur de base + grain + vignettage."""
    rng = random.Random(seed)
    # pré-éclaircit : les bruits multiplicatifs assombrissent (~6 %)
    lay = Image.new('RGB', (w, h),
                    tuple(min(255, int(c * 1.06)) for c in base))
    blotch = Image.effect_noise((max(2, w // 22), max(2, h // 22)),
                                45).resize((w, h), Image.BILINEAR)
    streak = Image.effect_noise((max(2, w // 5), max(2, h // 26)),
                                30).resize((w, h), Image.BILINEAR)
    fine = Image.effect_noise((w, h), 13)
    noise = ImageChops.add(ImageChops.add(blotch, streak, 2, 0), fine, 2, 64)
    factor = noise.point(lambda v: min(255, v + 64))
    lay = ImageChops.multiply(lay, Image.merge('RGB', [factor] * 3))
    edge = feather_mask(w, h, max(6, min(w, h) // 5))
    vignette = edge.point(lambda v: 222 + v * 33 // 255)
    lay = ImageChops.multiply(lay, Image.merge('RGB', [vignette] * 3))
    # décale la graine du bruit d'une carte à l'autre
    return lay.rotate(0), rng  # rng inutilisé pour l'instant


def wood_fill(img, source, zone, seed):
    x0, y0, x1, y1 = zone['box']
    w, h = x1 - x0, y1 - y0
    base = sample_color(source, zone['donors'])
    lay, _ = wood_layer(w, h, base, seed)
    alpha = feather_mask(w, h, 8)
    angle = zone.get('angle', 0)
    if angle:
        lay = lay.convert('RGBA')
        lay.putalpha(alpha)
        lay = lay.rotate(angle, expand=True, resample=Image.BICUBIC)
        cx, cy = (x0 + x1) // 2, (y0 + y1) // 2
        img.paste(lay.convert('RGB'), (cx - lay.width // 2, cy - lay.height // 2),
                  lay.getchannel('A'))
    else:
        img.paste(lay, (x0, y0), alpha)


def render_picto(action, color, target_w, target_h):
    """Rasterise le SVG en grand puis réduit — net et anticrénelé."""
    svg = os.path.join(DRAFTS, f'picto_{action}_{color}.svg')
    tmp = os.path.join(OUT, f'.picto_{action}_{color}.png')
    subprocess.run(['rsvg-convert', '-w', str(target_w * 2), svg, '-o', tmp],
                   check=True)
    im = Image.open(tmp).convert('RGBA')
    im = im.crop(im.getbbox())  # rogne les marges transparentes du viewBox
    im.thumbnail((target_w, target_h), Image.LANCZOS)
    os.remove(tmp)
    return im


def compose_on_plate(action, color, src_img):
    """Premier plan (masque rembg) + ombre portée sur le fond plaques rivetées."""
    plate = Image.open(PLATE).convert('RGB')
    c = 'R' if color == 'red' else 'B'
    mask = Image.open(os.path.join(MASKS, f'mask_{action}_{c}.png')).convert('L')
    img = plate.copy()
    shadow_a = mask.filter(ImageFilter.GaussianBlur(7)).point(lambda v: v * 45 // 255)
    img.paste(Image.new('RGB', img.size, (22, 14, 8)), (10, 14), shadow_a)
    img.paste(src_img, (0, 0), mask)
    return img


def build_card(action, color, debug=False):
    img = Image.open(os.path.join(SRC, SRC_NAMES[(action, color)])).convert('RGB')
    g = GEOM[action]
    if debug:
        d = ImageDraw.Draw(img)
        for zone in g['clean']:
            d.rectangle(zone['box'], outline=(255, 0, 0), width=3)
            for box in zone['donors']:
                d.rectangle(box, outline=(0, 220, 0), width=3)
        d.rectangle(g['picto'], outline=(60, 120, 255), width=3)
        return img
    source = img.copy()
    img = compose_on_plate(action, color, img)
    for i, zone in enumerate(g['clean']):
        wood_fill(img, source, zone, seed=hash((action, color, i)) & 0xffff)
    x0, y0, x1, y1 = g['picto']
    picto = render_picto(action, color, x1 - x0, y1 - y0)
    px = x0 + (x1 - x0 - picto.width) // 2
    py = y0 + (y1 - y0 - picto.height) // 2
    img.paste(picto, (px, py), picto)
    return img


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--debug', action='store_true')
    ap.add_argument('--only', help='ex: coller_red')
    args = ap.parse_args()
    os.makedirs(OUT, exist_ok=True)
    for (action, color) in SRC_NAMES:
        if args.only and args.only != f'{action}_{color}':
            continue
        suffix = '_debug' if args.debug else ''
        name = f'Duelly_{action}_{"R" if color == "red" else "B"}{suffix}.png'
        build_card(action, color, debug=args.debug).save(os.path.join(OUT, name))
        print('écrit', os.path.join(os.path.relpath(OUT, ROOT), name))


if __name__ == '__main__':
    sys.exit(main())
