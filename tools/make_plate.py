#!/usr/bin/env python3
"""Reconstitue le fond « plaques rivetées » propre (768x1146) des cartes.

Les cartes Volant et le dos partagent pixel pour pixel le même fond ; on part
du dos, on remplace la zone du logo par les pixels de la carte Volant rouge
(sans roue à cet endroit), et l'intersection logo∩roue restante est comblée
par un raccord pris plus haut dans la plaque (zone ensuite masquée par les
robots sur les cartes action).

Sortie : files/Duelly/cartes_v2_picto/plate.png (+ plate_debug.png avec zones).
"""

import os

from PIL import Image, ImageChops, ImageDraw, ImageFilter

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
SRC = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v1_texte')
OUT = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto')


def main():
    back = Image.open(os.path.join(SRC, 'Duelly_Back.png')).convert('RGB')
    vol_r = Image.open(os.path.join(SRC, 'Duelly_volant_R_x16.png')).convert('RGB')
    vol_b = Image.open(os.path.join(SRC, 'Duelly_volant_B_x16.png')).convert('RGB')

    # Zone roue : là où les volants rouge et bleu diffèrent (+ ombre portée)
    dw = ImageChops.difference(vol_r, vol_b).convert('L').point(
        lambda v: 255 if v > 16 else 0)
    wx0, wy0, wx1, wy1 = dw.getbbox()
    wheel_box = (wx0 - 12, wy0 - 12, wx1 + 30, wy1 + 30)  # marge + ombre

    # Zone logo : là où le dos diffère du volant rouge, hors zone roue
    dl = ImageChops.difference(back, vol_r).convert('L').point(
        lambda v: 255 if v > 16 else 0).filter(ImageFilter.MaxFilter(9))

    # Le logo, remplacé par les pixels (sans logo) de la carte volant —
    # sauf la partie roue, qu'on traite après.
    logo_mask = dl.copy()
    d = ImageDraw.Draw(logo_mask)
    d.rectangle(wheel_box, fill=0)
    logo_mask = logo_mask.filter(ImageFilter.GaussianBlur(2))
    plate = back.copy()
    plate.paste(vol_r, (0, 0), logo_mask)

    # Trou restant : logo ∩ roue — raccord copié depuis une bande propre de
    # la plaque, décalée verticalement (zone cachée par les robots ensuite).
    hole = dl.copy()
    dh = ImageDraw.Draw(hole)
    dh.rectangle((0, 0, plate.width, wheel_box[1]), fill=0)
    dh.rectangle((0, wheel_box[3], plate.width, plate.height), fill=0)
    hole = hole.filter(ImageFilter.GaussianBlur(3))
    hx = hole.getbbox()
    if hx:
        # tuile la grande zone propre du haut (miroir alterné pour éviter
        # les raccords durs) sur toute la hauteur du trou
        band = plate.crop((0, 30, plate.width, 320))
        patch = Image.new('RGB', plate.size)
        y, flip = wheel_box[1] - 20, False
        while y < hx[3] + 20:
            b = band.transpose(Image.FLIP_TOP_BOTTOM) if flip else band
            patch.paste(b, (0, y))
            y += band.height
            flip = not flip
        plate.paste(patch, (0, 0), hole)
        print(f'trou logo∩roue comblé par tuilage : bbox={hx}')

    plate.save(os.path.join(OUT, 'plate.png'))
    print('écrit', os.path.relpath(os.path.join(OUT, 'plate.png'), ROOT))

    dbg = plate.copy()
    dd = ImageDraw.Draw(dbg)
    dd.rectangle(wheel_box, outline=(255, 0, 0), width=3)
    if hx:
        dd.rectangle(hx, outline=(60, 120, 255), width=3)
    dbg.save(os.path.join(OUT, 'plate_debug.png'))


if __name__ == '__main__':
    main()
