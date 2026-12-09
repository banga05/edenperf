"""
Génère le modèle gratuit « Tableau de bord des ventes pour PME » (Excel, sans macro).

    python docs/modeles/generer_tableau_ventes.py   (nécessite openpyxl)

Onglets : Mode d'emploi · Paramètres · Ventes · Tableau de bord.
Toutes les sommes sont des formules : le tableau de bord se met à jour dès qu'une vente est saisie.
Les données de la feuille Ventes sont des exemples fictifs (à effacer avant usage).
"""

import random
from datetime import date, timedelta
from pathlib import Path

from openpyxl import Workbook
from openpyxl.chart import BarChart, DoughnutChart, LineChart, Reference
from openpyxl.chart.label import DataLabelList
from openpyxl.chart.series import DataPoint
from openpyxl.formatting.rule import CellIsRule, DataBarRule
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter
from openpyxl.workbook.defined_name import DefinedName
from openpyxl.worksheet.datavalidation import DataValidation

OUT = Path(__file__).with_name("tableau-de-bord-ventes-pme.xlsx")

# ── Charte Eden Performances ──
NAVY = "061131"
BLUE = "0B3FB5"
ORANGE = "F2701C"
LIGHT = "EEF3FF"
GREY_FILL = "F1F5F9"
INPUT_FILL = "FFF7D6"
INPUT_FONT = "0000FF"
FONT = "Arial"

FIRST, LAST = 5, 1004            # lignes de saisie de la feuille Ventes (1000 ventes)
P_FIRST, P_LAST = 9, 58          # 50 produits
CANAUX = range(9, 15)            # 6 canaux de vente
CATS = range(22, 30)             # 8 catégories
YEAR = 2026
MOIS = ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août",
        "Septembre", "Octobre", "Novembre", "Décembre"]

MONEY = '#,##0;-#,##0;"-"'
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


def tidy_chart(chart, axes=True):
    chart.roundedCorners = False
    if chart.legend is not None:
        chart.legend.overlay = False
    if chart.title is not None:
        chart.title.overlay = False
    if axes:
        chart.x_axis.delete = False
        chart.y_axis.delete = False


wb = Workbook()

# ════════════════════════════════ Paramètres ════════════════════════════════
pa = wb.active
pa.title = "Paramètres"
P = "'Paramètres'!"
pa.sheet_view.showGridLines = False
for col, width in {"A": 2, "B": 22, "C": 22, "D": 3, "E": 24, "F": 3, "G": 34, "H": 18, "I": 18, "J": 18, "K": 14, "L": 4}.items():
    pa.column_dimensions[col].width = width

pa["B1"] = "Paramètres"
pa["B1"].font = font(18, True, NAVY)
legend(pa, "B2")

pa["B3"] = "Nom de l'entreprise"
inp(pa["C3"], "Ma Boutique SARL")
pa["B4"] = "Année analysée"
inp(pa["C4"], YEAR, "0")
pa["B5"] = "Devise"
inp(pa["C5"], "FCFA")
for r in (3, 4, 5):
    pa[f"B{r}"].font = font(10, True)

# Objectifs mensuels
header(pa["B8"], "Mois")
header(pa["C8"], "Objectif de CA (FCFA)")
for i, m in enumerate(MOIS):
    r = 9 + i
    pa[f"B{r}"] = m
    pa[f"B{r}"].font = font()
    pa[f"B{r}"].border = BOX
    inp(pa[f"C{r}"], None, MONEY)   # objectif d'exemple renseigné après la génération des ventes
pa["B21"] = "Total de l'année"
pa["B21"].font = font(10, True)
calc(pa["C21"], "=SUM(C9:C20)", MONEY, bold=True)

# Canaux de vente
header(pa["E8"], "Canaux de vente")
for r, v in zip(CANAUX, ["Boutique", "WhatsApp", "Livraison", "Revendeurs", "Marchés & foires", None]):
    inp(pa[f"E{r}"], v)

# Catégories
header(pa["E21"], "Catégories de produits")
for r, v in zip(CATS, ["Alimentation", "Boissons", "Hygiène", "Entretien", None, None, None, None]):
    inp(pa[f"E{r}"], v)

# Produits
for col, text in zip("GHIJK", ["Produit", "Catégorie", "Prix de vente unitaire (FCFA)", "CA de l'année (FCFA)", "Quantité vendue"]):
    header(pa[f"{col}8"], text)
