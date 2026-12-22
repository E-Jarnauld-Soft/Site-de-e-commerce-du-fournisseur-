"""Illustrations SVG des nouveaux rayons (électroménager, maison, mode, beauté), même style que illustrations.py.
Usage : python illus_general.py <dossier_sortie>"""
import os, sys

OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)

BLEU, BLEU_CLAIR, ENCRE, NUIT, ORANGE = "#2563EB", "#93C5FD", "#0F172A", "#0A1F44", "#F97316"
COLORIS = {
    "blanc": ("#F1F5F9", "#CBD5E1"),
    "argent": ("#CDD1D6", "#A9AFB7"),
    "graphite": ("#1E293B", "#334155"),
    "nuit": ("#0A1F44", "#1E3A8A"),
    "orange": ("#F97316", "#C2410C"),
    "bleu": ("#2563EB", "#1D4ED8"),
}


def svg(contenu):
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="480" height="480">'
            f'<defs><linearGradient id="fond" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{BLEU_CLAIR}"/>'
            f'<stop offset=".55" stop-color="{BLEU}"/><stop offset="1" stop-color="{NUIT}"/></linearGradient>'
            '<linearGradient id="reflet" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".35"/>'
            '<stop offset=".5" stop-color="#fff" stop-opacity="0"/></linearGradient></defs>'
            f'<ellipse cx="120" cy="222" rx="70" ry="7" fill="{ENCRE}" opacity=".10"/>{contenu}</svg>')


def refrigerateur(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="68" y="14" width="104" height="204" rx="12" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<line x1="68" y1="86" x2="172" y2="86" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="150" y="34" width="6" height="36" rx="3" fill="{bord}"/><rect x="150" y="102" width="6" height="54" rx="3" fill="{bord}"/>'
               f'<rect x="84" y="100" width="40" height="26" rx="5" fill="{NUIT}"/><circle cx="96" cy="113" r="5" fill="{BLEU_CLAIR}"/>'
               f'<rect x="104" y="108" width="14" height="3" rx="1.5" fill="{BLEU_CLAIR}"/><rect x="104" y="115" width="10" height="3" rx="1.5" fill="{ORANGE}"/>'
               f'<rect x="68" y="14" width="104" height="204" rx="12" fill="url(#reflet)"/>')


def machine_laver(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="48" y="30" width="144" height="182" rx="14" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<line x1="48" y1="66" x2="192" y2="66" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="62" y="42" width="40" height="12" rx="6" fill="{bord}"/><circle cx="164" cy="48" r="9" fill="{NUIT}"/><circle cx="142" cy="48" r="4" fill="{ORANGE}"/>'
               f'<circle cx="120" cy="136" r="52" fill="{bord}"/><circle cx="120" cy="136" r="42" fill="url(#fond)"/>'
               f'<path d="M84 146 Q102 128 120 146 T156 140 V160 Q120 186 84 160 Z" fill="{BLEU_CLAIR}" opacity=".55"/>'
               f'<circle cx="120" cy="136" r="42" fill="url(#reflet)"/>')


def micro_ondes(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="22" y="66" width="196" height="124" rx="14" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="36" y="80" width="128" height="96" rx="8" fill="url(#fond)"/><rect x="36" y="80" width="128" height="96" rx="8" fill="url(#reflet)"/>'
               f'<rect x="176" y="82" width="30" height="16" rx="4" fill="{NUIT}"/><rect x="181" y="88" width="20" height="4" rx="2" fill="{ORANGE}"/>'
               f'<circle cx="191" cy="122" r="8" fill="{bord}"/><circle cx="191" cy="152" r="8" fill="{bord}"/>'
               f'<rect x="34" y="190" width="18" height="8" rx="3" fill="{bord}"/><rect x="188" y="190" width="18" height="8" rx="3" fill="{bord}"/>')


