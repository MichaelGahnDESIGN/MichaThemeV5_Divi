# Platzhalter Bild fürs Theme (1200x900), eigene Grafik ohne fremde Logos
#   python3 tools/screenshot_bauen.py
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

ziel = Path(__file__).resolve().parent.parent / "michatheme-v5-divi" / "screenshot.png"
schwarz, weiss, rot = (22, 24, 28), (255, 255, 255), (200, 22, 26)

bild = Image.new("RGB", (1200, 900), schwarz)
z = ImageDraw.Draw(bild)
z.polygon([(1200, 260), (1200, 900), (560, 900)], fill=rot)


def schrift(groesse):
    for pfad in ("/System/Library/Fonts/Helvetica.ttc", "DejaVuSans-Bold.ttf"):
        try:
            return ImageFont.truetype(pfad, groesse)
        except OSError:
            pass
    return ImageFont.load_default(groesse)


z.text((90, 120), "MichaChildV5", font=schrift(84), fill=weiss)
z.text((90, 240), "Child-Theme für Divi 5", font=schrift(40), fill=weiss)
z.text((90, 300), "Vorschaubild folgt", font=schrift(40), fill=weiss)
bild.save(ziel, optimize=True)
print(ziel)
