"""Génère les illustrations SVG des produits Volta (style éditorial, palette Ivoire)."""
import os, sys

OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)

TERRA, TERRA_CLAIR, ENCRE, ECRAN = "#2563EB", "#93C5FD", "#0F172A", "#0A1F44"
COLORIS = {
    "graphite": ("#1E293B", "#334155"),
    "creme": ("#E2E8F0", "#CBD5E1"),
    "terracotta": ("#F97316", "#C2410C"),
    "nuit": ("#0A1F44", "#1E3A8A"),
    "argent": ("#CDD1D6", "#A9AFB7"),
    "sauge": ("#2563EB", "#1D4ED8"),
}

def svg(contenu, defs=""):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="480" height="480">'
            f'<defs><linearGradient id="fond" x1="0" y1="0" x2="1" y2="1">'
            f'<stop offset="0" stop-color="{TERRA_CLAIR}"/><stop offset=".55" stop-color="{TERRA}"/><stop offset="1" stop-color="#0A1F44"/></linearGradient>'
            f'<linearGradient id="reflet" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".22"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            f'{defs}</defs>'
            f'<ellipse cx="120" cy="222" rx="70" ry="7" fill="{ENCRE}" opacity=".10"/>{contenu}</svg>')

def ecran(x, y, w, h, r, motif="vague"):
    clip = f'c{x}{y}{w}'
    if motif == "vague":
        dessin = (f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="{ECRAN}"/>'
                  f'<circle cx="{x + w * .7}" cy="{y + h * .78}" r="{max(w, h) * .55}" fill="url(#fond)"/>'
                  f'<circle cx="{x + w * .2}" cy="{y + h * .22}" r="{min(w, h) * .18}" fill="{TERRA_CLAIR}" opacity=".35"/>')
    else:  # paysage (TV)
        dessin = (f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#DBEAFE"/>'
                  f'<circle cx="{x + w * .68}" cy="{y + h * .42}" r="{h * .2}" fill="#F97316"/>'
                  f'<path d="M{x} {y + h * .75} Q{x + w * .3} {y + h * .5} {x + w * .55} {y + h * .72} T{x + w} {y + h * .62} V{y + h} H{x} Z" fill="#1D4ED8"/>'
                  f'<path d="M{x} {y + h * .88} Q{x + w * .4} {y + h * .7} {x + w} {y + h * .9} V{y + h} H{x} Z" fill="{ENCRE}"/>')
    return (f'<clipPath id="{clip}"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}"/></clipPath>'
            f'<g clip-path="url(#{clip})">{dessin}<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="url(#reflet)"/></g>')

def telephone(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="76" y="24" width="88" height="190" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + ecran(83, 31, 74, 176, 12) +
               f'<rect x="108" y="38" width="24" height="7" rx="3.5" fill="{ENCRE}"/>'
               f'<rect x="164" y="70" width="3" height="26" rx="1.5" fill="{bord}"/>')

def tablette(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="34" y="40" width="172" height="160" rx="14" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + ecran(43, 49, 154, 142, 7) +
               f'<circle cx="120" cy="44.5" r="1.8" fill="{ENCRE}"/>')

def portable(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="46" y="46" width="148" height="104" rx="9" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + ecran(54, 54, 132, 88, 3) +
               f'<path d="M24 154 H216 L206 172 Q204 176 198 176 H42 Q36 176 34 172 Z" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="102" y="154" width="36" height="5" rx="2.5" fill="{bord}"/>')

def casque(c):
    corps, bord = COLORIS[c]
    return svg(f'<path d="M56 136 V112 A64 64 0 0 1 184 112 V136" fill="none" stroke="{corps}" stroke-width="13" stroke-linecap="round"/>'
               f'<path d="M56 136 V112 A64 64 0 0 1 184 112 V136" fill="none" stroke="{bord}" stroke-width="2" opacity=".6"/>'
               f'<rect x="36" y="118" width="42" height="70" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="162" y="118" width="42" height="70" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="68" y="128" width="12" height="50" rx="6" fill="{TERRA}"/>'
               f'<rect x="160" y="128" width="12" height="50" rx="6" fill="{TERRA}"/>')

def ecouteurs(c):
    corps, bord = COLORIS[c]
    bud = lambda x, s: (f'<g transform="translate({x} 64) scale({s} 1)"><circle cx="0" cy="0" r="17" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
                        f'<rect x="-6" y="8" width="12" height="38" rx="6" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
                        f'<circle cx="0" cy="0" r="7" fill="{TERRA}"/></g>')
    return svg(bud(92, 1) + bud(148, -1) +
               f'<rect x="64" y="124" width="112" height="84" rx="38" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<path d="M66 154 H174" stroke="{bord}" stroke-width="2"/>'
               f'<circle cx="120" cy="178" r="3" fill="{TERRA}"/>')

def enceinte(c):
    corps, bord = COLORIS[c]
    points = "".join(f'<circle cx="{x}" cy="{y}" r="2.2" fill="{bord}"/>' for x in range(78, 166, 10) for y in (100, 110, 120, 130, 140))
    return svg(f'<rect x="38" y="82" width="164" height="78" rx="39" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + points +
               f'<circle cx="52" cy="121" r="16" fill="{ENCRE}"/><circle cx="52" cy="121" r="7" fill="{TERRA_CLAIR}"/>'
               f'<circle cx="188" cy="121" r="16" fill="{ENCRE}"/><circle cx="188" cy="121" r="7" fill="{TERRA_CLAIR}"/>'
               f'<rect x="104" y="166" width="32" height="6" rx="3" fill="{ENCRE}" opacity=".25"/>')

