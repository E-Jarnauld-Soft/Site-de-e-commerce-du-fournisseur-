"""Planche « Volta — nouvelle boutique » : boutique généraliste dans l'esprit des grandes places de marché camerounaises.
Usage : python gen_marche.py <racine> <dossier_illus>
Écrit <racine>/project/*.dc.html + canvas.json, et <racine>/pdf/volta-boutique.html."""
import json, os, sys, urllib.parse
from datetime import datetime, timezone

RACINE, ILLUS = sys.argv[1], sys.argv[2]
for d in ("project", "pdf"):
    os.makedirs(os.path.join(RACINE, d), exist_ok=True)
NB = "\u00a0"


def fcfa(n):
    return f"{n:,}".replace(",", NB) + f"{NB}FCFA"


BLOBS = {'refrigerateur': '7b93f47a1fb6b2100dac141710f57a2f', 'machine-a-laver': 'be39722d4c166bbb92c698028591de50', 'micro-ondes': 'ec6a4e369078b2df10ea5190371110aa', 'mixeur': '982cc4f3df49cff99cd64e465af22689', 'ventilateur': '7cab224efd114152854fd234aea28881', 'cuisiniere': '4cd1c2c1d3143926bd023b64a920e10f', 'iphone-13': '9ee784787be3e2d14cfe74980a2be3f1', 'galaxy-a15': '153a633882e1ff9a1ca613071ebeb457', 'spark-20': '525cfefc9a2aca7b72a4a7476794b8c2', 'hot-40i': 'd2b296e46dd9ae7015ca51161ad7e45a', 'tv-43-crystal': 'f2dd239f6601549d59442fb49f049a92', 'flip-6': '22a4a7cb6e779c08a17a1e77a6416a8d', 'wh-ch520': '1fba649fd22b321dce67e98f0fd80159', 'hp-250-g9': 'f77919fda94521ea4b2693916680f9cd', 'galaxy-watch6': '5363ca6d871ff240872ae06754dd5944', 'powercore': 'd41cdb9c605bade9850521197045fe68', 'basket': '12c76be270ba11cd73cc1dd6cc84a454', 'sac': '32eccbc272b3544e3e3abb4abf7be29e', 'parfum': 'a9c5d20fde284f18e5e587a054a8f0e3', 'creme': 'cd692cc73acc11ed856e4afed483b82f', 'canape': '311cd1d64616b1acbf93aed7df5d1aba', 'chaise-bureau': '0e1d53aa32a4b28dcce04789a2c1e168'}
MODE = {"blob": True}
_cache = {}
def img(nom):
    if MODE["blob"]:
        return "/_blob/" + BLOBS[nom]
    if nom not in _cache:
        with open(os.path.join(ILLUS, nom + ".svg"), encoding="utf-8") as f:
            _cache[nom] = "data:image/svg+xml," + urllib.parse.quote(f.read(), safe=" =:/;,'()-.")
    return _cache[nom]


