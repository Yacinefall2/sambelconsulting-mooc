"""Génère les deux badges PFTMH (SVG) : badge de module et badge de certification.

Style : sceau / médaille à bord dentelé, aux couleurs du Groupe Sambel Consulting, logo intégré.
Dessins originaux (les exemples fournis n'ont servi que de référence de style).
"""
import base64
import math
import sys
from pathlib import Path

OUT = Path(sys.argv[1])
LOGO = Path(sys.argv[2])
ENABEL = Path(sys.argv[3])
logo_b64 = base64.b64encode(LOGO.read_bytes()).decode()
enabel_b64 = base64.b64encode(ENABEL.read_bytes()).decode()
LOGO_RATIO = 792 / 2098  # hauteur / largeur
ENABEL_RATIO = 324 / 964

# Charte Sambel (25/09/2026) : bleu #0C9EDA (surfaces), vert #0E6A3A ; les textes utilisent des
# versions assombries pour rester lisibles (contraste WCAG AA).
VERT = "#0E6A3A"
VERT_FONCE = "#0A4A28"
BLEU = "#0C9EDA"
BLEU_FONCE = "#0978A6"
OR_CLAIR = "#F6DC86"
OR = "#D9A93A"
OR_FONCE = "#A87A1E"
IVOIRE = "#FFFBF0"


def dentele(cx, cy, r_ext, r_int, n):
    """Contour festonné (bord dentelé) en courbes quadratiques."""
    pts = []
    for i in range(n):
        a0 = 2 * math.pi * i / n
        a1 = 2 * math.pi * (i + 0.5) / n
        a2 = 2 * math.pi * (i + 1) / n
        p0 = (cx + r_int * math.cos(a0), cy + r_int * math.sin(a0))
        c = (cx + r_ext * 1.04 * math.cos(a1), cy + r_ext * 1.04 * math.sin(a1))
        p2 = (cx + r_int * math.cos(a2), cy + r_int * math.sin(a2))
        if i == 0:
            pts.append(f"M{p0[0]:.1f},{p0[1]:.1f}")
        pts.append(f"Q{c[0]:.1f},{c[1]:.1f} {p2[0]:.1f},{p2[1]:.1f}")
    return " ".join(pts) + " Z"


def etoile(cx, cy, r, fill, rot=-90):
    pts = []
    for i in range(10):
        rr = r if i % 2 == 0 else r * 0.42
        a = math.radians(rot + 36 * i)
        pts.append(f"{cx + rr * math.cos(a):.1f},{cy + rr * math.sin(a):.1f}")
    return f'<polygon points="{" ".join(pts)}" fill="{fill}"/>'


def lauriers(cx, cy, r, cote, fill):
    """Branche de laurier le long de l'arc bas (cote = -1 gauche, 1 droite) : tige et paires de feuilles."""
    out = []
    debut, fin = (262, 168) if cote < 0 else (-82, 12)
    pas = (fin - debut) / 7
    # Tige.
    d = []
    for i in range(8):
        a = math.radians(debut + i * pas)
        d.append(f"{'M' if i == 0 else 'L'}{cx + r * math.cos(a):.1f},{cy - r * math.sin(a):.1f}")
    out.append(f'<path d="{" ".join(d)}" fill="none" stroke="{fill}" stroke-width="3" stroke-linecap="round"/>')
    for i in range(1, 8):
        t = debut + i * pas
        a = math.radians(t)
        x = cx + r * math.cos(a)
        y = cy - r * math.sin(a)
        tangente = -t - 90  # orientation de la tige en ce point (repère SVG)
        taille = 1.1 - i * 0.05
        for ecart in (-38, 38):
            ang = math.radians(tangente + ecart * cote)
            lx, ly = x + 11 * taille * math.cos(ang), y + 11 * taille * math.sin(ang)
            out.append(f'<ellipse cx="{lx:.1f}" cy="{ly:.1f}" rx="{12 * taille:.1f}" ry="{5 * taille:.1f}" '
                       f'transform="rotate({tangente + ecart * cote:.1f} {lx:.1f} {ly:.1f})" fill="{fill}"/>')
    return "\n".join(out)


def logo(cx, y, largeur, donnees=None, ratio=LOGO_RATIO):
    h = largeur * ratio
    return (f'<image x="{cx - largeur / 2:.1f}" y="{y:.1f}" width="{largeur:.1f}" height="{h:.1f}" '
            f'href="data:image/png;base64,{donnees or logo_b64}"/>')


def deux_logos(cx, y_milieu, l_sambel, l_enabel, ecart=18):
    """Logos Sambel et Enabel côte à côte, centrés ensemble et alignés sur leur milieu vertical."""
    total = l_sambel + ecart + l_enabel
    x_s = cx - total / 2 + l_sambel / 2
    x_e = cx + total / 2 - l_enabel / 2
    return (logo(x_s, y_milieu - l_sambel * LOGO_RATIO / 2, l_sambel)
            + logo(x_e, y_milieu - l_enabel * ENABEL_RATIO / 2, l_enabel, enabel_b64, ENABEL_RATIO))


