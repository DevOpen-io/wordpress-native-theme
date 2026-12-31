"""Builds the theme parts of one page from its HTML file (§5.2).

python build.py <page.html> <theme folder> [--lang en] [--root <folder>] [--media media.json]
                [--fetch-fonts] [--include "assets/photos/*"] [--skip id1,id2] [--no-fields]

Takes a full document or a chat export without <html>, <head> or <body>. Writes parts/<lang>/head.html, body.html
and meta.json, parts/fonts.css, and copies the files the page uses to assets/site-<version>/; then runs fields.py.
It stops when something is left that would break on the site. Lines that start with CHECK need a person's decision.
What a design needs on top (language versions, legal links, the form) belongs in transform.py, before this script.
"""
import argparse, html, json, pathlib, posixpath, re, shutil, sys, urllib.request
from urllib.parse import quote, unquote

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
sys.stderr.reconfigure(encoding="utf-8", errors="replace")
sys.dont_write_bytecode = True
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))  # fields.py lies beside this file
ATTRS = r"""(?:"[^"]*"|'[^']*'|[^'">])*"""
RAW = re.compile(r"(<!--.*?-->|<(script|style|textarea)\b" + ATTRS + r">.*?</\2\s*>)", re.S | re.I)
LEAD = re.compile(r"\s+|<(title|style|script|noscript)\b" + ATTRS + r">.*?</\1\s*>|<(?:meta|link|base)\b" + ATTRS + ">", re.S | re.I)
WRAP = re.compile(r"<!doctype[^>]*>|</?(?:html|head|body)\b" + ATTRS + ">", re.I)
TAG = re.compile(r"<([a-z][\w-]*)\b" + ATTRS + ">", re.I)
ATTR = re.compile(r"""(\s)([^\s"'>/=]+)(\s*=\s*)("[^"]*"|'[^']*'|[^\s"'>]+)""")
CSS_COMMENT = re.compile(r"""("(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|url\([^)]*\))|/\*.*?\*/""", re.S)
CSS_URL = re.compile(r"""url\(\s*(?:"([^"]*)"|'([^']*)'|([^\s"')]+))\s*\)""", re.I)
FONT_FACE = re.compile(r"@font-face\s*\{[^}]*\}", re.I)
GOOGLE_IMPORT = re.compile(r"""@import\s+(?:url\(\s*)?["']?(https://fonts\.googleapis\.com/[^"')\s]+)["']?\s*\)?[^;]*;""", re.I)
OUTSIDE = re.compile(r"(?:[a-z][a-z\d+.-]*:|//|#|\{\{|$)", re.I)
NOT_FILES = {"alt", "title", "id", "class", "name", "value", "content", "placeholder", "download", "aria-label"}
VIEWPORT = '<meta name="viewport" content="width=device-width, initial-scale=1">'
CHROME = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36"


def stop(*lines):
    sys.exit("STOP: " + "\n      ".join(lines))


def pieces(s):
    """(kind, text) pairs; kind is empty for plain markup, else comment, script, style or textarea"""
    p = RAW.split(s)
    for i in range(0, len(p), 3):
        yield "", p[i]
        if i + 1 < len(p):
            yield (p[i + 2] or "comment").lower(), p[i + 1]


def markup(s, f):
    return "".join(x if k else f(x) for k, x in pieces(s))


def split(page):
    """(html attributes, head, body attributes, body)"""
    seen = "".join(" " * len(x) if k else x for k, x in pieces(page))  # same positions, no false hits inside scripts
    h, b = re.search(rf"<html\b({ATTRS})>", seen, re.I), re.search(rf"<body\b({ATTRS})>", seen, re.I)
    unwrap = lambda s: markup(s, lambda x: WRAP.sub("", x))
    if b:
        return h[1] if h else "", unwrap(page[:b.start()]), b[1], unwrap(page[b.end():])
    rest, end = unwrap(page), 0
    while m := LEAD.match(rest, end):
        end = m.end()
    return h[1] if h else "", rest[:end], "", rest[end:]


