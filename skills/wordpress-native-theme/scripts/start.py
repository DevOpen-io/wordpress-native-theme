"""Starts a theme from the skill's files: copies them, gives them the brand's prefix, name and languages.

python start.py wp/theme/<theme> --prefix ab --name "Brand" [--langs en,tr] [--pages] [--no-form]

Without --pages: the theme that prints a finished design as it is (§4). With --pages: the theme written in WordPress
templates, with real pages, posts and menus (§23). The scripts the way needs are copied beside the theme.
"""
import argparse, pathlib, re, shutil, sys

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
SKILL = pathlib.Path(__file__).resolve().parents[1]
p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
p.add_argument("theme")
p.add_argument("--prefix", required=True, help="two to four small letters, not xx")
p.add_argument("--name", required=True, help="the brand's name")
p.add_argument("--langs", default="en", help="two-letter codes, the first is the default")
p.add_argument("--pages", action="store_true")
p.add_argument("--no-form", action="store_true")
a = p.parse_args()
theme, langs = pathlib.Path(a.theme), a.langs.lower().split(",")
if not re.fullmatch(r"[a-z]{2,4}", a.prefix) or a.prefix == "xx":
    p.error("--prefix is two to four small letters, not xx")
if not all(re.fullmatch(r"[a-z]{2}", x) for x in langs):
    p.error("--langs is a list of two-letter codes: en or en,tr")
if not re.fullmatch(r"[a-z0-9-]+", theme.name):
    p.error("the theme folder's name may have small letters, numbers and hyphens")
if theme.exists() and any(theme.iterdir()):
    sys.exit(f"{theme} is not empty; nothing was written.")

shared = SKILL / "assets/theme"
files = {f.relative_to(shared): f for f in shared.rglob("*") if f.is_file()}
if a.pages:
    keep = ("common.php", "customizer.php", "form.php", "style.css")
    files = {r: f for r, f in files.items() if r.name in keep or r.parts[0] == "assets"}
    own = SKILL / "assets/pages-theme"
    files |= {f.relative_to(own): f for f in own.rglob("*") if f.is_file()}
    sample = files.pop(pathlib.Path("content/en.php"))
    files |= {pathlib.Path(f"content/{x}.php"): sample for x in langs}
if a.no_form:
    files = {r: f for r, f in files.items() if r.name not in ("form.php", "contact-form.php")}

for rel, f in sorted(files.items()):
    (theme / rel).parent.mkdir(parents=True, exist_ok=True)
    s = f.read_text(encoding="utf-8").replace("xx", a.prefix).replace("XX", a.prefix.upper())
    if rel.name == "functions.php":
        s, n = re.subn(r"(_LANGS = array\()[^)]*(\);)", lambda m: m[1] + " " + ", ".join(f"'{x}'" for x in langs) + " " + m[2], s)
        assert n == 1, "no LANGS in functions.php"
    if rel.name == "style.css":
        s = s.replace("<Brand>", a.name).replace("<theme>", theme.name)
    (theme / rel).write_text(s, encoding="utf-8", newline="\n")
tools = ["package.py", "preview.py", "check.mjs", "fonts.py", "fields.py"] + (["templates.py", "fill.py", "wp.py"] if a.pages else ["build.py"])
for x in tools:
    if not (theme.parent / x).exists():
        shutil.copyfile(SKILL / "scripts" / x, theme.parent / x)
print(f"{theme.as_posix()}: {len(files)} files, prefix {a.prefix}_, languages {', '.join(langs)}; beside it: {', '.join(tools)}")
if a.pages and len(langs) > 1:
    print("Translate " + ", ".join(f"content/{x}.php" for x in langs[1:]) + "; they are copies of the first language now.")
