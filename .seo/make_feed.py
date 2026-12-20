"""Build /feed.xml (RSS 2.0) from the blog posts.

Run from the site root after adding or updating a post:
    python -I -X utf8 .seo/make_feed.py
Reads each blog/*.html: title (h1), meta description, datePublished and
dateModified from the Article data. Newest post first.
"""
import glob, html, io, json, os, re
from datetime import datetime, timezone
from email.utils import format_datetime
from xml.sax.saxutils import escape

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BASE = 'https://ihsansoloads.com'


def rfc822(day):
    d = datetime.strptime(day[:10], '%Y-%m-%d').replace(hour=8, tzinfo=timezone.utc)
    return format_datetime(d, usegmt=True)


items = []
for path in glob.glob(os.path.join(ROOT, 'blog', '*.html')):
    s = io.open(path, encoding='utf-8').read()
    art = None
    for block in re.findall(r'<script type="application/ld\+json">(.*?)</script>', s, re.S):
        try:
            d = json.loads(block)
        except ValueError:
            continue
        if isinstance(d, dict) and d.get('@type') in ('Article', 'BlogPosting'):
            art = d
            break
    if not art or 'datePublished' not in art:
        print('skipped (no Article data):', os.path.basename(path))
        continue
    h1 = re.search(r'<h1[^>]*>(.*?)</h1>', s, re.S)
    title = html.unescape(re.sub(r'<[^>]+>', '', h1.group(1)).strip()) if h1 else html.unescape(art.get('headline', ''))
    desc = re.search(r'<meta name="description" content="([^"]*)"', s)
    slug = os.path.basename(path)[:-5]
    items.append({
        'title': title,
        'url': BASE + '/blog/' + slug,
        'desc': html.unescape(desc.group(1)) if desc else '',
        'pub': art['datePublished'][:10],
        'mod': art.get('dateModified', art['datePublished'])[:10],
    })

items.sort(key=lambda i: (i['pub'], i['url']), reverse=True)
last = max(i['mod'] for i in items)

out = ['<?xml version="1.0" encoding="UTF-8"?>',
       '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">',
       '<channel>',
       '  <title>Ihsan Solo Ads Blog</title>',
       '  <link>' + BASE + '/blog</link>',
       '  <description>Guides on buying solo ads, building an email list and running affiliate funnels.</description>',
       '  <language>en-us</language>',
       '  <lastBuildDate>' + rfc822(last) + '</lastBuildDate>',
       '  <atom:link href="' + BASE + '/feed.xml" rel="self" type="application/rss+xml"/>']
for i in items:
    out += ['  <item>',
            '    <title>' + escape(i['title']) + '</title>',
            '    <link>' + i['url'] + '</link>',
            '    <guid isPermaLink="true">' + i['url'] + '</guid>',
            '    <pubDate>' + rfc822(i['pub']) + '</pubDate>',
            '    <description>' + escape(i['desc']) + '</description>',
            '  </item>']
out += ['</channel>', '</rss>', '']

io.open(os.path.join(ROOT, 'feed.xml'), 'w', encoding='utf-8', newline='\n').write('\n'.join(out))
print('feed.xml:', len(items), 'posts, last change', last)
