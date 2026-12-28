"""Add links to weakly linked posts in the "Related Reading" box of posts on the
same topic. Safe to re-run: a link that is already in the box is skipped.

Run:  python .seo/add_related.py
"""
import html
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

# target post -> posts whose Related Reading box should link to it
LINKS = {
    'are-solo-ads-worth-it': ['solo-ads-cost', 'solo-ad-roi', 'spot-bad-solo-ad-vendors', 'solo-ads-vs-facebook-ads'],
    'solo-ads-for-affiliate-beginners': ['what-are-solo-ads', 'tier-1-traffic-clickbank', 'email-traffic-affiliate-funnels', 'funnel-build-for-solo-ads'],
    'solo-ads-for-personal-development': ['best-niches-for-solo-ads', 'solo-ads-for-weight-loss', 'solo-ads-for-make-money-online'],
    'solo-ads-for-weight-loss': ['best-niches-for-solo-ads', 'solo-ads-for-personal-development', 'solo-ads-for-crypto'],
    'solo-ads-for-crypto': ['best-niches-for-solo-ads', 'solo-ads-for-make-money-online', 'solo-ads-for-weight-loss'],
    'ai-tools-solo-ad-marketing': ['subject-lines-for-solo-ads', 'email-swipe-templates', 'ab-testing-solo-ads'],
    'best-autoresponders-solo-ads': ['follow-up-email-sequence', 'funnel-build-for-solo-ads', 'clickmagick-solo-ad-tracking'],
    'solo-ads-vs-facebook-ads': ['are-solo-ads-worth-it', 'email-traffic-affiliate-funnels', 'solo-ads-cost'],
    'solo-ads-2027': ['what-are-solo-ads', 'are-solo-ads-worth-it', 'how-to-run-a-solo-ad-campaign', 'best-autoresponders-solo-ads'],
    'solo-ads-budget-2027': ['solo-ads-cost', 'solo-ad-roi', 'scaling-solo-ads', 'how-to-run-a-solo-ad-campaign'],
    'how-to-run-a-solo-ad-campaign': ['solo-ad-mistakes', 'funnel-build-for-solo-ads', 'follow-up-email-sequence', 'are-solo-ads-worth-it'],
    'solo-ads-for-mlm': ['best-niches-for-solo-ads', 'solo-ads-for-make-money-online', 'what-are-solo-ads', 'email-traffic-affiliate-funnels'],
    'free-solo-ads': ['solo-ads-cost', 'what-are-solo-ads', 'are-solo-ads-worth-it', 'solo-ads-budget-2027'],
    'tier-1-traffic-clickbank': ['solo-ads-for-affiliate-beginners', 'solo-ads-for-make-money-online', 'email-traffic-affiliate-funnels'],
    'find-business-leads-google-maps': ['ai-tools-solo-ad-marketing', 'subject-lines-for-solo-ads'],
    'ezine-ads-vs-solo-ads': ['what-are-solo-ads', 'solo-ads-vs-facebook-ads', 'free-solo-ads', 'solo-ads-cost'],
    'solo-ads-for-ecommerce': ['best-niches-for-solo-ads', 'are-solo-ads-worth-it', 'solo-ads-vs-facebook-ads', 'what-are-solo-ads'],
    'cheap-solo-ads': ['solo-ads-cost', 'free-solo-ads', 'are-solo-ads-worth-it', 'solo-ads-budget-2027'],
    'udimi-review': ['spot-bad-solo-ad-vendors', 'what-are-solo-ads', 'solo-ads-cost'],
    'solo-ads-marketplace': ['what-are-solo-ads', 'spot-bad-solo-ad-vendors', 'how-to-run-a-solo-ad-campaign'],
    'how-to-buy-solo-ads': ['what-are-solo-ads', 'how-to-run-a-solo-ad-campaign', 'solo-ads-for-affiliate-beginners', 'cheap-solo-ads', 'solo-ads-marketplace', 'solo-ad-mistakes'],
}


def title_of(slug):
    s = open(os.path.join(ROOT, 'blog', slug + '.html'), encoding='utf-8').read()
    m = re.search(r'<h1[^>]*>(.*?)</h1>', s, re.S)
    t = re.sub(r'<[^>]+>', '', m.group(1))
    return html.unescape(re.sub(r'\s+', ' ', t).strip())


def main():
    for target, sources in LINKS.items():
        href = '/blog/' + target
        li = '        <li><a href="%s">%s</a></li>\n' % (href, html.escape(title_of(target), quote=False))
        for src in sources:
            path = os.path.join(ROOT, 'blog', src + '.html')
            s = open(path, encoding='utf-8').read()
            box = re.search(r'<div class="related-posts".*?</ul>', s, re.S)
            if not box:
                print('NO BOX', src)
                continue
            b = box.group(0)
            if re.search(r'href="(/blog/|\.\./blog/|)%s"' % re.escape(target), b):
                continue
            # put it before the "Browse packages" line if there is one, else at the end
            m = re.search(r'\n[ \t]*<li><a href="[^"]*services[^"]*"[^\n]*</li>', b)
            if m:
                nb = b[:m.start()] + '\n' + li.rstrip('\n') + b[m.start():]
            else:
                i = b.rfind('</ul>')
                head = b[:i].rstrip(' ')
                nb = head + li.lstrip('\n') + '      </ul>'
            s = s[:box.start()] + nb + s[box.end():]
            with open(path, 'w', encoding='utf-8', newline='') as f:
                f.write(s)
            print('%-34s -> %s' % (src, target))


if __name__ == '__main__':
    main()
