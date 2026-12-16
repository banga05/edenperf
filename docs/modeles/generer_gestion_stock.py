"""
Génère le modèle gratuit « Gestion de stock pour PME » (Excel, sans macro).

    python docs/modeles/generer_gestion_stock.py   (nécessite openpyxl)

Onglets : Mode d'emploi · Tableau de bord · Mouvements · Articles · Paramètres.
Le stock de chaque article = stock initial + entrées − sorties, recalculé à chaque mouvement saisi.
Alertes : rupture, à commander (stock ≤ stock minimum), article dormant (aucune sortie depuis N jours).
Les articles et mouvements fournis sont des exemples fictifs (quincaillerie), à effacer avant usage.
Formules compatibles Excel 2010 et plus récent (pas de MAXIFS, FILTER, etc.).
"""

import random
from datetime import date, timedelta
from pathlib import Path

from openpyxl import Workbook
from openpyxl.chart import BarChart, DoughnutChart, Reference
from openpyxl.chart.label import DataLabelList
from openpyxl.chart.series import DataPoint
from openpyxl.formatting.rule import CellIsRule, DataBarRule
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter
from openpyxl.workbook.defined_name import DefinedName
from openpyxl.worksheet.datavalidation import DataValidation

OUT = Path(__file__).with_name("gestion-de-stock-pme.xlsx")

# ── Charte Eden Performances ──
NAVY = "061131"
BLUE = "0B3FB5"
ORANGE = "F2701C"
LIGHT = "EEF3FF"
GREY_FILL = "F1F5F9"
INPUT_FILL = "FFF7D6"
INPUT_FONT = "0000FF"
FONT = "Arial"

A_FIRST, A_LAST = 9, 208         # 200 articles
M_FIRST, M_LAST = 5, 2004        # 2 000 mouvements
CATS = range(9, 21)              # 12 catégories
FOURN = range(9, 21)             # 12 fournisseurs
TYPES_ROWS = range(9, 16)        # 7 types de mouvement
YEAR = 2026
TODAY = date(2026, 12, 15)       # « aujourd'hui » des exemples (fin de la simulation)
MOIS = ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août",
        "Septembre", "Octobre", "Novembre", "Décembre"]

MONEY = '#,##0;-#,##0;"-"'
QTY = '#,##0;-#,##0;"0"'
PCT = '0%;-0%;"-"'
thin = Side(style="thin", color="D9DEE8")
BOX = Border(left=thin, right=thin, top=thin, bottom=thin)


def font(size=10, bold=False, color="1E293B", italic=False):
    return Font(name=FONT, size=size, bold=bold, color=color, italic=italic)


def fill(color):
    return PatternFill("solid", start_color=color, end_color=color)


def header(cell, text):
    cell.value = text
    cell.font = font(10, True, "FFFFFF")
    cell.fill = fill(BLUE)
    cell.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    cell.border = BOX


def section(ws, ref, text):
    ws[ref] = text
    ws[ref].font = font(13, True, NAVY)


def inp(cell, value=None, fmt=None):
    """Cellule à remplir par l'utilisateur."""
    if value is not None:
        cell.value = value
    cell.font = font(10, color=INPUT_FONT)
    cell.fill = fill(INPUT_FILL)
    cell.border = BOX
    if fmt:
        cell.number_format = fmt


def calc(cell, formula, fmt=None, bold=False):
    """Cellule calculée (formule)."""
    cell.value = formula
    cell.font = font(10, bold)
    cell.fill = fill(GREY_FILL)
    cell.border = BOX
    if fmt:
        cell.number_format = fmt


def legend(ws, ref):
    ws[ref] = "Légende :  cellules jaunes = à remplir  ·  cellules grises = calculées automatiquement (ne pas modifier)"
    ws[ref].font = font(9, italic=True, color="64748B")


def note(ws, ref, text):
    ws[ref] = text
    ws[ref].font = font(9, italic=True, color="64748B")


def tidy_chart(chart, axes=True):
    chart.roundedCorners = False
    if chart.legend is not None:
        chart.legend.overlay = False
    if chart.title is not None:
        chart.title.overlay = False
    if axes:
        chart.x_axis.delete = False
        chart.y_axis.delete = False


def status_colors(ws, rng):
    for text, bg, fg in [("Rupture", "FEE2E2", "B91C1C"), ("À commander", "FEF3C7", "92400E"),
                         ("Dormant", "E0E7FF", "3730A3"), ("OK", "DCFCE7", "166534")]:
        ws.conditional_formatting.add(rng, CellIsRule(operator="equal", formula=[f'"{text}"'], fill=fill(bg),
                                                      font=Font(name=FONT, bold=True, color=fg)))


