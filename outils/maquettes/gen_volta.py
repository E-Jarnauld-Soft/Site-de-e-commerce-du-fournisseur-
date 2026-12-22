"""Planche client « Volta — choix des couleurs » : thème 3 × 4 palettes × 3 écrans.
Usage : python gen_volta.py <racine_planche> <dossier_illus>
Écrit <racine>/project/*.dc.html + canvas.json, et <racine>/pdf/volta-couleurs.html (pour le PDF)."""
import json, os, sys
from datetime import datetime, timezone

RACINE, ILLUS = sys.argv[1], sys.argv[2]
os.makedirs(os.path.join(RACINE, "project"), exist_ok=True)
os.makedirs(os.path.join(RACINE, "pdf"), exist_ok=True)
NB = "\u00a0"

BLOBS = {  # palette -> produit -> url téléversée
    "tech": dict(macbook="5f88511bf6c1fd92952cd198d7d8d939", flip="5221e9017573bde5e8cf81cc3c01363d", iphone="7b3ca832555fabd4db40e1bd90b315d0", casque="c62e6b971a0d265660ecf37f65409acb", montre="3015cf9601bc3bad924cce52dc729ac4"),
    "neon": dict(macbook="273f999019ee2163e2f6a087bda22620", flip="f83ffc687f316ac19b538f799b6ba8fd", iphone="97c86d7436eed338e3bb45a073dc24d8", casque="d3a846fba9240256acd0e09ccc2038e9", montre="24b61f83486c71716c31ac087d82ca79"),
    "minimal": dict(macbook="afe53422eb97328fb4bcf276a35366ae", flip="e3c10ae99825e7a8c61153fac87bc0fa", iphone="50f721c0b3feab317a8c5e9455921d8a", casque="af448eb00f0f50f7880fbd44f2f45111", montre="89cde6157bea94538c52bb5149c8cf2f"),
    "violet": dict(macbook="e0994f933b07ef87a69915b3f974d06f", flip="4c8a0b0b9e60e88a5797ac94e5652782", iphone="7ecca64bbc9d27e5ba6306dfafee3b5d", casque="e4fe25d9c385af15122daea8ebdc58ee", montre="a5cf30704fa21f9ee351a7f936a801c1"),
}
FICHIERS = dict(macbook="macbook-air-m1", flip="flip-6", iphone="iphone-13", casque="wh-ch520", montre="galaxy-watch6")

PALETTES = [
    dict(cle="tech", num=1, nom="Tech bleu électrique", pour="Confiance, polyvalent, grand public", fichier="Tech",
         nuancier=["#0A1F44", "#2563EB", "#F97316", "#F1F5F9", "#0F172A"],
         bg="#F1F5F9", surface="#FFFFFF", s2="#E3EBF8", filet="#DCE3EC", texte="#0F172A", doux="#475569",
         accent="#2563EB", sur_accent="#FFFFFF", marque="#2563EB", sur_marque="#FFFFFF", prix="#2563EB",
         cta="#F97316", sur_cta="#FFFFFF", voile="rgba(37,99,235,.12)", barre="#0A1F44", sur_barre="#F1F5F9",
         boite="#FFFFFF", toast="#0F172A", sur_toast="#F1F5F9", fav_fond="rgba(15,23,42,.06)", ombre=".45"),
    dict(cle="neon", num=2, nom="Dark mode néon", pour="Gaming, audio, accessoires high-tech", fichier="Neon",
         nuancier=["#0B0F14", "#1A2230", "#22D3EE", "#A3E635", "#E5E7EB"],
         bg="#0B0F14", surface="#1A2230", s2="#121923", filet="#2A3444", texte="#E5E7EB", doux="#9CA3AF",
         accent="#22D3EE", sur_accent="#0B0F14", marque="#22D3EE", sur_marque="#0B0F14", prix="#22D3EE",
         cta="#A3E635", sur_cta="#0B0F14", voile="rgba(34,211,238,.14)", barre="#22D3EE", sur_barre="#0B0F14",
         boite="#232D3D", toast="#E5E7EB", sur_toast="#0B0F14", fav_fond="rgba(255,255,255,.08)", ombre=".8"),
    dict(cle="minimal", num=3, nom="Minimal blanc premium", pour="Smartphones, laptops haut de gamme", fichier="Minimal",
         nuancier=["#FFFFFF", "#F5F5F7", "#1D1D1F", "#0071E3", "#86868B"],
         bg="#F5F5F7", surface="#FFFFFF", s2="#EBEBEF", filet="#E3E3E8", texte="#1D1D1F", doux="#6E6E73",
         accent="#0071E3", sur_accent="#FFFFFF", marque="#1D1D1F", sur_marque="#FFFFFF", prix="#1D1D1F",
         cta="#0071E3", sur_cta="#FFFFFF", voile="rgba(0,113,227,.10)", barre="#1D1D1F", sur_barre="#F5F5F7",
         boite="#FFFFFF", toast="#1D1D1F", sur_toast="#F5F5F7", fav_fond="rgba(29,29,31,.06)", ombre=".35"),
    dict(cle="violet", num=4, nom="Violet futuriste", pour="Innovation, objets connectés, jeune", fichier="Violet",
         nuancier=["#1E1B4B", "#6D28D9", "#A78BFA", "#FACC15", "#F5F3FF"],
         bg="#F5F3FF", surface="#FFFFFF", s2="#EDE9FE", filet="#DDD6FE", texte="#1E1B4B", doux="#5B5785",
         accent="#6D28D9", sur_accent="#FFFFFF", marque="#6D28D9", sur_marque="#FFFFFF", prix="#6D28D9",
         cta="#FACC15", sur_cta="#1E1B4B", voile="rgba(109,40,217,.10)", barre="#1E1B4B", sur_barre="#F5F3FF",
         boite="#FFFFFF", toast="#1E1B4B", sur_toast="#F5F3FF", fav_fond="rgba(30,27,75,.06)", ombre=".45"),
]

