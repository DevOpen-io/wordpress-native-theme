"""Creates the pages, posts and menus of a site over REST from site.json (§23.4).

WP_PROJECT=preview   python fill.py site.json --publish      the local site of preview.py
WP_PROJECT=<project> python fill.py site.json [--publish]    the real site, with the credentials of save-credentials.sh

Without --publish everything new is a draft and no setting changes; look at the drafts, then run it again with --publish.
What is there already (same slug, same menu name) keeps its text, because the client may have edited it; a draft of the
list only goes public. So it is safe to run again.

{"title": "…", "tagline": "…",
 "pages": [{"slug": "home", "title": "Home", "front": true},
           {"slug": "about", "title": "About", "file": "pages/about.html"},
           {"slug": "journal", "title": "Journal", "posts": true}],
 "posts": [{"slug": "…", "title": "…", "date": "2026-12-01T09:00:00", "excerpt": "…", "file": "posts/….html", "image": "photos/x.webp", "alt": "…"}],
 "types": {"dishes": [{"slug": "…", "title": "…", "excerpt": "…", "menu_order": 1, "meta": {"xx_price": "4"}}]},
 "media": [{"image": "photos/a.webp", "alt": "…", "date": "2026-12-01T09:00:00"}],
 "menus": {"primary": ["about", {"page": "journal", "title": "News"}, {"title": "Contact", "url": "#contact", "children": ["privacy"]}], "footer": ["privacy"]}}

{{SITE}} in a text becomes the address of the site. "types" are the theme's own lists, by their rest_base (§23.5). "content" takes the text itself instead of "file". Every entry may have
"terms": {"categories": ["News", {"name": "…", "slug": "…"}]}, by the taxonomy's rest_base, and a page a "template". "lang": "tr" on a page or post creates it in that language (Polylang).
"""
import html, json, mimetypes, pathlib, re, sys
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import quote

sys.stdout.reconfigure(encoding="utf-8", errors="replace", line_buffering=True)
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
args = [x for x in sys.argv[1:] if x != "--publish"]
if len(args) != 1 or args[0].startswith("-"):
    sys.exit(__doc__)
import wp

source = pathlib.Path(args[0])
site, publish = json.loads(source.read_text(encoding="utf-8")), "--publish" in sys.argv
ids, fresh, open_points = {}, set(), []


def ask(path, data=None, **k):
    r = wp.request(path, data, **k)
    if isinstance(r, dict) and "_error" in r:
        sys.exit(f"STOP: {path} answered {r['_error']}: {r.get('message') or r.get('body', '')[:300]}")
    return r


def text(item):
    s = (source.parent / item["file"]).read_text(encoding="utf-8") if "file" in item else item.get("content", "")
    return s.replace("{{SITE}}", wp.SITE)


def picture(item):
    f = source.parent / item["image"]
    slug = re.sub(r"[^a-z0-9]+", "-", f.stem.lower()).strip("-")
    found = ask(f"/wp/v2/media?slug={quote(slug)}&_fields=id")
    if found:
        return found[0]["id"]
    kind = mimetypes.guess_type(f.name)[0] or {".webp": "image/webp", ".avif": "image/avif"}.get(f.suffix.lower(), "application/octet-stream")
    new = ask("/wp/v2/media", raw=f.read_bytes(), headers={"Content-Type": kind, "Content-Disposition": f'attachment; filename="{slug}{f.suffix.lower()}"'})
    ask(f"/wp/v2/media/{new['id']}", {"alt_text": item.get("alt", "")} | {k: item[k] for k in ("title", "date") if k in item and "slug" not in item} | (tags(item) if "slug" not in item else {}))
    return new["id"]


known = {}


def prepare_terms(items):
    """creates the categories the entries name, once"""
    for item in items:
        for base, names in item.get("terms", {}).items():
            if base not in known:
                known[base], page = {}, 1
                while part := ask(f"/wp/v2/{base}?per_page=100&page={page}&_fields=id,name,slug"):
                    known[base] |= {html.unescape(x["name"]): x["id"] for x in part}
                    if len(part) < 100:
                        break
                    page += 1
            for x in names:
                x = {"name": x} if isinstance(x, str) else x
                if x["name"] not in known[base]:
                    known[base][x["name"]] = ask(f"/wp/v2/{base}", x)["id"]


def tags(item):
    return {base: [known[base][x if isinstance(x, str) else x["name"]] for x in names] for base, names in item.get("terms", {}).items()}


me = ask("/wp/v2/users/me?context=edit&_fields=name,capabilities")
if not me["capabilities"].get("edit_theme_options"):
    sys.exit("STOP: this user is not an administrator.")
print(f"{wp.SITE}, {'publishing' if publish else 'drafts only'}")