# ════════════════════════════ Données d'exemple (fictives) ════════════════════════════
# (désignation, catégorie, fournisseur, unité, prix d'achat, prix de vente, stock minimum, qté à commander, ventes/semaine)
CATEGORIES = ["Ciment & maçonnerie", "Fer & acier", "Plomberie", "Électricité", "Peinture", "Outillage", "Quincaillerie"]
FOURNISSEURS = ["Grossiste Colobane", "Import Matériaux Dakar", "Distrib Élec Ouest", "Peintures de la Côte", "Outils Pro Rufisque"]
ARTICLES = [
    ("Ciment CEM II 42,5 (sac 50 kg)", "Ciment & maçonnerie", "Grossiste Colobane", "sac", 3_900, 4_300, 60, 200, 55),
    ("Sable de dune (m³)", "Ciment & maçonnerie", "Grossiste Colobane", "m³", 9_000, 12_000, 8, 20, 5),
    ("Gravier 15/25 (m³)", "Ciment & maçonnerie", "Grossiste Colobane", "m³", 16_000, 20_000, 5, 15, 3),
    ("Brique creuse 15 (unité)", "Ciment & maçonnerie", "Grossiste Colobane", "pièce", 300, 400, 500, 2000, 380),
    ("Fer à béton 8 mm (barre 12 m)", "Fer & acier", "Import Matériaux Dakar", "barre", 2_500, 2_900, 100, 300, 60),
    ("Fer à béton 10 mm (barre 12 m)", "Fer & acier", "Import Matériaux Dakar", "barre", 3_900, 4_500, 80, 250, 45),
    ("Fer à béton 12 mm (barre 12 m)", "Fer & acier", "Import Matériaux Dakar", "barre", 5_600, 6_400, 60, 200, 30),
    ("Fil d'attache (rouleau 25 kg)", "Fer & acier", "Import Matériaux Dakar", "rouleau", 21_000, 25_000, 4, 10, 2),
    ("Tôle ondulée galvanisée (feuille)", "Fer & acier", "Import Matériaux Dakar", "feuille", 6_500, 7_800, 40, 120, 18),
    ("Tuyau PVC Ø 100 (barre 4 m)", "Plomberie", "Grossiste Colobane", "barre", 6_000, 7_500, 20, 60, 9),
    ("Tuyau PVC Ø 32 (barre 4 m)", "Plomberie", "Grossiste Colobane", "barre", 1_800, 2_400, 30, 100, 14),
    ("Robinet laiton 1/2\"", "Plomberie", "Grossiste Colobane", "pièce", 2_200, 3_500, 15, 40, 6),
    ("Colle PVC (pot 500 g)", "Plomberie", "Grossiste Colobane", "pot", 2_800, 3_800, 10, 30, 4),
    ("Câble électrique 2,5 mm² (rouleau 100 m)", "Électricité", "Distrib Élec Ouest", "rouleau", 26_000, 32_000, 5, 15, 2),
    ("Câble électrique 1,5 mm² (rouleau 100 m)", "Électricité", "Distrib Élec Ouest", "rouleau", 17_000, 21_500, 5, 15, 2),
    ("Disjoncteur 16 A", "Électricité", "Distrib Élec Ouest", "pièce", 2_500, 3_800, 20, 50, 7),
    ("Ampoule LED 12 W", "Électricité", "Distrib Élec Ouest", "pièce", 700, 1_200, 50, 200, 30),
    ("Prise murale double", "Électricité", "Distrib Élec Ouest", "pièce", 1_100, 1_800, 30, 80, 10),
    ("Peinture à eau blanche (pot 25 kg)", "Peinture", "Peintures de la Côte", "pot", 16_000, 20_000, 10, 30, 5),
    ("Peinture à huile (pot 4 L)", "Peinture", "Peintures de la Côte", "pot", 9_500, 12_500, 8, 24, 3),
    ("Diluant (bidon 5 L)", "Peinture", "Peintures de la Côte", "bidon", 4_500, 6_000, 6, 20, 2),
    ("Rouleau à peinture 22 cm", "Peinture", "Peintures de la Côte", "pièce", 1_200, 2_000, 15, 40, 5),
    ("Brouette renforcée", "Outillage", "Outils Pro Rufisque", "pièce", 24_000, 30_000, 3, 8, 1),
    ("Truelle de maçon", "Outillage", "Outils Pro Rufisque", "pièce", 1_500, 2_500, 10, 30, 3),
    ("Niveau à bulle 60 cm", "Outillage", "Outils Pro Rufisque", "pièce", 3_000, 4_500, 5, 15, 1),
    ("Perceuse à percussion 750 W", "Outillage", "Outils Pro Rufisque", "pièce", 28_000, 36_000, 2, 5, 0.4),
    ("Pointes 70 mm (boîte 5 kg)", "Quincaillerie", "Grossiste Colobane", "boîte", 3_600, 4_800, 15, 40, 6),
    ("Cadenas laiton 50 mm", "Quincaillerie", "Grossiste Colobane", "pièce", 2_000, 3_200, 10, 30, 3),
    ("Charnière 100 mm (paire)", "Quincaillerie", "Grossiste Colobane", "paire", 600, 1_000, 30, 100, 8),
    ("Serrure de porte 3 points", "Quincaillerie", "Grossiste Colobane", "pièce", 18_000, 25_000, 3, 6, 0.3),
]
REFS = [f"ART-{i:03d}" for i in range(1, len(ARTICLES) + 1)]
# Quelques cas pour que le tableau de bord montre toutes les alertes
NO_RESTOCK_FROM = {"Ampoule LED 12 W": date(2026, 11, 10), "Ciment CEM II 42,5 (sac 50 kg)": date(2026, 12, 1),
                   "Tuyau PVC Ø 100 (barre 4 m)": date(2026, 11, 20), "Disjoncteur 16 A": date(2026, 11, 25)}
SALES_UNTIL = {"Perceuse à percussion 750 W": date(2026, 7, 20), "Serrure de porte 3 points": date(2026, 6, 30),
               "Niveau à bulle 60 cm": date(2026, 8, 25)}
SEASON = {1: 0.8, 2: 0.9, 3: 1.1, 4: 1.15, 5: 1.2, 6: 1.0, 7: 0.75, 8: 0.7, 9: 0.85, 10: 1.1, 11: 1.15, 12: 1.0}
CLIENTS = ["Client comptoir", "Entreprise BTP Keur Massar", "M. Ndiaye (chantier)", "Électricien Fall", "Plombier Diallo",
           "Client comptoir", "Mme Sow", "Chantier Diamniadio", "Client comptoir"]

random.seed(4321)
moves = []          # [date, n° pièce, type, article, quantité, tiers, commentaire]
init_stock = {}
for name, cat, fourn, unit, pa_, pv, smin, qcmd, weekly in ARTICLES:
    stock = round(smin * 1.6 + qcmd * 0.5)
    init_stock[name] = stock
    pending = None  # (date d'arrivée, quantité)
    monday = date(YEAR, 1, 5)
    while monday <= TODAY:
        day = monday + timedelta(days=random.randrange(6))
        if pending and pending[0] <= day:
            moves.append([pending[0], None, "Entrée (achat)", name, pending[1], fourn, "Livraison commande"])
            stock += pending[1]
            pending = None
        # Une ligne de vente par semaine (ou moins pour les articles qui tournent peu)
        p_sale = min(1.0, 0.35 + weekly / 30)
        if day <= min(TODAY, SALES_UNTIL.get(name, TODAY)) and random.random() < p_sale:
            q = min(stock, max(1, round(weekly * SEASON[day.month] / p_sale * random.uniform(0.7, 1.3))))
            if q > 0:
                moves.append([day, None, "Sortie (vente)", name, q, random.choice(CLIENTS), None])
                stock -= q
        if stock <= smin and pending is None and day < NO_RESTOCK_FROM.get(name, date(2100, 1, 1)) \
                and day <= SALES_UNTIL.get(name, TODAY):
            pending = (min(TODAY, day + timedelta(days=random.randint(3, 8))), qcmd)
        monday += timedelta(days=7)
