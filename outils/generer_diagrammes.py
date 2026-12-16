#!/usr/bin/env python3
"""Génère les diagrammes de docs/diagrammes/ : mcd, mld, mvc, classes et navigation (SVG).

Les positions sont fixées à la main pour obtenir des liens droits ou à angle
droit, sans croisement. Pour modifier un diagramme : changer les données
ci-dessous puis relancer `python3 outils/generer_diagrammes.py`.
"""
from pathlib import Path
from xml.sax.saxutils import escape

SORTIE = Path(__file__).resolve().parent.parent / "docs" / "diagrammes"

POLICE = "Helvetica, Arial, sans-serif"
CAR = 7.2          # largeur moyenne d'un caractère (px) en 12 px
LIGNE = 18         # hauteur d'une ligne d'attribut
ENTETE = 30        # hauteur du titre d'une boîte


def largeur_texte(t, taille=12):
    return len(t) * CAR * taille / 12


class Svg:
    def __init__(self, w, h, titre):
        self.w, self.h = w, h
        self.parts = [
            f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" '
            f'viewBox="0 0 {w} {h}" font-family="{POLICE}" font-size="12">',
            '<defs><marker id="fleche" viewBox="0 0 10 10" refX="10" refY="5" '
            'markerWidth="9" markerHeight="9" orient="auto-start-reverse">'
            '<path d="M0,0 L10,5 L0,10 z" fill="#1f3a5f"/></marker>'
            '<marker id="heritage" viewBox="0 0 12 12" refX="12" refY="6" markerWidth="16" '
            'markerHeight="16" orient="auto-start-reverse" markerUnits="userSpaceOnUse">'
            '<path d="M0,0 L12,6 L0,12 z" fill="#ffffff" stroke="#1f3a5f" stroke-width="1.2"/></marker>'
            '<marker id="ouverte" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="10" '
            'markerHeight="10" orient="auto-start-reverse">'
            '<path d="M0,0 L10,5 L0,10" fill="none" stroke="#1f3a5f" stroke-width="1.4"/></marker></defs>',
            f'<rect width="{w}" height="{h}" fill="#ffffff"/>',
            f'<text x="20" y="32" font-size="20" font-weight="bold" fill="#1f3a5f">{escape(titre)}</text>',
        ]
        self.boites = {}

    # --- boîte entité / table -------------------------------------------
    def boite(self, nom, cx, cy, lignes, couleur="#e8f0fb"):
        """lignes : liste de (texte, souligne:bool)."""
        w = max(largeur_texte(nom, 13) + 30,
                max((largeur_texte(t) for t, _ in lignes), default=0) + 24)
        w = max(w, 140)
        h = ENTETE + LIGNE * len(lignes) + 10
        x, y = cx - w / 2, cy - h / 2
        p = self.parts
        p.append(f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" rx="4" '
                 f'fill="#ffffff" stroke="#1f3a5f" stroke-width="1.6"/>')
        p.append(f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{ENTETE}" rx="4" '
                 f'fill="{couleur}" stroke="#1f3a5f" stroke-width="1.6"/>')
        p.append(f'<text x="{cx:.1f}" y="{y + 20:.1f}" text-anchor="middle" font-weight="bold" '
                 f'font-size="13" fill="#1f3a5f">{escape(nom)}</text>')
        for i, (t, souligne) in enumerate(lignes):
            deco = ' text-decoration="underline" font-weight="bold"' if souligne else ''
            p.append(f'<text x="{x + 12:.1f}" y="{y + ENTETE + 15 + i * LIGNE:.1f}"{deco} '
                     f'fill="#222">{escape(t)}</text>')
        self.boites[nom] = (x, y, w, h)

    # --- association Merise (ellipse) -------------------------------------
    def association(self, nom, cx, cy, attributs=()):
        w = max(largeur_texte(nom, 12) + 40,
                max((largeur_texte(a, 11) for a in attributs), default=0) + 40, 110)
        h = 40 if not attributs else 40 + 16 * len(attributs)
        p = self.parts
        p.append(f'<ellipse cx="{cx}" cy="{cy}" rx="{w / 2:.1f}" ry="{h / 2:.1f}" '
                 f'fill="#fff6e0" stroke="#b26b00" stroke-width="1.6"/>')
        dy = -8 * len(attributs)
        p.append(f'<text x="{cx}" y="{cy + 4 + dy}" text-anchor="middle" font-weight="bold" '
                 f'fill="#7a4a00">{escape(nom)}</text>')
        if attributs:
            p.append(f'<line x1="{cx - w / 2 + 14:.1f}" y1="{cy + dy + 10}" '
                     f'x2="{cx + w / 2 - 14:.1f}" y2="{cy + dy + 10}" stroke="#b26b00"/>')
        for i, a in enumerate(attributs):
            p.append(f'<text x="{cx}" y="{cy + dy + 26 + i * 16}" text-anchor="middle" '
                     f'font-size="11" fill="#222">{escape(a)}</text>')
        self.boites[nom] = (cx - w / 2, cy - h / 2, w, h)

    # --- lien en lignes droites (polyligne) ---------------------------------
    def lien(self, points, card_debut=None, card_fin=None, etiquette=None,
             fleche=False, pos_etiquette=0.5, pointille=False):
        pts = " ".join(f"{x:.1f},{y:.1f}" for x, y in points)
        if fleche is True:
            fleche = "fleche"
        marker = f' marker-end="url(#{fleche})"' if fleche else ''
        dash = ' stroke-dasharray="6,4"' if pointille else ''
        self.parts.insert(4, f'<polyline points="{pts}" fill="none" stroke="#1f3a5f" '
                             f'stroke-width="1.4"{marker}{dash}/>')
        if card_debut:
            self._card(points[0], points[1], card_debut)
        if card_fin:
            self._card(points[-1], points[-2], card_fin)
        if etiquette:
            self._etiquette(points, etiquette, pos_etiquette)

    def _card(self, p0, p1, texte):
        dx, dy = p1[0] - p0[0], p1[1] - p0[1]
        n = (dx * dx + dy * dy) ** 0.5 or 1
        ux, uy = dx / n, dy / n
        x = p0[0] + ux * 22 + (-uy) * 12
        y = p0[1] + uy * 22 + ux * 12
        if abs(ux) > 0.5:       # segment horizontal : texte au-dessus
            y = p0[1] - 7
            x = p0[0] + ux * 24
        else:                   # segment vertical : texte à droite
            x = p0[0] + 7
            y = p0[1] + uy * 22 + 4
        anchor = "middle" if abs(ux) > 0.5 else "start"
        self.parts.append(f'<text x="{x:.1f}" y="{y:.1f}" text-anchor="{anchor}" '
                          f'font-weight="bold" font-size="12" fill="#c0392b">{escape(texte)}</text>')

    def _etiquette(self, points, texte, pos):
        # étiquette posée sur le segment le plus long, à la fraction `pos`
        segs = list(zip(points, points[1:]))
        a, b = max(segs, key=lambda s: abs(s[1][0] - s[0][0]) + abs(s[1][1] - s[0][1]))
        x = a[0] + (b[0] - a[0]) * pos
        y = a[1] + (b[1] - a[1]) * pos
        w = largeur_texte(texte, 11) + 8
        self.parts.append(f'<rect x="{x - w / 2:.1f}" y="{y - 9:.1f}" width="{w:.1f}" height="16" '
                          f'fill="#ffffff" opacity="0.9"/>')
        self.parts.append(f'<text x="{x:.1f}" y="{y + 3:.1f}" text-anchor="middle" font-size="11" '
                          f'font-style="italic" fill="#555">{escape(texte)}</text>')

    # --- points d'accroche ---------------------------------------------------
    def bord(self, nom, cote, decalage=0):
        """Point au milieu d'un côté ('h', 'b', 'g', 'd'), décalé de `decalage`."""
        x, y, w, h = self.boites[nom]
        cx, cy = x + w / 2, y + h / 2
        if cote == "h":
            return (cx + decalage, y)
        if cote == "b":
            return (cx + decalage, y + h)
        if cote == "g":
            return (x, cy + decalage)
        return (x + w, cy + decalage)

    def bord_a(self, nom, cote, coord):
        """Point sur un côté à une coordonnée absolue (x pour h/b, y pour g/d)."""
        x, y, w, h = self.boites[nom]
        return {"h": (coord, y), "b": (coord, y + h), "g": (x, coord), "d": (x + w, coord)}[cote]

    def ecrire(self, fichier):
        self.parts.append("</svg>")
        fichier.write_text("\n".join(self.parts), encoding="utf-8")


