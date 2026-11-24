"""Cut product photos out of their white studio background -> transparent PNGs in ./cut/.

Run:  python cutout.py      (needs Pillow; reads assets/images/products/*.webp)
"""
import os
from PIL import Image, ImageDraw, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, '..', '..', 'assets', 'images', 'products')
OUT = os.path.join(HERE, 'cut')
os.makedirs(OUT, exist_ok=True)

PRODUCTS = [
    'asus-rog-strix-g16-gaming-laptop-rtx-4060',
    'msi-katana-15-gaming-laptop-core-i7-rtx-4060',
    'zestbook-pro-14-core-i7-16gb-ram-512gb-ssd',
    'hp-envy-14-core-ultra-7-16gb-ram-1tb-ssd',
    'g-skill-ripjaws-32gb-2x16gb-ddr5-6000mhz-kit',
    'corsair-vengeance-32gb-2x16gb-ddr5-5600mhz-kit',
    'samsung-980-pro-2tb-nvme-pcie-4-0-ssd',
    'wd-black-sn850x-2tb-nvme-ssd',
    'custom-workstation-tower-core-i9-32gb-rtx-4070',
]

THRESH = 238  # a pixel counts as "background white" when all channels exceed this

for name in PRODUCTS:
    im = Image.open(os.path.join(SRC, name + '.webp')).convert('RGB')
    w, h = im.size
    px = im.load()

    # Binary map of near-white pixels (255) vs product (0)
    white = Image.new('L', (w, h), 0)
    wp = white.load()
    for y in range(h):
        for x in range(w):
            r, g, b = px[x, y]
            if r > THRESH and g > THRESH and b > THRESH:
                wp[x, y] = 255

    # Only white regions connected to the border are background (keeps white parts inside the product)
    for x in range(0, w, 4):
        for y in (0, h - 1):
            if wp[x, y] == 255:
                ImageDraw.floodfill(white, (x, y), 128)
    for y in range(0, h, 4):
        for x in (0, w - 1):
            if wp[x, y] == 255:
                ImageDraw.floodfill(white, (x, y), 128)

    alpha = white.point(lambda v: 0 if v == 128 else 255)
    alpha = alpha.filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(0.8))  # soften fringe

    rgba = im.copy()
    rgba.putalpha(alpha)
    bbox = alpha.point(lambda v: 255 if v > 20 else 0).getbbox()
    if bbox:
        rgba = rgba.crop(bbox)
    rgba.save(os.path.join(OUT, name + '.png'))
    print(name, rgba.size)

# The workstation photo has a floor reflection: crop it off and save as tower.png
tower = Image.open(os.path.join(OUT, 'custom-workstation-tower-core-i9-32gb-rtx-4070.png'))
tw, th = tower.size
tower = tower.crop((0, 0, tw, int(th * 0.875)))
tower = tower.crop(tower.getbbox())
tower.save(os.path.join(OUT, 'tower.png'))
print('tower', tower.size)