def montre(c, bracelet=False):
    corps, bord = COLORIS[c]
    if bracelet:
        return svg(f'<rect x="100" y="20" width="40" height="200" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
                   f'<rect x="102" y="74" width="36" height="92" rx="18" fill="{ENCRE}"/>'
                   + ecran(107, 82, 26, 76, 13) +
                   f'<text x="120" y="126" font-family="Georgia, serif" font-size="13" fill="#fff" text-anchor="middle">10:09</text>')
    return svg(f'<rect x="94" y="18" width="52" height="204" rx="16" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="72" y="66" width="96" height="108" rx="30" fill="{ENCRE}" stroke="{bord}" stroke-width="2"/>'
               + ecran(80, 74, 80, 92, 24) +
               f'<text x="120" y="128" font-family="Georgia, serif" font-size="22" fill="#fff" text-anchor="middle">10:09</text>'
               f'<rect x="168" y="100" width="6" height="18" rx="3" fill="{TERRA}"/>')

def televiseur(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="18" y="40" width="204" height="128" rx="6" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + ecran(24, 46, 192, 116, 2, "paysage") +
               f'<path d="M70 168 L58 200 M170 168 L182 200" stroke="{corps}" stroke-width="6" stroke-linecap="round"/>')

def manette(c):
    corps, bord = COLORIS[c]
    return svg(f'<path d="M66 82 H174 Q206 82 214 128 L222 170 Q226 196 204 198 Q190 200 178 180 L166 160 H74 L62 180 Q50 200 36 198 Q14 196 18 170 L26 128 Q34 82 66 82 Z" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<path d="M58 112 V136 M46 124 H70" stroke="{ENCRE}" stroke-width="6" stroke-linecap="round"/>'
               f'<circle cx="182" cy="112" r="5" fill="{TERRA}"/><circle cx="194" cy="124" r="5" fill="{ENCRE}"/>'
               f'<circle cx="170" cy="124" r="5" fill="{ENCRE}"/><circle cx="182" cy="136" r="5" fill="{TERRA}"/>'
               f'<circle cx="96" cy="146" r="11" fill="{ENCRE}"/><circle cx="144" cy="146" r="11" fill="{ENCRE}"/>'
               f'<rect x="100" y="96" width="40" height="26" rx="6" fill="{bord}" opacity=".6"/>')

def console(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="20" y="70" width="40" height="104" rx="18" fill="{TERRA}"/>'
               f'<rect x="180" y="70" width="40" height="104" rx="18" fill="#0A1F44"/>'
               f'<rect x="56" y="70" width="128" height="104" rx="6" fill="{ENCRE}"/>'
               + ecran(64, 78, 112, 88, 3) +
               f'<circle cx="40" cy="102" r="8" fill="{ENCRE}"/><circle cx="200" cy="140" r="8" fill="{ENCRE}"/>'
               f'<circle cx="40" cy="140" r="3" fill="{ENCRE}"/><circle cx="200" cy="102" r="3" fill="#fff"/>')

def batterie(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="72" y="34" width="96" height="176" rx="16" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + "".join(f'<circle cx="{x}" cy="64" r="3.5" fill="{TERRA if x < 132 else bord}"/>' for x in (102, 114, 126, 138)) +
               f'<rect x="104" y="196" width="32" height="7" rx="3.5" fill="{ENCRE}"/>'
               f'<text x="120" y="140" font-family="Georgia, serif" font-size="15" fill="{TERRA_CLAIR}" text-anchor="middle" font-style="italic">20K</text>')

def chargeur(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="104" y="40" width="7" height="30" rx="2" fill="{bord}"/><rect x="129" y="40" width="7" height="30" rx="2" fill="{bord}"/>'
               f'<rect x="80" y="66" width="80" height="90" rx="16" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="108" y="136" width="24" height="8" rx="4" fill="{ENCRE}"/>'
               f'<path d="M120 156 V176 Q120 200 146 200 H190" fill="none" stroke="{corps}" stroke-width="8" stroke-linecap="round"/>'
               f'<path d="M120 156 V176 Q120 200 146 200 H190" fill="none" stroke="{bord}" stroke-width="2" opacity=".5"/>'
               f'<path d="M116 92 L108 112 H122 L114 130" fill="none" stroke="{TERRA}" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>')

PRODUITS = {
    "galaxy-a15": (telephone, "nuit"), "spark-20": (telephone, "terracotta"),
    "iphone-13": (telephone, "creme"), "hot-40i": (telephone, "sauge"),
    "hp-250-g9": (portable, "argent"), "ideapad-slim-3": (portable, "nuit"), "macbook-air-m1": (portable, "creme"),
    "galaxy-tab-a9": (tablette, "graphite"), "redmi-pad-se": (tablette, "sauge"),
    "flip-6": (enceinte, "terracotta"), "wh-ch520": (casque, "graphite"),
    "galaxy-buds-fe": (ecouteurs, "creme"), "redmi-buds-5": (ecouteurs, "nuit"),
    "smart-band-8": (lambda c: montre(c, True), "graphite"), "apple-watch-se": (montre, "creme"), "galaxy-watch6": (montre, "nuit"),
    "tv-43-crystal": (televiseur, "graphite"), "tv-32-hd": (televiseur, "argent"),
    "dualsense": (manette, "creme"), "switch-oled": (console, "graphite"),
    "powercore": (batterie, "graphite"), "chargeur-25w": (chargeur, "creme"),
}

for nom, (fonction, coloris) in PRODUITS.items():
    with open(os.path.join(OUT, nom + ".svg"), "w", encoding="utf-8") as f:
        f.write(fonction(coloris))
print(len(PRODUITS), "illustrations")