def legende(s, x, y, lignes):
    for i, t in enumerate(lignes):
        s.parts.append(f'<text x="{x}" y="{y + i * 17}" font-size="11.5" fill="#555">{escape(t)}</text>')


# =============================================================================
# MCD
# =============================================================================
def mcd():
    s = Svg(1960, 1080, "MCD — L'Inventaire (Merise)")
    E = lambda *a: [(a[0], True)] + [(t, False) for t in a[1:]]

    # Colonnes : 140 | 470 | 1030 | 1500    Lignes : 140 | 520 | 930
    s.boite("ROLE", 420, 140, E("code_role", "libelle", "groupe_ad"))
    s.boite("CONTROLE", 1030, 140, E("id_controle", "date_controle", "nb_boites_controlees",
                                     "nb_boites_conformes", "resultat", "remarque"))
    s.boite("MODELE", 1530, 250, E("code_modele", "nom"))
    s.boite("DEPARTEMENT", 140, 520, E("code_departement", "libelle", "ou_ad"))
    s.boite("EMPLOYE", 470, 520, E("code_employe", "prenom", "nom", "fonction",
                                   "identifiant", "actif", "derniere_connexion"))
    s.boite("COMMANDE", 1030, 520, E("code_commande", "nb_boites_demandees", "nb_boites_validees",
                                     "statut", "date_demande", "date_validation", "date_remise"))
    s.boite("ELEMENT", 1530, 560, E("code_element", "libelle", "unites_en_reserve"))
    s.boite("MATERIEL", 140, 930, E("code_materiel", "type", "usage", "connecte_reseau"))
    s.boite("DOCUMENT", 1030, 930, E("id_document", "titre", "nom_original", "contenu",
                                     "type_mime", "taille", "visible_partenaire", "depose_le"))
    s.boite("FICHE_FABRICATION", 760, 290, E("id_fiche", "consignes", "modifie_le"))
    s.boite("PARTENAIRE", 1530, 930, E("id_partenaire", "identifiant", "prenom", "nom",
                                       "email", "mot_de_passe_hash", "telephone", "actif", "cree_le"))
    s.boite("ORGANISATION", 1850, 930, E("id_organisation", "nom"))

    # Associations
    s.association("AVOIR", 420, 330)
    s.association("APPARTENIR", 300, 520)
    s.association("ÊTRE SITUÉ", 140, 725)
    s.association("ÊTRE ATTRIBUÉ", 420, 930)
    s.association("RÉALISER", 760, 140)
    s.association("VALIDER", 760, 480)
    s.association("REMETTRE", 760, 560)
    s.association("DÉPOSER", 760, 930)
    s.association("CONCERNER", 1030, 330)
    s.association("ÊTRE JOINT À", 1030, 735)
    s.association("PORTER SUR", 1290, 250)
    s.association("ENGAGER", 1290, 560, ["quantite_engagee"])
    s.association("COMPOSER", 1530, 405, ["unites_par_boite"])
    s.association("PASSER", 1290, 735)
    s.association("TRANSMETTRE", 1290, 930)
    s.association("REPRÉSENTER", 1690, 930)
    s.association("DÉCRIRE", 760, 395)

    b = s.bord
    # EMPLOYE — ROLE / DEPARTEMENT / MATERIEL
    s.lien([s.bord_a("EMPLOYE", "h", 420), b("AVOIR", "b")], "1,1")
    s.lien([b("ROLE", "b"), b("AVOIR", "h")], "0,n")
    s.lien([b("EMPLOYE", "g"), b("APPARTENIR", "d")], "1,1")
    s.lien([b("DEPARTEMENT", "d"), b("APPARTENIR", "g")], "0,n")
    s.lien([b("MATERIEL", "h"), b("ÊTRE SITUÉ", "b")], "1,1")
    s.lien([b("DEPARTEMENT", "b"), b("ÊTRE SITUÉ", "h")], "0,n")
    s.lien([b("MATERIEL", "d"), b("ÊTRE ATTRIBUÉ", "g")], "0,1")
    s.lien([s.bord_a("EMPLOYE", "b", 420), b("ÊTRE ATTRIBUÉ", "h")], "0,n")

    # EMPLOYE — COMMANDE / CONTROLE / DOCUMENT
    s.lien([s.bord_a("EMPLOYE", "d", 480), b("VALIDER", "g")], "0,n")
    s.lien([s.bord_a("COMMANDE", "g", 480), b("VALIDER", "d")], "0,1")
    s.lien([s.bord_a("EMPLOYE", "d", 560), b("REMETTRE", "g")], "0,n")
    s.lien([s.bord_a("COMMANDE", "g", 560), b("REMETTRE", "d")], "0,1")
    p = s.bord_a("EMPLOYE", "h", 515)
    s.lien([p, (515, 140), b("RÉALISER", "g")], "0,n")
    s.lien([b("CONTROLE", "g"), b("RÉALISER", "d")], "1,1")
    p = s.bord_a("EMPLOYE", "b", 515)
    s.lien([p, (515, 930), b("DÉPOSER", "g")], "0,n")
    s.lien([b("DOCUMENT", "g"), b("DÉPOSER", "d")], "0,1")

    # COMMANDE — CONTROLE / DOCUMENT / MODELE / ELEMENT / PARTENAIRE
    s.lien([b("CONTROLE", "b"), b("CONCERNER", "h")], "1,1")
    s.lien([b("COMMANDE", "h"), b("CONCERNER", "b")], "0,n")
    s.lien([b("DOCUMENT", "h"), b("ÊTRE JOINT À", "b")], "1,1")
    s.lien([s.bord_a("COMMANDE", "b", 1030), b("ÊTRE JOINT À", "h")], "0,n")
    p = s.bord_a("COMMANDE", "d", 465)
    s.lien([p, (1290, 465), b("PORTER SUR", "b")], "1,1")
    s.lien([b("MODELE", "g"), b("PORTER SUR", "d")], "0,n")
    s.lien([s.bord_a("COMMANDE", "d", 560), b("ENGAGER", "g")], "0,n")
    s.lien([s.bord_a("ELEMENT", "g", 560), b("ENGAGER", "d")], "0,n")
    s.lien([b("MODELE", "b"), b("COMPOSER", "h")], "1,n")
    s.lien([b("ELEMENT", "h"), b("COMPOSER", "b")], "0,n")
    p = s.bord_a("COMMANDE", "b", 1100)
    s.lien([p, (1100, 735), b("PASSER", "g")], "1,1")
    p = s.bord_a("PARTENAIRE", "h", 1530)
    s.lien([p, (1530, 735), b("PASSER", "d")], "0,n")
    s.lien([b("DOCUMENT", "d"), b("TRANSMETTRE", "g")], "0,1")
    s.lien([b("PARTENAIRE", "g"), b("TRANSMETTRE", "d")], "0,n")
    # PARTENAIRE — ORGANISATION (un représentant représente une seule organisation)
    s.lien([b("PARTENAIRE", "d"), b("REPRÉSENTER", "g")], "1,1")
    s.lien([b("ORGANISATION", "g"), b("REPRÉSENTER", "d")], "0,n")
    # FICHE_FABRICATION — COMMANDE (une fiche au plus par commande)
    s.lien([b("FICHE_FABRICATION", "b"), b("DÉCRIRE", "h")], "1,1")
    s.lien([s.bord_a("COMMANDE", "h", 965), (965, 395), b("DÉCRIRE", "d")], "0,1")

    legende(s, 20, 1045, [
        "Rectangle = entité (identifiant souligné) · Ellipse = association (attribut porté sous le trait) · "
        "Cardinalité (min,max) écrite côté entité.",
    ])
    s.ecrire(SORTIE / "mcd.svg")