pa.row_dimensions[8].height = 30
PRODUITS = [
    ("Riz brisé (sac 50 kg)", "Alimentation", 21_000),
    ("Riz parfumé (sac 25 kg)", "Alimentation", 16_500),
    ("Huile végétale (bidon 20 L)", "Alimentation", 25_000),
    ("Sucre (sac 50 kg)", "Alimentation", 32_000),
    ("Lait en poudre (sac 25 kg)", "Alimentation", 68_000),
    ("Oignons (sac 25 kg)", "Alimentation", 9_000),
    ("Eau minérale (pack 6 × 1,5 L)", "Boissons", 1_800),
    ("Jus de bissap (carton 12)", "Boissons", 7_200),
    ("Thé vert (carton 50)", "Boissons", 22_000),
    ("Savon de ménage (carton 72)", "Hygiène", 14_500),
    ("Lessive en poudre (carton 10 kg)", "Entretien", 11_000),
    ("Eau de javel (carton 12)", "Entretien", 6_000),
]
for i, r in enumerate(range(P_FIRST, P_LAST + 1)):
    name, cat, price = PRODUITS[i] if i < len(PRODUITS) else (None, None, None)
    inp(pa[f"G{r}"], name)
    inp(pa[f"H{r}"], cat)
    inp(pa[f"I{r}"], price, MONEY)
    calc(pa[f"J{r}"], f'=IF(G{r}="","",SUMIFS(Ventes!$I${FIRST}:$I${LAST},Ventes!$D${FIRST}:$D${LAST},G{r},Ventes!$L${FIRST}:$L${LAST},$C$4))', MONEY)
    calc(pa[f"K{r}"], f'=IF(G{r}="","",SUMIFS(Ventes!$F${FIRST}:$F${LAST},Ventes!$D${FIRST}:$D${LAST},G{r},Ventes!$L${FIRST}:$L${LAST},$C$4))', "#,##0")
    # Clé de classement (CA + petit écart pour départager les ex æquo) — colonne masquée
    pa[f"L{r}"] = f'=IF(OR(G{r}="",N(J{r})=0),"",J{r}+ROW()/1000000)'
pa.column_dimensions["L"].hidden = True
pa["B23"] = "Exemples : remplacez par vos propres objectifs."
pa["B23"].font = font(9, italic=True, color="64748B")
pa["G60"] = "Ajoutez vos produits dans les lignes jaunes libres (50 produits au maximum)."
pa["G60"].font = font(9, italic=True, color="64748B")
pa.freeze_panes = "A9"

wb.defined_names["ListeProduits"] = DefinedName("ListeProduits", attr_text=f"{P}$G${P_FIRST}:$G${P_LAST}")
wb.defined_names["ListeCanaux"] = DefinedName("ListeCanaux", attr_text=f"{P}$E${CANAUX.start}:$E${CANAUX.stop - 1}")
wb.defined_names["ListeCategories"] = DefinedName("ListeCategories", attr_text=f"{P}$E${CATS.start}:$E${CATS.stop - 1}")

dv_cat = DataValidation(type="list", formula1="=ListeCategories", allow_blank=True)
dv_cat.error, dv_cat.errorTitle = "Choisissez une catégorie de la liste (colonne E).", "Catégorie inconnue"
pa.add_data_validation(dv_cat)
dv_cat.add(f"H{P_FIRST}:H{P_LAST}")
dv_obj = DataValidation(type="decimal", operator="greaterThanOrEqual", formula1="0")
pa.add_data_validation(dv_obj)
dv_obj.add("C9:C20")
dv_obj.add(f"I{P_FIRST}:I{P_LAST}")

# ════════════════════════════════ Ventes ════════════════════════════════
ve = wb.create_sheet("Ventes")
ve.sheet_view.showGridLines = False
ve["A1"] = "Journal des ventes"
ve["A1"].font = font(18, True, NAVY)
ve["A2"] = "Une ligne par vente. Le prix et la catégorie sont repris des Paramètres (vous pouvez remplacer le prix sur une ligne)."
ve["A2"].font = font(9, color="64748B")
legend(ve, "A3")

cols = [("Date", 12), ("N° facture", 12), ("Client", 24), ("Produit", 34), ("Catégorie", 15), ("Quantité", 10),
        ("Prix unitaire (FCFA)", 15), ("Remise", 9), ("Montant (FCFA)", 15), ("Canal de vente", 18), ("Mois", 7), ("Année", 7)]
