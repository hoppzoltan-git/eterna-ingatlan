#!/usr/bin/env python3
"""Statikus bemutató-export a teszt WordPressből (relatív linkekkel, bárhol tárolható)."""
import os, re, json, shutil, sys, urllib.request, urllib.parse, posixpath, html

BASE = 'http://localhost:8080'
SITE = '/tmp/site'
OUT = sys.argv[1] if len(sys.argv) > 1 else '/home/claude/out/demo'
HERE = os.path.dirname(os.path.abspath(__file__))

ASSET_RE = re.compile(r'\.(css|js|png|jpe?g|gif|svg|webp|woff2?|ttf|eot|ico|json|map)$', re.I)
SKIP = ('/wp-admin', '/wp-login', '/wp-json', '/feed', '/xmlrpc', '/comments', '/wp-sitemap', '/?p=')


def fetch(url):
    with urllib.request.urlopen(url, timeout=60) as r:
        return r.read().decode('utf-8')


def target_of(url):
    """(fájl a kimenetben, hash, oldal-e) egy localhost URL-hez."""
    u = urllib.parse.urlsplit(html.unescape(url))
    path = urllib.parse.unquote(u.path or '/')
    q = urllib.parse.parse_qs(u.query)
    if ASSET_RE.search(path):
        return path.lstrip('/'), '', False
    lang = q.pop('lang', [''])[0]
    frag = ''
    if path.rstrip('/') == '/ingatlanok':
        nezet = q.pop('nezet', [''])[0]
        if nezet == 'terkep':
            path = '/ingatlanok/terkep/'
        rest = {k: v[0] for k, v in q.items() if v and v[0] not in ('', '0')}
        if rest:
            frag = '#' + urllib.parse.urlencode(rest)
    prefix = 'en/' if lang == 'en' else ''
    p = path.strip('/')
    f = prefix + (p + '/index.html' if p else 'index.html')
    return f, frag, True


def fetch_url_for(url):
    u = urllib.parse.urlsplit(html.unescape(url))
    q = urllib.parse.parse_qs(u.query)
    keep = {}
    if q.get('lang', [''])[0] == 'en':
        keep['lang'] = 'en'
    if u.path.rstrip('/') == '/ingatlanok' and q.get('nezet', [''])[0] == 'terkep':
        keep['nezet'] = 'terkep'
    return BASE + u.path + ('?' + urllib.parse.urlencode(keep) if keep else '')


def rel(from_file, to_file):
    return posixpath.relpath(to_file, posixpath.dirname(from_file) or '.')


assets = set()


def rewrite(doc, cur_file, queue):
    # Felesleges WordPress-fejléc elemek.
    doc = re.sub(r'<link[^>]+rel=["\'](?:https://api\.w\.org/|alternate|EditURI|wlwmanifest|shortlink|pingback|preconnect|dns-prefetch)["\'][^>]*>\s*', '', doc)
    doc = re.sub(r'<script[^>]*>[^<]*_wpemojiSettings.*?</script>\s*', '', doc, flags=re.S)
    doc = re.sub(r'<script[^>]+id=["\']wp-emoji[^>]*>.*?</script>\s*', '', doc, flags=re.S)
    doc = re.sub(r'<link[^>]+rel=["\']canonical["\'][^>]*>\s*', '', doc)
    doc = re.sub(r'<meta property="og:url"[^>]*>\s*', '', doc)
    doc = doc.replace('action="' + BASE + '/wp-admin/admin-post.php"', 'action="#" data-demo-form="1"')

    def repl_url(m):
        url = m.group(0)
        if any(s in url for s in SKIP):
            return '#'
        f, frag, is_page = target_of(url)
        if is_page:
            queue.append(fetch_url_for(url))
        else:
            assets.add(f)
        return rel(cur_file, f) + frag

    def attr(m):
        val = m.group(2)
        val = re.sub(re.escape(BASE) + r'[^\s"\',)]*', repl_url, val)
        return m.group(1) + val + m.group(3)

    doc = re.sub(r'((?:href|src|srcset|action|data-et-full|content)=")([^"]*)(")', attr, doc)
    # JSON-ben (pl. térképpontok, ETERNA beállítások) escape-elt URL-ek.
    def json_url(m):
        url = m.group(0).replace('\\/', '/')
        if '/wp-json/' in url:
            return '#'
        f, frag, is_page = target_of(url)
        if is_page:
            queue.append(fetch_url_for(url))
        else:
            assets.add(f)
        return (rel(cur_file, f) + frag).replace('/', '\\/')
    doc = re.sub(re.escape(BASE.replace('/', '\\/')) + r'[^"&]*', json_url, doc)
    # A még megmaradt, sima szöveges localhost címek.
    doc = re.sub(re.escape(BASE) + r'[^\s"\'<)]*', repl_url, doc)
    return doc