# =============================================================================
# MLD
# =============================================================================
def mld():
    s = Svg(1920, 1180, "MLD — L'Inventaire")

    def T(*cols):
        """'PK x' souligné, 'FK x' préfixé par #, 'PK FK x' les deux."""
        out = []
        for c in cols:
            if c.startswith("PK FK "):
                out.append(("#" + c[6:], True))
            elif c.startswith("PK "):
                out.append((c[3:], True))
            elif c.startswith("FK "):
                out.append(("#" + c[3:], False))
            else:
                out.append((c, False))
        return out

    s.boite("role", 420, 150, T("PK id_role", "code_role", "libelle", "groupe_ad"), "#e6f4ea")
    s.boite("controle", 1080, 150, T("PK id_controle", "date_controle", "nb_boites_controlees",
                                     "nb_boites_conformes", "resultat", "remarque",
                                     "FK id_commande", "FK id_employe"), "#e6f4ea")
    s.boite("modele", 1760, 150, T("PK id_modele", "code_modele", "nom"), "#e6f4ea")
    s.boite("composition_modele", 1760, 350, T("PK FK id_modele", "PK FK id_element",
                                               "unites_par_boite"), "#fdf0d5")
    s.boite("departement", 140, 560, T("PK id_departement", "code_departement", "libelle", "ou_ad"), "#e6f4ea")
    s.boite("employe", 480, 560, T("PK id_employe", "code_employe", "prenom", "nom", "fonction",
                                   "identifiant", "actif", "derniere_connexion", "FK id_departement", "FK id_role"), "#e6f4ea")
    s.boite("commande", 1080, 560, T("PK id_commande", "code_commande", "nb_boites_demandees",
                                     "nb_boites_validees", "statut", "date_demande",
                                     "date_validation", "date_remise", "FK id_partenaire",
                                     "FK id_modele", "FK id_validateur", "FK id_remettant"), "#e6f4ea")
    s.boite("engagement", 1430, 600, T("PK FK id_commande", "PK FK id_element",
                                       "quantite_engagee"), "#fdf0d5")
    s.boite("element", 1760, 600, T("PK id_element", "code_element", "libelle",
                                    "unites_en_reserve"), "#e6f4ea")
    s.boite("materiel", 140, 1010, T("PK id_materiel", "code_materiel", "type", "usage",
                                     "connecte_reseau", "FK id_departement", "FK id_employe"), "#e6f4ea")
    s.boite("document", 1080, 1010, T("PK id_document", "titre", "nom_original", "contenu",
                                      "type_mime", "taille", "visible_partenaire", "depose_le",
                                      "FK id_commande", "FK id_employe", "FK id_partenaire"), "#e6f4ea")
    s.boite("fiche_fabrication", 760, 300, T("PK id_fiche", "consignes", "modifie_le",
                                             "FK id_commande"), "#e6f4ea")
    s.boite("partenaire", 1760, 1010, T("PK id_partenaire", "identifiant", "prenom", "nom", "email",
                                        "mot_de_passe_hash", "telephone", "actif", "cree_le",
                                        "FK id_organisation"), "#e6f4ea")
    s.boite("organisation", 1430, 920, T("PK id_organisation", "nom"), "#e6f4ea")

    b, ba = s.bord, s.bord_a
    L = lambda pts, c1, c2, fk: s.lien(pts, c1, c2, fk, fleche=True)

    # employe
    L([ba("employe", "h", 450), ba("role", "b", 450)], "1,1", "0,n", "id_role")
    L([b("employe", "g"), b("departement", "d")], "1,1", "0,n", "id_departement")
    # materiel
    L([b("materiel", "h"), b("departement", "b")], "1,1", "0,n", "id_departement")
    L([ba("materiel", "d", 980), (440, 980), ba("employe", "b", 440)], "0,1", "0,n", "id_employe")
    # commande -> employe (deux rôles différents)
    L([ba("commande", "g", 520), ba("employe", "d", 520)], "0,1", "0,n", "id_validateur")
    L([ba("commande", "g", 600), ba("employe", "d", 600)], "0,1", "0,n", "id_remettant")
    # controle
    L([b("controle", "b"), b("commande", "h")], "1,1", "0,n", "id_commande")
    L([b("controle", "g"), (530, 150), ba("employe", "h", 530)], "1,1", "0,n", "id_employe")
    # document
    L([b("document", "h"), ba("commande", "b", 1080)], "1,1", "0,n", "id_commande")
    L([ba("document", "g", 1040), (530, 1040), ba("employe", "b", 530)], "0,1", "0,n", "id_employe")
    L([ba("document", "d", 1100), ba("partenaire", "g", 1100)], "0,1", "0,n", "id_partenaire")
    L([ba("partenaire", "g", 920), b("organisation", "d")], "1,1", "0,n", "id_organisation")
    # fiche_fabrication (UNIQUE sur id_commande : une fiche au plus par commande)
    L([b("fiche_fabrication", "d"), (1020, 300), ba("commande", "h", 1020)], "1,1", "0,1", "id_commande")
    # commande -> partenaire / modele
    L([ba("commande", "b", 1150), (1150, 800), (1760, 800), b("partenaire", "h")],
      "1,1", "0,n", "id_partenaire")
    L([ba("commande", "d", 470), (1300, 470), (1300, 150), b("modele", "g")],
      "1,1", "0,n", "id_modele")
    # tables d'association
    L([b("engagement", "g"), ba("commande", "d", 600)], "1,1", "0,n", "id_commande")
    L([b("engagement", "d"), b("element", "g")], "1,1", "0,n", "id_element")
    L([b("composition_modele", "h"), b("modele", "b")], "1,1", "1,n", "id_modele")
    L([b("composition_modele", "b"), b("element", "h")], "1,1", "0,n", "id_element")

    legende(s, 20, 1150, [
        "Vert = table d'entité · Orange = table d'association (PK composée) · Souligné = clé primaire · "
        "# = clé étrangère · Flèche : de la FK vers la PK référencée.",
    ])
    s.ecrire(SORTIE / "mld.svg")