for i, (text, width) in enumerate(cols, start=1):
    header(ve.cell(row=4, column=i), text)
    ve.column_dimensions[get_column_letter(i)].width = width
ve.row_dimensions[4].height = 30

# Données d'exemple (fictives) : ventes 2026 avec saisonnalité (Ramadan, Tabaski, fêtes)
random.seed(221)
CLIENTS = ["Client comptoir", "Épicerie Ndeye", "Restaurant Teranga", "Boutique Fallou", "Mme Diop", "Hôtel Les Filaos",
           "Cantine scolaire Liberté", "M. Sarr", "Supérette Médina", "Traiteur Awa", "Client comptoir", "Client comptoir"]
CANAL_W = [("Boutique", 45), ("WhatsApp", 22), ("Livraison", 15), ("Revendeurs", 13), ("Marchés & foires", 5)]
SEASON = {1: 0.85, 2: 0.9, 3: 1.25, 4: 1.0, 5: 1.35, 6: 0.95, 7: 0.9, 8: 0.85, 9: 1.05, 10: 1.0, 11: 1.1, 12: 1.4}
QTY = {1_800: (5, 40), 6_000: (2, 10), 7_200: (2, 12), 9_000: (2, 10), 11_000: (1, 8), 14_500: (1, 6),
       16_500: (1, 6), 21_000: (1, 8), 22_000: (1, 4), 25_000: (1, 5), 32_000: (1, 4), 68_000: (1, 2)}
WEIGHTS = [16, 12, 14, 10, 5, 8, 9, 6, 5, 7, 5, 3]

rows = []
for month in range(1, 13):
    n = round(17 * SEASON[month])
    for _ in range(n):
        day = date(YEAR, month, 1) + timedelta(days=random.randrange(28))
        name, _, price = random.choices(PRODUITS, weights=WEIGHTS)[0]
        lo, hi = QTY[price]
        canal = random.choices([c for c, _ in CANAL_W], weights=[w for _, w in CANAL_W])[0]
        remise = 0.05 if canal == "Revendeurs" else (0.1 if random.random() < 0.04 else 0)
        qty = random.randint(lo, hi) * (2 if canal == "Revendeurs" else 1)
        rows.append([day, None, random.choice(CLIENTS), name, qty, remise, canal])
rows.sort(key=lambda x: x[0])
for i, row in enumerate(rows, start=1):
    row[1] = f"F{YEAR % 100:02d}-{i:04d}"
EXAMPLE_LAST = FIRST + len(rows) - 1

# Objectifs d'exemple : proches des ventes (certains mois atteints, d'autres non), arrondis à 100 000
PRICE = {name: price for name, _, price in PRODUITS}
FACTORS = [0.95, 1.08, 0.92, 1.12, 0.9, 1.06, 0.97, 1.1, 0.96, 1.04, 0.93, 0.98]
for i in range(12):
    actual = sum(round(q * PRICE[n] * (1 - rem)) for d, _, _, n, q, rem, _ in rows if d.month == i + 1)
    pa[f"C{9 + i}"] = round(actual * FACTORS[i], -5)
CHECK_TOTAL = sum(round(q * PRICE[n] * (1 - rem)) for _, _, _, n, q, rem, _ in rows)

for r in range(FIRST, LAST + 1):
    data = rows[r - FIRST] if r <= EXAMPLE_LAST else [None] * 7
    inp(ve[f"A{r}"], data[0], "dd/mm/yyyy")
    inp(ve[f"B{r}"], data[1])
    inp(ve[f"C{r}"], data[2])
    inp(ve[f"D{r}"], data[3])
    calc(ve[f"E{r}"], f'=IF(D{r}="","",IFERROR(INDEX({P}$H${P_FIRST}:$H${P_LAST},MATCH(D{r},{P}$G${P_FIRST}:$G${P_LAST},0)),"?"))')
    inp(ve[f"F{r}"], data[4], "#,##0")
    calc(ve[f"G{r}"], f'=IF(D{r}="","",IFERROR(INDEX({P}$I${P_FIRST}:$I${P_LAST},MATCH(D{r},{P}$G${P_FIRST}:$G${P_LAST},0)),0))', MONEY)
    inp(ve[f"H{r}"], data[5] or None, "0%")
    calc(ve[f"I{r}"], f'=IF(OR(D{r}="",F{r}=""),"",ROUND(F{r}*G{r}*(1-N(H{r})),0))', MONEY, bold=True)
    inp(ve[f"J{r}"], data[6])
    calc(ve[f"K{r}"], f'=IF(A{r}="","",MONTH(A{r}))', "0")
    calc(ve[f"L{r}"], f'=IF(A{r}="","",YEAR(A{r}))', "0")