def mixeur(c):
    corps, bord = COLORIS[c]
    return svg(f'<path d="M84 34 H156 L148 140 H92 Z" fill="{BLEU_CLAIR}" opacity=".45" stroke="{BLEU}" stroke-width="2"/>'
               f'<path d="M90 96 H150 L148 140 H92 Z" fill="{ORANGE}" opacity=".85"/>'
               f'<rect x="78" y="24" width="84" height="14" rx="6" fill="{NUIT}"/>'
               f'<path d="M156 52 Q182 56 178 96 Q176 112 152 112" fill="none" stroke="{BLEU}" stroke-width="6" stroke-linecap="round"/>'
               f'<path d="M86 140 H154 L164 210 H76 Z" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<circle cx="120" cy="176" r="12" fill="{NUIT}"/><circle cx="120" cy="176" r="4" fill="{ORANGE}"/>')


def ventilateur(c):
    corps, bord = COLORIS[c]
    pales = "".join(f'<ellipse cx="120" cy="58" rx="16" ry="30" fill="{BLEU}" opacity=".85" transform="rotate({a} 120 90)"/>' for a in (0, 120, 240))
    return svg(f'<circle cx="120" cy="90" r="64" fill="none" stroke="{bord}" stroke-width="4"/>'
               f'<circle cx="120" cy="90" r="56" fill="{BLEU_CLAIR}" opacity=".25"/>{pales}'
               f'<circle cx="120" cy="90" r="11" fill="{NUIT}"/>'
               f'<rect x="114" y="154" width="12" height="46" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<ellipse cx="120" cy="206" rx="46" ry="10" fill="{corps}" stroke="{bord}" stroke-width="2"/><circle cx="142" cy="204" r="3" fill="{ORANGE}"/>')


def cuisiniere(c):
    corps, bord = COLORIS[c]
    feux = "".join(f'<ellipse cx="{x}" cy="{y}" rx="20" ry="7" fill="{NUIT}"/><ellipse cx="{x}" cy="{y}" rx="9" ry="3" fill="{ORANGE}"/>' for x, y in ((88, 44), (152, 44), (88, 62), (152, 62)))
    return svg(f'<rect x="50" y="30" width="140" height="44" rx="6" fill="{bord}"/>{feux}'
               f'<rect x="50" y="74" width="140" height="138" rx="10" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               + "".join(f'<circle cx="{x}" cy="90" r="5" fill="{NUIT}"/>' for x in (72, 96, 144, 168)) +
               f'<rect x="66" y="108" width="108" height="78" rx="8" fill="url(#fond)"/><rect x="66" y="108" width="108" height="78" rx="8" fill="url(#reflet)"/>'
               f'<rect x="82" y="100" width="76" height="5" rx="2.5" fill="{bord}"/>')


def basket(c):
    corps, bord = COLORIS[c]
    return svg(f'<path d="M28 150 Q30 118 62 112 L104 100 Q118 80 140 82 L152 112 Q190 118 212 146 L212 166 H28 Z" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<path d="M100 104 L118 140 M114 98 L132 134 M128 92 L146 126" stroke="{bord}" stroke-width="3" stroke-linecap="round"/>'
               f'<path d="M150 112 Q170 140 212 150" fill="none" stroke="{ORANGE}" stroke-width="6" stroke-linecap="round"/>'
               f'<rect x="24" y="162" width="192" height="20" rx="10" fill="{NUIT}"/><rect x="24" y="162" width="192" height="6" rx="3" fill="#fff" opacity=".5"/>')


def sac(c):
    corps, bord = COLORIS[c]
    return svg(f'<path d="M86 84 Q86 38 120 38 Q154 38 154 84" fill="none" stroke="{bord}" stroke-width="8" stroke-linecap="round"/>'
               f'<path d="M50 82 H190 L178 210 H62 Z" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<path d="M50 82 H190 L186 118 Q120 136 54 118 Z" fill="{bord}" opacity=".55"/>'
               f'<rect x="108" y="110" width="24" height="18" rx="4" fill="{ORANGE}"/><path d="M50 82 H190 L178 210 H62 Z" fill="url(#reflet)"/>')