# =============================================================================
# Outils communs MVC / classes
# =============================================================================
MONO = "Menlo, Consolas, monospace"
CAR_MONO = 6.7      # largeur d'un caractère Menlo en 11 px


def cadre(s, nom, cx, cy, w, h, titre, lignes, fond="#f4f7fb", bord="#1f3a5f", titre_fond="#1f3a5f"):
    """Boîte à titre coloré + lignes de texte (pour le schéma MVC)."""
    x, y = cx - w / 2, cy - h / 2
    p = s.parts
    p.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="8" fill="{fond}" '
             f'stroke="{bord}" stroke-width="1.8"/>')
    p.append(f'<rect x="{x}" y="{y}" width="{w}" height="28" rx="8" fill="{titre_fond}"/>')
    p.append(f'<rect x="{x}" y="{y + 20}" width="{w}" height="8" fill="{titre_fond}"/>')
    p.append(f'<text x="{cx}" y="{y + 19}" text-anchor="middle" font-weight="bold" font-size="13" '
             f'fill="#ffffff">{escape(titre)}</text>')
    for i, (t, style) in enumerate(lignes):
        attrs = {"": "", "g": ' font-weight="bold"', "i": ' font-style="italic" fill="#555"',
                 "m": f' font-family="{MONO}" font-size="11"'}[style]
        p.append(f'<text x="{x + 12}" y="{y + 46 + i * 17}"{attrs}>{escape(t)}</text>')
    s.boites[nom] = (x, y, w, h)


def classe(s, nom, x, y, attributs, methodes, stereo=None, w=None, abstraite=False):
    """Classe UML à 3 compartiments, coin haut-gauche en (x, y). Retourne (w, h)."""
    lignes = [nom] + attributs + methodes + ([stereo] if stereo else [])
    if w is None:
        w = max(len(t) for t in lignes) * CAR_MONO + 24
    h_tete = 26 + (16 if stereo else 0)
    h_attr = 8 + 15 * max(len(attributs), 1)
    h_meth = 8 + 15 * max(len(methodes), 1)
    h = h_tete + h_attr + h_meth
    p = s.parts
    p.append(f'<rect x="{x}" y="{y}" width="{w:.1f}" height="{h}" fill="#ffffff" stroke="#1f3a5f" stroke-width="1.5"/>')
    p.append(f'<rect x="{x}" y="{y}" width="{w:.1f}" height="{h_tete}" fill="#e8f0fb" stroke="#1f3a5f" stroke-width="1.5"/>')
    cx = x + w / 2
    if stereo:
        p.append(f'<text x="{cx:.1f}" y="{y + 15}" text-anchor="middle" font-size="11" '
                 f'fill="#555">{escape(stereo)}</text>')
    style = ' font-style="italic"' if abstraite else ''
    p.append(f'<text x="{cx:.1f}" y="{y + h_tete - 8}" text-anchor="middle" font-weight="bold" '
             f'font-size="13"{style} fill="#1f3a5f">{escape(nom)}</text>')
    ya = y + h_tete
    p.append(f'<line x1="{x}" y1="{ya + h_attr}" x2="{x + w:.1f}" y2="{ya + h_attr}" stroke="#1f3a5f" stroke-width="1.2"/>')
    for i, a in enumerate(attributs):
        deco = ' text-decoration="underline"' if a.endswith("$") else ''
        p.append(f'<text x="{x + 10}" y="{ya + 17 + i * 15}" font-family="{MONO}" font-size="11" xml:space="preserve"{deco}>'
                 f'{escape(a.rstrip("$"))}</text>')
    ym = ya + h_attr
    for i, m in enumerate(methodes):
        deco = ' text-decoration="underline"' if m.endswith("$") else ''
        ital = ' font-style="italic"' if m.endswith("«abstract»") else ''
        p.append(f'<text x="{x + 10}" y="{ym + 17 + i * 15}" font-family="{MONO}" font-size="11" xml:space="preserve"{deco}{ital}>'
                 f'{escape(m.rstrip("$"))}</text>')
    s.boites[nom] = (x, y, w, h)
    return w, h


