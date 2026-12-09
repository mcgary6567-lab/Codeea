"""Make a 1200x630 share image for every page and point the page's tags at it.

Run from anywhere:  python .seo/make_og.py [--only blog/solo-ad-roi.html]
Needs Google Chrome (headless) and Pillow. Re-run after adding or renaming a
page; pages that already have their own image are only re-drawn.

What it changes in each page:
  * og:image and twitter:image -> /images/og/<slug>.jpg
  * og:image:width / og:image:height / og:image:alt (added when missing)
  * schema.org "image" fields that pointed at og-home.svg -> the new JPG
The home page keeps images/og-home.png; Lead Agent pages keep their own image.
"""
import html
import os
import re
import subprocess
import sys
import tempfile

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = 'https://ihsansoloads.com'
CHROME = r'C:\Program Files\Google\Chrome\Application\chrome.exe'
SKIP = {'index.html', '404.html', 'lead-agent.html', 'lead-agent-offer.html'}

LABELS = {
    'about.html': 'About us',
    'contact.html': 'Contact',
    'services.html': 'Packages & pricing',
    'testimonials.html': 'Buyer reviews',
    'blog.html': 'Solo ads blog',
    'free-solo-ads-roi-calculator.html': 'Free tool',
    'solo-ad-vendor-checker.html': 'Free tool',
    'solo-ads-industry-stats.html': 'Original data',
    'best-solo-ads-vendors.html': 'Vendor comparison',
    'udimi-alternative.html': 'Vendor comparison',
    'igor-solo-ads-alternative.html': 'Vendor comparison',
    '10dollarsoloads-alternative.html': 'Vendor comparison',
    'petar-solo-ads-alternative.html': 'Vendor comparison',
    'ihsan-solo-ads-review.html': 'Honest review',
    'privacy.html': 'Policy',
    'terms.html': 'Policy',
    'refunds.html': 'Policy',
}

LOGO = ('<svg viewBox="0 0 400 400" width="64" height="64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        '<stop offset="0" stop-color="#4F46E5"/><stop offset="1" stop-color="#EC4899"/></linearGradient></defs>'
        '<rect width="400" height="400" rx="80" fill="url(#g)"/>'
        '<path d="M280 80 L180 210" stroke="#fff" stroke-width="28" stroke-linecap="round"/>'
        '<path d="M280 80 L200 360 L140 220 L60 180 Z" fill="#fff" opacity="0.95"/></svg>')

TEMPLATE = """<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:Jak;src:url('{fonts}/jakarta-var-latin.woff2') format('woff2');font-weight:200 800}}
@font-face{{font-family:Int;src:url('{fonts}/inter-var-latin.woff2') format('woff2');font-weight:100 900}}
*{{margin:0;padding:0;box-sizing:border-box}}
html,body{{width:1200px;height:630px;overflow:hidden}}
body{{background:linear-gradient(135deg,#0F172A 0%,#151a3b 60%,#1e1b4b 100%);color:#fff;font-family:Int,sans-serif;position:relative}}
.c1{{position:absolute;right:-90px;top:-110px;width:440px;height:440px;border-radius:50%;background:#1e1b5c;opacity:.85}}
.c2{{position:absolute;left:-120px;bottom:-170px;width:420px;height:420px;border-radius:50%;background:#3b1d4a;opacity:.55}}
.wrap{{position:absolute;inset:0;padding:58px 64px;display:flex;flex-direction:column}}
.brand{{display:flex;align-items:center;gap:18px;font:700 34px Jak,sans-serif}}
.brand svg{{border-radius:14px}}
.bar{{width:120px;height:4px;border-radius:2px;background:linear-gradient(90deg,#4F46E5,#EC4899);margin:30px 0 30px}}
.label{{align-self:flex-start;font:600 22px Int,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#FDBA74;
  border:1.5px solid rgba(251,146,60,.55);border-radius:999px;padding:8px 20px;margin-bottom:26px}}
h1{{font:800 {size}px/1.12 Jak,sans-serif;letter-spacing:-.01em;max-width:1040px}}
h1 .hl{{background:linear-gradient(90deg,#F97316,#EC4899);-webkit-background-clip:text;background-clip:text;color:transparent}}
.foot{{margin-top:auto;display:flex;justify-content:space-between;align-items:flex-end;font:500 24px Int,sans-serif;color:#94A3B8}}
.foot b{{color:#CBD5E1;font-weight:600}}
</style></head><body><div class="c1"></div><div class="c2"></div><div class="wrap">
<div class="brand">{logo}<span>Ihsan Solo Ads</span></div><div class="bar"></div>
<div class="label">{label}</div><h1>{title}</h1>
<div class="foot"><span>90% Tier-1 traffic &middot; 40%+ opt-ins &middot; risk-free guarantee</span><b>ihsansoloads.com</b></div>
</div></body></html>"""


def pages():
    out = []
    for name in sorted(os.listdir(ROOT)):
        if name.endswith('.html') and not name.startswith('google'):
            out.append(name)
    for name in sorted(os.listdir(os.path.join(ROOT, 'blog'))):
        if name.endswith('.html'):
            out.append('blog/' + name)
    return [p for p in out if p not in SKIP]


