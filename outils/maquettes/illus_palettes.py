"""Recolore les illustrations Volta pour chacune des 4 palettes proposées au client.
Usage : python illus_palettes.py <dossier_sortie>
Écrit <sortie>/<palette>/<produit>.svg"""
import os, re, sys

ICI = os.path.dirname(os.path.abspath(__file__))
SOURCE = open(os.path.join(ICI, "illustrations.py"), encoding="utf-8").read()
SOURCE = SOURCE.split("for nom, (fonction, coloris)")[0]   # sans la boucle d'écriture
SOURCE = SOURCE.replace('OUT = sys.argv[1]\nos.makedirs(OUT, exist_ok=True)', '')

PALETTES = {
    "tech": dict(TERRA="#2563EB", CLAIR="#93C5FD", ENCRE="#0F172A", ECRAN="#0A1F44",
                 terracotta=("#F97316", "#C2410C"), nuit=("#0A1F44", "#1E3A8A"), creme=("#E2E8F0", "#CBD5E1")),
    "neon": dict(TERRA="#22D3EE", CLAIR="#A5F3FC", ENCRE="#0B0F14", ECRAN="#0B0F14",
                 terracotta=("#A3E635", "#65A30D"), nuit=("#1A2230", "#334155"), creme=("#E5E7EB", "#9CA3AF"),
                 graphite=("#64748B", "#94A3B8")),
    "minimal": dict(TERRA="#0071E3", CLAIR="#7DB8F5", ENCRE="#1D1D1F", ECRAN="#1D1D1F",
                    terracotta=("#0071E3", "#0058B0"), nuit=("#1D1D1F", "#3A3A3C"), creme=("#F5F5F7", "#D2D2D7")),
    "violet": dict(TERRA="#6D28D9", CLAIR="#A78BFA", ENCRE="#1E1B4B", ECRAN="#1E1B4B",
                   terracotta=("#FACC15", "#CA8A04"), nuit=("#1E1B4B", "#3730A3"), creme=("#EDE9FE", "#C4B5FD")),
}
CHOIX = ["macbook-air-m1", "flip-6", "iphone-13", "wh-ch520", "galaxy-watch6"]

sortie = sys.argv[1]
for nom_palette, p in PALETTES.items():
    code = SOURCE.replace("#0A1F44", p["ECRAN"])  # dégradé d'écran et console
    code = re.sub(r'TERRA, TERRA_CLAIR, ENCRE, ECRAN = .*',
                  f'TERRA, TERRA_CLAIR, ENCRE, ECRAN = "{p["TERRA"]}", "{p["CLAIR"]}", "{p["ENCRE"]}", "{p["ECRAN"]}"', code)
    espace = {}
    exec(code, espace)
    for cle in ("terracotta", "nuit", "creme", "graphite"):
        if cle in p:
            espace["COLORIS"][cle] = p[cle]
    dossier = os.path.join(sortie, nom_palette)
    os.makedirs(dossier, exist_ok=True)
    for produit in CHOIX:
        fonction, coloris = espace["PRODUITS"][produit]
        with open(os.path.join(dossier, produit + ".svg"), "w", encoding="utf-8") as f:
            f.write(fonction(coloris))
print("ok")
