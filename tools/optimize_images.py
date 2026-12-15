#!/usr/bin/env python3
"""Turn photos (jpg/png) into the webp set the template uses.

    python3 tools/optimize_images.py <папка-с-фото> <sites/домен/img> [--og hero.jpg]

For every photo `name.jpg` it writes `name-<ширина>.webp` for widths 600/800/1000/1200/1600
(never larger than the original). In site.json point to the biggest one, e.g. "img/hero-1600.webp":
the template finds the other widths itself and builds srcset + lazy loading.
--og <file> also writes img/og.jpg (1200x630, for social previews).
"""
import sys, os
from PIL import Image, ImageOps

WIDTHS = (600, 800, 1000, 1200, 1600)

def main():
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    og = sys.argv[sys.argv.index('--og') + 1] if '--og' in sys.argv else None
    if og in args: args.remove(og)
    if len(args) != 2: sys.exit(__doc__)
    src, dst = args
    os.makedirs(dst, exist_ok=True)
    for f in sorted(os.listdir(src)):
        stem, ext = os.path.splitext(f)
        if ext.lower() not in ('.jpg', '.jpeg', '.png'): continue
        im = ImageOps.exif_transpose(Image.open(os.path.join(src, f))).convert('RGB')
        sizes = [w for w in WIDTHS if w <= im.width] or [im.width]
        if im.width not in sizes and im.width < max(WIDTHS) and im.width > sizes[-1]: sizes.append(im.width)
        for w in sizes:
            out = im if w == im.width else im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)
            path = os.path.join(dst, f'{stem}-{w}.webp')
            out.save(path, 'WEBP', quality=68, method=6)
            print(f'{path}  {os.path.getsize(path) // 1024} KB')
    if og:
        im = ImageOps.fit(ImageOps.exif_transpose(Image.open(os.path.join(src, og))).convert('RGB'), (1200, 630), Image.LANCZOS)
        im.save(os.path.join(dst, 'og.jpg'), 'JPEG', quality=82, optimize=True, progressive=True)
        print('og.jpg written')

if __name__ == '__main__':
    main()