# Mouvements exceptionnels
moves += [
    [date(2026, 3, 12), None, "Perte / casse", "Ciment CEM II 42,5 (sac 50 kg)", 6, None, "Sacs mouillés (pluie)"],
    [date(2026, 5, 4), None, "Retour client", "Robinet laiton 1/2\"", 2, "Plombier Diallo", "Non utilisés sur le chantier"],
    [date(2026, 6, 18), None, "Retour fournisseur", "Rouleau à peinture 22 cm", 5, "Peintures de la Côte", "Lot défectueux"],
    [date(2026, 9, 30), None, "Correction inventaire −", "Pointes 70 mm (boîte 5 kg)", 2, None, "Inventaire de fin septembre"],
    [date(2026, 9, 30), None, "Correction inventaire +", "Charnière 100 mm (paire)", 4, None, "Inventaire de fin septembre"],
    [date(2026, 10, 22), None, "Perte / casse", "Prise murale double", 3, None, "Carton tombé"],
]
moves.sort(key=lambda m: (m[0], m[2] != "Entrée (achat)"))
counters = {"E": 0, "S": 0, "X": 0}
for m in moves:
    k = "E" if m[2] == "Entrée (achat)" else ("S" if m[2] == "Sortie (vente)" else "X")
    counters[k] += 1
    m[1] = {"E": "BL", "S": "VTE", "X": "MVT"}[k] + f"-{counters[k]:04d}"
assert len(moves) <= M_LAST - M_FIRST + 1, len(moves)
EXAMPLE_LAST = M_FIRST + len(moves) - 1

wb = Workbook()

# ════════════════════════════════ Paramètres ════════════════════════════════
pa = wb.active
pa.title = "Paramètres"
P = "'Paramètres'!"
pa.sheet_view.showGridLines = False
for col, width in {"A": 2, "B": 30, "C": 22, "D": 3, "E": 30, "F": 3, "G": 26, "H": 16, "I": 16}.items():
    pa.column_dimensions[col].width = width

pa["B1"] = "Paramètres"
pa["B1"].font = font(18, True, NAVY)
legend(pa, "B2")
for r, (label, cell_fn) in enumerate([
    ("Nom de l'entreprise", lambda c: inp(c, "Quincaillerie du Rail")),
    ("Date du jour", lambda c: calc(c, "=TODAY()", "dd/mm/yyyy")),
    ("Année analysée", lambda c: inp(c, YEAR, "0")),
    ("Devise", lambda c: inp(c, "FCFA")),
    ("Article dormant après (jours sans sortie)", lambda c: inp(c, 90, "0")),
], start=3):
    pa[f"B{r}"] = label
    pa[f"B{r}"].font = font(10, True)
    cell_fn(pa[f"C{r}"])
DAY, YR, DORM = f"{P}$C$4", f"{P}$C$5", f"{P}$C$7"

header(pa["B8"], "Catégories d'articles")
for r, v in zip(CATS, CATEGORIES + [None] * 12):
    inp(pa[f"B{r}"], v)
header(pa["E8"], "Fournisseurs")
for r, v in zip(FOURN, FOURNISSEURS + [None] * 12):
    inp(pa[f"E{r}"], v)

header(pa["G8"], "Type de mouvement")
header(pa["H8"], "Effet sur le stock")
header(pa["I8"], "Compte comme vente")
pa.row_dimensions[8].height = 30
TYPES = [("Entrée (achat)", 1, 0), ("Sortie (vente)", -1, 1), ("Retour client", 1, -1), ("Retour fournisseur", -1, 0),
         ("Perte / casse", -1, 0), ("Correction inventaire +", 1, 0), ("Correction inventaire −", -1, 0)]
for r, (t, sens, vente) in zip(TYPES_ROWS, TYPES):
    calc(pa[f"G{r}"], t)
    calc(pa[f"H{r}"], sens, '"+ (ajoute)";"− (retire)"')
    calc(pa[f"I{r}"], vente, '"oui";"retire une vente";"non"')
    pa[f"H{r}"].alignment = pa[f"I{r}"].alignment = Alignment(horizontal="center")
note(pa, "G17", "Types fixes : ils pilotent le calcul du stock et du chiffre d'affaires.")
note(pa, "B22", "Remplacez les exemples par vos propres catégories et fournisseurs.")
pa.freeze_panes = "A9"

wb.defined_names["ListeCategories"] = DefinedName("ListeCategories", attr_text=f"{P}$B${CATS.start}:$B${CATS.stop - 1}")
wb.defined_names["ListeFournisseurs"] = DefinedName("ListeFournisseurs", attr_text=f"{P}$E${FOURN.start}:$E${FOURN.stop - 1}")
wb.defined_names["ListeTypes"] = DefinedName("ListeTypes", attr_text=f"{P}$G${TYPES_ROWS.start}:$G${TYPES_ROWS.stop - 1}")
wb.defined_names["ListeArticles"] = DefinedName("ListeArticles", attr_text=f"Articles!$B${A_FIRST}:$B${A_LAST}")

# ════════════════════════════════ Mouvements ════════════════════════════════
mv = wb.create_sheet("Mouvements")
mv.sheet_view.showGridLines = False
mv["A1"] = "Entrées et sorties de stock"
mv["A1"].font = font(18, True, NAVY)
mv["A2"] = "Une ligne par mouvement : achat reçu, vente, retour, perte, correction d'inventaire. Le prix et la valeur se calculent seuls."
mv["A2"].font = font(9, color="64748B")
legend(mv, "A3")
mcols = [("Date", 12), ("N° de pièce", 12), ("Type de mouvement", 22), ("Article", 38), ("Réf.", 10), ("Quantité", 10),
         ("Prix unitaire (FCFA)", 14), ("Valeur (FCFA)", 15), ("Client / fournisseur", 26), ("Commentaire", 28),
         ("Effet", 7), ("Mois", 7), ("Année", 7), ("Vente", 7), ("Marge (FCFA)", 13)]
for i, (text, width) in enumerate(mcols, start=1):
    header(mv.cell(row=4, column=i), text)
    mv.column_dimensions[get_column_letter(i)].width = width
mv.row_dimensions[4].height = 30