def ico(trace, taille=20, epaisseur=1.8, remplir="none"):
    return (f'<svg width="{taille}" height="{taille}" viewBox="0 0 24 24" fill="{remplir}" stroke="currentColor" stroke-width="{epaisseur}" '
            f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{trace}</svg>')

RECH = '<circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path>'
COMPTE = '<circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 4-6 8-6s8 2 8 6"></path>'
COEUR = '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"></path>'
PANIER = '<circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M3 4h2l2.4 11h11l2-8H6.2"></path>'
CAMION = '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"></path><circle cx="7" cy="18" r="2"></circle><circle cx="17" cy="18" r="2"></circle>'
BOUCLIER = '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"></path><path d="m9 12 2 2 4-4"></path>'
RETOUR = '<path d="M4 12a8 8 0 0 1 14-5.3L20 9M20 4v5h-5M20 12a8 8 0 0 1-14 5.3L4 15M4 20v-5h5"></path>'
FLECHE = '<path d="M5 12h14M13 6l6 6-6 6"></path>'
CHEVRON = '<path d="m6 9 6 6 6-6"></path>'
COCHE = '<path d="m5 12 5 5 9-10"></path>'
CROIX = '<path d="M6 6l12 12M18 6 6 18"></path>'

RAYONS = ["Smartphones", "Ordinateurs", "Tablettes", "Audio", "Montres connectées", "TV &amp; Image", "Gaming", "Accessoires"]
ANNONCES = ["Paiement Mobile Money accepté", "Livraison à Douala et Yaoundé", "Nouveautés chaque semaine", "Retours simples"]
VENTES = [("flip", "Audio", "Flip 6", f"75{NB}000 FCFA", True), ("iphone", "Smartphones", "iPhone 13", f"395{NB}000 FCFA", False),
          ("casque", "Audio", "WH-CH520", f"38{NB}000 FCFA", False), ("montre", "Montres connectées", "Galaxy Watch6", f"165{NB}000 FCFA", False)]

HELMET = """<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
<style>
body{margin:0}
a{color:inherit}a:hover{opacity:.92}
@keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-14px)}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes blob{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-40px,30px) scale(1.15)}}
@keyframes mq{to{transform:translateX(-50%)}}
@keyframes ping{75%,100%{transform:scale(2.4);opacity:0}}
@keyframes shine{0%{transform:translateX(-130%)}35%,100%{transform:translateX(130%)}}
.mq{display:flex;width:max-content;animation:mq 30s linear infinite}.ping{animation:ping 1.6s cubic-bezier(0,0,.2,1) infinite}
.fl{animation:fl 6s ease-in-out infinite}.fl2{animation:fl 5s ease-in-out .9s infinite}.fl3{animation:fl 7s ease-in-out .4s infinite}.spin{animation:spin 40s linear infinite}.blob{animation:blob 12s ease-in-out infinite}
.btn{transition:transform .25s,box-shadow .25s}.btn:hover{transform:translateY(-3px);box-shadow:0 14px 30px -12px var(--halo)}
.shine{position:relative;overflow:hidden}.shine::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.5) 50%,transparent 70%);transform:translateX(-130%);animation:shine 3.4s ease-in-out 2s infinite}
.pc{transition:transform .4s cubic-bezier(.2,.7,.2,1),box-shadow .4s}.pc:hover{transform:translateY(-8px);box-shadow:0 30px 50px -28px rgba(0,0,0,var(--ombre))}.pc img{transition:transform .5s}.pc:hover img{transform:scale(1.1) rotate(-3deg)}
.ib{transition:transform .2s}.ib:hover{transform:scale(1.12)}.nl:hover{border-bottom-color:var(--halo)!important}
@media (max-width: 900px){.grille4{grid-template-columns:repeat(2,minmax(0,1fr))!important}.hero2{grid-template-columns:1fr!important}.ent{flex-wrap:wrap}}
@media (prefers-reduced-motion: reduce){*,*::after{animation:none!important;transition:none!important}}
</style>"""

def img(t, cle, local):
    return f"../../illus/{t['cle']}/{FICHIERS[cle]}.svg" if local else "/_blob/" + BLOBS[t["cle"]][cle]

def barre(t):
    un = "".join(f'<span style="display: inline-flex; align-items: center; gap: 12px; padding: 0 28px">{m}<span aria-hidden="true" style="opacity: .5">✦</span></span>' for m in ANNONCES)
    return f'<div style="background: {t["barre"]}; color: {t["sur_barre"]}; font-size: 13px; font-weight: 500; padding: 10px 0; overflow: hidden; white-space: nowrap"><div class="mq">{un * 4}</div></div>'

def logo(t, taille=26):
    b = 34 if taille >= 24 else 30
    return (f'<a href="#" style="font-size: {taille}px; font-weight: 700; letter-spacing: -0.035em; color: {t["texte"]}; text-decoration: none; display: flex; align-items: center; gap: 10px; flex-shrink: 0">'
            f'<span style="width: {b}px; height: {b}px; border-radius: 18px; background: {t["marque"]}; color: {t["sur_marque"]}; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; letter-spacing: 0">V</span>Volta</a>')

def badge(t, n):
    return (f'<span style="position: relative; display: inline-flex; width: 22px; height: 22px">'
            f'<span class="ping" style="position: absolute; inset: 0; border-radius: 999px; background: {t["accent"]}; opacity: .5"></span>'
            f'<span style="position: relative; background: {t["accent"]}; color: {t["sur_accent"]}; border-radius: 999px; font-size: 12px; font-weight: 700; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center">{n}</span></span>')

def entete(t, id_):
    rayons = "".join(f'<a href="#" class="nl" style="color: {t["doux"]}; text-decoration: none; font-size: 14px; font-weight: 500; padding: 14px 0; border-bottom: 2px solid transparent; white-space: nowrap">{r}</a>' for r in RAYONS)
    return f'''<header style="background: {t["surface"]}; border-bottom: 1px solid {t["filet"]}">
<div class="ent" style="max-width: 1280px; margin: 0 auto; box-sizing: border-box; display: flex; align-items: center; gap: 32px; padding: 18px 56px">
{logo(t)}
<form style="flex: 1 1 auto; display: flex; align-items: center; height: 48px; min-width: 240px; border: 1px solid {t["filet"]}; border-radius: 999px; background: {t["bg"]}; overflow: hidden">
<button type="button" style="height: 100%; padding: 0 16px; border: 0; border-right: 1px solid {t["filet"]}; background: transparent; color: {t["texte"]}; font: inherit; font-size: 14px; display: flex; align-items: center; gap: 6px; white-space: nowrap">Toutes catégories {ico(CHEVRON, 16)}</button>
<label for="q-{id_}" style="position: absolute; width: 1px; height: 1px; overflow: hidden">Rechercher</label>
<input id="q-{id_}" placeholder="Rechercher un produit, une marque…" style="flex: 1 1 auto; min-width: 0; height: 100%; border: 0; background: transparent; padding: 0 16px; font: inherit; font-size: 15px; color: {t["texte"]}; outline: none">
<button type="button" aria-label="Lancer la recherche" style="height: 40px; width: 40px; flex-shrink: 0; margin-right: 4px; border: 0; border-radius: 999px; background: {t["accent"]}; color: {t["sur_accent"]}; display: flex; align-items: center; justify-content: center">{ico(RECH, 18, 2)}</button>
</form>
<nav aria-label="Compte" style="display: flex; align-items: center; gap: 8px; flex-shrink: 0">
<a href="#" style="color: {t["texte"]}; text-decoration: none; display: flex; align-items: center; gap: 8px; padding: 0 12px; min-height: 44px; font-size: 14px; font-weight: 500">{ico(COMPTE)}Se connecter</a>
<a href="#" aria-label="Favoris" style="color: {t["texte"]}; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center">{ico(COEUR)}</a>
<a href="#" class="btn" style="color: {t["texte"]}; text-decoration: none; display: flex; align-items: center; gap: 8px; padding: 0 16px; min-height: 44px; border-radius: 999px; border: 1px solid {t["filet"]}; font-size: 14px; font-weight: 600">{ico(PANIER)}Panier{badge(t, 3)}</a>
</nav>
</div>
<nav aria-label="Rayons" style="max-width: 1280px; margin: 0 auto; box-sizing: border-box; display: flex; gap: 32px; padding: 0 56px; overflow: hidden">{rayons}</nav>
</header>'''

def bouton(t, texte, principal=True, plein=False, fleche=True):
    style = (f'background: {t["cta"]}; color: {t["sur_cta"]}; border: 0' if principal
             else f'background: {t["surface"]}; color: {t["texte"]}; border: 1px solid {t["filet"]}')
    return (f'<a href="#" class="btn{" shine" if principal else ""}" style="--halo: {t["cta"] if principal else t["accent"]}; {style}; min-height: 48px; padding: 0 22px; box-sizing: border-box; border-radius: 999px; font-size: 15px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 10px; text-decoration: none{"; width: 100%" if plein else ""}">'
            f'{texte}{" " + ico(FLECHE, 18, 2) if fleche and principal else ""}</a>')

def pastille(t, texte):
    return (f'<span style="align-self: flex-start; background: {t["voile"]}; color: {t["accent"]}; font-size: 13px; font-weight: 600; padding: 6px 14px 6px 12px; border-radius: 999px; display: inline-flex; align-items: center; gap: 8px">'
            f'<span style="position: relative; width: 8px; height: 8px"><span class="ping" style="position: absolute; inset: 0; border-radius: 999px; background: {t["accent"]}"></span><span style="position: absolute; inset: 0; border-radius: 999px; background: {t["accent"]}"></span></span>{texte}</span>')

def titre_hero(t, taille):
    mots = ["Faites", "vos", "achats", "en", "toute"]
    return (f'<h1 style="margin: 0; font-size: {taille}px; line-height: 1.08; font-weight: 800; letter-spacing: -0.035em; color: {t["texte"]}">'
            + " ".join(mots) + f' <span style="background: linear-gradient({t["accent"]},{t["accent"]}) no-repeat 0 88% / 100% {8 if taille > 40 else 6}px">confiance.</span></h1>')

def vitrine(t, local, mobile=False):
    h, p, c, im, r = (300, 200, 260, 150, 32) if mobile else (400, 270, 350, 210, 40)
    marge = 16 if mobile else 32
    icones = "" if mobile else (
        f'<div class="fl2" aria-hidden="true" style="animation-delay: 2s; position: absolute; right: 40px; top: 44px; width: 44px; height: 44px; border-radius: 999px; background: {t["surface"]}; color: {t["accent"]}; display: flex; align-items: center; justify-content: center; box-shadow: 0 12px 30px -12px rgba(0,0,0,.3)">{ico(COEUR, 20, 2)}</div>'
        f'<div class="fl3" aria-hidden="true" style="animation-delay: 1.2s; position: absolute; left: 40px; bottom: 44px; width: 44px; height: 44px; border-radius: 999px; background: {t["surface"]}; color: {t["accent"]}; display: flex; align-items: center; justify-content: center; box-shadow: 0 12px 30px -12px rgba(0,0,0,.3)">{ico(CAMION, 20, 2)}</div>')
    return f'''<div style="position: relative; height: {h}px; border-radius: {r}px; background: {t["s2"]}; overflow: hidden">
<div class="blob" style="position: absolute; width: {380 if not mobile else 260}px; height: {380 if not mobile else 260}px; border-radius: 50%; background: {t["voile"]}; right: -70px; top: -90px"></div>
<div class="blob" style="animation-delay: -6s; position: absolute; width: 200px; height: 200px; border-radius: 50%; background: {t["voile"]}; left: -50px; bottom: -60px"></div>
<div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center">
<div class="spin" style="position: absolute; width: {c}px; height: {c}px; border-radius: 50%; border: 2px dashed {t["filet"]}"></div>
<div class="fl" style="position: relative; width: {p}px; height: {p}px; background: {t["boite"]}; border-radius: {r}px; box-shadow: 0 40px 70px -25px rgba(0,0,0,.45); display: flex; align-items: center; justify-content: center"><img src="{img(t, "macbook", local)}" alt="MacBook Air M1" style="width: {im}px; height: {im}px; object-fit: contain"></div>
</div>
<div class="fl2" style="position: absolute; left: {marge}px; top: {marge + 4}px; background: {t["surface"]}; border: 1px solid {t["filet"]}; border-radius: 20px; padding: 12px 16px; display: flex; flex-direction: column; gap: 2px; box-shadow: 0 12px 30px -12px rgba(0,0,0,.3)"><span style="font-size: 12px; color: {t["doux"]}">À la une</span><span style="font-size: {14 if mobile else 16}px; font-weight: 700; color: {t["texte"]}">MacBook Air M1</span></div>
<div class="fl3" style="position: absolute; right: {marge}px; bottom: {marge + 4}px; background: {t["accent"]}; color: {t["sur_accent"]}; border-radius: 20px; padding: 12px 18px; font-size: {16 if mobile else 18}px; font-weight: 700; box-shadow: 0 12px 30px -12px rgba(0,0,0,.35)">550{NB}000 FCFA</div>
{icones}</div>'''

def garanties(t, colonne=False):
    items = [(CAMION, "Livraison suivie", "Suivez votre colis jusqu'à votre porte"), (BOUCLIER, "Paiement sécurisé", "Mobile Money ou à la livraison"), (RETOUR, "Retours simples", "Un formulaire, un remboursement")]
    blocs = "".join(f'''<div style="display: flex; gap: 16px; align-items: center; flex: 1 1 0"><div style="width: 48px; height: 48px; border-radius: 999px; background: {t["voile"]}; color: {t["accent"]}; display: flex; align-items: center; justify-content: center; flex-shrink: 0">{ico(i, 22)}</div>
<div style="display: flex; flex-direction: column; gap: 2px"><span style="font-size: 15px; font-weight: 600; color: {t["texte"]}">{a}</span><span style="font-size: 13px; color: {t["doux"]}">{b}</span></div></div>''' for i, a, b in items)
    return f'<div style="padding: {"20px" if colonne else "24px 28px"}; background: {t["surface"]}; border: 1px solid {t["filet"]}; border-radius: 20px; display: flex; {"flex-direction: column; gap: 18px" if colonne else "gap: 32px"}">{blocs}</div>'

def carte(t, local, cle, cat, nom, prix, fav, mobile=False):
    hv, im, pad = (150, 110, 8) if mobile else (200, 150, 12)
    coeur = (f'<span style="display: flex; color: #E11D48">{ico(COEUR, 20, 1.8, "#E11D48")}</span>' if fav else ico(COEUR, 20))
    return f'''<article class="pc" style="--ombre: {t["ombre"]}; background: {t["surface"]}; border: 1px solid {t["filet"]}; border-radius: 20px; padding: {pad}px; display: flex; flex-direction: column; gap: {10 if mobile else 14}px">
<div style="position: relative; height: {hv}px; background: {t["boite"]}; border-radius: 16px; display: flex; align-items: center; justify-content: center">
<img src="{img(t, cle, local)}" alt="{nom}" style="width: {im}px; height: {im}px; object-fit: contain">
<button type="button" class="ib" aria-label="Ajouter {nom} aux favoris" aria-pressed="{"true" if fav else "false"}" style="position: absolute; top: 8px; right: 8px; width: {36 if mobile else 40}px; height: {36 if mobile else 40}px; border-radius: 999px; border: 0; background: {t["fav_fond"]}; color: {t["texte"]}; display: flex; align-items: center; justify-content: center; cursor: pointer">{coeur}</button>
</div>
<div style="display: flex; flex-direction: column; gap: 4px; padding: 0 4px">
<span style="font-size: {11 if mobile else 12}px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: {t["doux"]}">{cat}</span>
<span style="font-size: {15 if mobile else 17}px; font-weight: 600; color: {t["texte"]}">{nom}</span>
</div>
<div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 0 4px 4px; margin-top: auto">
<span style="font-size: {15 if mobile else 18}px; font-weight: 700; color: {t["prix"]}; white-space: nowrap">{prix}</span>
<button type="button" class="ib" aria-label="Ajouter {nom} au panier" style="cursor: pointer; width: {40 if mobile else 44}px; height: {40 if mobile else 44}px; flex-shrink: 0; border-radius: 999px; border: 0; background: {t["cta"]}; color: {t["sur_cta"]}; display: flex; align-items: center; justify-content: center">{ico(PANIER, 20, 2)}</button>
</div>
</article>'''

def tete_section(t, mobile=False):
    lien = f'<a href="#" style="font-size: 15px; font-weight: 600; color: {t["accent"]}; text-decoration: none; display: flex; align-items: center; gap: 6px; min-height: 44px">Tout voir {ico(FLECHE, 16, 2)}</a>'
    return f'''<div style="display: flex; {"flex-direction: column; gap: 4px" if mobile else "align-items: flex-end; justify-content: space-between"}">
<div style="display: flex; flex-direction: column; gap: 6px"><h2 style="margin: 0; font-size: {26 if mobile else 32}px; font-weight: 800; letter-spacing: -0.035em; color: {t["texte"]}">Meilleures ventes</h2>
<span style="font-size: 15px; color: {t["doux"]}">Les produits que nos clients commandent le plus</span></div>{lien}</div>'''

def toast(t, texte):
    return (f'<div role="status" style="position: absolute; right: 32px; bottom: 32px; display: flex; align-items: center; gap: 12px; background: {t["toast"]}; color: {t["sur_toast"]}; padding: 14px 20px 14px 14px; border-radius: 16px; box-shadow: 0 24px 50px -20px rgba(0,0,0,.5); font-size: 15px; font-weight: 600">'
            f'<span style="width: 32px; height: 32px; border-radius: 999px; background: {t["accent"]}; color: {t["sur_accent"]}; display: flex; align-items: center; justify-content: center">{ico(COCHE, 18, 2.4)}</span>{texte}</div>')

def racine(t, contenu, largeur=None, hauteur=1300):
    taille = f"width: {largeur}px; " if largeur else "width: 100%; "
    return (f'<div style="position: relative; overflow: hidden; {taille}min-height: {hauteur}px; box-sizing: border-box; background: {t["bg"]}; color: {t["texte"]}; '
            f"font-family: 'Plus Jakarta Sans', system-ui, sans-serif; display: flex; flex-direction: column\">{contenu}</div>")

def accueil(t, local):
    cartes = "".join(carte(t, local, *v) for v in VENTES)
    return racine(t, f'''{barre(t)}{entete(t, "a" + t["cle"])}
<main style="width: 100%; max-width: 1280px; margin: 0 auto; box-sizing: border-box; padding: 0 56px 120px">
<section class="hero2" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 48px; align-items: center; padding: 56px 0 48px">
<div style="display: flex; flex-direction: column; gap: 24px">{pastille(t, "Nouveau sur Volta")}{titre_hero(t, 58)}
<p style="margin: 0; font-size: 18px; line-height: 1.6; color: {t["doux"]}; max-width: 480px">Livraison suivie, retours simples et paiement protégé. Tout ce qu'il faut pour acheter l'esprit tranquille.</p>
<div style="display: flex; gap: 12px; flex-wrap: wrap">{bouton(t, "Découvrir la boutique")}{bouton(t, "Voir les nouveautés", False)}</div></div>
{vitrine(t, local)}</section>
{garanties(t)}
<section style="padding-top: 48px; display: flex; flex-direction: column; gap: 24px">{tete_section(t)}
<div class="grille4" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 24px">{cartes}</div></section>
</main>{toast(t, "Flip 6 ajouté au panier")}''', None, 1380)

def mobile(t, local):
    cartes = "".join(carte(t, local, *v, mobile=True) for v in VENTES)
    rayons = "".join(f'<a href="#" style="color: {t["doux"]}; text-decoration: none; font-size: 14px; font-weight: 500; padding: 12px 0; white-space: nowrap; flex-shrink: 0">{r}</a>' for r in RAYONS)
    return racine(t, f'''{barre(t)}
<header style="background: {t["surface"]}; border-bottom: 1px solid {t["filet"]}">
<div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 20px 10px">{logo(t, 22)}
<nav aria-label="Compte" style="display: flex; align-items: center; gap: 2px">
<a href="#" aria-label="Se connecter" style="color: {t["texte"]}; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center">{ico(COMPTE)}</a>
<a href="#" aria-label="Favoris" style="color: {t["texte"]}; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center">{ico(COEUR)}</a>
<a href="#" aria-label="Panier, 3 articles" style="color: {t["texte"]}; text-decoration: none; display: flex; align-items: center; gap: 6px; padding: 0 10px; min-height: 44px; border-radius: 999px; border: 1px solid {t["filet"]}">{ico(PANIER)}{badge(t, 3)}</a>
</nav></div>
<form style="margin: 0 20px 10px; display: flex; align-items: center; height: 46px; border: 1px solid {t["filet"]}; border-radius: 999px; background: {t["bg"]}; overflow: hidden">
<label for="q-m{t["cle"]}" style="position: absolute; width: 1px; height: 1px; overflow: hidden">Rechercher</label>
<input id="q-m{t["cle"]}" placeholder="Rechercher un produit…" style="flex: 1 1 auto; min-width: 0; height: 100%; border: 0; background: transparent; padding: 0 16px; font: inherit; font-size: 15px; color: {t["texte"]}; outline: none">
<button type="button" aria-label="Lancer la recherche" style="height: 38px; width: 38px; margin-right: 4px; border: 0; border-radius: 999px; background: {t["accent"]}; color: {t["sur_accent"]}; display: flex; align-items: center; justify-content: center">{ico(RECH, 18, 2)}</button>
</form>
<nav aria-label="Rayons" style="display: flex; gap: 24px; padding: 0 20px; overflow: hidden">{rayons}</nav>
</header>
<main style="padding: 28px 20px 48px; display: flex; flex-direction: column; gap: 22px">
{pastille(t, "Nouveau sur Volta")}{titre_hero(t, 38)}
<p style="margin: 0; font-size: 16px; line-height: 1.6; color: {t["doux"]}">Livraison suivie, retours simples et paiement protégé. Tout ce qu'il faut pour acheter l'esprit tranquille.</p>
<div style="display: flex; flex-direction: column; gap: 10px">{bouton(t, "Découvrir la boutique", plein=True)}{bouton(t, "Voir les nouveautés", False, plein=True)}</div>
{vitrine(t, local, True)}
{garanties(t, True)}
<section style="padding-top: 10px; display: flex; flex-direction: column; gap: 16px">{tete_section(t, True)}
<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px">{cartes}</div></section>
</main>''', 390, 1930)

def ligne_panier(t, local, cle, nom, unitaire, qte, total):
    return f'''<li style="display: grid; grid-template-columns: 80px minmax(0, 1fr) auto 120px 44px; align-items: center; gap: 18px; padding: 16px 0; border-bottom: 1px solid {t["filet"]}">
<div style="height: 80px; background: {t["boite"]}; border: 1px solid {t["filet"]}; border-radius: 16px; display: flex; align-items: center; justify-content: center"><img src="{img(t, cle, local)}" alt="" style="width: 62px; height: 62px; object-fit: contain"></div>
<div><p style="margin: 0; font-size: 17px; font-weight: 600; color: {t["texte"]}">{nom}</p><p style="margin: 4px 0 0; font-size: 13px; color: {t["doux"]}">{unitaire} l'unité</p></div>
<div style="display: inline-flex; align-items: center; border: 1px solid {t["filet"]}; border-radius: 999px">
<button type="button" aria-label="Retirer un {nom}" style="width: 40px; height: 40px; border: 0; background: none; color: {t["accent"]}; font: inherit; font-size: 18px; font-weight: 700">−</button>
<span style="min-width: 26px; text-align: center; font-weight: 700">{qte}</span>
<button type="button" aria-label="Ajouter un {nom}" style="width: 40px; height: 40px; border: 0; background: none; color: {t["accent"]}; font: inherit; font-size: 18px; font-weight: 700">+</button></div>
<p style="margin: 0; text-align: right; font-weight: 700; color: {t["texte"]}; white-space: nowrap">{total}</p>
<button type="button" class="ib" aria-label="Supprimer {nom} du panier" style="width: 40px; height: 40px; border: 0; border-radius: 999px; background: {t["fav_fond"]}; color: {t["texte"]}; display: flex; align-items: center; justify-content: center">{ico(CROIX, 18)}</button>
</li>'''

def panier(t, local):
    recap = "".join(f'<div style="display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-bottom: 1px solid {t["filet"]}; font-size: 14px"><dt style="color: {t["doux"]}">{a}</dt><dd style="margin: 0; text-align: right; font-weight: 500">{b}</dd></div>'
                    for a, b in [("Articles", "3"), ("Livraison", "Offerte à Douala et Yaoundé")])
    return racine(t, f'''{barre(t)}{entete(t, "p" + t["cle"])}
<main style="width: 100%; max-width: 1280px; margin: 0 auto; box-sizing: border-box; padding: 56px 56px 72px">
<div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 32px">{pastille(t, "Votre sélection")}
<h1 style="margin: 0; font-size: 44px; line-height: 1.15; font-weight: 800; letter-spacing: -0.035em">Mon <span style="color: {t["accent"]}">panier</span></h1></div>
<div style="display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; align-items: start">
<ul style="list-style: none; margin: 0; padding: 8px 20px; background: {t["surface"]}; border: 1px solid {t["filet"]}; border-radius: 20px">
{ligne_panier(t, local, "iphone", "iPhone 13", f"395{NB}000 FCFA", 1, f"395{NB}000 FCFA")}
{ligne_panier(t, local, "casque", "WH-CH520", f"38{NB}000 FCFA", 2, f"76{NB}000 FCFA").replace(f'border-bottom: 1px solid {t["filet"]}">', '">', 1)}
</ul>
<aside style="padding: 28px; background: {t["surface"]}; border: 1px solid {t["filet"]}; border-radius: 20px">
<h2 style="margin: 0 0 16px; font-size: 22px; font-weight: 800; letter-spacing: -0.035em">Récapitulatif</h2>
<dl style="margin: 0 0 20px">{recap}
<div style="display: flex; justify-content: space-between; align-items: baseline; gap: 16px; padding: 16px 0 0"><dt style="font-weight: 700">Total</dt><dd style="margin: 0; font-size: 24px; font-weight: 800; color: {t["prix"]}">471{NB}000 FCFA</dd></div></dl>
{bouton(t, "Valider la commande", plein=True)}
<p style="margin: 14px 0 0; font-size: 13px; line-height: 1.6; color: {t["doux"]}">Paiement à la livraison, en espèces ou par Orange Money / MTN MoMo. Garantie 12 mois sur chaque appareil.</p>
</aside></div></main>''', None, 800)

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
{HELMET}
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

# ─── Planche ────────────────────────────────────────────────────
ECRANS = [("Accueil", accueil, 1280, 1380, 0, True), ("Mobile", mobile, 390, 1930, 1360, False), ("Panier", panier, 1280, 800, 1830, True)]
HAUT_RANGEE = 1930 + 120 + 300
boards, order = {}, []
notes = {
    "titre": {"x": 0, "y": -620, "text": "Volta — 4 propositions de couleurs", "kind": "title1", "maxW": 3110},
    "consigne": {"x": -760, "y": 0, "w": 640, "size": "l", "fill": "yellow" if False else "blue",
                 "text": "Comment choisir\n\nLa mise en page est la même partout : seules les couleurs changent.\n\nChaque proposition montre l'accueil sur ordinateur, la même page sur téléphone et le panier.\n\nRépondez simplement avec le numéro de la palette qui vous plaît (1, 2, 3 ou 4), et ce que vous aimeriez changer."},
}
for i, t in enumerate(PALETTES):
    y = i * HAUT_RANGEE
    notes[f"rangee{t['num']}"] = {"x": 0, "y": y - 260, "text": f"{t['num']} · {t['nom']} — {t['pour']}", "kind": "title1", "maxW": 3110}
    for nom, fn, w, h, x, plein in ECRANS:
        chemin = f"{t['fichier']}-{nom}.dc.html" if not (i == 0 and nom == "Accueil") else "Main.dc.html"
        entree = {"x": x, "y": y, "w": w, "h": h, "title": f"{t['num']} · {t['nom']} — {nom if nom != 'Mobile' else 'Accueil sur téléphone'}"}
        if plein:
            entree["expand"] = "fill"
        boards[chemin] = entree
        order.append(chemin)
        with open(os.path.join(RACINE, "project", chemin), "w", encoding="utf-8", newline="\n") as f:
            f.write(page_dc(entree["title"], fn(t, False), w, h))

canvas = {"v": 3, "createdOnFiles": {"v": 1, "at": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")},
          "title": "Volta — choix des couleurs", "launch": {"view": "canvas"}, "pages": [],
          "boards": boards, "order": order, "notes": notes, "designSystems": []}
with open(os.path.join(RACINE, "project", "canvas.json"), "w", encoding="utf-8", newline="\n") as f:
    json.dump(canvas, f, ensure_ascii=False, indent=1)

# ─── Version imprimable (PDF) : une couverture + une page par palette ──
def nuancier(t):
    return "".join(f'<div style="display: flex; flex-direction: column; gap: 8px; align-items: center"><span style="width: 72px; height: 72px; border-radius: 16px; background: {c}; border: 1px solid rgba(0,0,0,.12)"></span><span style="font: 500 14px ui-monospace, monospace; color: #475569">{c}</span></div>' for c in t["nuancier"])

pages = [f'''<section class="feuille" style="display: flex; flex-direction: column; justify-content: center; gap: 48px; padding: 120px; background: #FFFFFF">
<p style="margin: 0; font-size: 28px; font-weight: 600; color: #475569">Boutique Volta · Proposition de couleurs</p>
<h1 style="margin: 0; font-size: 120px; line-height: 1; font-weight: 800; letter-spacing: -0.04em; color: #0F172A">Choisissez<br>votre palette.</h1>
<p style="margin: 0; max-width: 1100px; font-size: 34px; line-height: 1.5; color: #334155">La mise en page est la même pour les 4 propositions : seules les couleurs changent. Chaque page montre l'accueil sur ordinateur, la même page sur téléphone et le panier. Répondez simplement avec le numéro de votre choix.</p>
<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 32px; margin-top: 24px">''' +
    "".join(f'<div style="padding: 36px; border: 1px solid #E2E8F0; border-radius: 28px; display: flex; flex-direction: column; gap: 20px"><p style="margin: 0; font-size: 36px; font-weight: 800; color: #0F172A">{t["num"]}. {t["nom"]}</p><p style="margin: 0; font-size: 24px; color: #475569">{t["pour"]}</p><div style="display: flex; gap: 14px">{nuancier(t)}</div></div>' for t in PALETTES) +
    '</div></section>']
for t in PALETTES:
    pages.append(f'''<section class="feuille" style="background: #F8FAFC; padding: 56px 40px; display: flex; flex-direction: column; gap: 40px">
<div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 40px">
<div><p style="margin: 0 0 8px; font-size: 26px; font-weight: 600; color: #475569">Proposition {t["num"]} sur 4</p><h2 style="margin: 0; font-size: 72px; font-weight: 800; letter-spacing: -0.035em; color: #0F172A">{t["nom"]}</h2><p style="margin: 8px 0 0; font-size: 28px; color: #475569">{t["pour"]}</p></div>
<div style="display: flex; gap: 14px">{nuancier(t)}</div></div>
<div style="display: flex; gap: 60px; align-items: flex-start">
<div style="display: flex; flex-direction: column; gap: 40px; width: 1280px">
<div class="cadre">{accueil(t, True)}</div><div class="cadre">{panier(t, True)}</div></div>
<div class="cadre" style="width: 390px">{mobile(t, True)}</div></div></section>''')

imprimable = f'''<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><title>Volta — choix des couleurs</title>
{HELMET}
<style>
@page {{ size: 1810px 2620px; margin: 0; }}
*, *::after {{ animation: none !important; transition: none !important; }}
body {{ font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }}
.feuille {{ width: 1810px; height: 2620px; box-sizing: border-box; overflow: hidden; page-break-after: always; break-after: page; }}
.cadre {{ border-radius: 18px; overflow: hidden; box-shadow: 0 30px 60px -30px rgba(15,23,42,.35); border: 1px solid #E2E8F0; }}
</style></head><body>{"".join(pages)}</body></html>'''
with open(os.path.join(RACINE, "pdf", "volta-couleurs.html"), "w", encoding="utf-8", newline="\n") as f:
    f.write(imprimable)
print(len(boards), "écrans ;", sum(os.path.getsize(os.path.join(RACINE, "project", p)) for p in boards) // 1024, "Ko")
