#!/usr/bin/env python3
"""Détoure le premier plan (robot + panneaux) des 8 cartes action v1.

Segmentation isnet-general-use (rembg). Écrit un masque alpha (L) par carte
dans files/Duelly/cartes_v2_picto/masks/, consommé par build_final_cards.py
pour composer le premier plan sur le fond plaques rivetées.

Usage : uv run --with "rembg[cpu]" --with "numba>=0.60" python tools/make_masks.py
"""

import os

from PIL import Image
from rembg import new_session, remove

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
SRC = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v1_texte')
OUT = os.path.join(ROOT, 'files', 'Duelly', 'cartes_v2_picto', 'masks')

NAMES = {
    ('coller', 'R'): 'Duelly_coller_R_x3.png',
    ('coller', 'B'): 'Duelly_coller_B_x3.png',
    ('deplacer', 'R'): 'Duelly_deplacer_R_x2.png',
    ('deplacer', 'B'): 'Duelly_deplacer_B_x2.png',
    ('piocher', 'R'): 'Duelly_piocher_R_x3.png',
    ('piocher', 'B'): 'Duelly_piocher_B_x3.png',
    ('voler', 'R'): 'Duelly_voler_R_x2.png',
    ('voler', 'B'): 'Duelly_voler_B_x2.png',
}


def main():
    os.makedirs(OUT, exist_ok=True)
    session = new_session('isnet-general-use')
    for (action, c), fn in NAMES.items():
        im = Image.open(os.path.join(SRC, fn))
        cut = remove(im, session=session)
        mask = cut.getchannel('A')
        path = os.path.join(OUT, f'mask_{action}_{c}.png')
        mask.save(path)
        print('écrit', os.path.relpath(path, ROOT))


if __name__ == '__main__':
    main()