# =============================================================================
# MVC
# =============================================================================
def mvc():
    s = Svg(1920, 830, "Architecture MVC — L'Inventaire")
    cadre(s, "NAV", 130, 340, 220, 110, "Navigateur", [
        ("Employé : poste intranet", ""), ("Partenaire : son appareil", ""),
        ("(extranet)", "i")], fond="#ffffff")
    cadre(s, "ROUTEUR", 500, 340, 280, 130, "Routeur — procédural", [
        ("public_intranet/index.php", "m"), ("public_extranet/index.php", "m"),
        ("switch ($module) + match ($action)", "m"), ("?route=module.action&id=N", "i")], fond="#ffffff")
    cadre(s, "HELPERS", 960, 95, 360, 80, "Helpers — fonctions", [
        ("e()  render()  csrf_verifier()", "m"), ("require_role()  exiger_post()  flash()", "m")],
        fond="#ffffff", titre_fond="#5b6b7f")
    cadre(s, "CTRL", 960, 340, 340, 250, "CONTRÔLEUR — fonctions", [
        ("app/controllers/intranet/", "g"),
        ("auth  dashboard  modele  element", "m"),
        ("commande  document  fiche  bon  journal  materiel", "m"),
        ("app/controllers/extranet/", "g"),
        ("auth  accueil  commande  document  bon", "m"),
        ("", ""),
        ("1 fonction = 1 action, ex. :", "i"),
        ("commande_valider()  ← id lu dans $_GET", "m"),
        ("vérifie POST, CSRF, rôle, saisie", "i")],
        titre_fond="#2e7d32", bord="#2e7d32", fond="#eef7ef")
    cadre(s, "MODELE", 1450, 250, 330, 180, "MODÈLE — POO (classes)", [
        ("Database", "g"), ("singleton : une connexion PDO", "i"),
        ("Model «abstract»", "g"), ("CRUD générique + requêtes préparées", "i"),
        ("CommandeModel, ElementModel…", "g"), ("extends Model (1 classe / table)", "i")],
        titre_fond="#1565c0", bord="#1565c0", fond="#eef4fc")
    cadre(s, "VUE", 1450, 500, 330, 130, "VUE — templates PHP", [
        ("views/intranet/<module>/*.php", "m"), ("views/extranet/<module>/*.php", "m"),
        ("views/layouts/  (gabarits)", "m"), ("Tailwind (CSS compilé, servi en local) · e() partout", "i")],
        titre_fond="#b26b00", bord="#b26b00", fond="#fff8ec")
    cadre(s, "SQL", 1810, 250, 180, 90, "MariaDB 10.11", [("localhost (SRV-LINUX)", "m"), ("fichiers en LONGBLOB", "i")],
          titre_fond="#455a64", bord="#455a64", fond="#ffffff")
    cadre(s, "AD", 850, 660, 250, 95, "Active Directory", [("LDAPS — auth_ldap()", "m"), ("personnel : groupe → rôle, OU → dépt", "i"), ("externes : OU=_Externe + GG_externe", "i")],
          titre_fond="#455a64", bord="#455a64", fond="#ffffff")
    cadre(s, "STOCK", 1100, 660, 230, 80, "storage/logs/", [("erreurs PHP (détail)", "i"), ("jamais affichées en prod", "i")],
          titre_fond="#455a64", bord="#455a64", fond="#ffffff")

    b, ba = s.bord, s.bord_a
    s.lien([ba("NAV", "d", 340), ba("ROUTEUR", "g", 340)], etiquette="① requête HTTPS", fleche=True)
    s.lien([ba("ROUTEUR", "d", 340), ba("CTRL", "g", 340)], etiquette="② module_action()", fleche=True)
    s.lien([ba("CTRL", "d", 235), ba("MODELE", "g", 235)], etiquette="③ new XxxModel()", fleche=True)
    s.lien([ba("MODELE", "g", 300), ba("CTRL", "d", 300)], etiquette="④ tableaux", fleche=True, pointille=True)
    s.lien([b("MODELE", "d"), b("SQL", "g")], etiquette="PDO", fleche=True)
    s.lien([ba("CTRL", "d", 450), ba("VUE", "g", 450)], etiquette="⑤ render()", fleche=True)
    s.lien([b("VUE", "b"), (1450, 775), (130, 775), b("NAV", "b")],
           etiquette="⑥ page HTML (CSP, PRG + flash)", fleche=True, pointille=True)
    s.lien([b("CTRL", "h"), b("HELPERS", "b")], etiquette="utilise", fleche=True, pointille=True)
    s.lien([ba("CTRL", "b", 850), b("AD", "h")], etiquette="connexion", fleche=True, pointille=True)
    s.lien([ba("CTRL", "b", 1100), b("STOCK", "h")], etiquette="erreurs", fleche=True, pointille=True)

    legende(s, 20, 815, [
        "Seuls public_intranet/ et public_extranet/ sont accessibles au navigateur (.htaccess : Require all denied ailleurs). "
        "POO uniquement dans le Modèle ; contrôleurs et routeur sont procéduraux.",
    ])
    s.ecrire(SORTIE / "mvc.svg")


