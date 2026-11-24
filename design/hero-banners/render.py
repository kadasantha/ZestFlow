"""Render banners.html (#1..#4) with headless Chrome and export them as the site's hero WebP files.

Run:  python cutout.py   (once, creates ./cut/)
      python render.py   (writes ../../assets/images/hero/hero-*.webp)
"""
import os
import subprocess
from PIL import Image

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, '..', '..', 'assets', 'images', 'hero')
CHROME = r'C:\Program Files\Google\Chrome\Application\chrome.exe'
NAMES = ['hero-shop', 'hero-repair', 'hero-tracking', 'hero-upgrades']

page = 'file:///' + os.path.join(HERE, 'banners.html').replace('\\', '/')
for i, name in enumerate(NAMES, 1):
    png = os.path.join(HERE, f'render-{i}.png')
    subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--window-size=1920,760',
                    '--virtual-time-budget=4000', '--allow-file-access-from-files',
                    f'--screenshot={png}', f'{page}#{i}'], check=True, capture_output=True)
    target = os.path.join(OUT, name + '.webp')
    Image.open(png).convert('RGB').save(target, 'WEBP', quality=82, method=6)
    os.remove(png)
    print(f'{name}.webp  {os.path.getsize(target) // 1024} KB')