ve.freeze_panes = "A5"
ve.auto_filter.ref = f"A4:L{LAST}"

dv_prod = DataValidation(type="list", formula1="=ListeProduits", allow_blank=True)
dv_prod.error, dv_prod.errorTitle = "Choisissez un produit de la liste (onglet Paramètres).", "Produit inconnu"
dv_canal = DataValidation(type="list", formula1="=ListeCanaux", allow_blank=True)
dv_canal.error, dv_canal.errorTitle = "Choisissez un canal de la liste (onglet Paramètres).", "Canal inconnu"
dv_date = DataValidation(type="date", operator="between", formula1="DATE(2000,1,1)", formula2="DATE(2100,12,31)", allow_blank=True)
dv_date.error, dv_date.errorTitle = "Saisissez une date, par exemple 15/03/2026.", "Date invalide"
dv_qty = DataValidation(type="decimal", operator="greaterThan", formula1="0", allow_blank=True)
dv_qty.error, dv_qty.errorTitle = "La quantité doit être un nombre positif.", "Quantité invalide"
dv_rem = DataValidation(type="decimal", operator="between", formula1="0", formula2="1", allow_blank=True)
dv_rem.error, dv_rem.errorTitle = "Saisissez une remise entre 0 % et 100 % (ex. 5%).", "Remise invalide"
for dv, rng in [(dv_prod, "D"), (dv_canal, "J"), (dv_date, "A"), (dv_qty, "F"), (dv_rem, "H")]:
    ve.add_data_validation(dv)
    dv.add(f"{rng}{FIRST}:{rng}{LAST}")

# ════════════════════════════════ Tableau de bord ════════════════════════════════
tb = wb.create_sheet("Tableau de bord")
tb.sheet_view.showGridLines = False
tb.sheet_properties.tabColor = ORANGE
for col, width in {"A": 2, "B": 16, "C": 30, "D": 16, "E": 14, "F": 16, "G": 16, "H": 14, "I": 16, "J": 3}.items():
    tb.column_dimensions[col].width = width

V = f"Ventes!$I${FIRST}:$I${LAST}"          # montants
VM = f"Ventes!$K${FIRST}:$K${LAST}"         # mois
VY = f"Ventes!$L${FIRST}:$L${LAST}"         # années
VQ = f"Ventes!$F${FIRST}:$F${LAST}"         # quantités
YR = f"{P}$C$4"

tb["B1"] = f'="Tableau de bord des ventes — "&{P}$C$3'
tb["B1"].font = font(20, True, NAVY)
tb["B2"] = f'="Année "&{P}$C$4&"  ·  montants en "&{P}$C$5&"  ·  mis à jour automatiquement à partir de l\'onglet Ventes"'
tb["B2"].font = font(10, color="64748B")
for c in "BCDEFGHI":
    tb[f"{c}3"].border = Border(bottom=Side(style="medium", color=ORANGE))

# Indicateurs clés (tuiles)
kpis = [
    ("B", "Chiffre d'affaires", "=C22", MONEY),
    ("C", "Objectif annuel", "=D22", MONEY),
    ("D", "Objectif atteint", '=IF(N(C5)=0,"",B5/C5)', "0%"),
    ("E", "Nombre de ventes", f'=COUNTIFS({VY},{YR},{V},">0")', "#,##0"),
    ("F", "Panier moyen", '=IF(N(E5)=0,"",ROUND(B5/E5,0))', MONEY),
    ("G", "Meilleur mois", '=IF(MAX(C10:C21)=0,"-",INDEX(B10:B21,MATCH(MAX(C10:C21),C10:C21,0)))', "@"),
    ("H", "Mois au-dessus de l'objectif", '=SUMPRODUCT((C10:C21>0)*(D10:D21>0)*(C10:C21>=D10:D21))', '0" / 12"'),
]
for col, label, formula, fmt in kpis:
    tb[f"{col}4"] = label
    tb[f"{col}4"].font = font(9, True, "FFFFFF")
    tb[f"{col}4"].fill = fill(NAVY)
    tb[f"{col}4"].alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    tb[f"{col}5"] = formula
    tb[f"{col}5"].number_format = fmt
    tb[f"{col}5"].font = font(15, True, BLUE if col != "D" else ORANGE)
    tb[f"{col}5"].fill = fill(LIGHT)
    tb[f"{col}5"].alignment = Alignment(horizontal="center", vertical="center")
