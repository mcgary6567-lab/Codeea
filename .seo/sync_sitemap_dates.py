"""Set each sitemap <lastmod> to the page's own "dateModified" (the date the
page shows as "Updated"), so Google sees one honest date per page.

Run:  python .seo/sync_sitemap_dates.py
Pages without a dateModified keep their sitemap date. When you really update
a post, change its dateModified (schema + the visible "Updated" line) first,
then run this.
"""
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = 'https://ihsansoloads.com'


def page_file(path):
    if path == '/':
        return os.path.join(ROOT, 'index.html')
    return os.path.join(ROOT, path.lstrip('/') + '.html')


def main():
    sm_path = os.path.join(ROOT, 'sitemap.xml')
    sm = open(sm_path, encoding='utf-8').read()

    def fix(m):
        loc, lastmod = m.group(2), m.group(4)
        f = page_file(loc[len(SITE):] or '/')
        if os.path.exists(f):
            d = re.search(r'"dateModified":\s*"(\d{4}-\d{2}-\d{2})', open(f, encoding='utf-8').read())
            if d and d.group(1) != lastmod:
                print('%-50s %s -> %s' % (loc[len(SITE):], lastmod, d.group(1)))
                lastmod = d.group(1)
        return m.group(1) + loc + m.group(3) + lastmod + m.group(5)

    new = re.sub(r'(<loc>)([^<]+)(</loc>\s*<lastmod>)([^<]+)(</lastmod>)', fix, sm)
    if new != sm:
        with open(sm_path, 'w', encoding='utf-8', newline='') as fh:
            fh.write(new)


if __name__ == '__main__':
    main()