AB = f"Articles!$B${A_FIRST}:$B${A_LAST}"
for r in range(M_FIRST, M_LAST + 1):
    m = moves[r - M_FIRST] if r <= EXAMPLE_LAST else [None] * 7
    inp(mv[f"A{r}"], m[0], "dd/mm/yyyy")
    inp(mv[f"B{r}"], m[1])
    inp(mv[f"C{r}"], m[2])
    inp(mv[f"D{r}"], m[3])
    calc(mv[f"E{r}"], f'=IF(D{r}="","",IFERROR(INDEX(Articles!$A${A_FIRST}:$A${A_LAST},MATCH(D{r},{AB},0)),"?"))')
    inp(mv[f"F{r}"], m[4], "#,##0")
    # Prix d'achat pour les entrées, prix de vente pour les sorties
    price = lambda c: f"INDEX(Articles!${c}${A_FIRST}:${c}${A_LAST},MATCH(D{r},{AB},0))"  # noqa: E731
    calc(mv[f"G{r}"], f'=IF(OR(D{r}="",C{r}=""),"",IFERROR(IF(N(N{r})=0,{price("F")},{price("G")}),0))', MONEY)
    calc(mv[f"H{r}"], f'=IF(OR(G{r}="",F{r}=""),"",ROUND(F{r}*G{r},0))', MONEY, bold=True)
    inp(mv[f"I{r}"], m[5])
    inp(mv[f"J{r}"], m[6])
    calc(mv[f"K{r}"], f'=IF(C{r}="","",IFERROR(INDEX({P}$H${TYPES_ROWS.start}:$H${TYPES_ROWS.stop - 1},MATCH(C{r},{P}$G${TYPES_ROWS.start}:$G${TYPES_ROWS.stop - 1},0)),""))', '"+";"−"')
    calc(mv[f"L{r}"], f'=IF(A{r}="","",MONTH(A{r}))', "0")
    calc(mv[f"M{r}"], f'=IF(A{r}="","",YEAR(A{r}))', "0")
    calc(mv[f"N{r}"], f'=IF(C{r}="","",IFERROR(INDEX({P}$I${TYPES_ROWS.start}:$I${TYPES_ROWS.stop - 1},MATCH(C{r},{P}$G${TYPES_ROWS.start}:$G${TYPES_ROWS.stop - 1},0)),0))', '"oui";"retour";"-"')
    # Marge des ventes (prix de vente − prix d'achat), retirée en cas de retour client
    calc(mv[f"O{r}"], f'=IF(OR(N(N{r})=0,F{r}=""),"",IFERROR(N{r}*F{r}*({price("G")}-{price("F")}),0))', MONEY)
    for c in "KLMN":
        mv[f"{c}{r}"].alignment = Alignment(horizontal="center")
mv.freeze_panes = "A5"
mv.auto_filter.ref = f"A4:O{M_LAST}"

dv_type = DataValidation(type="list", formula1="=ListeTypes", allow_blank=True)
dv_type.error, dv_type.errorTitle = "Choisissez un type de la liste.", "Type inconnu"
dv_art = DataValidation(type="list", formula1="=ListeArticles", allow_blank=True)
dv_art.error, dv_art.errorTitle = "Choisissez un article de la liste (onglet Articles).", "Article inconnu"
dv_date = DataValidation(type="date", operator="between", formula1="DATE(2000,1,1)", formula2="DATE(2100,12,31)", allow_blank=True)
dv_date.error, dv_date.errorTitle = "Saisissez une date, par exemple 15/03/2026.", "Date invalide"
dv_qty = DataValidation(type="decimal", operator="greaterThan", formula1="0", allow_blank=True)
dv_qty.error, dv_qty.errorTitle = "La quantité doit être un nombre positif (le type indique s'il s'agit d'une entrée ou d'une sortie).", "Quantité invalide"
for dv, col in [(dv_type, "C"), (dv_art, "D"), (dv_date, "A"), (dv_qty, "F")]:
    mv.add_data_validation(dv)
    dv.add(f"{col}{M_FIRST}:{col}{M_LAST}")

# ════════════════════════════════ Articles ════════════════════════════════
ar = wb.create_sheet("Articles")
ar.sheet_view.showGridLines = False
ar["A1"] = "Articles et état du stock"
ar["A1"].font = font(18, True, NAVY)
ar["A2"] = ("Une ligne par article. Stock actuel = stock initial + entrées − sorties (onglet Mouvements). "
            "« Stock minimum » : en dessous, l'article passe « À commander ».")
ar["A2"].font = font(9, color="64748B")
legend(ar, "A3")
acols = [("Réf.", 10), ("Désignation", 38), ("Catégorie", 20), ("Fournisseur", 22), ("Unité", 9), ("Prix d'achat (FCFA)", 13),
         ("Prix de vente (FCFA)", 13), ("Stock initial", 10), ("Stock minimum", 10), ("Qté à commander", 11),
         ("Entrées", 10), ("Sorties", 10), ("Stock actuel", 11), ("Valeur du stock (achat)", 15), ("Valeur à la vente", 15),
         ("Statut", 14), ("Dernière sortie", 12), ("Jours sans sortie", 10), ("Vendu sur l'année", 10),
         ("CA de l'année (FCFA)", 15), ("Marge", 9)]
for i, (text, width) in enumerate(acols, start=1):
    header(ar.cell(row=8, column=i), text)
    ar.column_dimensions[get_column_letter(i)].width = width
ar.row_dimensions[8].height = 42
for c, t in zip("ABCDEFGHIJ", ["Fiche article (à remplir)"] + [None] * 9):
    ar[f"{c}7"].fill = fill(INPUT_FILL)
for c in "KLMNOPQRSTU":
    ar[f"{c}7"].fill = fill(GREY_FILL)
ar["A7"].font = font(9, True, "92400E")
ar["K7"] = "Calculé à partir des mouvements"
ar["K7"].font = font(9, True, "475569")

