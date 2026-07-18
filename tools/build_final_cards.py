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

from PIL import Image, ImageChops, ImageDraw, ImageFilter, ImageStat

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
SRC = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v1_texte')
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


def plate_fill(img, source, box, stat_boxes, feather=8, angle=0):
    """Remplit `box` avec la texture plaques rivetées (plate.png), reteintée
    pour coller à la couleur du panneau v1 (stats prises dans stat_boxes).
    `angle` : rotation (degrés PIL) pour les panneaux inclinés."""
    x0, y0, x1, y1 = box
    w, h = x1 - x0, y1 - y0
    plate = Image.open(PLATE).convert('RGB')
    tex = plate.crop((60, 40, 708, 330)).resize((w, h), Image.LANCZOS)
    # stats cible : moyenne pondérée des zones propres du panneau d'origine
    means, stds, weights = [0.0] * 3, [0.0] * 3, 0.0
    for b in stat_boxes:
        st = ImageStat.Stat(source.crop(b))
        npx = (b[2] - b[0]) * (b[3] - b[1])
        for c in range(3):
            means[c] += st.mean[c] * npx
            stds[c] += st.stddev[c] * npx
        weights += npx
    means = [m / weights for m in means]
    stds = [s / weights for s in stds]
    cst = ImageStat.Stat(tex)
    chans = []
    for c, ch in enumerate(tex.split()):
        k = max(0.4, min(1.8, stds[c] / max(1.0, cst.stddev[c])))
        b0 = means[c] - cst.mean[c] * k
        chans.append(ch.point(lambda v, k=k, b0=b0: max(0, min(255, int(v * k + b0)))))
    tex = Image.merge('RGB', chans)
    if angle:
        tex = tex.convert('RGBA')
        tex.putalpha(feather_mask(w, h, feather))
        tex = tex.rotate(angle, expand=True, resample=Image.BICUBIC)
        cx, cy = (x0 + x1) // 2, (y0 + y1) // 2
        img.paste(tex.convert('RGB'),
                  (cx - tex.width // 2, cy - tex.height // 2),
                  tex.getchannel('A'))
    else:
        img.paste(tex, (x0, y0), feather_mask(w, h, feather))


# Raccord du torse : tranche du torse complet (carte Déplacer, même robot)
# alignée sur les largeurs de cône mesurées sur les contours noirs.
COLLER_TORSO = {
    'red': {'box': (240, 706, 545, 860), 'paste': (252, 712)},
    'blue': {'box': (235, 714, 545, 880), 'paste': (252, 710)},
}


def build_coller(source, color):
    """Coller v3 : cartouche supprimé, torse prolongé depuis Déplacer,
    intérieur du panneau en plaques rivetées, fond de carte d'origine."""
    img = source.copy()
    # 1. zone du cartouche (y ~705-790). Fond flou reconstruit par clones
    #    HORIZONTAUX (mêmes lignes -> même dégradé de luminosité) pris à
    #    gauche et à droite de l'ex-cartouche
    left = source.crop((105, 712, 200, 792))
    img.paste(left, (205, 712), feather_mask(95, 80, 6))
    right = source.crop((475, 686, 560, 716)).resize((125, 80), Image.LANCZOS)
    img.paste(right, (472, 704), feather_mask(125, 80, 6))
    #    torse : l'original reste intact jusqu'à l'ancien haut du cartouche ;
    #    en dessous, prolongement 1:1 avec la suite du torse prise sur
    #    Déplacer (même robot, torse entier), fondu vertical de 16 px.
    c = 'R' if color == 'red' else 'B'
    dep = Image.open(os.path.join(SRC, SRC_NAMES[('deplacer', color)])).convert('RGB')
    dep_mask = Image.open(os.path.join(MASKS, f'mask_deplacer_{c}.png')).convert('L')
    t = COLLER_TORSO[color]
    bell = dep.crop(t['box'])
    ramp = Image.new('L', (bell.width, bell.height), 255)
    dr = ImageDraw.Draw(ramp)
    for i in range(16):
        dr.line([(0, i), (bell.width, i)], fill=int(255 * i / 16))
    img.paste(bell, t['paste'], ImageChops.multiply(dep_mask.crop(t['box']), ramp))
    # 2. barre supérieure du cadre du panneau, reconstituée par tuilage du
    #    segment propre à gauche du cartouche (avec sa ligne de contour noire)
    seg = source.crop((112, 776, 226, 822))
    for x in range(222, 466, 80):
        img.paste(seg, (x, 776), feather_mask(seg.width, seg.height, 5))
    # 3. intérieur du panneau -> texture plaques rivetées teintée rouille
    plate_fill(img, source, (118, 816, 652, 1050),
               [(118, 875, 162, 985), (610, 875, 654, 985)], feather=6)
    # 4. re-pose la main du robot qui agrippe le coin du panneau
    mask = Image.open(os.path.join(MASKS, f'mask_coller_{c}.png')).convert('L')
    zone = Image.new('L', mask.size, 0)
    ImageDraw.Draw(zone).rectangle((585, 792, 708, 910), fill=255)
    zone = zone.filter(ImageFilter.GaussianBlur(3))
    img.paste(source, (0, 0), ImageChops.multiply(mask, zone))
    # 5. pictogramme
    x0, y0, x1, y1 = 165, 838, 625, 1030
    picto = render_picto('coller', color, x1 - x0, y1 - y0)
    img.paste(picto, (x0 + (x1 - x0 - picto.width) // 2,
                      y0 + (y1 - y0 - picto.height) // 2), picto)
    return img


PIOCHER_TORSO = {
    'red': {'box': (240, 678, 545, 880), 'paste': (251, 620)},
    'blue': {'box': (235, 694, 545, 890), 'paste': (242, 620)},
}


def torso_graft(img, color, box, paste, ramp_h=16):
    """Prolonge le cône du torse avec la tranche correspondante de Déplacer
    (même robot), masquée par son détourage, fondu vertical en haut."""
    c = 'R' if color == 'red' else 'B'
    dep = Image.open(os.path.join(SRC, SRC_NAMES[('deplacer', color)])).convert('RGB')
    dep_mask = Image.open(os.path.join(MASKS, f'mask_deplacer_{c}.png')).convert('L')
    bell = dep.crop(box)
    ramp = Image.new('L', (bell.width, bell.height), 255)
    dr = ImageDraw.Draw(ramp)
    for i in range(ramp_h):
        dr.line([(0, i), (bell.width, i)], fill=int(255 * i / ramp_h))
    img.paste(bell, paste, ImageChops.multiply(dep_mask.crop(box), ramp))


def repaste(img, source, action, color, rect):
    """Re-pose une partie du premier plan (main, pieds) par-dessus les fills."""
    c = 'R' if color == 'red' else 'B'
    mask = Image.open(os.path.join(MASKS, f'mask_{action}_{c}.png')).convert('L')
    zone = Image.new('L', mask.size, 0)
    ImageDraw.Draw(zone).rectangle(rect, fill=255)
    zone = zone.filter(ImageFilter.GaussianBlur(3))
    img.paste(source, (0, 0), ImageChops.multiply(mask, zone))


def paste_picto(img, action, color, box):
    x0, y0, x1, y1 = box
    picto = render_picto(action, color, x1 - x0, y1 - y0)
    img.paste(picto, (x0 + (x1 - x0 - picto.width) // 2,
                      y0 + (y1 - y0 - picto.height) // 2), picto)


def build_piocher(source, color):
    """Piocher v3 : cartouche supprimé (fond flou recloné horizontalement,
    torse prolongé depuis Déplacer), cadre refermé, intérieur riveté."""
    img = source.copy()
    # fond flou à gauche et à droite du torse (zone de l'ex-cartouche)
    #    gauche : sliver de fond entre bras et torse, étiré ; droite : clone
    #    horizontal du fond propre à droite du cartouche (mêmes lignes)
    left = source.crop((85, 624, 130, 716)).resize((80, 96), Image.LANCZOS)
    img.paste(left, (222, 624), feather_mask(80, 96, 6))
    right = source.crop((565, 620, 688, 714))
    img.paste(right, (450, 624), feather_mask(right.width, right.height, 6))
    # torse prolongé
    t = PIOCHER_TORSO[color]
    torso_graft(img, color, t['box'], t['paste'])
    # barre supérieure du cadre (ligne noire + bar + liseré intérieur),
    # tuilée depuis le segment lisse à gauche du cartouche
    seg = source.crop((125, 715, 222, 764))
    for x in (222, 312, 402, 472):
        img.paste(seg, (x, 715), feather_mask(seg.width, seg.height, 5))
    # intérieur en plaques rivetées
    plate_fill(img, source, (112, 756, 660, 1046),
               [(105, 880, 152, 1008), (632, 835, 660, 1000),
                (142, 1024, 644, 1042)], feather=6)
    # re-pose main gauche et pieds
    repaste(img, source, 'piocher', color, (55, 745, 135, 895))
    repaste(img, source, 'piocher', color, (230, 1020, 470, 1085))
    paste_picto(img, 'piocher', color, (150, 780, 635, 1030))
    return img


def build_deplacer(source, color):
    """Déplacer v3 : le panneau est incliné (pente mesurée +0.0929) mais son
    texte est horizontal -> on « décisaille » la carte (shear vertical) pour
    travailler la zone à plat : fond flou au-dessus de la ligne, barre du
    cadre re-tuilée, intérieur riveté, picto. On re-cisaille ensuite et on ne
    recolle que les rectangles peints. Le robot est déjà entier.
    Géométrie bleue = rouge décalée de 3 px vers le bas."""
    img = source.copy()
    dy = 0 if color == 'red' else 3
    k = 0.0929
    fwd = (1, 0, 0, k, 1, -k * 130)
    inv = (1, 0, 0, -k, 1, k * 130)
    # tout se travaille à plat en espace décisaillé
    de = img.transform(img.size, Image.AFFINE, fwd, resample=Image.BICUBIC)
    de_src = de.copy()
    # fond flou au-dessus de la ligne : donneur étroit strictement au-dessus
    # de la ligne, sans meneau ni coin de cadre
    #    bandes construites opaques (base étirée + tuiles feathered par-dessus)
    #    puis collées en un seul paste : aucun creux d'alpha entre tuiles
    strip = de_src.crop((200, 2 + dy, 256, 104 + dy))
    band = strip.resize((396, strip.height), Image.LANCZOS)
    for bx in range(0, band.width - strip.width + 1, 44):
        band.paste(strip, (bx, 0), feather_mask(strip.width, strip.height, 6))
    de.paste(band, (250, 2 + dy), feather_mask(band.width, band.height, 6))
    # barre du cadre (ligne noire + bar + liseré), tuilée depuis la gauche
    seg = de_src.crop((130, 88 + dy, 250, 162 + dy))
    bar = seg.resize((374, seg.height), Image.LANCZOS)
    for bx in range(0, bar.width - seg.width + 1, 90):
        bar.paste(seg, (bx, 0), feather_mask(seg.width, seg.height, 5))
    bar.paste(seg, (bar.width - seg.width, 0),
              feather_mask(seg.width, seg.height, 5))
    de.paste(bar, (250, 88 + dy), feather_mask(bar.width, bar.height, 5))
    # intérieur en plaques rivetées (à plat)
    plate_fill(de, de_src, (108, 146 + dy, 706, 364 + dy),
               [(112, 200 + dy, 160, 350 + dy), (660, 200 + dy, 704, 350 + dy)],
               feather=7)
    # pictogramme (à plat, comme le texte v1)
    paste_picto(de, 'deplacer', color, (170, 162 + dy, 640, 344 + dy))
    # re-cisaille et ne recolle que les zones peintes
    back = de.transform(de.size, Image.AFFINE, inv, resample=Image.BICUBIC)
    zone = Image.new('L', source.size, 0)
    zd = ImageDraw.Draw(zone)
    for r in ((250, 2, 646, 102), (250, 88, 624, 162), (110, 148, 704, 362)):
        zd.rectangle((r[0], r[1] + dy, r[2], r[3] + dy), fill=255)
    zone = zone.filter(ImageFilter.GaussianBlur(3))
    zone = zone.transform(zone.size, Image.AFFINE, inv, resample=Image.BICUBIC)
    img.paste(back, (0, 0), zone)
    return img


VOLER_CHIN = {'red': (340, 540, 478, 610), 'blue': (340, 540, 478, 610)}


def build_voler(source, color):
    """Voler v3 : cartouche supprimé en REHAUSSANT le panneau — la barre
    supérieure (avec ses coins) remonte de 667 à 588, juste sous le menton du
    robot, les montants latéraux sont prolongés et l'intérieur riveté couvre
    l'ancienne zone du cartouche. La tête repose ainsi sur le panneau."""
    img = source.copy()
    # barre supérieure complète, reconstruite en bande opaque : coins
    # existants aux extrémités, segment lisse tuilé entre les deux
    left_c = source.crop((78, 655, 225, 712))
    right_c = source.crop((555, 655, 682, 712))
    seg = source.crop((120, 655, 220, 712))
    band = seg.resize((604, seg.height), Image.LANCZOS)
    for bx in range(100, 480, 88):
        band.paste(seg, (bx, 0), feather_mask(seg.width, seg.height, 5))
    band.paste(left_c, (0, 0), feather_mask(left_c.width, left_c.height, 5))
    band.paste(right_c, (band.width - right_c.width, 0),
               feather_mask(right_c.width, right_c.height, 5))
    img.paste(band, (78, 588), feather_mask(band.width, band.height, 5))
    # montants latéraux prolongés jusqu'à l'ancienne barre
    side_l = source.crop((78, 715, 114, 762))
    img.paste(side_l, (78, 636), feather_mask(side_l.width, side_l.height, 5))
    side_r = source.crop((646, 715, 682, 762))
    img.paste(side_r, (646, 636), feather_mask(side_r.width, side_r.height, 5))
    # intérieur en plaques rivetées, agrandi vers le haut
    plate_fill(img, source, (112, 636, 650, 842),
               [(108, 742, 225, 786), (532, 742, 655, 786)], feather=6)
    # re-pose le menton du robot et les mains sur le bord inférieur
    repaste(img, source, 'voler', color, VOLER_CHIN[color])
    repaste(img, source, 'voler', color, (150, 830, 245, 910))
    repaste(img, source, 'voler', color, (535, 830, 630, 910))
    paste_picto(img, 'voler', color, (150, 655, 630, 835))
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
    if action == 'coller':
        return build_coller(img, color)
    if action == 'piocher':
        return build_piocher(img, color)
    if action == 'deplacer':
        return build_deplacer(img, color)
    if action == 'voler':
        return build_voler(img, color)
    source = img.copy()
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
