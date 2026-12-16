"""
Image d'aperçu (1920 × 1080) d'un modèle Excel pour le site :
capture du tableau de bord (exportée depuis Excel) mise dans une fenêtre Excel, sur fond aux couleurs Eden.

    python docs/modeles/generer_apercu.py chemin/capture.png [coupe]   (nécessite Pillow)
        → modèle « Tableau de bord des ventes » (réglages par défaut)
    python docs/modeles/generer_apercu.py capture.png 1 --fichier gestion-de-stock-pme.xlsx \
        --onglets "Mode d'emploi,Tableau de bord,Mouvements,Articles,Paramètres" --sortie apercu-gestion-stock.jpg
"""

import argparse
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

W, H = 1920, 1080
NAVY, BLUE, ORANGE, GREEN = (6, 17, 49), (11, 63, 181), (242, 112, 28), (33, 115, 70)
FONTS = Path("C:/Windows/Fonts")

parser = argparse.ArgumentParser()
parser.add_argument("capture")
parser.add_argument("coupe", nargs="?", type=float, default=0.952)   # part de la hauteur gardée (coupe sous le Top 10)
parser.add_argument("--fichier", default="tableau-de-bord-ventes-pme.xlsx")
parser.add_argument("--onglets", default="Mode d'emploi,Tableau de bord,Ventes,Paramètres")
parser.add_argument("--sortie", default="apercu-tableau-de-bord-ventes.jpg")
args = parser.parse_args()
OUT = Path(__file__).with_name(args.sortie)
TABS_NAMES = args.onglets.split(",")

capture = Image.open(args.capture).convert("RGB")
crop_ratio = args.coupe
capture = capture.crop((0, 0, capture.width, int(capture.height * crop_ratio)))


def font(size, bold=False):
    return ImageFont.truetype(str(FONTS / ("arialbd.ttf" if bold else "arial.ttf")), size)


# ── Fond : dégradé bleu nuit → bleu marque + halos ──
bg = Image.new("RGB", (W, H), NAVY)
big = Image.linear_gradient("L").resize((2 * W, 2 * W))
grad = big.rotate(-35, resample=Image.BICUBIC).crop((W // 2, W - H // 2, W // 2 + W, W - H // 2 + H))
bg = Image.composite(Image.new("RGB", (W, H), BLUE), bg, grad.point(lambda v: int(v * 0.75)))
glow = Image.new("RGBA", (W, H), (0, 0, 0, 0))
gd = ImageDraw.Draw(glow)
gd.ellipse((1250, 600, 2250, 1500), fill=ORANGE + (120,))
gd.ellipse((-400, -500, 700, 450), fill=(60, 110, 230, 110))
bg = Image.alpha_composite(bg.convert("RGBA"), glow.filter(ImageFilter.GaussianBlur(170)))

# Quadrillage discret
grid = Image.new("RGBA", (W, H), (0, 0, 0, 0))
gr = ImageDraw.Draw(grid)
for x in range(0, W, 64):
    gr.line((x, 0, x, H), fill=(255, 255, 255, 10))
for y in range(0, H, 64):
    gr.line((0, y, W, y), fill=(255, 255, 255, 10))
bg = Image.alpha_composite(bg, grid)

# ── Fenêtre Excel ──
TITLE, TABS = 54, 40
win_w = 1680
content_h = round(capture.height * win_w / capture.width)
max_content = H - 2 * 56 - TITLE - TABS
if content_h > max_content:
    content_h = max_content
    win_w = round(capture.width * content_h / capture.height)
win_h = TITLE + content_h + TABS
x0, y0 = (W - win_w) // 2, (H - win_h) // 2
R = 18

shadow = Image.new("RGBA", (W, H), (0, 0, 0, 0))
ImageDraw.Draw(shadow).rounded_rectangle((x0, y0 + 24, x0 + win_w, y0 + win_h + 24), R, fill=(0, 0, 0, 150))
bg = Image.alpha_composite(bg, shadow.filter(ImageFilter.GaussianBlur(36)))

win = Image.new("RGB", (win_w, win_h), "white")
d = ImageDraw.Draw(win)
d.rectangle((0, 0, win_w, TITLE), fill=GREEN)
for i, c in enumerate([(255, 95, 87), (254, 188, 46), (40, 200, 64)]):
    d.ellipse((22 + i * 30, TITLE // 2 - 8, 38 + i * 30, TITLE // 2 + 8), fill=c)
d.rounded_rectangle((128, 13, 160, 41), 5, fill="white")
d.text((144, 27), "X", font=font(20, True), fill=GREEN, anchor="mm")
d.text((176, TITLE // 2), args.fichier, font=font(21, True), fill="white", anchor="lm")

win.paste(capture.resize((win_w, content_h), Image.LANCZOS), (0, TITLE))

ty = TITLE + content_h
d.rectangle((0, ty, win_w, win_h), fill=(243, 244, 246))
d.line((0, ty, win_w, ty), fill=(214, 218, 224), width=2)
x = 24
for name in TABS_NAMES:
    f = font(17, name == "Tableau de bord")
    tw = d.textlength(name, font=f)
    if name == "Tableau de bord":
        d.rectangle((x - 14, ty, x + tw + 14, win_h), fill="white")
        d.line((x - 14, win_h - 4, x + tw + 14, win_h - 4), fill=GREEN, width=4)
    d.text((x, ty + TABS // 2), name, font=f, fill=GREEN if name == "Tableau de bord" else (75, 85, 99), anchor="lm")
    x += tw + 40

mask = Image.new("L", (win_w, win_h), 0)
ImageDraw.Draw(mask).rounded_rectangle((0, 0, win_w - 1, win_h - 1), R, fill=255)
bg.paste(win, (x0, y0), mask)

# Pastille « Gratuit » sur le coin de la fenêtre
badge = Image.new("RGBA", (W, H), (0, 0, 0, 0))
bd = ImageDraw.Draw(badge)
bx, by = x0 + win_w - 210, y0 - 26
bd.rounded_rectangle((bx, by, bx + 190, by + 52), 26, fill=ORANGE + (255,))
bd.text((bx + 95, by + 26), "GRATUIT", font=font(24, True), fill="white", anchor="mm")
bg = Image.alpha_composite(bg, badge)

bg.convert("RGB").save(OUT, quality=90, optimize=True, progressive=True)
print(OUT, f"{OUT.stat().st_size // 1024} Ko", f"fenêtre {win_w}x{win_h}")