def meta(s, prop):
    m = re.search(r'<meta\s+property="%s"\s+content="([^"]*)"' % re.escape(prop), s)
    return html.unescape(m.group(1)) if m else None


def esc(t):
    # keep hyphenated words such as "Tier-1" on one line
    return re.sub(r'(\S+-\S+)', r'<span style="white-space:nowrap">\1</span>', html.escape(t))


def title_html(t):
    t = re.sub(r'\s*\|\s*Ihsan Solo Ads\s*$', '', t).strip()
    # colour the part after the first colon or question mark
    m = re.match(r'^(.+?[:?])\s+(.+)$', t)
    if m and len(m.group(1)) >= 8:
        head = esc(m.group(1)) + ' '
        return head + '<span class="hl">' + esc(m.group(2)) + '</span>', t
    return esc(t), t


def render(page, title, label, out_jpg):
    inner, plain = title_html(title)
    n = len(plain)
    size = 76 if n <= 32 else 68 if n <= 44 else 62
    fonts = 'file:///' + os.path.join(ROOT, 'fonts').replace('\\', '/')
    doc = TEMPLATE.format(fonts=fonts, size=size, logo=LOGO, label=html.escape(label), title=inner)
    with tempfile.TemporaryDirectory() as tmp:
        src = os.path.join(tmp, 'og.html')
        png = os.path.join(tmp, 'og.png')
        with open(src, 'w', encoding='utf-8') as f:
            f.write(doc)
        subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars',
                        '--force-device-scale-factor=1', '--window-size=1200,630',
                        '--virtual-time-budget=3000', '--user-data-dir=' + os.path.join(tmp, 'prof'),
                        '--screenshot=' + png, 'file:///' + src.replace('\\', '/')],
                       check=True, capture_output=True, timeout=90)
        im = Image.open(png).convert('RGB')
        if im.size != (1200, 630):
            im = im.crop((0, 0, 1200, 630))
        im.save(out_jpg, 'JPEG', quality=86, optimize=True, progressive=True)


def patch(s, img_url, alt):
    alt_attr = html.escape(alt, quote=True)
    s = re.sub(r'(<meta\s+property="og:image"\s+content=")[^"]*(")', r'\g<1>' + img_url + r'\2', s, count=1)
    if 'og:image:width' not in s:
        s = re.sub(r'(<meta\s+property="og:image"\s+content="[^"]*">)',
                   r'\1\n<meta property="og:image:width" content="1200">'
                   r'\n<meta property="og:image:height" content="630">'
                   '\n<meta property="og:image:alt" content="' + alt_attr.replace('\\', '\\\\') + '">', s, count=1)
    if re.search(r'<meta\s+name="twitter:image"', s):
        s = re.sub(r'(<meta\s+name="twitter:image"\s+content=")[^"]*(")', r'\g<1>' + img_url + r'\2', s, count=1)
    else:
        s = re.sub(r'(<meta\s+name="twitter:card"\s+content="[^"]*">)',
                   r'\1\n<meta name="twitter:image" content="' + img_url + '">', s, count=1)
    s = s.replace(SITE + '/images/og-home.svg', img_url)
    # an article's schema "image" should be its own picture, not the home one
    if not img_url.endswith('/og-home.png'):
        s = s.replace('"image": "' + SITE + '/images/og-home.png"', '"image": "' + img_url + '"')
    return s


def main():
    only = sys.argv[sys.argv.index('--only') + 1] if '--only' in sys.argv else None
    os.makedirs(os.path.join(ROOT, 'images', 'og'), exist_ok=True)
    for page in pages():
        if only and page != only:
            continue
        path = os.path.join(ROOT, page)
        s = open(path, encoding='utf-8').read()
        title = meta(s, 'og:title') or re.search(r'<title>(.*?)</title>', s, re.S).group(1)
        title = html.unescape(title)
        label = LABELS.get(page, 'Solo ads guide' if page.startswith('blog/') else 'Ihsan Solo Ads')
        slug = page[:-5].replace('/', '-')
        rel = 'images/og/%s.jpg' % slug
        render(page, title, label, os.path.join(ROOT, rel))
        new = patch(s, SITE + '/' + rel, re.sub(r'\s*\|\s*Ihsan Solo Ads\s*$', '', title))
        if new != s:
            with open(path, 'w', encoding='utf-8', newline='') as f:
                f.write(new)
        print('%-45s %s' % (page, rel))
    # home page: keep its PNG, add size/alt and swap the SVG in its schema
    if not only or only == 'index.html':
        path = os.path.join(ROOT, 'index.html')
        s = open(path, encoding='utf-8').read()
        new = patch(s, SITE + '/images/og-home.png', 'Ihsan Solo Ads: premium Tier-1 solo ads that convert')
        if new != s:
            with open(path, 'w', encoding='utf-8', newline='') as f:
                f.write(new)


if __name__ == '__main__':
    main()