MD, MF, MK, MA = (f"Mouvements!${c}${M_FIRST}:${c}${M_LAST}" for c in "DFKA")
MH, MM, MN = (f"Mouvements!${c}${M_FIRST}:${c}${M_LAST}" for c in "HMN")
for i, r in enumerate(range(A_FIRST, A_LAST + 1)):
    a = ARTICLES[i] if i < len(ARTICLES) else None
    inp(ar[f"A{r}"], REFS[i] if a else None)
    inp(ar[f"B{r}"], a[0] if a else None)
    inp(ar[f"C{r}"], a[1] if a else None)
    inp(ar[f"D{r}"], a[2] if a else None)
    inp(ar[f"E{r}"], a[3] if a else None)
    inp(ar[f"F{r}"], a[4] if a else None, MONEY)
    inp(ar[f"G{r}"], a[5] if a else None, MONEY)
    inp(ar[f"H{r}"], init_stock[a[0]] if a else None, "#,##0")
    inp(ar[f"I{r}"], a[6] if a else None, "#,##0")
    inp(ar[f"J{r}"], a[7] if a else None, "#,##0")
    calc(ar[f"K{r}"], f'=IF(B{r}="","",SUMIFS({MF},{MD},B{r},{MK},1))', QTY)
    calc(ar[f"L{r}"], f'=IF(B{r}="","",SUMIFS({MF},{MD},B{r},{MK},-1))', QTY)
    calc(ar[f"M{r}"], f'=IF(B{r}="","",N(H{r})+K{r}-L{r})', QTY, bold=True)
    calc(ar[f"N{r}"], f'=IF(B{r}="","",MAX(0,M{r})*N(F{r}))', MONEY)
    calc(ar[f"O{r}"], f'=IF(B{r}="","",MAX(0,M{r})*N(G{r}))', MONEY)
    calc(ar[f"P{r}"], f'=IF(B{r}="","",IF(M{r}<=0,"Rupture",IF(M{r}<=N(I{r}),"À commander",'
                      f'IF(AND(ISNUMBER(R{r}),R{r}>={DORM}),"Dormant","OK"))))', bold=True)
    calc(ar[f"Q{r}"], f'=IF(OR(B{r}="",N(L{r})=0),"",SUMPRODUCT(MAX(({MD}=B{r})*({MN}=1)*{MA})))', "dd/mm/yyyy")
    calc(ar[f"R{r}"], f'=IF(Q{r}="","",MAX(0,{DAY}-Q{r}))', "0")
    calc(ar[f"S{r}"], f'=IF(B{r}="","",SUMIFS({MF},{MD},B{r},{MN},1,{MM},{YR})-SUMIFS({MF},{MD},B{r},{MN},-1,{MM},{YR}))', QTY)
    calc(ar[f"T{r}"], f'=IF(B{r}="","",SUMIFS({MH},{MD},B{r},{MN},1,{MM},{YR})-SUMIFS({MH},{MD},B{r},{MN},-1,{MM},{YR}))', MONEY)
    calc(ar[f"U{r}"], f'=IF(OR(B{r}="",N(G{r})=0),"",(G{r}-N(F{r}))/G{r})', PCT)
    # Clés masquées : listes « à commander », « dormants » et classement des ventes
    ar[f"V{r}"] = f'=IF(OR(P{r}="Rupture",P{r}="À commander"),ROW(),"")'
    ar[f"W{r}"] = f'=IF(P{r}="Dormant",ROW(),"")'
    ar[f"X{r}"] = f'=IF(OR(B{r}="",N(T{r})<=0),"",T{r}+ROW()/1000000)'
for c in "VWX":
    ar.column_dimensions[c].hidden = True
status_colors(ar, f"P{A_FIRST}:P{A_LAST}")
ar.conditional_formatting.add(f"M{A_FIRST}:M{A_LAST}", CellIsRule(operator="lessThanOrEqual", formula=["0"], font=Font(name=FONT, bold=True, color="B91C1C")))
note(ar, f"A{A_LAST + 2}", f"Ajoutez vos articles dans les lignes jaunes libres ({A_LAST - A_FIRST + 1} articles au maximum). La désignation doit être unique.")
ar.freeze_panes = "C9"
ar.auto_filter.ref = f"A8:U{A_LAST}"

dv_cat = DataValidation(type="list", formula1="=ListeCategories", allow_blank=True)
dv_cat.error, dv_cat.errorTitle = "Choisissez une catégorie de la liste (onglet Paramètres).", "Catégorie inconnue"
dv_four = DataValidation(type="list", formula1="=ListeFournisseurs", allow_blank=True)
dv_four.error, dv_four.errorTitle = "Choisissez un fournisseur de la liste (onglet Paramètres).", "Fournisseur inconnu"
dv_num = DataValidation(type="decimal", operator="greaterThanOrEqual", formula1="0", allow_blank=True)
dv_num.error, dv_num.errorTitle = "Saisissez un nombre positif.", "Valeur invalide"
dv_unique = DataValidation(type="custom", formula1=f"COUNTIF($B${A_FIRST}:$B${A_LAST},B{A_FIRST})=1", allow_blank=True)
dv_unique.error, dv_unique.errorTitle = "Cette désignation existe déjà : chaque article doit avoir un nom unique.", "Article en double"
for dv, rng in [(dv_cat, f"C{A_FIRST}:C{A_LAST}"), (dv_four, f"D{A_FIRST}:D{A_LAST}"), (dv_num, f"F{A_FIRST}:J{A_LAST}"),
                (dv_unique, f"B{A_FIRST}:B{A_LAST}")]:
    ar.add_data_validation(dv)
    dv.add(rng)

# ════════════════════════════════ Tableau de bord ════════════════════════════════
tb = wb.create_sheet("Tableau de bord")
tb.sheet_view.showGridLines = False
tb.sheet_properties.tabColor = ORANGE
for col, width in {"A": 2, "B": 34, "C": 15, "D": 15, "E": 15, "F": 20, "G": 16, "H": 16, "I": 16, "J": 3}.items():
    tb.column_dimensions[col].width = width

AR = lambda c: f"Articles!${c}${A_FIRST}:${c}${A_LAST}"  # noqa: E731
AR1 = lambda c: f"Articles!${c}$1:${c}${A_LAST}"  # noqa: E731  (INDEX par numéro de ligne)

tb["B1"] = f'="Gestion de stock — "&{P}$C$3'
tb["B1"].font = font(20, True, NAVY)
tb["B2"] = f'="Situation au "&TEXT({DAY},"dd/mm/yyyy")&"  ·  ventes de l\'année "&{YR}&"  ·  montants en "&{P}$C$6'
tb["B2"].font = font(10, color="64748B")
for c in "BCDEFGHI":
    tb[f"{c}3"].border = Border(bottom=Side(style="medium", color=ORANGE))