# =============================================================================
# Diagramme de classes (couche Modèle)
# =============================================================================
def classes():
    # --- classes filles, par groupes (une ligne par groupe) ---------------
    groupes = [
        ("Personnel et accès", [
            ("RoleModel", "role", [
                "+findByGroupeAd(array groupes) : ?array",
                "   → rôle depuis les groupes AD",
                "+findByCode(string code) : ?array",
                "-marqueurs(string prefixe, int n) : string"]),
            ("DepartementModel", "departement", [
                "+findByCode(string code) : ?array",
                "+findByOuAd(string ou) : ?array",
                "   → département depuis l'OU AD"]),
            ("EmployeModel", "employe", [
                "+findByIdentifiant(string login) : ?array",
                "+findAllAvecDepartementEtRole() : array",
                "+synchroniserDepuisAd(int id, int idRole,",
                "      int idDepartement) : bool",
                "+majDerniereConnexion(int id) : bool",
                "+desactiver(int id) : bool"]),
            ("CompteLocalModel", "compte_local", [
                "+findByEmploye(int idEmploye) : ?array",
                "   (développement uniquement)"]),
            ("JournalModel", "journal", [
                "+ajouter(action, cible, ip, ?idEmploye,",
                "      ?idPartenaire, ?details) : int",
                "+findRecents(int limite, array filtres) : array",
                "+findActions() : array",
                "+compterEchecsRecents(string login,",
                "      int secondes) : int",
                "+update(…) : bool  «redéfinie : interdit»",
                "+delete(…) : bool  «redéfinie : interdit»"]),
        ]),
        ("Catalogue, stock et parc", [
            ("ModeleModel", "modele", [
                "+findPiecesAvecBoitesPossibles(",
                "      int idModele) : array",
                "+findAllAvecBoitesPossibles() : array",
                "   → boîtes possibles + pièce limitante"]),
            ("ElementModel", "element", [
                "+QUANTITE_MAX : int  «const»",
                "-sqlStock() : string",
                "   → réservé, libre, boîtes min",
                "+findAllAvecStock() : array",
                "+findAvecStock(int id) : ?array",
                "+findModelesUtilisateurs(int id,",
                "      int libre) : array",
                "+compterAlertes() : int",
                "+ajouterStock(int id, int quantite) : bool",
                "+corrigerStock(int id, int qte) : bool",
                "-estEnAlerte(array el) : bool$"]),
            ("MaterielModel", "materiel", [
                "+findAllAvecDetails(?string dep,",
                "      ?string type) : array",
                "+compterParDepartementEtType() : array"]),
            ("PartenaireModel", "partenaire", [
                "+findByIdentifiant(string login) : ?array",
                "   → représentant + son organisation"]),
        ]),
        ("Commandes, contrôles et documents", [
            ("CommandeModel", "commande", [
                "+STATUTS, STATUTS_ENGAGES,",
                "      STATUTS_ANNULABLES  «const»",
                "+findAllAvecDetails(?string statut,",
                "      string recherche) : array",
                "+findDetail(int id) : ?array",
                "+findAllDeLOrganisation(int idOrga) : array",
                "+findDetailDeLOrganisation(int id,",
                "      int idOrga) : ?array",
                "+compterParStatut() : array",
                "+findPieces(int idCommande) : array",
                "+changerStatut(int id, array depuis,",
                "      string vers) : bool",
                "+creer(int idPart., int idModele,",
                "      int nbBoites) : array  [transaction]",
                "+valider(int id, int nbBoites,",
                "      int idValidateur) : array  [transaction]",
                "+enregistrerControle(int id, int nbConf.,",
                "      ?string rem., int idCtrl) : ?string",
                "+remettre(int id, int idRemettant) : ?string",
                "+findControles(int idCommande) : array",
                "-verifierStock(int idModele,",
                "      int nbBoites) : array  [FOR UPDATE]",
                "-prochainCode() : string",
                "+sqlStatutsEngages() : string$"]),
            ("ControleModel", "controle", [
                "(aucune méthode propre :",
                " utilise create() hérité de Model)"]),
            ("DocumentModel", "document", [
                "+findDeCommande(int idCommande) : array",
                "+findVisiblesDeLOrganisation(int idCommande,",
                "      int idOrga) : array",
                "+findInfos(int id) : ?array",
                "+findPourOrganisation(int id,",
                "      int idOrga) : ?array",
                "+findContenu(int id) : ?string",
                "+ajouter(…) : int  [contenu LONGBLOB]",
                "+changerVisibilite(int id, bool v) : void"]),
            ("FicheFabricationModel", "fiche_fabrication", [
                "+CONSIGNES_MAX : int  «const»",
                "+findDeCommande(int idCommande) : ?array",
                "+enregistrer(int idCommande,",
                "      string consignes) : void",
                "   [INSERT … ON DUPLICATE KEY UPDATE]"]),
        ]),
    ]

    # Largeur du dessin = la ligne de classes la plus large (+ marges) : rien ne déborde.
    def largeur_ligne(membres):
        return sum(max(len(t) for t in [nom, f"#table = '{table}'"] + meth) * CAR_MONO + 24
                   for nom, table, meth in membres) + 22 * (len(membres) - 1)
    W = int(max(1960, max(largeur_ligne(m) for _, m in groupes) + 80))

    s = Svg(W, 1400, "Diagramme de classes UML — couche Modèle (POO)")

    # --- classes de base ---------------------------------------------------
    wd, hd = classe(s, "Database", 120, 70,
                    ["-instance : ?PDO$"],
                    ["-__construct()", "-__clone()", "+getConnection() : PDO$"],
                    stereo="«final»")
    wm, hm = classe(s, "Model", 760, 70,
                    ["-IDENTIFIANT : string  «const»", "#db : PDO", "#table : string",
                     "#primaryKey : string", "#colonnes : string[]"],
                    ["+__construct()",
                     "+findAll(string orderBy = \"\") : array",
                     "+findById(int id) : ?array",
                     "+create(array data) : int",
                     "+update(int id, array data) : bool",
                     "+delete(int id) : bool",
                     "+count() : int",
                     "#filtrer(array data) : array",
                     "#query(string sql, array params = []) : PDOStatement",
                     "-construireOrderBy(string orderBy) : string"],
                    stereo="«abstract»", abstraite=True)
    # Model ..> Database (dépendance)
    s.lien([s.bord_a("Model", "g", 140), s.bord_a("Database", "d", 140)],
           etiquette="getConnection()", fleche="ouverte", pointille=True)

    MARGE, GAP = 30, 22
    y = 70 + max(hd, hm) + 70
    tronc_x = 14                                    # tronc vertical, marge gauche
    model_bas = (760 + wm / 2, 70 + hm)
    bus_prec = None
    for titre, membres in groupes:
        # mesurer la ligne
        tailles = []
        for nom, table, meth in membres:
            attrs = [f"#table = '{table}'"]
            w = max(len(t) for t in [nom] + attrs + meth) * CAR_MONO + 24
            tailles.append(w)
        total = sum(tailles) + GAP * (len(tailles) - 1)
        x = (s.w - total) / 2
        bus_y = y - 34
        s.parts.append(f'<text x="{MARGE}" y="{bus_y - 8}" font-size="12" font-weight="bold" '
                       f'fill="#5b6b7f">{escape(titre)}</text>')
        hauteur_max = 0
        centres = []
        for (nom, table, meth), w in zip(membres, tailles):
            _, h = classe(s, nom, x, y, [f"#table = '{table}'"], meth, w=w)
            centres.append(x + w / 2)
            hauteur_max = max(hauteur_max, h)
            x += w + GAP
        # bus horizontal + descentes vers chaque classe
        gauche = tronc_x
        s.lien([(gauche, bus_y), (max(centres), bus_y)])
        for cx in centres:
            s.lien([(cx, bus_y), (cx, y)])
        if bus_prec is None:
            # premier bus relié à Model : flèche d'héritage (triangle creux) sur Model
            s.lien([(model_bas[0], bus_y), model_bas], fleche="heritage")
            s.lien([(tronc_x, bus_y), (model_bas[0], bus_y)])
        else:
            s.lien([(tronc_x, bus_prec), (tronc_x, bus_y)])
        bus_prec = bus_y
        y += hauteur_max + 80

    legende(s, MARGE, y - 30, [
        "Triangle creux = héritage (toutes les classes filles extends Model) · Pointillé = dépendance · "
        "Souligné = statique · + public  # protected  - private.",
        "Chaque fille déclare aussi #primaryKey et #colonnes (liste blanche des colonnes du MLD). "
        "Les méthodes renvoient des tableaux associatifs (FETCH_ASSOC), pas des objets.",
        "Les tables d'association composition_modele et engagement n'ont pas de classe : elles sont lues et écrites "
        "par ModeleModel et CommandeModel.",
    ])
    s.h = int(y + 10)
    s.parts[0] = s.parts[0].replace('height="1400"', f'height="{s.h}"').replace(f'0 0 {W} 1400', f'0 0 {W} {s.h}')
    s.parts[2] = f'<rect width="{s.w}" height="{s.h}" fill="#ffffff"/>'
    s.ecrire(SORTIE / "classes.svg")


# =============================================================================
# Schéma de navigation (intranet + extranet)
# =============================================================================
ROLES = {  # code : (couleur, libellé légende)
    "ACC": ("#c77700", "Accueil et remises"),
    "ATL": ("#2e7d32", "Atelier (assemblage)"),
    "RES": ("#1565c0", "Réserve et coordination"),
    "ADM": ("#546e7a", "Administrateur"),
    "PAR": ("#7b1fa2", "Partenaire (extranet)"),
    "TOUS": ("#9e9e9e", "Tout employé connecté"),
    "PUB": ("#bdbdbd", "Public (non connecté)"),
}


def pastilles(s, x, y, roles):
    for r in roles:
        couleur = ROLES[r][0]
        w = len(r) * 7 + 12
        s.parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="15" rx="7" fill="{couleur}"/>')
        s.parts.append(f'<text x="{x + w / 2}" y="{y + 11}" text-anchor="middle" font-size="9.5" '
                       f'font-weight="bold" fill="#ffffff">{r}</text>')
        x += w + 4


