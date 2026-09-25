"""Fonds A4 paysage des documents PFTMH, dans le style des badges.

  fond-attestation.svg : attestation de réussite du module (accents bleus, sceau du badge de module)
  fond-certificat.svg  : certificat de fin de programme (accents verts, médaille du badge de certification)

Unités : 1 = 0,1 mm (page 2970 × 2100). Les textes sont posés par Moodle par-dessus.
"""
import base64
import math
import sys
from pathlib import Path

OUT = Path(sys.argv[1])
BADGES = Path(sys.argv[2])

OR_CLAIR, OR, OR_FONCE = "#F6DC86", "#D9A93A", "#A87A1E"
# Charte Sambel (25/09/2026).
VERT, BLEU = "#0E6A3A", "#0C9EDA"
IVOIRE = "#FFFBF0"
W, H = 2970, 2100


def b64(p):
    return base64.b64encode(Path(p).read_bytes()).decode()


def etoile(cx, cy, r, fill, opacity=1.0):
    pts = []
    for i in range(10):
        rr = r if i % 2 == 0 else r * 0.42
        a = math.radians(-90 + 36 * i)
        pts.append(f"{cx + rr * math.cos(a):.1f},{cy + rr * math.sin(a):.1f}")
    return f'<polygon points="{" ".join(pts)}" fill="{fill}" opacity="{opacity}"/>'


def branche(cx, cy, r, cote, fill, debut, fin, n, feuille, opacity=1.0):
    """Branche de laurier le long d'un arc (angles en degrés, repère trigonométrique)."""
    out = [f'<g opacity="{opacity}">']
    pas = (fin - debut) / (n - 1)
    d = []
    for i in range(n):
        a = math.radians(debut + i * pas)
        d.append(f"{'M' if i == 0 else 'L'}{cx + r * math.cos(a):.1f},{cy - r * math.sin(a):.1f}")
    out.append(f'<path d="{" ".join(d)}" fill="none" stroke="{fill}" stroke-width="{feuille * 0.25:.1f}" stroke-linecap="round"/>')
    for i in range(1, n):
        t = debut + i * pas
        a = math.radians(t)
        x, y = cx + r * math.cos(a), cy - r * math.sin(a)
        tangente = -t - 90
        taille = 1.1 - i * (0.5 / n)
        for ecart in (-38, 38):
            ang = math.radians(tangente + ecart * cote)
            lx, ly = x + feuille * taille * math.cos(ang), y + feuille * taille * math.sin(ang)
            out.append(f'<ellipse cx="{lx:.1f}" cy="{ly:.1f}" rx="{feuille * 1.1 * taille:.1f}" '
                       f'ry="{feuille * 0.45 * taille:.1f}" transform="rotate({tangente + ecart * cote:.1f} {lx:.1f} {ly:.1f})" fill="{fill}"/>')
    out.append('</g>')
    return "\n".join(out)


def coin(x, y, sx, sy, accent):
    """Ornement d'angle : double équerre dorée, point d'accent et étoile."""
    L = 230
    return (f'<g transform="translate({x} {y}) scale({sx} {sy})">'
            f'<path d="M0,{L} L0,0 L{L},0" fill="none" stroke="url(#or)" stroke-width="14"/>'
            f'<path d="M34,{L - 60} L34,34 L{L - 60},34" fill="none" stroke="{OR}" stroke-width="4"/>'
            f'<circle cx="34" cy="34" r="16" fill="{accent}"/>'
            f'</g>'
            + etoile(x + sx * 110, y + sy * 110, 26, OR))


def fond(nom, accent, badge_png, badge_largeur, badge_y):
    parts = [f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}">',
             f'<defs><linearGradient id="or" x1="0" y1="0" x2="1" y2="1">'
             f'<stop offset="0" stop-color="{OR_CLAIR}"/><stop offset="0.5" stop-color="{OR}"/><stop offset="1" stop-color="{OR_FONCE}"/>'
             f'</linearGradient>'
             f'<radialGradient id="halo" cx="0.5" cy="0.45" r="0.6"><stop offset="0" stop-color="#FFFFFF"/>'
             f'<stop offset="1" stop-color="{IVOIRE}"/></radialGradient></defs>',
             f'<rect width="{W}" height="{H}" fill="url(#halo)"/>',
             # Filigrane : grande couronne de lauriers
             branche(W / 2, 1060, 620, -1, OR, 250, 135, 12, 48, 0.10),
             branche(W / 2, 1060, 620, 1, OR, -70, 45, 12, 48, 0.10),
             # Encadrement
             f'<rect x="55" y="55" width="{W - 110}" height="{H - 110}" fill="none" stroke="url(#or)" stroke-width="26"/>',
             f'<rect x="105" y="105" width="{W - 210}" height="{H - 210}" fill="none" stroke="{accent}" stroke-width="7"/>',
             f'<rect x="128" y="128" width="{W - 256}" height="{H - 256}" fill="none" stroke="{OR}" stroke-width="3"/>',
             coin(128, 128, 1, 1, accent), coin(W - 128, 128, -1, 1, accent),
             coin(128, H - 128, 1, -1, accent), coin(W - 128, H - 128, -1, -1, accent),
             # Filet sous le titre
             f'<line x1="{W / 2 - 520}" y1="740" x2="{W / 2 - 60}" y2="740" stroke="{OR}" stroke-width="6"/>',
             etoile(W / 2, 740, 30, accent),
             f'<line x1="{W / 2 + 60}" y1="740" x2="{W / 2 + 520}" y2="740" stroke="{OR}" stroke-width="6"/>',
             # Sceau / médaille du badge correspondant
             f'<image x="{W / 2 - badge_largeur / 2:.0f}" y="{badge_y}" width="{badge_largeur}" height="{badge_largeur}" '
             f'href="data:image/png;base64,{b64(badge_png)}"/>',
             '</svg>']
    (OUT / nom).write_text("\n".join(parts), encoding="utf-8")


fond("fond-attestation.svg", BLEU, BADGES / "badge-module.png", 320, 1600)
fond("fond-certificat.svg", VERT, BADGES / "badge-certification.png", 350, 1575)
print("Fonds générés dans", OUT)