DEFS = f"""
<defs>
  <linearGradient id="or" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="{OR_CLAIR}"/><stop offset="0.5" stop-color="{OR}"/><stop offset="1" stop-color="{OR_FONCE}"/>
  </linearGradient>
  <linearGradient id="bleu" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="{BLEU}"/><stop offset="1" stop-color="{BLEU_FONCE}"/>
  </linearGradient>
  <linearGradient id="vert" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#128A4B"/><stop offset="1" stop-color="{VERT_FONCE}"/>
  </linearGradient>
  <filter id="ombre" x="-10%" y="-10%" width="120%" height="130%">
    <feDropShadow dx="0" dy="4" stdDeviation="4" flood-color="#000" flood-opacity="0.25"/>
  </filter>
</defs>"""

POLICE = "font-family=\"DejaVu Sans\" font-weight=\"bold\""

# ------------------------------------------------------------------ Badge de module
cx, cy = 256, 256
module = [f'<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512">', DEFS,
          f'<g filter="url(#ombre)">',
          f'<path d="{dentele(cx, cy, 238, 222, 36)}" fill="url(#or)"/>',
          f'<circle cx="{cx}" cy="{cy}" r="206" fill="url(#bleu)"/>',
          f'<circle cx="{cx}" cy="{cy}" r="206" fill="none" stroke="{OR_CLAIR}" stroke-width="3"/>']
for i in range(14):
    a = math.radians(-90 + i * 360 / 14)
    if abs(math.sin(a)) < 0.3:
        continue  # dégager la place du bandeau
    module.append(etoile(cx + 184 * math.cos(a), cy + 184 * math.sin(a), 9, OR_CLAIR))
module += [f'<circle cx="{cx}" cy="{cy}" r="158" fill="{IVOIRE}" stroke="url(#or)" stroke-width="7"/>',
           deux_logos(cx, 176, 132, 96),
           etoile(cx - 34, 230, 10, OR), etoile(cx, 226, 12, OR), etoile(cx + 34, 230, 10, OR),
           etoile(cx - 34, 350, 11, OR), etoile(cx, 356, 14, OR), etoile(cx + 34, 350, 11, OR),
           '</g>',
           # Bandeau horizontal à bouts entaillés
           f'<g filter="url(#ombre)">',
           f'<polygon points="30,262 70,262 70,318 30,318 48,290" fill="{VERT_FONCE}"/>',
           f'<polygon points="482,262 442,262 442,318 482,318 464,290" fill="{VERT_FONCE}"/>',
           f'<polygon points="60,250 452,250 452,306 60,306" fill="url(#vert)" stroke="url(#or)" stroke-width="3"/>',
           f'<text x="{cx}" y="290" text-anchor="middle" font-size="36" fill="#FFFFFF" {POLICE} '
           f'letter-spacing="1">MODULE VALIDÉ</text>',
           '</g>', '</svg>']
(OUT / "badge-module.svg").write_text("\n".join(module), encoding="utf-8")

# ------------------------------------------------------------------ Badge de certification
cx, cy = 256, 214
cert = [f'<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512">', DEFS,
        # Rubans pendants (derrière la médaille)
        f'<g filter="url(#ombre)">',
        f'<polygon points="170,330 250,360 205,500 180,468 148,488" fill="url(#vert)"/>',
        f'<polygon points="342,330 262,360 307,500 332,468 364,488" fill="url(#vert)"/>',
        f'<polygon points="181,338 196,344 158,478 150,483" fill="{OR}"/>',
        f'<polygon points="331,338 316,344 354,478 362,483" fill="{OR}"/>',
        '</g>',
        f'<g filter="url(#ombre)">',
        f'<path d="{dentele(cx, cy, 200, 186, 34)}" fill="url(#or)"/>',
        f'<circle cx="{cx}" cy="{cy}" r="172" fill="{IVOIRE}"/>',
        f'<circle cx="{cx}" cy="{cy}" r="162" fill="none" stroke="url(#or)" stroke-width="4"/>',
        f'<circle cx="{cx}" cy="{cy}" r="154" fill="none" stroke="{OR}" stroke-width="1.5"/>',
        deux_logos(cx, 112, 122, 88),
        lauriers(cx, cy + 6, 140, -1, OR), lauriers(cx, cy + 6, 140, 1, OR),
        etoile(cx - 52, 162, 9, VERT), etoile(cx, 156, 13, VERT), etoile(cx + 52, 162, 9, VERT),
        f'<line x1="{cx - 118}" y1="178" x2="{cx + 118}" y2="178" stroke="{OR}" stroke-width="2"/>',
        f'<text x="{cx}" y="222" text-anchor="middle" font-size="27" fill="{VERT}" {POLICE}>CERTIFICATION</text>',
        f'<line x1="{cx - 118}" y1="236" x2="{cx + 118}" y2="236" stroke="{OR}" stroke-width="2"/>',
        f'<text x="{cx}" y="264" text-anchor="middle" font-size="21" fill="{BLEU_FONCE}" {POLICE}>Programme PFTMH</text>',
        f'<text x="{cx}" y="286" text-anchor="middle" font-size="12" fill="#555555" font-family="DejaVu Sans">'
        f'Maintenance hospitalière</text>',
        etoile(cx, 316, 12, OR),
        '</g>', '</svg>']
(OUT / "badge-certification.svg").write_text("\n".join(cert), encoding="utf-8")
print("SVG générés dans", OUT)
