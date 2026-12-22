# Outils des maquettes Volta

Scripts Python (3.10 ou plus récent, sans bibliothèque à installer) qui ont produit les maquettes envoyées au client.
Ils écrivent dans un dossier de sortie, jamais dans le site.

| Script | Ce qu'il fait |
|---|---|
| `illustrations.py` | Dessine les illustrations des produits d'électronique (téléphones, PC, TV…). Ce sont celles de `assets/prod_images/illustrations/`. |
| `illus_general.py` | Dessine les 12 illustrations des nouveaux rayons (frigo, machine à laver, blender, basket, parfum, canapé…). |
| `illus_palettes.py` | Recolore 5 illustrations pour chacune des 4 palettes de couleurs. |
| `gen_volta.py` | Planche « Volta — choix des couleurs » (thème 3 × 4 palettes), version abandonnée. |
| `gen_marche.py` | Planche **« Volta — la nouvelle boutique »** (8 écrans validés le 22/12/2026) et sa version imprimable. |

## Refaire la planche validée

Les commandes se lancent depuis ce dossier, avec Git Bash :

```bash
mkdir -p sortie/illus
python illus_general.py sortie/illus
cp ../../assets/prod_images/illustrations/*.svg sortie/illus/
python gen_marche.py sortie/planche sortie/illus
```

- `sortie/planche/project/` contient les écrans de la planche en ligne. Ils pointent vers les images déjà envoyées (adresses `/_blob/…` dans `BLOBS`).
- `sortie/planche/pdf/volta-boutique.html` est la version d'aperçu, avec les images intégrées.

Pour refaire le PDF, servir le dossier `sortie/planche` :

```bash
php -S localhost:8010
```

Puis imprimer la page avec Chrome :

```bash
chrome --headless=new --no-pdf-header-footer --print-to-pdf=Volta.pdf http://localhost:8010/pdf/volta-boutique.html
```

Le dossier `sortie/` n'est pas à commiter.
