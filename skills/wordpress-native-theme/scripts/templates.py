"""Turns a piece of a design's markup into a template and its texts and pictures into content fields (§23.3).

python templates.py <piece.html> <template.php> <content/en.php> --section contact [--label "Contact"]
                    [--page contact] [--no-switch] [--skip id1,id2] [--link about.html=about]

The markup stays as it is, character for character; only texts, pictures and outside links are cut out and replaced by
xx_text(), xx_attr() and xx_url(). Films, posters and srcset get the address of the theme's assets folder. A top-level section with an id becomes a block of its own with a show/hide switch;
everything else goes into the block named by --section, and with --no-switch (header, footer) all of it. --page adds get_header() and get_footer(), with that class on
<body>. --link turns a link inside the design into the address of a WordPress page. New blocks are added at the end of the
content file; a block that is there already stops the script.
"""
import argparse, html, pathlib, re, sys

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
sys.dont_write_bytecode = True
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))  # fields.py lies beside this file
from fields import REGION, Reader

KEYS = {"Main heading": "title", "Heading": "heading", "Subheading": "subheading", "Link text": "link_text", "Button": "button", "Question": "question",
        "List item": "item", "Form label": "form_label", "Form option": "option", "Text": "text", "Quote": "quote", "Caption": "caption", "Term": "term",
        "Description": "description", "Table heading": "column", "Table cell": "cell", "Short text": "label", "Image": "image", "Logo": "image",
        "Link address": "link", "Form hint": "hint"}


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("piece")
    p.add_argument("template")
    p.add_argument("content")
    p.add_argument("--section", required=True, help="block for everything outside a section with an id")
    p.add_argument("--label", default="", help="its name in the Customizer")
    p.add_argument("--page", default=None, help="class for <body>; adds get_header() and get_footer()")
    p.add_argument("--no-switch", action="store_true", help="for the header and footer: one block, nothing can be hidden")
    p.add_argument("--skip", default="", help="ids of elements that must not become fields")
    p.add_argument("--link", action="append", default=[], metavar="ADDRESS=SLUG")
    a = p.parse_args()
    content, template = pathlib.Path(a.content), pathlib.Path(a.template)
    texts = content.read_text(encoding="utf-8")
    prefix = re.search(r"const (\w+?)_LANGS", (content.resolve().parents[1] / "functions.php").read_text(encoding="utf-8"))[1].lower()
    source = pathlib.Path(a.piece).read_text(encoding="utf-8-sig").replace("\r\n", "\n")
    source = re.sub(r"<!--.*?-->\n?", "", source, flags=re.S)
    for x in a.link:
        old, slug = x.rsplit("=", 1)
        source, n = re.subn(r'(\shref=)"' + re.escape(old) + '"', lambda m: f"{m[1]}\"<?php echo esc_url( {prefix}_page_url( '{slug}' ) ); ?>\"", source)
        if not n:
            sys.exit(f"STOP: no link to {old}")
    r = Reader(source, {x for x in a.skip.split(",") if x})

    own = [None if a.no_switch else re.match(r"[^>]*?\sid=\"([\w-]+)\"", source[x["at"]:]) for x in r.regions]
    names = [m[1] if m else a.section for m in own]
    blocks, edits, picture = {}, [], None
    for i, x in enumerate(r.regions):
        first = " ".join(next(iter(x["headings"].values()), []))
        title = re.sub(r"\s+", " ", first).strip() or x["aria"] or f"{REGION[x['tag']]}: {names[i]}"
        blocks.setdefault(names[i], {"label": a.label or title if names[i] == a.section else title, "switch": bool(own[i]), "fields": {}})
    for kind, start, end, label, region, note in sorted(r.found, key=lambda x: x[1]):
        if kind == "svg":
            continue
        name = names[region] if region is not None else a.section
        block = blocks.setdefault(name, {"label": a.label or a.section, "switch": False, "fields": {}})
        value = re.sub(r"[ \t\r\n]+", " ", html.unescape(source[start:end]))
        if label == "Image description":
            if picture and picture[0] == name and "<" not in source[picture[2]:start]:
                block["fields"][picture[1]].append(value)
                edits.append((start, end, f"<?php echo {prefix}_attr( '{name}.{picture[1]}-alt' ); ?>"))
            continue
        base = KEYS.get(label, "text")
        key, n = base, 2
        while key in block["fields"]:
            key, n = f"{base}_{n}", n + 1
        block["fields"][key] = [label, value] + ([] if kind == "text" else [kind])
        call = {"text": "{0}_text( '{1}' );", "attr": "echo {0}_attr( '{1}' );"}.get(kind, "{0}_url( '{1}' );").format(prefix, f"{name}.{key}")
        edits.append((start, end, f"<?php {call} ?>"))
        picture = (name, key, end) if kind == "image" else picture
    # show/hide: around every top-level section that has its own id
    for i, x in enumerate(r.regions):
        if own[i]:
            begin = source.rindex("<", 0, x["at"])
            depth, at = 0, begin
            for m in re.finditer(rf"<(/?){x['tag']}\b", source[begin:]):
                depth += -1 if m[1] else 1
                if not depth:
                    at = source.index(">", begin + m.start()) + 1
                    break
            edits += [(begin, begin, f"<?php if ( {prefix}_shows( '{names[i]}' ) ) : ?>\n"), (at, at, "\n<?php endif; ?>")]

    out, last = [], 0
    for start, end, new in sorted(edits, key=lambda x: (x[0], x[1])):
        out += [source[last:start], new]
        last = end
    body = "".join(out) + source[last:]
    # files that are not fields (film, its poster, srcset): the address of the theme's assets folder
    folder, missing = f"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/", []

    def file(address):
        if re.match(r"(?:[a-z][a-z\d+.-]*:|//|/|#|<\?|\{\{|$)", address, re.I):
            return address
        if not (template.parent / "assets" / re.sub(r"[?#].*$", "", address)).is_file():
            missing.append(address)
        return folder + address

    body = re.sub(r'(<(?:video|audio|source|img|track|embed)\b[^<>]*?\s(?:src|poster)=")([^"<]+)(")', lambda m: m[1] + file(m[2]) + m[3], body)
    body = re.sub(r'(<video\b(?:<\?.*?\?>|[^<>])*?\s(?:src|poster)=")([^"<]+)(")', lambda m: m[1] + file(m[2]) + m[3], body)
    body = re.sub(r'(\ssrcset=")([^"<]+)(")', lambda m: m[1] + ", ".join(" ".join([file(c.split()[0])] + c.split()[1:]) for c in m[2].split(",") if c.strip()) + m[3], body)
    start = "<?php\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n"
    if a.page is not None:
        body = f"{start}get_header( null, array( 'class' => '{a.page}' ) );\n?>\n{body.strip()}\n<?php\nget_footer();\n"
    else:
        body = f"{start}?>\n{body.strip()}\n"

    q = lambda s: "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"
    new = ""
    for name, b in blocks.items():
        if not b["fields"]:
            continue
        if re.search(rf"^\t'{re.escape(name)}'\s*=>", texts, re.M):
            sys.exit(f"STOP: {content.name} already has a block '{name}'; nothing was written.")
        new += f"\t{q(name)} => array(\n\t\t'label'  => {q(b['label'])},\n" + ("" if b["switch"] else "\t\t'toggle' => false,\n") + "\t\t'fields' => array(\n"
        new += "".join(f"\t\t\t{q(k)} => array( {', '.join(map(q, v))} ),\n" for k, v in b["fields"].items()) + "\t\t),\n\t),\n"
    if not texts.rstrip().endswith("\n);"):
        sys.exit(f"STOP: {content.name} does not end with ); on its own line.")
    content.write_text(texts.rstrip()[:-2] + new + ");\n", encoding="utf-8", newline="\n")
    template.write_text(body, encoding="utf-8", newline="\n")
    print(f"{template.name}: " + ", ".join(f"{k} ({len(v['fields'])})" for k, v in blocks.items() if v["fields"]))
    if missing:
        print("  CHECK not in the theme's assets folder:", ", ".join(sorted(set(missing))))
    for x in r.passed:
        print("  not a field,", x)
    left = sorted(set(re.findall(r'<a\b[^>]*?\shref="(?!<\?php|#|https?:|mailto:|tel:)([^"]*)"', body)))
    if left:
        print("  CHECK links that still point into the design:", ", ".join(left))


if __name__ == "__main__":
    main()