kpis = [
    ("B", "Articles suivis", f'=COUNTIF({AR("B")},"?*")', "#,##0", BLUE),
    ("C", "Valeur du stock (prix d'achat)", f"=SUM({AR('N')})", MONEY, BLUE),
    ("D", "Valeur à la vente", f"=SUM({AR('O')})", MONEY, BLUE),
    ("E", "En rupture", f'=COUNTIF({AR("P")},"Rupture")', "0", "B91C1C"),
    ("F", "À commander", f'=COUNTIF({AR("P")},"À commander")', "0", ORANGE),
    ("G", "Articles dormants", f'=COUNTIF({AR("P")},"Dormant")', "0", "3730A3"),
    ("H", "Chiffre d'affaires de l'année", f"=SUM({AR('T')})", MONEY, BLUE),
]
for col, label, formula, fmt, color in kpis:
    tb[f"{col}4"] = label
    tb[f"{col}4"].font = font(9, True, "FFFFFF")
    tb[f"{col}4"].fill = fill(NAVY)
    tb[f"{col}4"].alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    tb[f"{col}5"] = formula
    tb[f"{col}5"].number_format = fmt
    tb[f"{col}5"].font = font(15, True, color)
    tb[f"{col}5"].fill = fill(LIGHT)
    tb[f"{col}5"].alignment = Alignment(horizontal="center", vertical="center")
tb.merge_cells("H4:I4")
tb.merge_cells("H5:I5")
tb.row_dimensions[4].height = 30
tb.row_dimensions[5].height = 36

# À commander maintenant (rupture + sous le stock minimum), dans l'ordre de l'onglet Articles
section(tb, "B8", "À commander maintenant")
note(tb, "D8", "Articles en rupture ou sous le stock minimum (15 premiers)")
for col, text in zip("BCDEFGH", ["Article", "Statut", "Stock actuel", "Stock minimum", "Fournisseur", "Qté à commander", "Coût estimé (FCFA)"]):
    header(tb[f"{col}9"], text)
tb.row_dimensions[9].height = 30
for k in range(1, 16):
    r = 9 + k
    key = f'SMALL({AR("V")},{k})'
    calc(tb[f"B{r}"], f'=IFERROR(INDEX({AR1("B")},{key}),"")')
    calc(tb[f"C{r}"], f'=IFERROR(INDEX({AR1("P")},{key}),"")', bold=True)
    calc(tb[f"D{r}"], f'=IFERROR(INDEX({AR1("M")},{key}),"")', QTY)
    calc(tb[f"E{r}"], f'=IFERROR(INDEX({AR1("I")},{key}),"")', "#,##0")
    calc(tb[f"F{r}"], f'=IFERROR(INDEX({AR1("D")},{key}),"")')
    calc(tb[f"G{r}"], f'=IFERROR(INDEX({AR1("J")},{key}),"")', "#,##0")
    calc(tb[f"H{r}"], f'=IFERROR(INDEX({AR1("J")},{key})*INDEX({AR1("F")},{key}),"")', MONEY)
status_colors(tb, "C10:C24")
tb["B25"] = '=IF(COUNT(' + AR("V") + ')>15,"… et "&(COUNT(' + AR("V") + ')-15)&" autre(s) : voir l\'onglet Articles (filtre Statut)","Total de la commande")'
tb["B25"].font = font(10, True, "FFFFFF")
tb["B25"].fill = fill(NAVY)
calc(tb["H25"], "=SUM(H10:H24)", MONEY, bold=True)
tb["H25"].fill = fill(LIGHT)

# Mouvements par mois (valeurs)
section(tb, "B28", "Entrées et sorties par mois")
for col, text in zip("BCDEFG", ["Mois", "Achats reçus (FCFA)", "Ventes (FCFA)", "Pertes et casse (FCFA)", "Nombre de ventes", "Marge brute estimée (FCFA)"]):
    header(tb[f"{col}29"], text)
tb.row_dimensions[29].height = 30
MC, MT, MO = (f"Mouvements!${c}${M_FIRST}:${c}${M_LAST}" for c in "LCO")
for i, m in enumerate(MOIS):
    r = 30 + i
    tb[f"B{r}"] = m
    tb[f"B{r}"].font = font(10, True)
    tb[f"B{r}"].border = BOX
    calc(tb[f"C{r}"], f'=SUMIFS({MH},{MC},{i + 1},{MM},{YR},{MT},"Entrée (achat)")', MONEY)
    calc(tb[f"D{r}"], f"=SUMIFS({MH},{MC},{i + 1},{MM},{YR},{MN},1)-SUMIFS({MH},{MC},{i + 1},{MM},{YR},{MN},-1)", MONEY, bold=True)
    calc(tb[f"E{r}"], f'=SUMIFS({MH},{MC},{i + 1},{MM},{YR},{MT},"Perte / casse")', MONEY)
    calc(tb[f"F{r}"], f"=COUNTIFS({MC},{i + 1},{MM},{YR},{MN},1)", "#,##0")
    # Marge = ventes − coût d'achat des articles vendus
    calc(tb[f"G{r}"], f"=SUMIFS({MO},{MC},{i + 1},{MM},{YR})", MONEY)
tb["B42"] = "Total"
tb["B42"].font = font(10, True, "FFFFFF")
tb["B42"].fill = fill(NAVY)
for col in "CDEFG":
    calc(tb[f"{col}42"], f"=SUM({col}30:{col}41)", "#,##0" if col == "F" else MONEY, bold=True)
    tb[f"{col}42"].fill = fill(LIGHT)

# Top 10 des ventes
section(tb, "B45", "Top 10 des articles vendus (CA de l'année)")
for col, text in zip("BCDEF", ["Article", "CA (FCFA)", "Part du CA", "Quantité vendue", "Stock actuel"]):
    header(tb[f"{col}46"], text)