tb.merge_cells("H4:I4")
tb.merge_cells("H5:I5")
tb.row_dimensions[4].height = 28
tb.row_dimensions[5].height = 36

# Ventes par mois
section(tb, "B8", "Ventes par mois")
for col, text in zip("BCDEFGHI", ["Mois", "CA réalisé", "Objectif", "Écart", "Objectif atteint", "Nombre de ventes", "CA cumulé", "Objectif cumulé"]):
    header(tb[f"{col}9"], text)
tb.row_dimensions[9].height = 30
for i, m in enumerate(MOIS):
    r = 10 + i
    tb[f"B{r}"] = m
    tb[f"B{r}"].font = font(10, True)
    tb[f"B{r}"].border = BOX
    calc(tb[f"C{r}"], f"=SUMIFS({V},{VM},{i + 1},{VY},{YR})", MONEY, bold=True)
    calc(tb[f"D{r}"], f"={P}C{9 + i}", MONEY)
    calc(tb[f"E{r}"], f"=C{r}-D{r}", MONEY)
    calc(tb[f"F{r}"], f'=IF(N(D{r})=0,"",C{r}/D{r})', "0%")
    calc(tb[f"G{r}"], f'=COUNTIFS({VM},{i + 1},{VY},{YR},{V},">0")', "#,##0")
    calc(tb[f"H{r}"], f"=SUM(C$10:C{r})", MONEY)
    calc(tb[f"I{r}"], f"=SUM(D$10:D{r})", MONEY)
tb["B22"] = "Total"
for col, f in {"C": "=SUM(C10:C21)", "D": "=SUM(D10:D21)", "E": "=C22-D22", "F": '=IF(N(D22)=0,"",C22/D22)', "G": "=SUM(G10:G21)"}.items():
    calc(tb[f"{col}22"], f, "0%" if col == "F" else ("#,##0" if col == "G" else MONEY), bold=True)
tb["B22"].font = font(10, True, "FFFFFF")
tb["B22"].fill = fill(NAVY)
for col in "CDEFG":
    tb[f"{col}22"].fill = fill(LIGHT)

green, amber, red = fill("DCFCE7"), fill("FEF3C7"), fill("FEE2E2")
for rng in ("F10:F22", "D5"):
    tb.conditional_formatting.add(rng, CellIsRule(operator="greaterThanOrEqual", formula=["1"], fill=green))
    tb.conditional_formatting.add(rng, CellIsRule(operator="between", formula=["0.8", "0.9999"], fill=amber))
    tb.conditional_formatting.add(rng, CellIsRule(operator="between", formula=["0.0001", "0.7999"], fill=red))
tb.conditional_formatting.add("E10:E22", CellIsRule(operator="lessThan", formula=["0"], font=Font(name=FONT, color="B91C1C", bold=False)))

# Top 10 des produits
section(tb, "B25", "Top 10 des produits (CA de l'année)")
for col, text in zip("BCDEF", ["Rang", "Produit", "CA (FCFA)", "Part du CA", "Quantité"]):
    header(tb[f"{col}26"], text)
KEY = f"{P}$L${P_FIRST}:$L${P_LAST}"
for k in range(1, 11):
    r = 26 + k
    tb[f"B{r}"] = k
    tb[f"B{r}"].font = font(10, True, ORANGE)
    tb[f"B{r}"].alignment = Alignment(horizontal="center")
    tb[f"B{r}"].border = BOX
    calc(tb[f"C{r}"], f'=IFERROR(INDEX({P}$G${P_FIRST}:$G${P_LAST},MATCH(LARGE({KEY},B{r}),{KEY},0)),"")')
    calc(tb[f"D{r}"], f'=IF(C{r}="","",INDEX({P}$J${P_FIRST}:$J${P_LAST},MATCH(C{r},{P}$G${P_FIRST}:$G${P_LAST},0)))', MONEY, bold=True)
    calc(tb[f"E{r}"], f'=IF(OR(C{r}="",N($C$22)=0),"",D{r}/$C$22)', PCT)
    calc(tb[f"F{r}"], f'=IF(C{r}="","",INDEX({P}$K${P_FIRST}:$K${P_LAST},MATCH(C{r},{P}$G${P_FIRST}:$G${P_LAST},0)))', "#,##0")