def uncomment(css):
    def gap(m):
        a, b = m.string[max(0, m.start() - 1):m.start()], m.string[m.end():m.end() + 1]
        return " " if a.isalnum() and b.isalnum() else ""
    return CSS_COMMENT.sub(lambda m: m[1] or gap(m), css)


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("page")
    p.add_argument("theme")
    p.add_argument("--lang", default="en")
    p.add_argument("--root", help="folder the page's relative addresses start from; the page's own folder when left out")
    p.add_argument("--media", help="media.json from media.py: images already in the library are linked, not copied")
    p.add_argument("--fetch-fonts", action="store_true", help="bring the files of Google Fonts addresses into the theme")
    p.add_argument("--include", action="append", default=[], help="also copy files only a script asks for (pattern, repeatable)")
    p.add_argument("--skip", default="", help="passed on to fields.py")
    p.add_argument("--no-fields", action="store_true")
    a = p.parse_args()
    source, theme = pathlib.Path(a.page), pathlib.Path(a.theme)
    root = pathlib.Path(a.root) if a.root else source.parent
    P = re.search(r"function (\w+?)_lang\(", (theme / "functions.php").read_text(encoding="utf-8"))[1].upper()
    version = re.search(r"^Version: *(\S+)", (theme / "style.css").read_text(encoding="utf-8"), re.M)[1]
    site = f"assets/site-{version}"
    media = json.loads(pathlib.Path(a.media).read_text(encoding="utf-8")) if a.media else {}
    notes, files, missing, pages, fonts = [], {}, [], [], []

    # ---- files the page uses -------------------------------------------------------------------------------
    def find(t, base=""):
        """path below root of an existing file, or None"""
        path = unquote(re.sub(r"[?#].*$", "", t))
        rel = posixpath.normpath(path.lstrip("/") if path.startswith("/") else posixpath.join(base, path))
        return rel if path and not rel.startswith("..") and (root / rel).is_file() else None

    def use(rel):
        """copies a file, and with a stylesheet or a module everything it asks for by relative address"""
        if rel in files:
            return
        files[rel] = root / rel
        base, suffix = posixpath.dirname(rel), posixpath.splitext(rel)[1].lower()
        if suffix == ".css":
            css = uncomment((root / rel).read_text(encoding="utf-8-sig"))
            if "fonts.googleapis.com" in css:
                stop(f"{rel} loads Google Fonts; take the @import out in transform.py and put the <link> in the page")
            for m in list(CSS_URL.finditer(css)) + list(re.finditer(r"""@import\s+(?:"([^"]*)"|'([^']*)'|(\b\B))""", css, re.I)):
                t = m[1] or m[2] or m[3] or ""
                if OUTSIDE.match(t):
                    if re.match(r"(?:https?:)?//", t):
                        notes.append(f"{rel} loads from outside: {t}")
                elif nested := find(t, base):
                    use(nested)
                else:
                    missing.append(f"{t} (from {rel})")
            here = f"../{site}/{base}/" if base else f"../{site}/"
            for face in FONT_FACE.findall(css):
                fonts.append(CSS_URL.sub(lambda m: m[0] if OUTSIDE.match(m[1] or m[2] or m[3] or "") else f'url("{here}{m[1] or m[2] or m[3]}")', face))
        elif suffix in (".js", ".mjs"):
            js = (root / rel).read_text(encoding="utf-8-sig")
            asked = re.findall(r"""(?:\bfrom|\bimport)\s*\(?\s*["'](\.{1,2}/[^"']+)["']""", js) + re.findall(r"""new\s+URL\(\s*["']([^"']+)["']\s*,\s*import\.meta""", js)
            for t in asked:
                if nested := find(t, base):
                    use(nested)
                else:
                    missing.append(f"{t} (from {rel})")
            for t in sorted(set(re.findall(r"""["'`]([^"'`\s]+\.\w{2,5})["'`]""", js)) - set(asked)):
                if (hit := find(t)) and not hit.endswith((".html", ".htm")):
                    notes.append(f"{rel} asks for {t} by an address relative to the page, which is different on the site. "
                                 "Hand it over from the page (a data- attribute) in transform.py.")

    def address(t):
        """the address on the site, or None when there is no such file"""
        t = t.strip()
        if OUTSIDE.match(t):
            return t
        rel, tail = find(t), re.search(r"([?#].*)?$", t)[0]
        known = rel or posixpath.normpath(unquote(t[:len(t) - len(tail)]).lstrip("/"))
        if known in media:
            url = re.sub(r"^.*?/wp-content/uploads", "{{" + P + "_UPLOADS}}", media[known]["url"])
            if not url.startswith("{{"):
                stop(f"the library address of {known} is not under wp-content/uploads: {url}")
            return url
        if not rel or rel.lower().endswith((".html", ".htm")):
            return None
        use(rel)
        return "{{" + P + "_THEME}}/" + site + "/" + quote(rel) + tail

    # ---- addresses in markup, styles and inline scripts -----------------------------------------------------
    def css(s):
        def one(m):
            t = m[1] or m[2] or m[3] or ""
            new = address(t)
            if new is None:
                missing.append(t)
            return m[0] if new in (None, t.strip()) else f"url({chr(34) if m[1] else chr(39) if m[2] else ''}{new}{chr(34) if m[1] else chr(39) if m[2] else ''})"
        s = CSS_URL.sub(one, uncomment(s))
        return re.sub(r"""(["'])([^"'\s]+)\1""", lambda m: m[1] + address(m[2]) + m[1] if not OUTSIDE.match(m[2]) and find(m[2]) else m[0], s)

    def attribute(tag, m):
        name, quoted = m[2].lower(), m[4][0] in "\"'"
        value = html.unescape(m[4][1:-1] if quoted else m[4])
        if name.endswith("srcset"):
            new = re.sub(r"(^\s*|,\s+)(\S*[^\s,])", lambda x: x[1] + (address(x[2]) or missing.append(x[2]) or x[2]), value)
        elif name == "style":
            new = css(value)
        elif name in ("src", "poster", "href", "xlink:href") or (tag == "object" and name == "data"):
            new = address(value)
            if new is None:
                (pages if tag in ("a", "area") else missing).append(value)
                return m[0]
        elif name not in NOT_FILES and not OUTSIDE.match(value) and "." in value and find(value):
            new = address(value) or value
        elif name == "content" and tag == "meta" and not OUTSIDE.match(value) and find(value):
            new = address(value) or value
        else:
            return m[0]
        if new == value or new == value.strip():
            return m[0]
        return m[1] + m[2] + m[3] + '"' + html.escape(new, quote=False).replace('"', "&quot;") + '"'

    def tags(s):
        return TAG.sub(lambda t: ATTR.sub(lambda m: attribute(t[1].lower(), m), t[0]), s)

    folders = [re.escape(x.name) for x in root.iterdir() if x.is_dir() and not x.name.startswith(".")] if root.is_dir() else []

    def script(s):
        if re.search(r"(?:^|[\s;{}])//|/\*", s):
            notes.append("An inline script has comments; take them out in transform.py with a parser, not with a pattern (§5.4).")
        s = re.sub(r"""(["'`])([^"'`\s]+\.\w{2,5}(?:[?#][^"'`\s]*)?)\1""", lambda m: m[1] + (not OUTSIDE.match(m[2]) and find(m[2]) and address(m[2]) or m[2]) + m[1], s)
        if folders and (m := re.search(r"""["'`](?:\.?/)?(?:""" + "|".join(folders) + ")/", s)):
            stop("an inline script puts a file address together itself:", s[max(0, m.start() - 30):m.end() + 40].replace("\n", " "),
                 f"Start it with {{{{{P}_THEME}}}}/{site}/ in transform.py and name the files with --include.")
        return s

    def convert(s):
        out = []
        for kind, x in pieces(s):
            if kind in ("script", "style"):
                opening, inside, closing = re.match(rf"(<\w+\b{ATTRS}>)(.*)(</[^>]*>)$", x, re.S).groups()
                out.append(tags(opening) + (css if kind == "style" else script)(inside) + closing)
            else:
                out.append(x if kind else tags(x))
        return "".join(out)

    # ---- the page ------------------------------------------------------------------------------------------
    page = "".join(x for k, x in pieces(source.read_text(encoding="utf-8-sig").replace("\r\n", "\n")) if k != "comment")
    if not re.match(r"\s*<!doctype\s+html\s*>", page, re.I):
        notes.append("The design has no <!DOCTYPE html>, so a browser shows it in quirks mode; the theme prints one and sizes can differ. "
                     "Compare with a copy that starts with <!DOCTYPE html> and tell the user (§13.3).")
    html_attrs, head, body_attrs, body = split(page)
    lang = re.search(r"""\blang\s*=\s*["']?([\w-]+)""", html_attrs)
    if lang and lang[1][:2].lower() != a.lang:
        stop(f'the page says lang="{lang[1]}", the build was started with --lang {a.lang}')
    html_attrs = re.sub(r"""\s*\blang\s*=\s*(?:"[^"]*"|'[^']*'|[\w-]+)""", "", html_attrs).strip()
    meta = {"title": "", "description": ""}

    def take(s):
        """title, description and the tags the theme, WordPress or the SEO plugin print themselves"""
        def one(m):
            o = {x[2].lower(): html.unescape(x[4].strip("\"'")) for x in ATTR.finditer(m[0])}
            name = (o.get("name") or o.get("property") or "").lower()
            if m[1].lower() == "base":
                stop("the page has a <base> tag; resolve its addresses in transform.py")
            if name == "description":
                meta["description"] = meta["description"] or o.get("content", "").strip()
                return ""
            if name.startswith(("og:", "twitter:")) and name != "og:url":
                notes.append("The page has og:/twitter: tags. An SEO plugin prints its own; take these out in transform.py if one is used.")
            if name == "og:url" or name.startswith("claude:") or ("charset" in o and not name) or o.get("rel", "").lower() == "canonical" or "hreflang" in o:
                return ""
            return m[0]
        t = re.search(rf"<title\b{ATTRS}>(.*?)</title\s*>", s, re.S | re.I)
        if t:
            meta["title"] = html.unescape(re.sub(r"\s+", " ", t[1])).strip()
            s = s[:t.start()] + s[t.end():]
        return re.sub(rf"<(meta|link|base)\b{ATTRS}>", one, s, flags=re.I)

    head = markup(head, take)
    if not re.search(r"""<meta\b[^>]*name\s*=\s*["']?viewport""", head, re.I):
        head = VIEWPORT + "\n" + head
        notes.append("The design has no viewport tag, so phones would show it zoomed out; one was added.")

    # ---- Google Fonts: the files come into the theme ---------------------------------------------------------
    link = re.compile(rf"""<link\b(?=[^>]*href=["']?https://fonts\.(googleapis|gstatic)\.com){ATTRS}>""", re.I)
    wanted = [html.unescape(x) for x in re.findall(r"""<link\b[^>]*href=["']?(https://fonts\.googleapis\.com/css[^"'\s>]+)""", head + body)] + GOOGLE_IMPORT.findall(head + body)
    if wanted and not a.fetch_fonts:
        stop("the design loads Google Fonts; add --fetch-fonts to bring the files into the theme (§8.2):", *wanted)

    def google(url):
        get = lambda u: urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": CHROME}), timeout=30).read()
        text = uncomment(get(url).decode("utf-8"))
        for u in sorted(set(re.findall(r"url\((https://fonts\.gstatic\.com/[^)]+)\)", text))):
            name = "google-fonts/" + re.sub(r"[^\w.-]+", "-", u.split("/s/")[-1])
            files[name] = files.get(name) or get(u)
            text = text.replace(u, "{{" + P + "_THEME}}/" + site + "/" + name)
        return re.sub(r"\n\s*\n", "\n", text).strip()

    def local(m):
        href = re.search(r"""href=(?:"([^"]*)"|'([^']*)'|([^\s>]+))""", m[0], re.I)
        url = html.unescape(href[1] or href[2] or href[3])
        return "<style>\n" + google(url) + "\n</style>" if "googleapis.com/css" in url else ""

    if wanted:
        head, body = (GOOGLE_IMPORT.sub(lambda m: google(m[1]), markup(s, lambda x: link.sub(local, x))) for s in (head, body))

    head, body = convert(head).strip() + "\n", convert(body).strip() + "\n"
    meta["html"], meta["body"] = html_attrs, tags("<body " + body_attrs.strip() + ">")[6:-1].strip()
    for pattern in a.include:
        found = [f.relative_to(root).as_posix() for f in root.glob(pattern) if f.is_file()]
        for rel in found:
            use(rel)
        if not found:
            missing.append(pattern + " (--include)")

    # ---- checks ----------------------------------------------------------------------------------------------
    if missing:
        stop(f"not found under {root.as_posix()}:", *sorted(set(missing)))
    for x in sorted(set(pages)):
        notes.append(f"Link to another page: {x}. Turn it into {{{{{P}_PAGE:slug}}}} in transform.py (§4.3).")
    for name, part in (("head", head), ("body", body)):
        left = [x for x in re.findall(r"\{\{" + P + r"_([A-Z]+)(?::[\w/-]+)?\}\}", part) if x not in {"UPLOADS", "EN", "TR", "REST", "THEME", "PAGE"}]
        if left:
            stop(f"unknown placeholders in {name}.html:", *sorted(set(left)))
        if fixed := re.search(r"""https?://[^"'\s)]*/wp-content/[^"'\s)]*""", part):
            stop(f"fixed address in {name}.html: {fixed[0]}")
        for x in sorted(set(re.findall(r"""<(?:script|img|iframe|video|audio|source|link)\b[^>]*?\b(?:src|href)=["']?((?:https?:)?//[^"'\s>]+)""", part, re.I))):
            notes.append(f"{name}.html loads from outside: {x}")

    # ---- write -----------------------------------------------------------------------------------------------
    for block in re.findall(r"<style\b[^>]*>(.*?)</style\s*>", head + body, re.S | re.I):
        fonts += FONT_FACE.findall(block.replace("{{" + P + "_THEME}}/", "../"))
    for rel, f in files.items():
        target = theme / site / rel
        target.parent.mkdir(parents=True, exist_ok=True)
        if isinstance(f, bytes):
            target.write_bytes(f)
        else:
            shutil.copyfile(f, target)
    meta["files"], meta["fonts"] = sorted(f"{site}/{x}" for x in files), list(dict.fromkeys(fonts))
    out = theme / "parts" / a.lang
    out.mkdir(parents=True, exist_ok=True)
    for name, text in (("head.html", head), ("body.html", body), ("meta.json", json.dumps(meta, ensure_ascii=False, indent=1) + "\n")):
        (out / name).write_text(text, encoding="utf-8", newline="\n")
    # the languages share one files folder and one fonts.css; files that no language uses any more go
    built = [json.loads(f.read_text(encoding="utf-8")) for f in sorted((theme / "parts").glob("*/meta.json"))]
    (theme / "parts/fonts.css").write_text("\n".join(dict.fromkeys(x for m in built for x in m["fonts"])) + "\n", encoding="utf-8", newline="\n")
    keep = {x for m in built for x in m["files"]}
    for f in [f for d in (theme / "assets").glob("site-*") for f in d.rglob("*") if f.is_file()]:
        if f.relative_to(theme).as_posix() not in keep:
            f.unlink()

    size = sum((theme / x).stat().st_size for x in meta["files"])
    print(f"parts/{a.lang}: head {len(head)}, body {len(body)} characters; {len(files)} files ({size / 1024:.0f} KB) in {site}/; {len(meta['fonts'])} font rules")
    print(f"title: {meta['title']!r}; description: {meta['description']!r}")
    tops = {x.split("/")[0] for x in files if "/" in x and (root / x).is_file()}
    unused = sorted(rel for t in tops for f in (root / t).rglob("*") if f.is_file() and (rel := f.relative_to(root).as_posix()) not in files and rel not in media)
    if unused:
        notes.append(f"Not copied, nothing points to them ({len(unused)}): " + ", ".join(unused[:8]) + (" …" if len(unused) > 8 else ""))
    for x in dict.fromkeys(notes):
        print("  CHECK", x)
    if not a.no_fields:
        import fields
        fields.main([str(out), "--skip", a.skip])


if __name__ == "__main__":
    main()