def parfum(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="104" y="28" width="32" height="26" rx="4" fill="{NUIT}"/><rect x="112" y="54" width="16" height="16" fill="{bord}"/>'
               f'<rect x="60" y="70" width="120" height="140" rx="22" fill="{BLEU_CLAIR}" opacity=".55" stroke="{BLEU}" stroke-width="2"/>'
               f'<rect x="70" y="112" width="100" height="90" rx="16" fill="url(#fond)" opacity=".9"/>'
               f'<rect x="88" y="132" width="64" height="30" rx="4" fill="{corps}"/><rect x="98" y="142" width="44" height="4" rx="2" fill="{ORANGE}"/>'
               f'<rect x="60" y="70" width="120" height="140" rx="22" fill="url(#reflet)"/>')


def creme(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="56" y="112" width="128" height="98" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="50" y="88" width="140" height="30" rx="10" fill="{ORANGE}"/>'
               f'<rect x="80" y="140" width="80" height="40" rx="6" fill="{BLEU}" opacity=".9"/><rect x="92" y="154" width="56" height="4" rx="2" fill="#fff"/><rect x="100" y="164" width="40" height="3" rx="1.5" fill="#fff" opacity=".7"/>'
               f'<rect x="148" y="40" width="34" height="72" rx="10" fill="{BLEU_CLAIR}" stroke="{BLEU}" stroke-width="2"/><rect x="156" y="26" width="18" height="16" rx="3" fill="{NUIT}"/>')


def canape(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="40" y="76" width="160" height="72" rx="18" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="20" y="110" width="40" height="80" rx="14" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="180" y="110" width="40" height="80" rx="14" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="54" y="138" width="132" height="44" rx="10" fill="{bord}"/><line x1="120" y1="140" x2="120" y2="180" stroke="{corps}" stroke-width="3"/>'
               f'<rect x="70" y="92" width="40" height="34" rx="10" fill="{ORANGE}"/>'
               f'<rect x="38" y="188" width="8" height="18" rx="3" fill="{NUIT}"/><rect x="194" y="188" width="8" height="18" rx="3" fill="{NUIT}"/>')


def chaise_bureau(c):
    corps, bord = COLORIS[c]
    return svg(f'<rect x="76" y="20" width="88" height="102" rx="24" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<rect x="90" y="36" width="60" height="70" rx="16" fill="{bord}" opacity=".6"/>'
               f'<rect x="68" y="122" width="104" height="28" rx="12" fill="{corps}" stroke="{bord}" stroke-width="2"/>'
               f'<path d="M64 118 V140 M176 118 V140" stroke="{NUIT}" stroke-width="6" stroke-linecap="round"/>'
               f'<rect x="114" y="150" width="12" height="36" fill="{NUIT}"/>'
               f'<path d="M120 186 L70 204 M120 186 L170 204 M120 186 L96 212 M120 186 L144 212" stroke="{NUIT}" stroke-width="6" stroke-linecap="round"/>'
               + "".join(f'<circle cx="{x}" cy="{y}" r="5" fill="{ORANGE}"/>' for x, y in ((70, 206), (170, 206), (96, 214), (144, 214))))


PRODUITS = {
    "refrigerateur": (refrigerateur, "argent"), "machine-a-laver": (machine_laver, "blanc"),
    "micro-ondes": (micro_ondes, "graphite"), "mixeur": (mixeur, "blanc"), "ventilateur": (ventilateur, "blanc"),
    "cuisiniere": (cuisiniere, "argent"), "basket": (basket, "blanc"), "sac": (sac, "orange"),
    "parfum": (parfum, "nuit"), "creme": (creme, "blanc"), "canape": (canape, "bleu"), "chaise-bureau": (chaise_bureau, "graphite"),
}
for nom, (fn, c) in PRODUITS.items():
    with open(os.path.join(OUT, nom + ".svg"), "w", encoding="utf-8") as f:
        f.write(fn(c))
print(len(PRODUITS), "illustrations")