def existing(kind):
    out, page = {}, 1
    while True:
        part = ask(f"/wp/v2/{kind}?per_page=100&page={page}&status=publish,draft,pending,private,future&context=edit&_fields=id,slug,status,link")
        out |= {x["slug"]: x for x in part}
        if len(part) < 100:
            return out
        page += 1


lists = {"pages": site.get("pages", []), "posts": site.get("posts", []), **site.get("types", {})}
def put(kind, item, there):
    name, found = f"{ {'pages': 'page', 'posts': 'post'}.get(kind, kind) } {item['slug']}", there.get(item["slug"])
    if found and publish and found["status"] == "draft":
        ids[item["slug"]] = ask(f"/wp/v2/{kind}/{found['id']}", {"status": "publish"})
        fresh.add(item["slug"])
        print(f"  published: {name}")
    elif found:
        ids[item["slug"]] = found
        print(f"  there already, left alone: {name} ({found['status']})")
    else:
        data = {"slug": item["slug"], "title": item["title"], "content": text(item), "status": "publish" if publish else "draft"} | tags(item)
        data |= {k: item[k] for k in ("date", "excerpt", "menu_order", "meta", "template") if k in item}
        if "image" in item:
            data["featured_media"] = picture(item)
        ids[item["slug"]] = ask(f"/wp/v2/{kind}" + (f"?lang={item['lang']}" if "lang" in item else ""), data)
        fresh.add(item["slug"])
        print(f"  created: {name} ({ids[item['slug']]['status']})")


prepare_terms(site.get("media", []))
with ThreadPoolExecutor(4 if wp.PROJECT == "preview" else 2) as pool:  # gentle with a real host and its firewall
    if site.get("media"):
        print(f"  pictures in the library: {len(list(pool.map(picture, site['media'])))}")
    for kind, items in lists.items():
        prepare_terms(items)
        there = existing(kind) if items else {}
        list(pool.map(lambda item: put(kind, item, there), items))

if publish:
    settings = {k: site[j] for k, j in (("title", "title"), ("description", "tagline")) if j in site}
    front = [x["slug"] for x in site.get("pages", []) if x.get("front") and "lang" not in x or x.get("front") == "default"]
    posts = [x["slug"] for x in site.get("pages", []) if x.get("posts") and "lang" not in x or x.get("posts") == "default"]
    if front:
        settings |= {"show_on_front": "page", "page_on_front": ids[front[0]]["id"]}
    if posts:
        settings["page_for_posts"] = ids[posts[0]]["id"]
    now = ask("/wp/v2/settings")
    if settings and now["show_on_front"] == "page" and now["page_on_front"] and not fresh & set(front + posts):
        print("  left alone: site title, home page and post list (set in an earlier run)")
    elif settings:
        ask("/wp/v2/settings", settings)
        print("  settings:", ", ".join(settings))
    places = ask("/wp/v2/menu-locations")
    menus = {x["name"]: x["id"] for x in ask("/wp/v2/menus?per_page=100&_fields=id,name")}
    for place, items in site.get("menus", {}).items():
        name = places[place]["description"] if place in places else None
        if not name:
            open_points.append(f"the active theme has no menu place '{place}'; activate the theme, then run again")
            continue
        if places[place]["menu"] or name in menus:
            print(f"  there already, left alone: menu {place}")
            continue
        menu = ask("/wp/v2/menus", {"name": name, "locations": [place]})["id"]
        order = 0

        def add(items, parent=0):
            global order
            for x in items:
                x = {"page": x} if isinstance(x, str) else x
                if "page" in x:
                    label = x.get("title") or next(p["title"] for p in site["pages"] if p["slug"] == x["page"])
                    data = {"type": "post_type", "object": "page", "object_id": ids[x["page"]]["id"], "title": label}
                else:
                    data = {"type": "custom", "title": x["title"], "url": wp.SITE + x["url"] if x["url"].startswith("/") else wp.SITE + "/" + x["url"] if x["url"].startswith("#") else x["url"]}
                order += 1
                made = ask("/wp/v2/menu-items", data | {"menus": menu, "menu_order": order, "parent": parent, "status": "publish"})
                add(x.get("children", []), made["id"])

        add(items)
        print(f"  created: menu {place}, {order} links")
    if any("?p" in x["link"] for x in ids.values() if x.get("link")):
        open_points.append("addresses are still ?p=…: Settings → Permalinks → Post name")
    if any(x["slug"] == "hello-world" for x in ask("/wp/v2/posts?slug=hello-world&_fields=slug")):
        open_points.append("WordPress's sample post is still published")
else:
    open_points.append("nothing is public yet: menus, home page and site title come with --publish")
if any("privacy" in x or "gizlilik" in x for x in ids):
    open_points.append("choose the privacy page under Settings → Privacy (REST has no setting for it)")
for x in open_points:
    print("  CHECK", x)