tb.conditional_formatting.add("D27:D36", DataBarRule(start_type="num", start_value=0, end_type="max", color="9DB7F5"))

# Par canal / par catégorie
section(tb, "B39", "Par canal de vente")
section(tb, "F39", "Par catégorie")
for col, text in zip("BCD", ["Canal", "CA (FCFA)", "Part du CA"]):
    header(tb[f"{col}40"], text)
for col, text in zip("FGH", ["Catégorie", "CA (FCFA)", "Part du CA"]):
    header(tb[f"{col}40"], text)
for i, src in enumerate(CANAUX):
    r = 41 + i
    calc(tb[f"B{r}"], f'=IF({P}E{src}="","",{P}E{src})')
    calc(tb[f"C{r}"], f'=IF(B{r}="","",SUMIFS({V},Ventes!$J${FIRST}:$J${LAST},B{r},{VY},{YR}))', MONEY, bold=True)
    calc(tb[f"D{r}"], f'=IF(OR(B{r}="",N($C$22)=0),"",C{r}/$C$22)', PCT)
for i, src in enumerate(CATS):
    r = 41 + i
    calc(tb[f"F{r}"], f'=IF({P}E{src}="","",{P}E{src})')
    calc(tb[f"G{r}"], f'=IF(F{r}="","",SUMIFS({V},Ventes!$E${FIRST}:$E${LAST},F{r},{VY},{YR}))', MONEY, bold=True)
    calc(tb[f"H{r}"], f'=IF(OR(F{r}="",N($C$22)=0),"",G{r}/$C$22)', PCT)

tb["B51"] = "Besoin d'un tableau de bord fait pour vos propres chiffres (stocks, trésorerie, clients, RH) ou d'une formation Excel ?"
tb["B51"].font = font(10, True, NAVY)
tb["B52"] = "Eden Performances · Fass Delorme, Dakar · +221 78 383 91 62 (WhatsApp) · edenperf.com"
tb["B52"].font = font(10, color=ORANGE)
tb["B52"].hyperlink = "https://edenperf.com/dashboards-excel-pme"

# ── Graphiques (à droite des tableaux) ──
months = Reference(tb, min_col=2, min_row=10, max_row=21)
bar = BarChart()
bar.type = "col"
bar.title = "CA réalisé et objectif par mois"
bar.add_data(Reference(tb, min_col=3, min_row=9, max_row=21), titles_from_data=True)
bar.set_categories(months)
bar.series[0].graphicalProperties.solidFill = BLUE
bar.series[0].graphicalProperties.line.solidFill = BLUE
bar.gapWidth = 60
bar.y_axis.number_format = "#,##0"
bar.y_axis.majorGridlines = None
line = LineChart()
line.add_data(Reference(tb, min_col=4, min_row=9, max_row=21), titles_from_data=True)
line.series[0].graphicalProperties.line.solidFill = ORANGE
line.series[0].graphicalProperties.line.width = 28000
line.series[0].smooth = False
bar += line
bar.legend.position = "b"
bar.height, bar.width = 9, 18
tidy_chart(bar)
tb.add_chart(bar, "K4")

top = BarChart()
top.type = "bar"
top.title = "Top 10 des produits"
top.add_data(Reference(tb, min_col=4, min_row=26, max_row=36), titles_from_data=True)
top.set_categories(Reference(tb, min_col=3, min_row=27, max_row=36))
top.series[0].graphicalProperties.solidFill = ORANGE
top.series[0].graphicalProperties.line.solidFill = ORANGE
top.x_axis.scaling.orientation = "maxMin"   # n° 1 en haut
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
top.y_axis.delete = True   # valeurs affichées sur les barres
tb.add_chart(top, "K24")

donut = DoughnutChart()
donut.title = "Répartition par canal"
donut.add_data(Reference(tb, min_col=3, min_row=40, max_row=46), titles_from_data=True)
donut.set_categories(Reference(tb, min_col=2, min_row=41, max_row=46))
donut.holeSize = 55
for idx, color in enumerate([BLUE, ORANGE, "5B7FD6", "F9A66C", NAVY, "94A3B8"]):
    pt = DataPoint(idx=idx)
    pt.graphicalProperties.solidFill = color
    pt.graphicalProperties.line.solidFill = "FFFFFF"
    donut.series[0].dPt.append(pt)