def ico(trace, taille=20, ep=1.8, remplir="none"):
    return (f'<svg width="{taille}" height="{taille}" viewBox="0 0 24 24" fill="{remplir}" stroke="currentColor" stroke-width="{ep}" '
            f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{trace}</svg>')


RECH = '<circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path>'
MICRO = '<rect x="9" y="3" width="6" height="11" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3"></path>'
COMPTE = '<circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 4-6 8-6s8 2 8 6"></path>'
COEUR = '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"></path>'
PANIER = '<circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M3 4h2l2.4 11h11l2-8H6.2"></path>'
CAMION = '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"></path><circle cx="7" cy="18" r="2"></circle><circle cx="17" cy="18" r="2"></circle>'
BOUCLIER = '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"></path><path d="m9 12 2 2 4-4"></path>'
RETOUR = '<path d="M4 12a8 8 0 0 1 14-5.3L20 9M20 4v5h-5M20 12a8 8 0 0 1-14 5.3L4 15M4 20v-5h5"></path>'
BULLE = '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"></path>'
MENU = '<path d="M4 7h16M4 12h16M4 17h16"></path>'
CHEV_D = '<path d="m9 6 6 6-6 6"></path>'
CHEV_G = '<path d="m15 6-6 6 6 6"></path>'
CHEV_B = '<path d="m6 9 6 6 6-6"></path>'
FLECHE = '<path d="M5 12h14M13 6l6 6-6 6"></path>'
COCHE = '<path d="m5 12 5 5 9-10"></path>'
CROIX = '<path d="M6 6l12 12M18 6 6 18"></path>'
ETOILE = '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"></path>'
MAISON = '<path d="M3 11 12 4l9 7M5 10v10h14V10"></path>'
GRILLE = '<rect x="4" y="4" width="7" height="7" rx="1.5"></rect><rect x="13" y="4" width="7" height="7" rx="1.5"></rect><rect x="4" y="13" width="7" height="7" rx="1.5"></rect><rect x="13" y="13" width="7" height="7" rx="1.5"></rect>'
COLIS = '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"></path><path d="M3 7.5 12 12l9-4.5M12 12v9"></path>'
HORLOGE = '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>'
CADEAU = '<rect x="3" y="8" width="18" height="5" rx="1"></rect><path d="M5 13v8h14v-8M12 8v13M12 8S10 3 7.5 4.5 9 8 12 8zm0 0s2-5 4.5-3.5S15 8 12 8z"></path>'
TEL = '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"></path>'

RAYONS = ["Téléphones &amp; tablettes", "Électronique", "Électroménager", "Informatique", "Maison &amp; bureau", "Beauté &amp; santé", "Mode", "Jeux &amp; jouets"]

# (illustration, nom, prix, ancien prix ou None, note, avis)
P = {
    "frigo": ("refrigerateur", "Réfrigérateur combiné 245 L – No Frost, classe A+", 285000, 329000, 4.6, 38),
    "lave": ("machine-a-laver", "Machine à laver 7 kg – 15 programmes, hublot", 215000, 249000, 4.5, 21),
    "micro": ("micro-ondes", "Micro-ondes 20 L – 700 W, minuterie digitale", 58000, 69000, 4.4, 57),
    "mixeur": ("mixeur", "Blender 1,5 L – 2 vitesses, lames inox", 18500, 24000, 4.3, 112),
    "ventilo": ("ventilateur", "Ventilateur sur pied 16\" – 3 vitesses, oscillant", 22000, None, 4.2, 84),
    "cuisiniere": ("cuisiniere", "Cuisinière 4 feux gaz avec four – 60 cm", 165000, 189000, 4.5, 16),
    "iphone": ("iphone-13", "iPhone 13 – 128 Go, écran 6,1\", reconditionné", 395000, None, 4.8, 64),
    "a15": ("galaxy-a15", "Samsung Galaxy A15 – 128 Go, 4 Go RAM, double SIM", 98000, 115000, 4.6, 143),
    "spark": ("spark-20", "Tecno Spark 20 – 128 Go, 8 Go RAM, 5000 mAh", 72000, None, 4.4, 201),
    "hot": ("hot-40i", "Infinix Hot 40i – 128 Go, écran 6,56\" 90 Hz", 79000, 85000, 4.3, 96),
    "tv": ("tv-43-crystal", "Smart TV 43\" 4K – Wi-Fi, Netflix, YouTube", 189000, 219000, 4.6, 47),
    "flip": ("flip-6", "Enceinte Bluetooth JBL Flip 6 – étanche IP67", 75000, None, 4.8, 73),
    "casque": ("wh-ch520", "Casque sans fil Sony WH-CH520 – 50 h d'autonomie", 38000, 45000, 4.5, 88),
    "laptop": ("hp-250-g9", "PC portable HP 250 G9 – Core i5, 8 Go, SSD 256 Go", 285000, None, 4.5, 29),
    "montre": ("galaxy-watch6", "Samsung Galaxy Watch6 – 44 mm, Bluetooth", 165000, 185000, 4.7, 31),
    "batterie": ("powercore", "Batterie externe 20 000 mAh – charge rapide", 18000, 22000, 4.6, 230),
    "basket": ("basket", "Baskets homme – semelle légère, pointures 40 à 45", 25000, 32000, 4.2, 54),
    "sac": ("sac", "Sac à main femme – similicuir, grand format", 18000, None, 4.4, 37),
    "parfum": ("parfum", "Eau de parfum homme 100 ml – notes boisées", 32000, 38000, 4.5, 61),
    "creme": ("creme", "Crème hydratante corps 400 ml – karité", 8500, None, 4.7, 158),
    "canape": ("canape", "Canapé 3 places – tissu bleu, pieds bois", 320000, 365000, 4.3, 12),
    "chaise": ("chaise-bureau", "Chaise de bureau ergonomique – accoudoirs, roulettes", 55000, 65000, 4.4, 45),
}

CATEGORIES = [("refrigerateur", "Réfrigérateurs"), ("iphone-13", "Smartphones"), ("tv-43-crystal", "Télévisions"), ("micro-ondes", "Cuisson"),
              ("mixeur", "Petit électroménager"), ("ventilateur", "Ventilation"), ("hp-250-g9", "Ordinateurs"), ("flip-6", "Audio"),
              ("parfum", "Parfums"), ("basket", "Chaussures"), ("canape", "Salon"), ("chaise-bureau", "Bureau")]
MARQUES = ["SAMSUNG", "Apple", "TECNO", "Infinix", "Xiaomi", "HP", "LG", "Hisense"]

CSS = """<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
<style>
body{margin:0}
.v{--nuit:#0A1F44;--bleu:#2563EB;--bleu2:#1D4ED8;--orange:#F97316;--fond:#F1F5F9;--carte:#FFFFFF;--filet:#E2E8F0;--texte:#0F172A;--doux:#475569;--pale:#E8EFFD;--vert:#16A34A;
 position:relative;overflow:hidden;box-sizing:border-box;background:var(--fond);color:var(--texte);font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:14px;line-height:1.45;text-align:left}
.v *{box-sizing:border-box}.v a{color:inherit;text-decoration:none}.v button{font:inherit;cursor:pointer}
.v h1,.v h2,.v h3,.v p{margin:0}
.box{max-width:1280px;margin:0 auto;padding:0 40px}
.top{background:var(--nuit);color:#CBD5E1;font-size:12.5px}.top .box{display:flex;justify-content:space-between;align-items:center;height:34px}.top nav{display:flex;gap:22px}.top b{color:#fff;font-weight:600}
.ent{background:var(--carte)}.ent .box{display:flex;align-items:center;gap:28px;height:84px}
.logo{display:flex;align-items:center;gap:10px;font-size:27px;font-weight:800;letter-spacing:-.04em;color:var(--nuit)}
.logo i{font-style:normal;width:38px;height:38px;border-radius:12px;background:var(--bleu);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:20px;letter-spacing:0;box-shadow:inset 0 -4px 0 rgba(0,0,0,.15)}
.logo small{display:block;font-size:10px;font-weight:700;letter-spacing:.18em;color:var(--orange);margin-top:-4px}
.rech{flex:1;display:flex;align-items:center;height:48px;border:2px solid var(--bleu);border-radius:12px;background:#fff;overflow:hidden}
.rech span.q{flex:1;padding:0 16px;color:#94A3B8;font-size:14.5px}.rech .mic{color:var(--doux);padding:0 14px;display:flex}
.rech button{height:100%;border:0;background:var(--bleu);color:#fff;padding:0 22px;font-weight:700;display:flex;align-items:center;gap:8px}
.cpt{display:flex;align-items:center;gap:10px;padding:6px 12px;border-radius:12px}.cpt small{display:block;font-size:11.5px;color:var(--doux)}.cpt b{font-size:14px}
.icb{position:relative;width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;color:var(--nuit)}.icb:hover{background:var(--fond)}
.nb{position:absolute;top:3px;right:2px;min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:var(--orange);color:var(--nuit);font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;border:2px solid #fff}
.ray{background:var(--bleu)}.ray .box{display:flex;align-items:center;gap:8px;height:54px;overflow:hidden}
.cat-btn{flex-shrink:0;display:flex;align-items:center;gap:10px;height:38px;padding:0 16px;border-radius:10px;background:var(--orange);color:var(--nuit);font-weight:800;border:0}
.ray a.pill{flex-shrink:0;color:#fff;font-weight:600;font-size:13.5px;padding:8px 13px;border-radius:999px;white-space:nowrap}.ray a.pill:hover,.ray a.on{background:rgba(255,255,255,.16)}
.promo{background:#FFF7ED;color:#9A3412;font-size:13px;font-weight:600;text-align:center;padding:8px 0;border-bottom:1px solid #FED7AA}.promo a{text-decoration:underline}
.sec{margin-top:28px}.sec-t{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:14px}.sec-t h2{font-size:22px;font-weight:800;letter-spacing:-.03em;color:var(--nuit)}.sec-t a{color:var(--bleu);font-weight:700;display:flex;align-items:center;gap:4px}
.pan{background:var(--carte);border-radius:16px;padding:20px}
.pc{background:var(--carte);border:1px solid var(--filet);border-radius:14px;padding:10px;display:flex;flex-direction:column;gap:8px;position:relative;transition:transform .3s,box-shadow .3s}
.pc:hover{transform:translateY(-4px);box-shadow:0 18px 40px -24px rgba(15,23,42,.45)}
.pc .vis{height:170px;border-radius:10px;background:#F8FAFC;display:flex;align-items:center;justify-content:center}.pc .vis img{width:128px;height:128px;object-fit:contain;transition:transform .4s}.pc:hover .vis img{transform:scale(1.07)}
.pc h3{font-size:13.5px;font-weight:500;line-height:1.4;height:38px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.remise{position:absolute;top:16px;left:16px;background:var(--orange);color:var(--nuit);font-size:12px;font-weight:800;padding:3px 8px;border-radius:6px}
.fav{position:absolute;top:14px;right:14px;width:34px;height:34px;border-radius:999px;border:0;background:#fff;color:var(--doux);display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(15,23,42,.12)}
.note{display:flex;align-items:center;gap:4px;font-size:12px;color:var(--doux)}.note svg{color:#F59E0B}
.prix{font-size:17px;font-weight:800;color:var(--bleu);letter-spacing:-.01em}.barre{font-size:12.5px;color:#94A3B8;text-decoration:line-through;margin-left:6px;font-weight:500}
.ajout{height:38px;border:0;border-radius:10px;background:var(--orange);color:var(--nuit);font-weight:800;font-size:13.5px;display:flex;align-items:center;justify-content:center;gap:8px;transition:filter .2s}.ajout:hover{filter:brightness(1.06)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:46px;padding:0 22px;border-radius:12px;font-weight:800;border:0}
.btn-o{background:var(--orange);color:var(--nuit)}.btn-b{background:var(--bleu);color:#fff}.btn-l{background:#fff;color:var(--nuit);border:1px solid var(--filet)}
.rang{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.fl{position:absolute;top:50%;transform:translateY(-50%);width:40px;height:40px;border-radius:999px;background:#fff;border:1px solid var(--filet);display:flex;align-items:center;justify-content:center;color:var(--nuit);box-shadow:0 6px 16px -8px rgba(15,23,42,.4)}
.wa{position:absolute;right:24px;bottom:24px;width:58px;height:58px;border-radius:999px;background:#25D366;color:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 14px 30px -10px rgba(22,163,74,.7);z-index:5}
.wa::before{content:"";position:absolute;inset:0;border-radius:999px;background:#25D366;animation:ping 2s cubic-bezier(0,0,.2,1) infinite;z-index:-1}
@keyframes ping{75%,100%{transform:scale(1.7);opacity:0}}
@keyframes defile{to{transform:translateX(-50%)}}
@keyframes flotte{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
.flotte{animation:flotte 6s ease-in-out infinite}.flotte2{animation:flotte 5s ease-in-out 1s infinite}.flotte3{animation:flotte 7s ease-in-out .5s infinite}
.gar{background:var(--nuit);color:#fff;margin-top:36px}.gar .box{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;padding-top:22px;padding-bottom:22px}
.gar div.g{display:flex;gap:12px;align-items:center}.gar i{width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.1);color:var(--orange);display:flex;align-items:center;justify-content:center;flex-shrink:0}.gar b{display:block;font-size:14.5px}.gar small{color:#94A3B8;font-size:12.5px}
.pied{background:#06142F;color:#94A3B8;font-size:13px}.pied .box{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:32px;padding-top:36px;padding-bottom:28px}
.pied h4{margin:0 0 12px;color:#fff;font-size:14px}.pied a{display:block;padding:4px 0}.pied .bas{border-top:1px solid rgba(255,255,255,.08);padding:16px 0;text-align:center;font-size:12px}
.paie{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.paie span{background:#fff;color:var(--nuit);font-size:11.5px;font-weight:800;padding:6px 10px;border-radius:8px}
.paie .om{background:#FF7900;color:#000}.paie .mtn{background:#FFCC00;color:#000}
.fil{font-size:12.5px;color:var(--doux);padding:16px 0 12px}.fil b{color:var(--texte);font-weight:600}
.chk{width:16px;height:16px;border:1.5px solid #94A3B8;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}.chk.on{background:var(--bleu);border-color:var(--bleu);color:#fff}
.radio{width:18px;height:18px;border:2px solid #94A3B8;border-radius:999px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center}.radio.on{border-color:var(--bleu)}.radio.on::after{content:"";width:8px;height:8px;border-radius:999px;background:var(--bleu)}
.champ{display:flex;flex-direction:column;gap:6px}.champ label{font-size:12.5px;font-weight:700;color:var(--doux)}.champ div{height:44px;border:1px solid var(--filet);border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 14px;color:var(--texte)}
.tag{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px}
@media (prefers-reduced-motion: reduce){.v *,.v *::before{animation:none!important;transition:none!important}}
</style>"""


def note(n, avis):
    return f'<span class="note">{ico(ETOILE, 14, 0, "currentColor")}<b style="color:var(--texte)">{str(n).replace(".", ",")}</b> ({avis})</span>'


def carte(cle, remise=True, fav=False):
    il, nom, prix, ancien, n, avis = P[cle]
    pct = f'<span class="remise">-{round((1 - prix / ancien) * 100)}%</span>' if ancien and remise else ""
    coeur = ico(COEUR, 17, 1.8, "#E11D48") if fav else ico(COEUR, 17)
    style_coeur = ' style="color:#E11D48"' if fav else ""
    return f'''<article class="pc">{pct}<button class="fav" aria-label="Ajouter aux favoris"{style_coeur}>{coeur}</button>
<div class="vis"><img src="{img(il)}" alt=""></div>
<h3>{nom}</h3>{note(n, avis)}
<div><span class="prix">{fcfa(prix)}</span>{f'<span class="barre">{fcfa(ancien)}</span>' if ancien else ""}</div>
<button class="ajout">{ico(PANIER, 16, 2)}Ajouter au panier</button></article>'''


def logo(petit=False):
    return f'<a href="#" class="logo" style="{"font-size:23px" if petit else ""}"><i style="{"width:32px;height:32px;font-size:17px" if petit else ""}">V</i><span>Volta<small>CAMEROUN</small></span></a>'


def entete(actif=None, panier=0):
    pills = "".join(f'<a href="#" class="pill{" on" if r == actif else ""}">{r}</a>' for r in RAYONS)
    return f'''<div class="top"><div class="box"><span>Livraison à Douala, Yaoundé et dans 10 villes du Cameroun</span>
<nav><a href="#">{ico(COLIS, 14)} Suivre ma commande</a><a href="#">Centre d'aide</a><a href="#"><b>WhatsApp : 6XX XX XX XX</b></a></nav></div></div>
<header class="ent"><div class="box">{logo()}
<div class="rech"><span class="q">Que cherchez-vous ? Un produit, une marque…</span><span class="mic">{ico(MICRO, 19)}</span><button>{ico(RECH, 17, 2.2)}Rechercher</button></div>
<a href="#" class="cpt">{ico(COMPTE, 24)}<span><small>Bonjour</small><b>Mon compte</b></span>{ico(CHEV_B, 16)}</a>
<a href="#" class="icb" aria-label="Favoris">{ico(COEUR, 23)}</a>
<a href="#" class="icb" aria-label="Panier">{ico(PANIER, 24)}<span class="nb">{panier}</span></a></div></header>
<nav class="ray"><div class="box"><button class="cat-btn">{ico(MENU, 19, 2.2)}Tout le catalogue</button>{pills}</div></nav>
<div class="promo">{ico(CADEAU, 14)} Livraison offerte dès 50{NB}000 FCFA d'achat · Paiement à la livraison ou par Mobile Money · <a href="#">J'en profite</a></div>'''


def garanties():
    g = [(CAMION, "Livraison en 48 h", "À Douala et Yaoundé"), (BOUCLIER, "Paiement à la livraison", "Ou Orange Money, MTN MoMo"),
         (RETOUR, "Retour sous 10 jours", "Échange ou remboursement"), (BULLE, "Service client", "WhatsApp, 7 jours sur 7")]
    return '<section class="gar"><div class="box">' + "".join(f'<div class="g"><i>{ico(a, 22)}</i><span><b>{b}</b><small>{c}</small></span></div>' for a, b, c in g) + '</div></section>'


def pied():
    return f'''<footer class="pied"><div class="box">
<div>{logo().replace('color:var(--nuit)', '')}<p style="margin-top:12px;max-width:300px;line-height:1.6">Électroménager, téléphones, électronique, maison, mode et beauté. Livrés chez vous, payés à la livraison.</p>
<div class="paie"><span class="om">Orange Money</span><span class="mtn">MTN MoMo</span><span>Espèces</span><span>Carte bancaire</span></div></div>
<div><h4>Acheter sur Volta</h4><a href="#">Comment commander</a><a href="#">Politique de prépaiement</a><a href="#">Livraison et frais</a><a href="#">Plan du site</a></div>
<div><h4>Service client</h4><a href="#">Suivre ma commande</a><a href="#">Retours et remboursements</a><a href="#">Questions fréquentes</a><a href="#">Nous contacter</a></div>
<div><h4>Nous joindre</h4><a href="#">{ico(BULLE, 14)} WhatsApp : 6XX XX XX XX</a><a href="#">{ico(TEL, 14)} Appels : 6XX XX XX XX</a><a href="#">{ico(HORLOGE, 14)} Lun – Sam, 8 h – 19 h</a><a href="#">Facebook · Instagram · TikTok</a></div>
</div><div class="bas">© 2026 Volta Cameroun · Conditions générales de vente · Confidentialité</div></footer>'''


def wa():
    return f'<a href="#" class="wa" aria-label="Discuter sur WhatsApp">{ico(BULLE, 28, 2)}</a>'


def racine(contenu, largeur=None):
    taille = f"width:{largeur}px" if largeur else "width:100%"
    return f'<div class="v" style="{taille}">{contenu}</div>'


# ─── Écrans ─────────────────────────────────────────────────────
def accueil():
    bulles = "".join(f'<a href="#" style="display:flex;flex-direction:column;align-items:center;gap:8px;width:84px;text-align:center;font-size:12.5px;font-weight:600">'
                     f'<span style="width:76px;height:76px;border-radius:999px;background:#fff;border:2px solid var(--filet);display:flex;align-items:center;justify-content:center"><img src="{img(i)}" alt="" style="width:52px;height:52px"></span>{n}</a>'
                     for i, n in CATEGORIES)
    marques = "".join(f'<a href="#" style="height:64px;border-radius:12px;background:#fff;border:1px solid var(--filet);display:flex;align-items:center;justify-content:center;font-size:19px;font-weight:800;letter-spacing:-.02em;color:#334155">{m}</a>' for m in MARQUES)
    deals = "".join(carte(c) for c in ["frigo", "a15", "tv", "micro", "casque"])
    tel = "".join(carte(c) for c in ["iphone", "a15", "spark", "hot", "montre"])
    maison = "".join(carte(c, fav=(c == "ventilo")) for c in ["lave", "cuisiniere", "mixeur", "ventilo", "chaise"])
    beaute = "".join(carte(c) for c in ["parfum", "creme", "basket", "sac", "canape"])
    return racine(f'''{entete(panier=2)}
<main class="box" style="padding-bottom:8px">
<section style="display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:16px;margin-top:20px">
<div style="position:relative;height:340px;border-radius:18px;overflow:hidden;background:linear-gradient(120deg,#0A1F44 0%,#1E3A8A 55%,#2563EB 100%);color:#fff;display:flex;align-items:center;padding:0 56px">
<div style="position:absolute;width:420px;height:420px;border-radius:999px;background:rgba(249,115,22,.22);right:-60px;top:-120px"></div>
<div style="position:relative;max-width:400px;display:flex;flex-direction:column;gap:16px">
<span class="tag" style="background:var(--orange);color:var(--nuit);align-self:flex-start">Fête de fin d'année · jusqu'à -30 %</span>
<h1 style="font-size:44px;line-height:1.05;font-weight:800;letter-spacing:-.04em">Équipez votre maison sans vous ruiner.</h1>
<p style="font-size:16px;color:#CBD5E1">Réfrigérateurs, cuisinières, machines à laver : payez à la livraison, en une ou plusieurs fois.</p>
<a href="#" class="btn btn-o" style="align-self:flex-start">Je découvre {ico(FLECHE, 17, 2.2)}</a></div>
<img class="flotte" src="{img("refrigerateur")}" alt="" style="position:absolute;right:250px;bottom:10px;width:210px">
<img class="flotte2" src="{img("machine-a-laver")}" alt="" style="position:absolute;right:70px;bottom:24px;width:180px">
<img class="flotte3" src="{img("micro-ondes")}" alt="" style="position:absolute;right:150px;top:6px;width:130px">
<span class="fl" style="left:14px">{ico(CHEV_G, 20, 2)}</span><span class="fl" style="right:14px">{ico(CHEV_D, 20, 2)}</span>
<div style="position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;gap:6px"><span style="width:26px;height:7px;border-radius:9px;background:var(--orange)"></span><span style="width:7px;height:7px;border-radius:9px;background:rgba(255,255,255,.5)"></span><span style="width:7px;height:7px;border-radius:9px;background:rgba(255,255,255,.5)"></span><span style="width:7px;height:7px;border-radius:9px;background:rgba(255,255,255,.5)"></span></div></div>
<div style="display:grid;grid-template-rows:1fr 1fr;gap:16px">
<a href="#" style="position:relative;border-radius:18px;background:#FFEDD5;padding:20px;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between">
<span><b style="display:block;font-size:20px;font-weight:800;letter-spacing:-.03em;color:var(--nuit)">Smartphones</b><span style="color:#9A3412;font-weight:700">dès 72{NB}000 FCFA</span></span>
<span style="font-weight:800;color:var(--nuit);display:flex;align-items:center;gap:4px">Voir {ico(FLECHE, 15, 2.2)}</span>
<img src="{img("spark-20")}" alt="" style="position:absolute;right:-8px;bottom:-14px;width:130px"></a>
<a href="#" style="position:relative;border-radius:18px;background:var(--pale);padding:20px;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between">
<span><b style="display:block;font-size:20px;font-weight:800;letter-spacing:-.03em;color:var(--nuit)">Payez en 3 fois</b><span style="color:var(--bleu2);font-weight:700">sans frais dès 50{NB}000 FCFA</span></span>
<span style="font-weight:800;color:var(--nuit);display:flex;align-items:center;gap:4px">Comment ça marche {ico(FLECHE, 15, 2.2)}</span>
<img src="{img("tv-43-crystal")}" alt="" style="position:absolute;right:-16px;bottom:-12px;width:130px"></a>
</div></section>
<section class="pan sec" style="display:flex;justify-content:space-between;gap:6px;padding:18px 16px">{bulles}</section>
<section class="sec"><div class="sec-t"><h2 style="display:flex;align-items:center;gap:12px">Super deals <span class="tag" style="background:#FEE2E2;color:#B91C1C">{ico(HORLOGE, 14, 2)} Fin dans 05 h 42 min</span></h2><a href="#">Voir tout {ico(CHEV_D, 16, 2.2)}</a></div>
<div style="position:relative"><div class="rang">{deals}</div><span class="fl" style="right:-18px">{ico(CHEV_D, 20, 2)}</span></div></section>
<section class="sec"><div class="sec-t"><h2>Téléphones et objets connectés</h2><a href="#">Voir tout {ico(CHEV_D, 16, 2.2)}</a></div><div class="rang">{tel}</div></section>
<section class="sec" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
<a href="#" style="position:relative;height:170px;border-radius:18px;background:linear-gradient(110deg,#F97316,#FB923C);padding:28px;overflow:hidden;color:var(--nuit)">
<b style="display:block;font-size:26px;font-weight:800;letter-spacing:-.03em;max-width:260px;line-height:1.1">Tout pour la cuisine</b><span style="display:block;margin-top:8px;font-weight:600">Cuisinières, blenders, micro-ondes</span>
<span class="btn btn-l" style="height:38px;margin-top:16px;padding:0 16px">Découvrir</span>
<img src="{img("cuisiniere")}" alt="" style="position:absolute;right:120px;bottom:-30px;width:160px"><img src="{img("mixeur")}" alt="" style="position:absolute;right:10px;bottom:-14px;width:130px"></a>
<a href="#" style="position:relative;height:170px;border-radius:18px;background:linear-gradient(110deg,#0A1F44,#1E3A8A);padding:28px;overflow:hidden;color:#fff">
<b style="display:block;font-size:26px;font-weight:800;letter-spacing:-.03em;max-width:260px;line-height:1.1">Le son et l'image</b><span style="display:block;margin-top:8px;color:#CBD5E1;font-weight:600">TV 4K, enceintes, casques</span>
<span class="btn btn-o" style="height:38px;margin-top:16px;padding:0 16px">Découvrir</span>
<img src="{img("tv-43-crystal")}" alt="" style="position:absolute;right:110px;bottom:-20px;width:180px"><img src="{img("flip-6")}" alt="" style="position:absolute;right:10px;bottom:-10px;width:120px"></a></section>
<section class="sec"><div class="sec-t"><h2>Maison et électroménager</h2><a href="#">Voir tout {ico(CHEV_D, 16, 2.2)}</a></div><div class="rang">{maison}</div></section>
<section class="sec"><div class="sec-t"><h2>Nos marques</h2><a href="#">Toutes les marques {ico(CHEV_D, 16, 2.2)}</a></div><div style="display:grid;grid-template-columns:repeat(8,1fr);gap:12px">{marques}</div></section>
<section class="sec"><div class="sec-t"><h2>Beauté, mode et maison</h2><a href="#">Voir tout {ico(CHEV_D, 16, 2.2)}</a></div><div class="rang">{beaute}</div></section>
</main>{garanties()}{pied()}{wa()}''')


def categorie():
    def bloc(titre, items, ouvert=True):
        lignes = "".join(f'<label style="display:flex;align-items:center;gap:10px;padding:5px 0;font-size:13.5px"><span class="chk{" on" if on else ""}">{ico(COCHE, 11, 3) if on else ""}</span>{a}<span style="margin-left:auto;color:#94A3B8;font-size:12px">{n}</span></label>' for a, n, on in items)
        return f'<div style="padding:16px 0;border-top:1px solid var(--filet)"><div style="display:flex;justify-content:space-between;font-weight:800;margin-bottom:8px">{titre}{ico(CHEV_B, 16, 2)}</div>{lignes}</div>'
    filtres = (bloc("Marque", [("Samsung", 42, True), ("Tecno", 38, True), ("Infinix", 31, False), ("Apple", 18, False), ("Xiaomi", 24, False), ("itel", 15, False)])
               + bloc("Mémoire", [("64 Go", 22, False), ("128 Go", 61, True), ("256 Go", 27, False)])
               + bloc("État", [("Neuf", 128, False), ("Reconditionné", 34, False), ("Occasion", 19, False)])
               + bloc("Disponibilité", [("En stock", 164, False), ("Livrable en 48 h", 140, False)]))
    produits = "".join(carte(c) for c in ["a15", "spark", "hot", "iphone", "a15", "spark", "hot", "iphone"])
    return racine(f'''{entete("Téléphones &amp; tablettes", 2)}
<main class="box" style="padding-bottom:36px">
<div class="fil">Accueil › Téléphones &amp; tablettes › <b>Smartphones Android</b></div>
<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:16px"><div><h1 style="font-size:30px;font-weight:800;letter-spacing:-.035em;color:var(--nuit)">Smartphones Android</h1><p style="color:var(--doux);margin-top:4px">181 produits · Livraison en 48 h à Douala et Yaoundé</p></div>
<div style="display:flex;gap:8px">{"".join(f'<span class="tag" style="background:#fff;border:1px solid var(--filet);color:var(--nuit);padding:7px 12px">{t} {ico(CROIX, 12, 2.4)}</span>' for t in ["Samsung", "Tecno", "128 Go"])}<span class="tag" style="color:var(--bleu);padding:7px 4px">Tout effacer</span></div></div>
<div style="display:grid;grid-template-columns:260px minmax(0,1fr);gap:20px;align-items:start">
<aside class="pan" style="padding:18px">
<div style="font-weight:800;font-size:16px;margin-bottom:14px">Filtrer</div>
<div style="font-weight:800;margin-bottom:12px">Prix (FCFA)</div>
<div style="position:relative;height:6px;border-radius:9px;background:var(--filet);margin:8px 6px 18px"><span style="position:absolute;left:10%;right:35%;top:0;bottom:0;background:var(--bleu);border-radius:9px"></span>
<span style="position:absolute;left:10%;top:50%;width:18px;height:18px;margin:-9px;border-radius:999px;background:#fff;border:3px solid var(--bleu)"></span><span style="position:absolute;right:35%;top:50%;width:18px;height:18px;margin:-9px;border-radius:999px;background:#fff;border:3px solid var(--bleu)"></span></div>
<div style="display:flex;gap:8px;align-items:center;margin-bottom:14px"><div class="champ" style="flex:1"><div style="height:38px;font-size:13px">50{NB}000</div></div>–<div class="champ" style="flex:1"><div style="height:38px;font-size:13px">400{NB}000</div></div></div>
{filtres}</aside>
<div>
<div class="pan" style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;margin-bottom:14px">
<span style="color:var(--doux)">Trier par <b style="color:var(--texte);border:1px solid var(--filet);border-radius:8px;padding:7px 12px;margin-left:6px;display:inline-flex;gap:8px;align-items:center">Meilleures ventes {ico(CHEV_B, 14, 2)}</b></span>
<span style="color:var(--doux)">Afficher <b style="color:var(--texte);border:1px solid var(--filet);border-radius:8px;padding:7px 12px;margin-left:6px;display:inline-flex;gap:8px;align-items:center">40 {ico(CHEV_B, 14, 2)}</b></span></div>
<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px">{produits}</div>
<div style="display:flex;justify-content:center;gap:6px;margin-top:24px">{"".join(f'<span style="width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;{"background:var(--bleu);color:#fff" if p == "1" else "background:#fff;border:1px solid var(--filet)"}">{p}</span>' for p in ["1", "2", "3", "4", "5", "›"])}</div>
</div></div></main>{wa()}''')


def fiche():
    caract = [("Écran", "6,5\" Super AMOLED, 90 Hz"), ("Mémoire", "128 Go, extensible par carte"), ("RAM", "4 Go"), ("Appareil photo", "50 Mpx + 5 Mpx + 2 Mpx"),
              ("Batterie", "5000 mAh, charge rapide 25 W"), ("SIM", "Double SIM, 4G"), ("Garantie", "12 mois, échange en boutique")]
    lignes = "".join(f'<div style="display:grid;grid-template-columns:150px 1fr;padding:9px 0;border-bottom:1px solid var(--filet);font-size:13.5px"><span style="color:var(--doux)">{a}</span><b style="font-weight:600">{b}</b></div>' for a, b in caract)
    vignettes = "".join(f'<span style="width:76px;height:76px;border-radius:12px;background:#F8FAFC;border:2px solid {"var(--bleu)" if i == 0 else "var(--filet)"};display:flex;align-items:center;justify-content:center"><img src="{img("galaxy-a15")}" alt="" style="width:{56 - i * 6}px"></span>' for i in range(4))
    autres = "".join(carte(c) for c in ["spark", "hot", "iphone", "batterie", "casque"])
    return racine(f'''{entete("Téléphones &amp; tablettes", 2)}
<main class="box" style="padding-bottom:36px">
<div class="fil">Accueil › Téléphones &amp; tablettes › Smartphones Android › <b>Samsung Galaxy A15</b></div>
<section class="pan" style="display:grid;grid-template-columns:96px 1fr 1.05fr 300px;gap:24px;padding:24px">
<div style="display:flex;flex-direction:column;gap:10px">{vignettes}</div>
<div style="position:relative;height:430px;border-radius:16px;background:#F8FAFC;display:flex;align-items:center;justify-content:center"><span class="remise" style="font-size:14px">-15%</span><img class="flotte" src="{img("galaxy-a15")}" alt="Samsung Galaxy A15" style="width:300px"></div>
<div style="display:flex;flex-direction:column;gap:12px">
<span class="tag" style="background:#DCFCE7;color:#166534;align-self:flex-start">{ico(COCHE, 13, 2.6)} En stock · livrable demain à Douala</span>
<h1 style="font-size:24px;line-height:1.25;font-weight:800;letter-spacing:-.03em;color:var(--nuit)">Samsung Galaxy A15 – 128 Go, 4 Go RAM, double SIM, bleu nuit</h1>
<div style="display:flex;gap:14px;align-items:center">{note(4.6, 143)}<a href="#" style="color:var(--bleu);font-size:12.5px;font-weight:700">Lire les avis</a><span style="font-size:12.5px;color:var(--doux)">Marque : <b>Samsung</b></span></div>
<div style="display:flex;align-items:baseline;gap:10px;margin-top:4px"><span class="prix" style="font-size:32px">{fcfa(98000)}</span><span class="barre" style="font-size:16px">{fcfa(115000)}</span></div>
<p style="font-size:13px;color:var(--doux)">ou <b style="color:var(--texte)">3 × 32{NB}667 FCFA</b> sans frais avec le paiement échelonné</p>
<div style="margin-top:4px">{lignes}</div></div>
<aside style="border:1px solid var(--filet);border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:14px;align-self:start">
<div style="display:flex;align-items:center;justify-content:space-between"><span style="font-weight:700">Quantité</span>
<span style="display:inline-flex;align-items:center;border:1px solid var(--filet);border-radius:10px"><b style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;color:var(--bleu)">−</b><b style="width:30px;text-align:center">1</b><b style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;color:var(--bleu)">+</b></span></div>
<a href="#" class="btn btn-o">{ico(PANIER, 18, 2.2)} Ajouter au panier</a>
<a href="#" class="btn" style="background:#25D366;color:#fff">{ico(BULLE, 18, 2.2)} Commander sur WhatsApp</a>
<div style="border-top:1px solid var(--filet);padding-top:12px;display:flex;flex-direction:column;gap:12px;font-size:13px">
<div style="display:flex;gap:10px"><span style="color:var(--bleu)">{ico(CAMION, 20)}</span><span><b>Livraison</b><br><span style="color:var(--doux)">Douala : offerte, livrée demain<br>Autres villes : 2 à 4 jours</span></span></div>
<div style="display:flex;gap:10px"><span style="color:var(--bleu)">{ico(BOUCLIER, 20)}</span><span><b>Paiement à la livraison</b><br><span style="color:var(--doux)">Espèces, Orange Money ou MTN MoMo</span></span></div>
<div style="display:flex;gap:10px"><span style="color:var(--bleu)">{ico(RETOUR, 20)}</span><span><b>Retour sous 10 jours</b><br><span style="color:var(--doux)">Échange ou remboursement</span></span></div></div>
</aside></section>
<section class="sec pan" style="padding:0"><div style="display:flex;gap:4px;border-bottom:1px solid var(--filet);padding:0 20px">{"".join(f'<span style="padding:14px 16px;font-weight:700;{"color:var(--bleu);border-bottom:3px solid var(--bleu)" if i == 0 else "color:var(--doux)"}">{t}</span>' for i, t in enumerate(["Description", "Caractéristiques", "Avis clients (143)", "Livraison et retours"]))}</div>
<p style="padding:20px;color:var(--doux);line-height:1.7;max-width:900px">Le Galaxy A15 offre un grand écran Super AMOLED de 6,5 pouces, une batterie de 5000 mAh qui tient toute la journée et un triple appareil photo de 50 Mpx. Livré avec chargeur, câble USB-C et coque de protection offerte.</p></section>
<section class="sec"><div class="sec-t"><h2>Souvent achetés ensemble</h2><a href="#">Voir tout {ico(CHEV_D, 16, 2.2)}</a></div><div class="rang">{autres}</div></section>
</main>{wa()}''')


def ligne_panier(cle, qte):
    il, nom, prix, ancien, *_ = P[cle]
    return f'''<div style="display:grid;grid-template-columns:90px 1fr auto 130px;gap:18px;align-items:center;padding:16px 0;border-bottom:1px solid var(--filet)">
<span style="width:90px;height:90px;border-radius:12px;background:#F8FAFC;display:flex;align-items:center;justify-content:center"><img src="{img(il)}" alt="" style="width:70px"></span>
<div><p style="font-weight:600;font-size:14.5px">{nom}</p><p style="font-size:12.5px;color:var(--vert);font-weight:700;margin-top:4px">En stock · livrable en 48 h</p>
<p style="display:flex;gap:16px;margin-top:8px;font-size:12.5px;font-weight:700;color:var(--doux)"><span>{ico(COEUR, 13)} Mettre de côté</span><span>{ico(CROIX, 13)} Retirer</span></p></div>
<span style="display:inline-flex;align-items:center;border:1px solid var(--filet);border-radius:10px"><b style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;color:var(--bleu)">−</b><b style="width:26px;text-align:center">{qte}</b><b style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;color:var(--bleu)">+</b></span>
<div style="text-align:right"><span class="prix">{fcfa(prix * qte)}</span>{f'<br><span class="barre" style="margin:0">{fcfa(ancien * qte)}</span>' if ancien else ""}</div></div>'''


def recap_lignes(lignes, total, bouton):
    l = "".join(f'<div style="display:flex;justify-content:space-between;padding:7px 0;font-size:13.5px"><span style="color:var(--doux)">{a}</span><b style="font-weight:600;{c}">{b}</b></div>' for a, b, c in lignes)
    return f'''<aside class="pan" style="align-self:start;display:flex;flex-direction:column;gap:12px">
<h2 style="font-size:18px;font-weight:800">Récapitulatif</h2><div>{l}</div>
<div style="display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--filet);padding-top:12px"><b>Total</b><span class="prix" style="font-size:24px">{fcfa(total)}</span></div>
<a href="#" class="btn btn-o" style="width:100%">{bouton} {ico(FLECHE, 17, 2.2)}</a>
<div class="paie" style="margin-top:0;justify-content:center"><span class="om">Orange Money</span><span class="mtn">MTN MoMo</span><span style="border:1px solid var(--filet)">Espèces</span></div></aside>'''


def panier():
    return racine(f'''{entete(panier=3)}
<main class="box" style="padding:24px 40px 40px">
<h1 style="font-size:30px;font-weight:800;letter-spacing:-.035em;color:var(--nuit)">Mon panier <span style="color:var(--doux);font-size:18px;font-weight:600">(3 articles)</span></h1>
<div style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:12px;padding:12px 16px;margin:16px 0;display:flex;align-items:center;gap:12px;color:#9A3412;font-weight:600">{ico(CADEAU, 20)}
Bonne nouvelle : <b style="color:var(--nuit)">&nbsp;la livraison vous est offerte&nbsp;</b> (dès 50{NB}000 FCFA d'achat)<span style="flex:1;height:8px;border-radius:9px;background:#FED7AA;margin-left:12px;position:relative"><span style="position:absolute;inset:0;border-radius:9px;background:var(--vert)"></span></span></div>
<div style="display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px">
<div style="display:flex;flex-direction:column;gap:16px"><section class="pan" style="padding:4px 20px">{ligne_panier("micro", 1)}{ligne_panier("mixeur", 1).replace("border-bottom:1px solid var(--filet)", "", 1) if False else ligne_panier("mixeur", 1)}{ligne_panier("creme", 2).replace("border-bottom:1px solid var(--filet)", "", 1)}</section>
<section class="pan" style="display:flex;gap:12px;align-items:center"><span style="color:var(--bleu)">{ico(CADEAU, 22)}</span><b>Vous avez un code promo ?</b>
<span style="flex:1;height:42px;border:1px solid var(--filet);border-radius:10px;display:flex;align-items:center;padding:0 14px;color:#94A3B8">Saisissez votre code</span><span class="btn btn-b" style="height:42px">Appliquer</span></section></div>
{recap_lignes([("Sous-total (3 articles)", fcfa(93500), ""), ("Économies", "-" + fcfa(16500), "color:var(--vert)"), ("Livraison", "Offerte", "color:var(--vert)")], 93500, "Passer la commande")}
</div></main>
<div style="position:absolute;inset:0;background:rgba(10,31,68,.45)"></div>
<aside style="position:absolute;top:0;right:0;bottom:0;width:400px;background:#fff;box-shadow:-30px 0 60px -30px rgba(0,0,0,.5);display:flex;flex-direction:column">
<div style="display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid var(--filet)"><b style="font-size:17px">Ajouté au panier</b><span class="icb" style="width:36px;height:36px">{ico(CROIX, 20, 2)}</span></div>
<div style="padding:16px 20px;display:flex;gap:10px;align-items:center;background:#DCFCE7;color:#166534;font-weight:700">{ico(COCHE, 18, 2.6)} Le produit a été ajouté à votre panier</div>
<div style="padding:16px 20px;display:flex;gap:14px;align-items:center;border-bottom:1px solid var(--filet)"><span style="width:72px;height:72px;border-radius:12px;background:#F8FAFC;display:flex;align-items:center;justify-content:center"><img src="{img("creme")}" alt="" style="width:56px"></span>
<div style="flex:1"><p style="font-weight:600">Crème hydratante corps 400 ml – karité</p><p style="color:var(--doux);font-size:12.5px;margin-top:4px">Qté : 2</p></div><span class="prix" style="font-size:15px">{fcfa(17000)}</span></div>
<div style="padding:16px 20px"><b style="font-size:14px">Complétez votre commande</b>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px">{carte("parfum").replace("Ajouter au panier", "Ajouter")}{carte("sac").replace("Ajouter au panier", "Ajouter")}</div></div>
<div style="margin-top:auto;padding:18px 20px;border-top:1px solid var(--filet);display:flex;flex-direction:column;gap:10px">
<div style="display:flex;justify-content:space-between"><span>Sous-total</span><b class="prix">{fcfa(93500)}</b></div>
<a href="#" class="btn btn-l">Voir le panier</a><a href="#" class="btn btn-o">Passer la commande {ico(FLECHE, 17, 2.2)}</a></div></aside>''')


def etapes(actif):
    noms = ["Panier", "Livraison", "Paiement", "Confirmation"]
    blocs = []
    for i, n in enumerate(noms):
        fait, cour = i < actif, i == actif
        rond = (f'background:var(--vert);color:#fff' if fait else f'background:var(--bleu);color:#fff' if cour else 'background:#fff;color:var(--doux);border:2px solid var(--filet)')
        blocs.append(f'<span style="display:flex;align-items:center;gap:10px;font-weight:700;color:{"var(--texte)" if fait or cour else "var(--doux)"}"><span style="width:30px;height:30px;border-radius:999px;display:flex;align-items:center;justify-content:center;font-size:13px;{rond}">{ico(COCHE, 15, 3) if fait else i + 1}</span>{n}</span>')
    return '<div class="pan" style="display:flex;align-items:center;gap:16px;padding:16px 24px">' + '<span style="flex:1;height:2px;background:var(--filet)"></span>'.join(blocs) + '</div>'


def commande():
    def option(on, titre, detail, prix, extra=""):
        return (f'<label style="display:flex;gap:14px;align-items:flex-start;padding:14px 16px;border:{"2px solid var(--bleu)" if on else "1px solid var(--filet)"};border-radius:12px;background:{"var(--pale)" if on else "#fff"}">'
                f'<span class="radio{" on" if on else ""}" style="margin-top:2px"></span><span style="flex:1"><b>{titre}</b><br><span style="color:var(--doux);font-size:13px">{detail}</span>{extra}</span><b>{prix}</b></label>')
    prepaiement = (f'<div style="margin-top:10px;padding:10px 12px;border-radius:10px;background:#fff;border:1px dashed var(--bleu);font-size:12.5px;color:var(--doux)">'
                   f'Aucune avance à payer pour cette commande. Au-delà de 150{NB}000 FCFA, un <b style="color:var(--texte)">prépaiement de 20 %</b> par Mobile Money est demandé, le reste se paie à la livraison.</div>')
    return racine(f'''{entete(panier=3)}
<main class="box" style="padding:24px 40px 40px;display:flex;flex-direction:column;gap:18px">
{etapes(1)}
<div style="display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px">
<div style="display:flex;flex-direction:column;gap:16px">
<section class="pan"><h2 style="font-size:18px;font-weight:800;margin-bottom:16px">1. Adresse de livraison</h2>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
<div class="champ"><label>Nom et prénom *</label><div>Jean-Paul Mbarga</div></div>
<div class="champ"><label>Téléphone (WhatsApp) *</label><div>+237 6XX XX XX XX</div></div>
<div class="champ"><label>Ville *</label><div>Douala {ico(CHEV_B, 16, 2)}</div></div>
<div class="champ"><label>Quartier *</label><div>Bonamoussadi {ico(CHEV_B, 16, 2)}</div></div>
<div class="champ" style="grid-column:1/-1"><label>Point de repère</label><div style="color:#94A3B8">Ex. : derrière la pharmacie, portail bleu</div></div></div></section>
<section class="pan"><h2 style="font-size:18px;font-weight:800;margin-bottom:14px">2. Mode de livraison</h2><div style="display:flex;flex-direction:column;gap:10px">
{option(True, "Livraison à domicile – Bonamoussadi", "Demain entre 9 h et 18 h · le livreur vous appelle avant de passer", '<span style="color:var(--vert)">Offerte</span> <span class="barre">' + fcfa(1000) + '</span>')}
{option(False, "Retrait en point relais – Akwa", "Disponible dès demain, 10 h – 19 h", "Gratuit")}</div></section>
<section class="pan"><h2 style="font-size:18px;font-weight:800;margin-bottom:14px">3. Paiement</h2><div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
{option(True, "Paiement à la livraison", "En espèces ou par Mobile Money au livreur", "", prepaiement)}
{option(False, "Orange Money / MTN MoMo", "Payez maintenant, confirmation immédiate", "")}
{option(False, "Paiement en 3 fois", "Dès 50 000 FCFA : 3 × 31 167 FCFA, sans frais", "")}
{option(False, "Carte bancaire", "Visa, Mastercard", "")}</div></section></div>
{recap_lignes([("Sous-total (3 articles)", fcfa(93500), ""), ("Livraison – Bonamoussadi", "Offerte", "color:var(--vert)"), ("Économies", "-" + fcfa(16500), "color:var(--vert)")], 93500, "Confirmer la commande")}
</div></main>{wa()}''')


def suivi():
    jalons = [("Commande confirmée", "Lun. 21 déc. · 14 h 12", True), ("Préparée en entrepôt", "Lun. 21 déc. · 17 h 40", True),
              ("En cours de livraison", "Aujourd'hui · le livreur Paul vous appellera", True), ("Livrée", "Prévue aujourd'hui avant 18 h", False)]
    tl = ""
    for i, (a, b, fait) in enumerate(jalons):
        cour = fait and not jalons[i + 1][2] if i + 1 < len(jalons) else False
        tl += (f'<div style="display:flex;gap:16px;position:relative;padding-bottom:{0 if i == 3 else 26}px">'
               + (f'<span style="position:absolute;left:15px;top:32px;bottom:0;width:2px;background:{"var(--vert)" if jalons[i + 1][2] else "var(--filet)"}"></span>' if i < 3 else "")
               + f'<span style="width:32px;height:32px;border-radius:999px;flex-shrink:0;display:flex;align-items:center;justify-content:center;{"background:var(--orange);color:var(--nuit)" if cour else "background:var(--vert);color:#fff" if fait else "background:#fff;border:2px solid var(--filet);color:var(--doux)"}">'
               + (ico(CAMION, 16, 2.2) if cour else ico(COCHE, 15, 3) if fait else ico(COLIS, 15, 2)) + '</span>'
               + f'<span><b style="font-size:15px">{a}</b><br><span style="color:var(--doux);font-size:13px">{b}</span></span></div>')
    articles = "".join(f'<div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid var(--filet)"><span style="width:54px;height:54px;border-radius:10px;background:#F8FAFC;display:flex;align-items:center;justify-content:center"><img src="{img(P[c][0])}" alt="" style="width:42px"></span><span style="flex:1;font-size:13px;font-weight:600">{P[c][1]}</span><b style="font-size:13px">× {q}</b></div>' for c, q in [("micro", 1), ("mixeur", 1), ("creme", 2)])
    return racine(f'''{entete(panier=0)}
<main class="box" style="padding:24px 40px 40px">
<div class="fil" style="padding-top:0">Accueil › Mon compte › Mes commandes › <b>Commande VL-24817</b></div>
<div style="display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:20px">
<section class="pan" style="padding:24px">
<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:22px"><div><h1 style="font-size:26px;font-weight:800;letter-spacing:-.03em;color:var(--nuit)">Commande VL-24817</h1><p style="color:var(--doux);margin-top:4px">Passée le 21 décembre 2026 · 3 articles · {fcfa(93500)}</p></div>
<span class="tag" style="background:#FFEDD5;color:#9A3412;font-size:13px;padding:6px 12px">{ico(CAMION, 14, 2.2)} En cours de livraison</span></div>
{tl}
<div style="margin-top:24px;padding:14px 16px;border-radius:12px;background:var(--pale);display:flex;align-items:center;gap:14px"><span style="width:44px;height:44px;border-radius:999px;background:var(--bleu);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800">P</span>
<span style="flex:1"><b>Paul, votre livreur</b><br><span style="color:var(--doux);font-size:13px">Arrivée estimée entre 15 h et 16 h</span></span><a href="#" class="btn btn-b" style="height:40px">{ico(TEL, 16, 2)} Appeler</a><a href="#" class="btn" style="height:40px;background:#25D366;color:#fff">{ico(BULLE, 16, 2)} WhatsApp</a></div></section>
<aside style="display:flex;flex-direction:column;gap:16px"><section class="pan"><h2 style="font-size:16px;font-weight:800;margin-bottom:6px">Articles</h2>{articles}</section>
<section class="pan" style="font-size:13.5px;display:flex;flex-direction:column;gap:8px"><h2 style="font-size:16px;font-weight:800">Livraison et paiement</h2>
<span style="color:var(--doux)">Bonamoussadi, Douala · derrière la pharmacie, portail bleu</span><span style="color:var(--doux)">Paiement à la livraison · {fcfa(93500)}</span>
<a href="#" style="color:var(--bleu);font-weight:700;margin-top:6px">Besoin d'aide avec cette commande ?</a></section></aside></div></main>{wa()}''')


# ─── Téléphone ──────────────────────────────────────────────────
def entete_mobile():
    pills = "".join(f'<a href="#" style="flex-shrink:0;color:#fff;font-weight:600;font-size:13px;padding:7px 12px;border-radius:999px;{"background:rgba(255,255,255,.16)" if i == 0 else ""}">{r}</a>' for i, r in enumerate(RAYONS[:5]))
    return f'''<div style="background:var(--nuit);color:#CBD5E1;font-size:11.5px;text-align:center;padding:7px 0">Livraison offerte dès 50{NB}000 FCFA · Paiement à la livraison</div>
<header style="background:#fff;padding:12px 16px 12px;display:flex;flex-direction:column;gap:12px">
<div style="display:flex;align-items:center;gap:6px"><span class="icb" style="width:40px;height:40px">{ico(MENU, 24, 2)}</span>{logo(True)}<span style="flex:1"></span>
<span class="icb" style="width:42px;height:42px">{ico(COMPTE, 23)}</span><span class="icb" style="width:42px;height:42px">{ico(PANIER, 23)}<span class="nb">2</span></span></div>
<div class="rech" style="height:44px"><span class="q" style="font-size:13.5px">Que cherchez-vous ?</span><span class="mic">{ico(MICRO, 18)}</span><button style="padding:0 14px">{ico(RECH, 18, 2.2)}</button></div></header>
<nav style="background:var(--bleu);display:flex;gap:4px;padding:8px 12px;overflow:hidden">{pills}</nav>'''


def nav_bas(actif):
    items = [(MAISON, "Accueil"), (GRILLE, "Catalogue"), (COEUR, "Favoris"), (PANIER, "Panier"), (COMPTE, "Compte")]
    return ('<nav style="position:absolute;left:0;right:0;bottom:0;height:66px;background:#fff;border-top:1px solid var(--filet);display:flex;justify-content:space-around;align-items:center;z-index:6">'
            + "".join(f'<a href="#" style="display:flex;flex-direction:column;align-items:center;gap:3px;font-size:11px;font-weight:700;color:{"var(--bleu)" if n == actif else "var(--doux)"}">{ico(i, 22, 2 if n == actif else 1.8)}{n}</a>' for i, n in items)
            + '</nav>')


def mobile():
    bulles = "".join(f'<a href="#" style="display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;font-size:11px;font-weight:600;line-height:1.2">'
                     f'<span style="width:62px;height:62px;border-radius:999px;background:#fff;border:2px solid var(--filet);display:flex;align-items:center;justify-content:center"><img src="{img(i)}" alt="" style="width:42px;height:42px"></span>{n}</a>'
                     for i, n in CATEGORIES[:8])
    deals = "".join(carte(c) for c in ["frigo", "a15", "micro"])
    grille = "".join(carte(c) for c in ["mixeur", "spark", "parfum", "ventilo"])
    return racine(f'''{entete_mobile()}
<main style="padding:14px 14px 96px;display:flex;flex-direction:column;gap:18px">
<div style="position:relative;height:200px;border-radius:16px;overflow:hidden;background:linear-gradient(120deg,#0A1F44,#2563EB);color:#fff;padding:20px">
<span class="tag" style="background:var(--orange);color:var(--nuit)">Jusqu'à -30 %</span>
<h1 style="font-size:24px;line-height:1.1;font-weight:800;letter-spacing:-.035em;margin-top:10px;max-width:190px">Équipez votre maison sans vous ruiner.</h1>
<a href="#" class="btn btn-o" style="height:38px;padding:0 14px;margin-top:14px;font-size:13px">Je découvre</a>
<img class="flotte" src="{img("refrigerateur")}" alt="" style="position:absolute;right:-6px;bottom:-4px;width:140px">
<div style="position:absolute;bottom:10px;left:20px;display:flex;gap:5px"><span style="width:20px;height:6px;border-radius:9px;background:var(--orange)"></span><span style="width:6px;height:6px;border-radius:9px;background:rgba(255,255,255,.5)"></span><span style="width:6px;height:6px;border-radius:9px;background:rgba(255,255,255,.5)"></span></div></div>
<section class="pan" style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px 6px;padding:16px 10px">{bulles}</section>
<section><div class="sec-t" style="margin-bottom:10px"><h2 style="font-size:18px">Super deals</h2><a href="#" style="font-size:13px">Voir tout {ico(CHEV_D, 14, 2.2)}</a></div>
<div style="display:grid;grid-template-columns:repeat(3,170px);gap:10px;overflow:hidden">{deals}</div></section>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
<a href="#" style="border-radius:14px;background:#FFEDD5;padding:14px;font-weight:800;color:var(--nuit);position:relative;height:96px;overflow:hidden">Smartphones<br><span style="color:#9A3412;font-size:12px">dès 72{NB}000 FCFA</span><img src="{img("spark-20")}" alt="" style="position:absolute;right:-10px;bottom:-12px;width:76px"></a>
<a href="#" style="border-radius:14px;background:var(--pale);padding:14px;font-weight:800;color:var(--nuit);position:relative;height:96px;overflow:hidden">Payez en 3 fois<br><span style="color:var(--bleu2);font-size:12px">sans frais</span><img src="{img("tv-43-crystal")}" alt="" style="position:absolute;right:-14px;bottom:-10px;width:80px"></a></div>
<section><div class="sec-t" style="margin-bottom:10px"><h2 style="font-size:18px">Pour vous</h2><a href="#" style="font-size:13px">Voir tout {ico(CHEV_D, 14, 2.2)}</a></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">{grille}</div></section>
<section class="pan" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:14px;font-size:12px">
{"".join(f'<div style="display:flex;gap:8px;align-items:center"><span style="color:var(--orange)">{ico(a, 20)}</span><span><b style="font-size:12.5px">{b}</b><br><span style="color:var(--doux)">{c}</span></span></div>' for a, b, c in [(CAMION, "Livraison 48 h", "Douala, Yaoundé"), (BOUCLIER, "Payez à la livraison", "ou Mobile Money"), (RETOUR, "Retour 10 jours", "Simple et rapide"), (BULLE, "WhatsApp", "7 jours sur 7")])}</section>
</main>{wa().replace('bottom:24px', 'bottom:84px').replace('right:24px', 'right:16px')}{nav_bas("Accueil")}''', 390)


def menu_mobile():
    sous = ["Réfrigérateurs et congélateurs", "Cuisinières et plaques", "Machines à laver", "Micro-ondes et fours", "Blenders et robots", "Ventilateurs et climatiseurs", "Fers à repasser"]
    lignes = ""
    for i, r in enumerate(["Super deals", "Nouveautés"] + RAYONS):
        ouvert = r == "Électroménager"
        texte = f'<span style="color:var(--orange)">{r}</span>' if i < 2 else r
        lignes += (f'<a href="#" style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;font-weight:{"800" if ouvert else "600"};border-bottom:1px solid var(--filet);{"color:var(--bleu);background:var(--pale)" if ouvert else ""}">'
                   f'{texte}{ico(CHEV_B if ouvert else CHEV_D, 18, 2)}</a>')
        if ouvert:
            lignes += '<div style="background:#F8FAFC;padding:6px 0;border-bottom:1px solid var(--filet)">' + "".join(f'<a href="#" style="display:block;padding:10px 18px 10px 34px;font-size:13.5px;color:var(--doux)">{s}</a>' for s in sous) + f'<a href="#" style="display:block;padding:10px 18px 10px 34px;font-size:13.5px;font-weight:800;color:var(--bleu)">Tout l\'électroménager →</a></div>'
    return racine(f'''{entete_mobile()}<div style="height:640px"></div>
<div style="position:absolute;inset:0;background:rgba(10,31,68,.5);z-index:7"></div>
<aside style="position:absolute;top:0;left:0;bottom:0;width:330px;background:#fff;z-index:8;display:flex;flex-direction:column">
<div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:var(--nuit);color:#fff"><span style="display:flex;gap:10px;align-items:center">{ico(COMPTE, 24)}<span><small style="display:block;color:#94A3B8;font-size:11.5px">Bonjour</small><b>Se connecter</b></span></span>{ico(CROIX, 22, 2)}</div>
<div style="padding:12px 18px 6px;font-size:12px;font-weight:800;letter-spacing:.08em;color:var(--doux)">CATALOGUE</div>
<div style="overflow:hidden;flex:1">{lignes}</div>
<div style="padding:14px 18px;border-top:1px solid var(--filet);display:flex;flex-direction:column;gap:10px;font-weight:700;font-size:13.5px"><a href="#" style="display:flex;gap:10px;align-items:center">{ico(COLIS, 18)} Suivre ma commande</a><a href="#" style="display:flex;gap:10px;align-items:center;color:#16A34A">{ico(BULLE, 18)} Discuter sur WhatsApp</a></div></aside>''', 390)


def page_dc(titre, corps, w, h):
    return f'''<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{titre}</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
{CSS}
</helmet>
{corps}
</x-dc>
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":{w},"height":{h}}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
'''


# (fichier, titre, fonction, largeur, hauteur, x, y, fluide)
ECRANS = [
    ("Main.dc.html", "1 · Accueil", accueil, 1280, 3240, 0, 0, True),
    ("Mobile.dc.html", "2 · Accueil sur téléphone", mobile, 390, 2140, 1360, 0, False),
    ("Menu.dc.html", "3 · Menu catalogue (téléphone)", menu_mobile, 390, 844, 1830, 0, False),
    ("Categorie.dc.html", "4 · Liste d'une catégorie, avec filtres", categorie, 1280, 1240, 0, 3440, True),
    ("Produit.dc.html", "5 · Fiche produit", fiche, 1280, 1500, 1360, 3440, True),
    ("Panier.dc.html", "6 · Panier, avec le volet « Ajouté au panier »", panier, 1280, 900, 0, 5180, True),
    ("Commande.dc.html", "7 · Commande : livraison et paiement", commande, 1280, 1290, 1360, 5180, True),
    ("Suivi.dc.html", "8 · Suivi de commande", suivi, 1280, 800, 0, 6680, True),
]
boards, order = {}, []
for fichier, titre, fn, w, h, x, y, fluide in ECRANS:
    e = {"x": x, "y": y, "w": w, "h": h, "title": titre}
    if fluide:
        e["expand"] = "fill"
    boards[fichier] = e
    order.append(fichier)
    with open(os.path.join(RACINE, "project", fichier), "w", encoding="utf-8", newline="\n") as f:
        f.write(page_dc(titre, fn(), w, h))

notes = {
    "titre": {"x": 0, "y": -420, "text": "Volta — la nouvelle boutique", "kind": "title1", "maxW": 2600},
    "lire": {"x": -760, "y": 0, "w": 640, "size": "l", "fill": "blue",
             "text": "Comment lire cette planche\n\nBoutique généraliste : téléphones, électronique, électroménager, maison, mode et beauté, avec un seul vendeur (Volta).\n\nLe parcours complet : accueil → catégorie → fiche produit → panier → commande → suivi.\n\nCe qui rassure le client : paiement à la livraison, Mobile Money, prépaiement seulement pour les grosses commandes, retour sous 10 jours, WhatsApp toujours visible.\n\nLes couleurs reprennent la palette 1 (bleu et orange) et peuvent changer."},
}
canvas = {"v": 3, "createdOnFiles": {"v": 1, "at": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")},
          "title": "Volta — la nouvelle boutique", "launch": {"view": "canvas"}, "pages": [],
          "boards": boards, "order": order, "notes": notes, "designSystems": []}
with open(os.path.join(RACINE, "project", "canvas.json"), "w", encoding="utf-8", newline="\n") as f:
    json.dump(canvas, f, ensure_ascii=False, indent=1)

MODE["blob"] = False
# ─── Version d'aperçu / impression : tous les écrans à la suite ──
blocs = "".join(f'<section class="feuille"><h2 class="tt">{titre}</h2><div class="cadre" style="width:{w}px">{fn()}</div></section>' for _, titre, fn, w, h, *_ in ECRANS)
apercu = f'''<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Volta — la nouvelle boutique</title>{CSS}
<style>body{{background:#E2E8F0;font-family:'Plus Jakarta Sans',system-ui,sans-serif;padding:40px}}.feuille{{margin:0 auto 60px;width:max-content}}.tt{{font-size:30px;font-weight:800;color:#0F172A;margin:0 0 16px}}
.cadre{{border-radius:18px;overflow:hidden;box-shadow:0 30px 60px -30px rgba(15,23,42,.4);background:#fff}}
@page{{size:1400px 3420px;margin:0}}@media print{{*{{animation:none!important;transition:none!important}}body{{padding:0;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}}.feuille{{break-after:page;margin:0;padding:30px}}}}</style></head><body>{blocs}</body></html>'''
with open(os.path.join(RACINE, "pdf", "volta-boutique.html"), "w", encoding="utf-8", newline="\n") as f:
    f.write(apercu)
print(len(boards), "écrans ;", sum(os.path.getsize(os.path.join(RACINE, "project", p)) for p in boards) // 1024, "Ko")