for k in range(1, 11):
    r = 46 + k
    row = f'MATCH(LARGE({AR("X")},{k}),{AR("X")},0)'
    calc(tb[f"B{r}"], f'=IFERROR(INDEX({AR("B")},{row}),"")')
    calc(tb[f"C{r}"], f'=IFERROR(INDEX({AR("T")},{row}),"")', MONEY, bold=True)
    calc(tb[f"D{r}"], f'=IF(OR(C{r}="",N($H$5)=0),"",C{r}/$H$5)', PCT)
    calc(tb[f"E{r}"], f'=IFERROR(INDEX({AR("S")},{row}),"")', QTY)
    calc(tb[f"F{r}"], f'=IFERROR(INDEX({AR("M")},{row}),"")', QTY)
tb.conditional_formatting.add("C47:C56", DataBarRule(start_type="num", start_value=0, end_type="max", color="9DB7F5"))

# Stock par catégorie + articles dormants
section(tb, "B59", "Valeur du stock par catégorie")
for col, text in zip("BCDE", ["Catégorie", "Articles", "Valeur (FCFA)", "Part"]):
    header(tb[f"{col}60"], text)
for i, src in enumerate(CATS):
    r = 61 + i
    calc(tb[f"B{r}"], f'=IF({P}B{src}="","",{P}B{src})')
    calc(tb[f"C{r}"], f'=IF(B{r}="","",COUNTIF({AR("C")},B{r}))', "0")
    calc(tb[f"D{r}"], f'=IF(B{r}="","",SUMIF({AR("C")},B{r},{AR("N")}))', MONEY, bold=True)
    calc(tb[f"E{r}"], f'=IF(OR(B{r}="",N($C$5)=0),"",D{r}/$C$5)', PCT)

section(tb, "F59", "Articles dormants")
for col, text in zip("FGHI", ["Article", "Jours sans sortie", "Stock", "Valeur bloquée (FCFA)"]):
    header(tb[f"{col}60"], text)
for k in range(1, 13):
    r = 60 + k
    key = f'SMALL({AR("W")},{k})'
    calc(tb[f"F{r}"], f'=IFERROR(INDEX({AR1("B")},{key}),"")')
    calc(tb[f"G{r}"], f'=IFERROR(INDEX({AR1("R")},{key}),"")', "0")
    calc(tb[f"H{r}"], f'=IFERROR(INDEX({AR1("M")},{key}),"")', QTY)
    calc(tb[f"I{r}"], f'=IFERROR(INDEX({AR1("N")},{key}),"")', MONEY)
tb.row_dimensions[60].height = 30
tb.column_dimensions["F"].width = 30
note(tb, "F73", f'="Aucune sortie depuis "&{DORM}&" jours ou plus : à solder, à promouvoir ou à ne plus racheter."')

tb["B76"] = "Besoin d'un tableau de bord fait pour vos propres chiffres (ventes, stocks, trésorerie, clients, RH) ou d'une formation Excel ?"
tb["B76"].font = font(10, True, NAVY)
tb["B77"] = "Eden Performances · Fass Delorme, Dakar · +221 78 383 91 62 (WhatsApp) · edenperf.com"
tb["B77"].font = font(10, color=ORANGE)
tb["B77"].hyperlink = "https://edenperf.com/dashboards-excel-pme"

# ── Graphiques (à droite des tableaux) ──
bar = BarChart()
bar.type = "col"
bar.title = "Achats reçus et ventes par mois"
bar.add_data(Reference(tb, min_col=3, max_col=4, min_row=29, max_row=41), titles_from_data=True)
bar.set_categories(Reference(tb, min_col=2, min_row=30, max_row=41))
for s, color in zip(bar.series, [ORANGE, BLUE]):
    s.graphicalProperties.solidFill = color
    s.graphicalProperties.line.solidFill = color
bar.gapWidth = 60
bar.y_axis.number_format = "#,##0"
bar.y_axis.majorGridlines = None
bar.legend.position = "b"
bar.height, bar.width = 9, 18
tidy_chart(bar)
tb.add_chart(bar, "K4")

top = BarChart()
top.type = "bar"
top.title = "Top 10 des articles vendus"
top.add_data(Reference(tb, min_col=3, min_row=46, max_row=56), titles_from_data=True)
top.set_categories(Reference(tb, min_col=2, min_row=47, max_row=56))
top.series[0].graphicalProperties.solidFill = ORANGE
top.series[0].graphicalProperties.line.solidFill = ORANGE
top.x_axis.scaling.orientation = "maxMin"
top.y_axis.number_format = "#,##0"
top.y_axis.majorGridlines = None
top.gapWidth = 40
top.legend = None
top.dataLabels = DataLabelList()
top.dataLabels.showVal = True
top.dataLabels.numFmt = "#,##0"
for flag in ("showPercent", "showCatName", "showSerName", "showLegendKey"):
    setattr(top.dataLabels, flag, False)
top.height, top.width = 9, 18
tidy_chart(top)
top.y_axis.delete = True
tb.add_chart(top, "K24")

donut = DoughnutChart()
donut.title = "Valeur du stock par catégorie"
donut.add_data(Reference(tb, min_col=4, min_row=60, max_row=67), titles_from_data=True)
donut.set_categories(Reference(tb, min_col=2, min_row=61, max_row=67))
donut.holeSize = 55
for idx, color in enumerate([BLUE, ORANGE, "5B7FD6", "F9A66C", NAVY, "94A3B8", "16A34A"]):
    pt = DataPoint(idx=idx)
    pt.graphicalProperties.solidFill = color
    pt.graphicalProperties.line.solidFill = "FFFFFF"
    donut.series[0].dPt.append(pt)
donut.legend.position = "r"
donut.height, donut.width = 9, 18
tidy_chart(donut, axes=False)
tb.add_chart(donut, "K44")

tb.freeze_panes = "A4"
tb.page_setup.orientation = "landscape"
tb.page_setup.fitToWidth = 1
tb.page_setup.fitToHeight = 0
tb.sheet_properties.pageSetUpPr.fitToPage = True
tb.print_area = "A1:U78"

# ════════════════════════════════ Mode d'emploi ════════════════════════════════
me = wb.create_sheet("Mode d'emploi", 0)
me.sheet_view.showGridLines = False
me.column_dimensions["A"].width = 2
me.column_dimensions["B"].width = 6
me.column_dimensions["C"].width = 100
me["B1"] = "Gestion de stock pour PME"
me["B1"].font = font(20, True, NAVY)
me["B2"] = "Modèle gratuit offert par Eden Performances (Dakar) · sans macro · Excel 2010 ou plus récent"
me["B2"].font = font(10, color="64748B")

