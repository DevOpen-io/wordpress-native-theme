"""Turns the texts, images, logos and outbound links of a built body.html into Customizer fields
and prepares a show/hide switch for every section (§4.6).

python fields.py <theme>/parts/en [--prefix XX] [--skip id1,id2]

build.py runs it at the end; after a hand-made build run it yourself. It writes {{XX_F:key}} and {{XX_S:section}} into body.html and a fields.json next to it.
It only cuts text out and puts placeholders in: if filling the defaults back does not give the source
byte for byte, it stops without writing anything.
Keys come from the original text, so a sentence that changes in the design gets a new field; the script reports those.
"""
import argparse, hashlib, html, json, pathlib, re, sys
from html.parser import HTMLParser

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
VOID = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "source", "track", "wbr"}
SKIP = {"script", "style", "textarea", "pre", "code", "svg", "noscript", "template", "iframe", "object"}
REGION = {"header": "Header", "nav": "Menu", "section": "Section", "article": "Article", "aside": "Sidebar", "footer": "Footer"}
LABEL = {"h1": "Main heading", "h2": "Heading", "h3": "Subheading", "h4": "Subheading", "h5": "Subheading", "h6": "Subheading",
         "a": "Link text", "button": "Button", "summary": "Question", "li": "List item", "label": "Form label",
         "p": "Text", "option": "Form option", "blockquote": "Quote", "figcaption": "Caption", "dt": "Term", "dd": "Description", "th": "Table heading", "td": "Table cell"}


class Reader(HTMLParser):
    """Keeps the absolute position of every tag; text is whatever lies between two of them."""

    def __init__(self, source, skip):
        super().__init__(convert_charrefs=False)
        self.src, self.skip = source, skip
        self.lines = [0]
        for x in re.finditer("\n", source):
            self.lines.append(x.end())
        self.stack, self.last, self.regions, self.found, self.passed, self.logo = [], 0, [], [], [], None
        self.feed(source)
        self.close()
        self.text(len(source))

    def pos(self):
        line, col = self.getpos()
        return self.lines[line - 1] + col

    def skipped(self):
        return any(e["skip"] for e in self.stack)

    def region(self):
        for e in self.stack:
            if e["region"] is not None:
                return e["region"]
        return None

    def add(self, kind, start, end, label, note=""):
        self.found.append((kind, start, end, label, self.region(), note))

    def text(self, end):
        a, b = self.last, end
        while a < b and self.src[a] in " \t\r\n\f":
            a += 1
        while b > a and self.src[b - 1] in " \t\r\n\f":
            b -= 1
        # a text that is only a placeholder ({{XX_HEADER}}) is filled by the theme; an <option> without a value sends its
        # own text, so translating it in the Customizer would change what the form posts
        shown = re.sub(r"\{\{.*?\}\}", "", html.unescape(self.src[a:b]))
        posts_text = any(e["tag"] == "option" and not e["value"] for e in self.stack)
        if a < b and not self.skipped() and not posts_text and re.search(r"\w", shown):
            self.add("text", a, b, next((LABEL[e["tag"]] for e in reversed(self.stack) if e["tag"] in LABEL), "Short text"))
            i = self.region()
            heading = next((e for e in self.stack if e["tag"] in ("h1", "h2", "h3")), None)
            if i is not None and heading:
                self.regions[i]["headings"].setdefault(id(heading), []).append(html.unescape(self.src[a:b]))

    def handle_starttag(self, tag, attrs):
        start, raw = self.pos(), self.get_starttag_text()
        self.text(start)
        self.last = start + len(raw)
        o = {k: v or "" for k, v in attrs}
        skip = tag in SKIP or o.get("id") in self.skip
        r = None
        if tag in REGION and self.region() is None and not self.skipped():
            r = len(self.regions)
            self.regions.append({"at": start + 1 + len(tag), "ids": [], "links": 0, "tag": tag, "id": o.get("id") or (o.get("class", "").split() or [tag])[0],
                                 "aria": o.get("aria-label", ""), "headings": {}})
        i = r if r is not None else self.region()
        if i is not None and o.get("id"):
            self.regions[i]["ids"].append(o["id"])
        if tag == "a" and i is not None:
            self.regions[i]["links"] += 1
        if tag == "svg" and not self.skipped() and self.stack and self.stack[-1]["tag"] == "a" and not self.src[self.stack[-1]["inner"]:start].strip():
            self.logo = start
        if tag not in VOID and not raw.endswith("/>"):
            self.stack.append({"tag": tag, "skip": skip, "region": r, "inner": self.last, "value": "value" in o})
        if skip or self.skipped():
            return
        if tag == "img":
            if o.get("srcset") or (self.stack and self.stack[-1]["tag"] == "picture"):
                self.passed.append("image with srcset: " + o.get("src", "")[:80])
            else:
                size = f"Original size {o['width']} × {o['height']} px." if o.get("width") and o.get("height") else ""
                r = self.regions[self.region()] if self.region() is not None else None
                logo = r and r["tag"] in ("header", "footer") and r["links"] == 1 and self.stack[-1]["tag"] == "a"
                self.attr(start, raw, "src", "image", "Logo" if logo else "Image", size)
            self.attr(start, raw, "alt", "attr", "Image description")
        elif tag == "a" and re.match(r"(?:https?:|mailto:|tel:)", o.get("href", "")):
            self.attr(start, raw, "href", "link", "Link address")
        elif tag == "input" and o.get("placeholder"):
            self.attr(start, raw, "placeholder", "attr", "Form hint")
        elif tag in ("video", "source") and o.get("src"):
            self.passed.append("video: " + o["src"][:80])

    def attr(self, start, raw, name, kind, label, note=""):
        x = re.search(r"\s" + name + r"""\s*=\s*(["'])(.*?)\1""", raw, re.S | re.I)
        if x and x[2].strip():
            self.add(kind, start + x.start(2), start + x.end(2), label, note)

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)

    def handle_endtag(self, tag):
        start = self.pos()
        self.text(start)
        self.last = self.src.index(">", start) + 1
        for i in range(len(self.stack) - 1, -1, -1):
            if self.stack[i]["tag"] == tag:
                del self.stack[i:]
                break
        if tag == "svg" and self.logo is not None:
            # a drawing alone in a link, or "drawing + name" in the first link of the header or footer
            r = self.regions[self.region()] if self.region() is not None else None
            if re.match(r"\s*</a\s*>", self.src[self.last:]) or (r and r["tag"] in ("header", "footer") and r["links"] == 1):
                self.add("svg", self.logo, self.last, "Logo")
            self.logo = None

    def handle_comment(self, data):
        start = self.pos()
        self.text(start)
        self.last = self.src.index("-->", start) + 3