def inject(doc, cur_file, lang):
    root = rel(cur_file, 'index.html').rsplit('index.html', 1)[0]
    cards = root + ('eterna-cards-en.json' if lang == 'en' else 'eterna-cards.json')
    doc = doc.replace('var ETERNA = {', 'var ETERNA = {"staticCards":"' + cards + '",', 1)
    banner = ('<div class="demo-ribbon">' + ('Demo site with sample data' if lang == 'en' else 'Bemutató oldal mintaadatokkal') + '</div>')
    doc = re.sub(r'(<body[^>]*>)', r'\1' + banner, doc, count=1)
    doc = doc.replace('</head>', '<link rel="stylesheet" href="' + root + 'demo/demo.css">\n</head>', 1)
    doc = doc.replace('</body>', '<script src="' + root + 'demo/demo.js"></script>\n</body>', 1)
    return doc


def main():
    if os.path.isdir(OUT):
        shutil.rmtree(OUT)
    os.makedirs(OUT)
    queue = [BASE + '/', BASE + '/?lang=en', BASE + '/ingatlanok/?nezet=terkep', BASE + '/ingatlanok/?nezet=terkep&lang=en']
    seen = set()
    while queue:
        url = queue.pop(0)
        if url in seen:
            continue
        seen.add(url)
        f, _, _ = target_of(url)
        try:
            doc = fetch(url)
        except Exception as e:  # noqa
            print('HIBA', url, e)
            continue
        lang = 'en' if 'lang=en' in url else 'hu'
        doc = rewrite(doc, f, queue)
        doc = inject(doc, f, lang)
        os.makedirs(os.path.join(OUT, os.path.dirname(f)), exist_ok=True)
        open(os.path.join(OUT, f), 'w', encoding='utf-8').write(doc)
        print('oldal', f)

    # Kedvencek kártyái (statikus JSON).
    ids = json.loads(fetch(BASE + '/wp-json/wp/v2/ingatlan?per_page=100&_fields=id'))
    for lang, name in (('hu', 'eterna-cards.json'), ('en', 'eterna-cards-en.json')):
        cards = {}
        fav = 'en/kedvencek/index.html' if lang == 'en' else 'kedvencek/index.html'
        for it in ids:
            r = json.loads(fetch(BASE + '/wp-json/eterna/v1/cards?ids=%d%s' % (it['id'], '&lang=en' if lang == 'en' else '')))
            if r['html']:
                h = re.sub(r'^<div class="et-cards[^"]*">|</div>$', '', r['html'].strip())
                cards[it['id']] = rewrite(h, fav, [])
        open(os.path.join(OUT, name), 'w', encoding='utf-8').write(json.dumps(cards, ensure_ascii=False))

    # Fájlok másolása (+ a CSS-ekben hivatkozott képek, betűk).
    done = set()
    todo = list(assets)
    while todo:
        a = todo.pop()
        if a in done:
            continue
        done.add(a)
        src = os.path.join(SITE, a)
        if not os.path.isfile(src):
            print('nincs meg:', a)
            continue
        dst = os.path.join(OUT, a)
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        shutil.copyfile(src, dst)
        if a.endswith('.css'):
            css = open(src, encoding='utf-8', errors='ignore').read()
            for m in re.findall(r'url\(\s*["\']?([^"\')]+)["\']?\s*\)', css):
                if m.startswith(('data:', 'http', '#')):
                    continue
                todo.append(posixpath.normpath(posixpath.join(posixpath.dirname(a), m.split('?')[0].split('#')[0])))
    # A Leaflet a jelölőképeket a CSS mellől tölti.
    shutil.copytree(os.path.join(HERE, 'demo'), os.path.join(OUT, 'demo'))
    shutil.copyfile(os.path.join(HERE, 'vercel.json'), os.path.join(OUT, 'vercel.json'))
    left = []
    for dp, _, fs in os.walk(OUT):
        for fn in fs:
            if fn.endswith(('.html', '.json')):
                if 'localhost:8080' in open(os.path.join(dp, fn), encoding='utf-8').read():
                    left.append(os.path.join(dp, fn))
    print('assets', len(done), 'maradt localhost:', left[:5])


main()