steps = [
    ("1", "Onglet « Paramètres »", "Indiquez le nom de votre entreprise, l'année à analyser et après combien de jours sans sortie un article est "
                                   "considéré comme « dormant ». Listez vos catégories d'articles et vos fournisseurs."),
    ("2", "Onglet « Articles »", "Une ligne par article : désignation, catégorie, fournisseur, prix d'achat, prix de vente, stock de départ "
                                 "(comptage du jour où vous commencez), stock minimum et quantité à recommander."),
    ("3", "Onglet « Mouvements »", "À chaque marchandise reçue, vendue, retournée ou perdue, ajoutez une ligne : date, type (liste), article (liste) "
                                   "et quantité. Le stock de l'article, sa valeur et son statut se mettent à jour tout seuls."),
    ("4", "Onglet « Tableau de bord »", "Valeur du stock, ruptures, liste des articles à commander avec le coût estimé, articles dormants, "
                                        "achats et ventes par mois, top 10 des ventes. À consulter chaque semaine avant de passer commande."),
    ("5", "Effacer les exemples", f"Les articles (lignes {A_FIRST} à {A_FIRST + len(ARTICLES) - 1} de l'onglet Articles) et les mouvements (lignes "
                                  f"{M_FIRST} à {EXAMPLE_LAST} de l'onglet Mouvements) sont des exemples fictifs. Sélectionnez les cellules jaunes "
                                  "de ces lignes et appuyez sur la touche Suppr : les formules (cellules grises) restent en place."),
]
r = 4
for num, title, text in steps:
    me[f"B{r}"] = num
    me[f"B{r}"].font = font(16, True, "FFFFFF")
    me[f"B{r}"].fill = fill(ORANGE)
    me[f"B{r}"].alignment = Alignment(horizontal="center", vertical="center")
    me.merge_cells(f"B{r}:B{r + 1}")
    me[f"C{r}"] = title
    me[f"C{r}"].font = font(12, True, NAVY)
    me[f"C{r + 1}"] = text
    me[f"C{r + 1}"].font = font(10)
    me[f"C{r + 1}"].alignment = Alignment(wrap_text=True, vertical="top")
    me.row_dimensions[r + 1].height = 42
    r += 3

me[f"C{r}"] = "Les statuts d'un article"
me[f"C{r}"].font = font(12, True, NAVY)
for label, text, bg, fg in [("Rupture", "plus rien en stock : à commander en priorité.", "FEE2E2", "B91C1C"),
                            ("À commander", "stock actuel inférieur ou égal au stock minimum.", "FEF3C7", "92400E"),
                            ("Dormant", "aucune sortie depuis le nombre de jours choisi dans Paramètres : de l'argent qui dort.", "E0E7FF", "3730A3"),
                            ("OK", "stock suffisant et article qui tourne.", "DCFCE7", "166534")]:
    r += 1
    me[f"C{r}"] = f"{label} : {text}"
    me[f"C{r}"].font = Font(name=FONT, size=10, bold=True, color=fg)
    me[f"C{r}"].fill = fill(bg)

r += 2
me[f"C{r}"] = "Légende des couleurs"
me[f"C{r}"].font = font(12, True, NAVY)
inp(me[f"B{r + 1}"])
me[f"C{r + 1}"] = "Cellule à remplir (texte bleu sur fond jaune)"
calc(me[f"B{r + 2}"], None)
me[f"C{r + 2}"] = "Cellule calculée automatiquement : ne pas modifier"
for rr in (r + 1, r + 2):
    me[f"C{rr}"].font = font(10)

r += 4
me[f"C{r}"] = "Bon à savoir"
me[f"C{r}"].font = font(12, True, NAVY)
tips = [
    "Saisissez toujours une quantité positive : c'est le type de mouvement (entrée, sortie, retour…) qui dit si le stock monte ou descend.",
    "Faites un inventaire physique de temps en temps : si le comptage diffère, ajoutez une « Correction inventaire + » ou « − ».",
    f"L'onglet Mouvements accepte {M_LAST - M_FIRST + 1} lignes. Au-delà, copiez la dernière ligne vers le bas : les formules suivent.",
    "Les filtres de l'onglet Articles (flèches dans l'en-tête) permettent d'afficher seulement les articles « À commander » d'un fournisseur.",
    "Le prix unitaire d'un mouvement est repris de la fiche article : prix d'achat pour une entrée, prix de vente pour une sortie.",
]
for tip in tips:
    r += 1
    me[f"C{r}"] = "•  " + tip
    me[f"C{r}"].font = font(10)
    me[f"C{r}"].alignment = Alignment(wrap_text=True)

r += 2
me[f"B{r}"] = "Envie d'aller plus loin ?"
me[f"B{r}"].font = font(13, True, "FFFFFF")
me[f"B{r}"].fill = fill(NAVY)
me.merge_cells(f"B{r}:C{r}")
me[f"B{r + 1}"] = ("Eden Performances crée des outils Excel sur mesure à partir de vos propres fichiers "
                   "(stocks multi-dépôts, ventes, trésorerie, clients, RH) et forme vos équipes à les utiliser.")
me[f"B{r + 1}"].font = font(10)
me[f"B{r + 1}"].alignment = Alignment(wrap_text=True)
me.merge_cells(f"B{r + 1}:C{r + 1}")
me.row_dimensions[r + 1].height = 30
me[f"B{r + 2}"] = "Devis gratuit : +221 78 383 91 62 (WhatsApp) · edenperf.com/dashboards-excel-pme"
me[f"B{r + 2}"].font = font(11, True, ORANGE)
me[f"B{r + 2}"].hyperlink = "https://edenperf.com/dashboards-excel-pme"
me.merge_cells(f"B{r + 2}:C{r + 2}")

# Ordre des onglets ; ouverture sur le tableau de bord
wb._sheets = [me, tb, mv, ar, pa]
wb.active = 1
for ws in wb.worksheets:
    ws.sheet_view.tabSelected = ws is tb

wb.properties.title = "Gestion de stock pour PME"
wb.properties.creator = "Eden Performances"
wb.properties.subject = "Modèle Excel gratuit"
wb.save(OUT)
print(OUT, len(ARTICLES), "articles,", len(moves), "mouvements d'exemple (lignes", M_FIRST, "à", EXAMPLE_LAST, ")")