def page(s, nom, cx, cy, titre, route, roles, w=230, fond="#ffffff", bord="#1f3a5f"):
    h = 76
    x, y = cx - w / 2, cy - h / 2
    s.parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="6" fill="{fond}" '
                   f'stroke="{bord}" stroke-width="1.5"/>')
    s.parts.append(f'<text x="{x + 10}" y="{y + 19}" font-weight="bold" font-size="12.5" '
                   f'fill="#1f3a5f">{escape(titre)}</text>')
    s.parts.append(f'<text x="{x + 10}" y="{y + 37}" font-family="{MONO}" font-size="10.5" '
                   f'fill="#555">{escape(route)}</text>')
    pastilles(s, x + 10, y + 50, roles)
    s.boites[nom] = (x, y, w, h)


def panneau(s, x, y, w, h, titre, couleur):
    s.parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="{couleur}" '
                   f'fill-opacity="0.06" stroke="{couleur}" stroke-width="1.5" stroke-dasharray="8,5"/>')
    s.parts.append(f'<text x="{x + 16}" y="{y + 26}" font-size="16" font-weight="bold" '
                   f'fill="{couleur}">{escape(titre)}</text>')


def navigation():
    s = Svg(1920, 1330, "Schéma de navigation — L'Inventaire")
    b, ba = s.bord, s.bord_a

    # ---------------- INTRANET ----------------
    panneau(s, 15, 50, 1235, 1010, "INTRANET  —  public_intranet/  (postes de l'atelier, LDAPS / AD)", "#1f3a5f")
    page(s, "i_login", 640, 115, "Connexion (compte AD)", "auth.login", ["PUB"], fond="#f1f1f1")
    page(s, "i_dash", 640, 235, "Tableau de bord (selon le rôle)", "dashboard.index", ["TOUS"], w=270,
         fond="#eef4fc")
    s.lien([b("i_login", "b"), b("i_dash", "h")], etiquette="bind LDAPS OK", fleche=True)

    # menu
    MENU_Y, BUS_Y = 375, 310
    menus = [("i_cmd", 200, "Commandes", "commande.index", ["TOUS"]),
             ("i_mod", 560, "Modèles de boîte", "modele.index", ["TOUS"]),
             ("i_elm", 880, "Stock des éléments", "element.index", ["TOUS"]),
             ("i_jrn", 1140, "Journal", "journal.index", ["ADM"])]
    for nom, cx, t, r, ro in menus:
        page(s, nom, cx, MENU_Y, t, r, ro, w={"i_cmd": 250, "i_jrn": 180}.get(nom, 210), fond="#eef4fc")
        s.lien([(cx, BUS_Y), b(nom, "h")], fleche=True)
    s.lien([(200, BUS_Y), (1140, BUS_Y)])
    s.lien([b("i_dash", "b"), (640, BUS_Y)])
    s.parts.append(f'<text x="660" y="{BUS_Y - 6}" font-size="11" font-style="italic" fill="#555">menu (barre du haut, sur toutes les pages)</text>')

    # Commandes
    page(s, "i_cmd_show", 200, 505, "Fiche commande", "commande.show&id=N", ["TOUS"], w=250, fond="#eef4fc")
    s.lien([b("i_cmd", "b"), b("i_cmd_show", "h")], etiquette="clic / recherche code", fleche=True)
    actions = [
        ("a_val", "Valider + engager les pièces", "commande.valider (POST)", ["RES"]),
        ("a_prep", "Passer en préparation", "commande.preparer (POST)", ["ATL"]),
        ("a_fiche", "Fiche de fabrication (ATL modifie)", "fiche.show / update", ["ACC", "ATL", "RES"]),
        ("a_ctrl", "Enregistrer un contrôle", "controle.create / store", ["ATL", "RES"]),
        ("a_doc", "Documents : déposer / télécharger", "document.store / download", ["TOUS"]),
        ("a_bon", "Bon de retrait (imprimable)", "bon.show&id=N", ["ACC", "RES"]),
        ("a_rem", "Remettre le lot (si contrôle conforme)", "commande.remettre (POST)", ["ACC"]),
        ("a_ann", "Annuler", "commande.annuler (POST)", ["RES"]),
    ]
    y0, pas = 625, 54
    for i, (nom, t, r, ro) in enumerate(actions):
        cy = y0 + i * pas
        s.parts.append(f'<rect x="125" y="{cy - 23}" width="280" height="46" rx="5" fill="#ffffff" '
                       f'stroke="#90a4ae" stroke-width="1.2"/>')
        s.parts.append(f'<text x="135" y="{cy - 6}" font-size="11.5" font-weight="bold" fill="#1f3a5f">{escape(t)}</text>')
        s.parts.append(f'<text x="135" y="{cy + 11}" font-family="{MONO}" font-size="10" fill="#555">{escape(r)}</text>')
        pastilles(s, 405 - 8 - sum(len(x) * 7 + 16 for x in ro), cy + 1, ro)
        s.lien([(95, cy), (125, cy)], fleche=True)
    s.lien([ba("i_cmd_show", "b", 95), (95, y0 + (len(actions) - 1) * pas)])
    s.parts.append(f'<text x="125" y="{y0 + len(actions) * pas - 12}" font-size="11" font-style="italic" fill="#555">'
                   f'Boutons affichés selon le rôle ET le statut ; droits revérifiés dans le contrôleur.</text>')

    # Modèles
    page(s, "i_mod_show", 560, 505, "Fiche modèle", "modele.show&id=N", ["TOUS"], w=230, fond="#eef4fc")
    s.lien([b("i_mod", "b"), b("i_mod_show", "h")], fleche=True)
    s.parts.append('<text x="450" y="565" font-size="11" fill="#333">• composition (éléments × unités)</text>')
    s.parts.append('<text x="450" y="582" font-size="11" fill="#333">• boîtes réalisables maintenant</text>')
    s.parts.append('<text x="450" y="599" font-size="11" fill="#333">• pièce limitante</text>')
    page(s, "i_mod_edit", 560, 680, "Créer / modifier un modèle", "modele.create / edit", ["RES", "ADM"], w=230)
    s.lien([ba("i_mod_show", "b", 640), (640, 642)], fleche=True)

    # Stock
    page(s, "i_elm_edit", 880, 505, "Ajuster la réserve", "element.edit&id=N", ["RES"], w=210)
    s.lien([b("i_elm", "b"), b("i_elm_edit", "h")], fleche=True)
    page(s, "i_elm_new", 880, 635, "Nouvel élément", "element.create", ["RES", "ADM"], w=210)
    s.lien([b("i_elm_edit", "b"), b("i_elm_new", "h")], fleche=True, pointille=True)
    s.parts.append('<text x="890" y="440" font-size="11" fill="#333">réserve · engagé · disponible</text>')

    # Journal
    s.parts.append('<text x="1045" y="440" font-size="11" fill="#333">filtres : action, employé, dates</text>')
    # Parc informatique (entrée de menu ADM, sous le journal faute de place sur la barre)
    page(s, "i_parc", 1140, 520, "Parc informatique", "materiel.index", ["ADM"], w=180, fond="#eef4fc")
    s.lien([(1140, BUS_Y), (1242, BUS_Y), (1242, 520), b("i_parc", "d")], fleche=True)
    s.parts.append('<text x="1045" y="580" font-size="11" fill="#333">matériel du CSV (lecture seule)</text>')

    # Déconnexion
    page(s, "i_logout", 1100, 980, "Déconnexion", "auth.logout (POST)", ["TOUS"], w=200, fond="#f1f1f1")
    s.parts.append('<text x="1000" y="925" font-size="11" font-style="italic" fill="#555">depuis le menu · auto après 30 min</text>')

    # ---------------- EXTRANET ----------------
    panneau(s, 1270, 50, 635, 1010, "EXTRANET  —  public_extranet/  (partenaires)", "#7b1fa2")
    page(s, "e_home", 1590, 140, "Accueil", "accueil.index", ["PUB"], w=210, fond="#f1f1f1")
    page(s, "e_login", 1440, 245, "Connexion", "auth.login", ["PUB"], w=200, fond="#f1f1f1")
    page(s, "e_reg", 1740, 245, "Créer un compte", "auth.inscription", ["PUB"], w=200, fond="#f1f1f1")
    s.lien([ba("e_home", "b", 1530), ba("e_login", "h", 1530)], fleche=True)
    s.lien([ba("e_home", "b", 1650), ba("e_reg", "h", 1650)], fleche=True)
    s.lien([b("e_reg", "g"), b("e_login", "d")], fleche=True, pointille=True)
    page(s, "e_list", 1590, 395, "Mes commandes", "commande.index", ["PAR"], w=230, fond="#f6eefa", bord="#7b1fa2")
    s.lien([ba("e_login", "b", 1440), (1440, 395), b("e_list", "g")], etiquette="compte AD externe", fleche=True)
    page(s, "e_new", 1440, 560, "Demander une série", "commande.create / store", ["PAR"], w=220, fond="#f6eefa", bord="#7b1fa2")
    page(s, "e_show", 1760, 560, "Suivi de la commande", "commande.show&id=N", ["PAR"], w=220, fond="#f6eefa", bord="#7b1fa2")
    s.lien([ba("e_list", "b", 1500), ba("e_new", "h", 1500)], fleche=True)
    s.lien([ba("e_list", "b", 1700), ba("e_show", "h", 1700)], fleche=True)
    s.lien([b("e_new", "d"), b("e_show", "g")], etiquette="PRG", fleche=True)
    s.parts.append('<text x="1335" y="625" font-size="11" fill="#333">• choix du modèle + nb de boîtes</text>')
    s.parts.append('<text x="1335" y="642" font-size="11" fill="#333">• affiche les boîtes réalisables</text>')
    s.parts.append('<text x="1335" y="659" font-size="11" fill="#333">  avant d\'envoyer la demande</text>')
    s.parts.append('<text x="1655" y="625" font-size="11" fill="#333">• statut + date de remise</text>')
    s.parts.append('<text x="1655" y="642" font-size="11" fill="#333">• uniquement SES commandes</text>')
    page(s, "e_doc", 1760, 760, "Documents de la commande", "document.download / store", ["PAR"], w=220,
         fond="#f6eefa", bord="#7b1fa2")
    page(s, "e_bon", 1760, 900, "Bon de retrait", "bon.show&id=N", ["PAR"], w=220, fond="#f6eefa", bord="#7b1fa2")
    s.lien([ba("e_show", "b", 1845), ba("e_doc", "h", 1845)], fleche=True)
    s.lien([ba("e_show", "d", 575), (1890, 575), (1890, 900), ba("e_bon", "d", 900)], fleche=True)
    s.parts.append('<text x="1660" y="822" font-size="11" fill="#333">visibles seulement (pas les fiches</text>')
    s.parts.append('<text x="1660" y="838" font-size="11" fill="#333">de fabrication) · dépôt de fichiers</text>')
    page(s, "e_logout", 1440, 980, "Déconnexion", "auth.logout (POST)", ["PAR"], w=200, fond="#f1f1f1")

    # ---------------- CYCLE DE VIE D'UNE COMMANDE ----------------
    y = 1150
    s.parts.append(f'<text x="20" y="{y - 52}" font-size="15" font-weight="bold" fill="#1f3a5f">'
                   'Cycle de vie d\'une commande (statut) — détermine les boutons de la fiche</text>')
    etats = [("demandee", 110), ("validee", 420), ("en_preparation", 730), ("controlee", 1040), ("remise", 1350)]
    for nom, cx in etats:
        s.parts.append(f'<rect x="{cx - 80}" y="{y - 20}" width="160" height="40" rx="20" fill="#eef4fc" '
                       f'stroke="#1f3a5f" stroke-width="1.5"/>')
        s.parts.append(f'<text x="{cx}" y="{y + 5}" text-anchor="middle" font-family="{MONO}" font-size="12" '
                       f'font-weight="bold" fill="#1f3a5f">{nom}</text>')
    trans = [(190, 340, "PAR demande", "valider : RES"), (500, 650, "", "préparer : ATL"),
             (810, 960, "", "contrôle conforme"), (1120, 1270, "", "remettre : ACC")]
    for x1, x2, _, t in trans:
        s.lien([(x1, y), (x2, y)], etiquette=t, fleche=True)
    s.parts.append(f'<text x="110" y="{y - 28}" text-anchor="middle" font-size="10.5" fill="#7b1fa2">créée par le partenaire (PAR)</text>')
    # non conforme -> retour préparation
    s.lien([(1040, y + 20), (1040, y + 55), (730, y + 55), (730, y + 20)], etiquette="contrôle non conforme",
           fleche=True, pointille=True)
    # annulation
    s.parts.append(f'<rect x="1560" y="{y - 20}" width="160" height="40" rx="20" fill="#fdecea" stroke="#c0392b" stroke-width="1.5"/>')
    s.parts.append(f'<text x="1640" y="{y + 5}" text-anchor="middle" font-family="{MONO}" font-size="12" '
                   f'font-weight="bold" fill="#c0392b">annulee</text>')
    s.lien([(110, y + 20), (110, y + 90), (1640, y + 90), (1640, y + 20)],
           etiquette="annuler : RES (tant que non remise) → libère les pièces engagées",
           fleche=True, pointille=True, pos_etiquette=0.5)

    # légende des rôles
    x = 20
    yl = 1300
    for code, (couleur, lib) in ROLES.items():
        pastilles(s, x, yl - 11, [code])
        s.parts.append(f'<text x="{x + len(code) * 7 + 18}" y="{yl}" font-size="11.5" fill="#333">{escape(lib)}</text>')
        x += len(code) * 7 + 30 + len(lib) * 6.4
    s.ecrire(SORTIE / "navigation.svg")


if __name__ == "__main__":
    SORTIE.mkdir(parents=True, exist_ok=True)
    mcd()
    mld()
    mvc()
    classes()
    navigation()
    print("Diagrammes écrits dans", SORTIE)