donut.legend.position = "r"
donut.height, donut.width = 8, 18
tidy_chart(donut, axes=False)
tb.add_chart(donut, "K42")

tb.freeze_panes = "A4"
tb.page_setup.orientation = "landscape"
tb.page_setup.fitToWidth = 1
tb.page_setup.fitToHeight = 1
tb.sheet_properties.pageSetUpPr.fitToPage = True
tb.print_area = "A1:U60"

# ════════════════════════════════ Mode d'emploi ════════════════════════════════
me = wb.create_sheet("Mode d'emploi", 0)
me.sheet_view.showGridLines = False
me.column_dimensions["A"].width = 2
me.column_dimensions["B"].width = 6
me.column_dimensions["C"].width = 100
me["B1"] = "Tableau de bord des ventes pour PME"
me["B1"].font = font(20, True, NAVY)
me["B2"] = "Modèle gratuit offert par Eden Performances (Dakar) · sans macro · Excel 2010 ou plus récent"
me["B2"].font = font(10, color="64748B")

steps = [
    ("1", "Onglet « Paramètres »", "Indiquez le nom de votre entreprise, l'année à analyser et vos objectifs de chiffre d'affaires mois par mois. "
                                   "Listez ensuite vos produits (nom, catégorie, prix de vente), vos canaux de vente et vos catégories."),
    ("2", "Onglet « Ventes »", "Saisissez une ligne par vente : date, n° de facture, client, produit (liste déroulante), quantité, remise éventuelle "
                               "et canal. Le prix, la catégorie et le montant se calculent tout seuls. Vous pouvez remplacer le prix sur une ligne si besoin."),
    ("3", "Onglet « Tableau de bord »", "Tout se met à jour automatiquement : chiffre d'affaires, objectif atteint, panier moyen, ventes mois par mois, "
                                        "top 10 des produits, répartition par canal et par catégorie. Changez l'année dans Paramètres pour voir une autre année."),
    ("4", "Effacer les exemples", f"Les ventes déjà saisies (lignes {FIRST} à {EXAMPLE_LAST} de l'onglet Ventes) et les produits sont des exemples fictifs. "
                                  "Sélectionnez les cellules jaunes de ces lignes et appuyez sur la touche Suppr : les formules (cellules grises) restent en place."),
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
    f"La feuille Ventes accepte {LAST - FIRST + 1} ventes. Au-delà, copiez la dernière ligne vers le bas : les formules suivent.",
    "Un produit doit être écrit exactement comme dans Paramètres : utilisez la liste déroulante pour éviter les fautes de frappe.",
    "Remise : saisissez un pourcentage (ex. 5%). Laissez vide s'il n'y a pas de remise.",
    "Les filtres de l'onglet Ventes permettent de retrouver les ventes d'un client, d'un produit ou d'un mois.",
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
me[f"B{r + 1}"] = ("Eden Performances crée des tableaux de bord Excel sur mesure à partir de vos propres fichiers "
                   "(ventes, stocks, trésorerie, clients, RH) et forme vos équipes à les utiliser.")
me[f"B{r + 1}"].font = font(10)
me[f"B{r + 1}"].alignment = Alignment(wrap_text=True)
me.merge_cells(f"B{r + 1}:C{r + 1}")
me.row_dimensions[r + 1].height = 30
me[f"B{r + 2}"] = "Devis gratuit : +221 78 383 91 62 (WhatsApp) · edenperf.com/dashboards-excel-pme"
me[f"B{r + 2}"].font = font(11, True, ORANGE)
me[f"B{r + 2}"].hyperlink = "https://edenperf.com/dashboards-excel-pme"
me.merge_cells(f"B{r + 2}:C{r + 2}")

# Ordre des onglets : Mode d'emploi, Tableau de bord, Ventes, Paramètres ; ouverture sur le tableau de bord
wb._sheets = [me, tb, ve, pa]
wb.active = 1
for ws in wb.worksheets:
    ws.sheet_view.tabSelected = ws is tb

wb.properties.title = "Tableau de bord des ventes pour PME"
wb.properties.creator = "Eden Performances"
wb.properties.subject = "Modèle Excel gratuit"
wb.save(OUT)
print(OUT, len(rows), "ventes d'exemple, lignes", FIRST, "a", EXAMPLE_LAST, "- CA attendu", CHECK_TOTAL)