def slug(s):
    s = s.lower().translate(str.maketrans("çğıöşü", "cgiosu"))
    return re.sub(r"[^a-z0-9]+", "-", s).strip("-")[:24] or "section"


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("folder")
    p.add_argument("--prefix", default="", help="read from functions.php when left out")
    p.add_argument("--skip", default="", help="ids of elements that must not become fields (text the design's script fills in)")
    a = p.parse_args(argv)
    folder = pathlib.Path(a.folder)
    code = folder.resolve().parents[1] / "functions.php"
    found = re.search(r"function (\w+?)_lang\(", code.read_text(encoding="utf-8")) if code.is_file() else None
    a.prefix = a.prefix or (found[1].upper() if found else "XX")
    body = (folder / "body.html").read_bytes().decode("utf-8")
    if re.search(r"\{\{" + a.prefix + "_[FS]:", body):
        sys.exit("body.html already has fields; run build.py again first.")
    r = Reader(body, {x for x in a.skip.split(",") if x})

    targets = set(re.findall(r'\shref="#([^"]+)"', body))
    sections, seen = [], set()
    for x in r.regions:
        k = base = slug(x["id"])
        n = 2
        while k in seen:
            k, n = f"{base}-{n}", n + 1
        seen.add(k)
        first = next(iter(x["headings"].values()), [])
        name = re.sub(r"\s+", " ", " ".join(first)).strip() or x["aria"] or (f"{REGION[x['tag']]}: {x['id']}" if x["tag"] in ("section", "article", "aside") and x["id"] != x["tag"] else REGION[x["tag"]])
        sections.append({"id": k, "name": name, "toggle": True, "anchors": [i for i in x["ids"] if i in targets]})
    general = {"id": "general", "name": "General", "toggle": False, "anchors": []}

    fields, count, parts, last = {}, {}, [], 0
    jobs = [(x["at"], None, i) for i, x in enumerate(r.regions)] + [(x[1], x, None) for x in r.found]
    for at, job, region in sorted(jobs, key=lambda x: x[0]):
        if job is None:
            parts += [body[last:at], "{{" + a.prefix + "_S:" + sections[region]["id"] + "}}"]
            last = at
            continue
        kind, start, end, label, owner, note = job
        raw = body[start:end]
        s = general if owner is None else sections[owner]
        # the versioned folder name (site-1.2.0/) stays out of the key, so a chosen image survives a new release
        stable = re.sub(r"/site-[\w.-]+/", "/site/", raw)
        mark = (s["id"], kind, stable)
        count[mark] = count.get(mark, 0) + 1
        key = f"{s['id']}-{hashlib.sha1(f'{kind}|{stable}|{count[mark]}'.encode()).hexdigest()[:8]}"
        assert key not in fields, "duplicate key: " + key
        fields[key] = {"type": kind, "section": s["id"], "label": label,
                       "default": "" if kind == "svg" else re.sub(r"[ \t\r\n]+", " ", html.unescape(raw)), "raw": raw}
        if note:
            fields[key]["note"] = note
        parts += [body[last:start], "{{" + a.prefix + "_F:" + key + "}}"]
        last = end
    parts.append(body[last:])
    result = "".join(parts)

    back = re.sub(r"\{\{" + a.prefix + r"_F:([a-z0-9-]+)\}\}", lambda x: fields[x[1]]["raw"], result)
    back = re.sub(r"\{\{" + a.prefix + r"_S:[a-z0-9-]+\}\}", "", back)
    if back != body:
        sys.exit("STOP: filling the defaults back does not give the source; nothing was written.")

    out = folder / "fields.json"
    lost = []
    if out.exists():
        old = json.loads(out.read_text(encoding="utf-8"))["fields"]
        lost = [(k, v["default"]) for k, v in old.items() if k not in fields]
    if any(x["section"] == "general" for x in fields.values()):
        sections.insert(0, general)
    out.write_text(json.dumps({"sections": sections, "fields": fields}, ensure_ascii=False, indent=1) + "\n", encoding="utf-8", newline="\n")
    (folder / "body.html").write_bytes(result.encode("utf-8"))

    kinds = {}
    for x in fields.values():
        kinds[x["type"]] = kinds.get(x["type"], 0) + 1
    print(f"{len(fields)} fields, {sum(x['toggle'] for x in sections)} sections that can be hidden:", kinds)
    for x in r.passed:
        print("  not a field,", x)
    for k, v in lost:
        print(f"  LOST FIELD {k}: {v[:70]!r} (if it was edited in the Customizer, that edit no longer shows)")


if __name__ == "__main__":
    main()
