"""Theme package. Works everywhere, Windows and Linux included (Python 3.8+).

python theme/package.py <theme>                            theme/<theme>-<version>.zip
python theme/package.py <theme> <theme>-video "Name Video"  same code, separate folder and name (§14.3)
"""
import pathlib, re, sys, zipfile

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
if len(sys.argv) not in (2, 4):
    sys.exit(__doc__)
root = pathlib.Path(__file__).resolve().parent
theme = root / sys.argv[1]
folder, name = (sys.argv[2], sys.argv[3]) if len(sys.argv) == 4 else (theme.name, None)
style = (theme / "style.css").read_text(encoding="utf-8")
version = re.search(r"^Version: *(\S+)", style, re.M)
if not version:
    sys.exit("No Version in style.css")
if name:
    for field, value in (("Theme Name", name), ("Text Domain", folder)):
        style, n = re.subn(rf"^{field}: .*$", lambda _: f"{field}: {value}", style, flags=re.M)
        if n != 1:
            sys.exit(f"No {field} in style.css")
out = root / f"{folder}-{version[1]}.zip"
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for f in sorted(theme.rglob("*")):
        if not f.is_file() or f.name in (".DS_Store", "Thumbs.db"):
            continue
        path = f"{folder}/{f.relative_to(theme).as_posix()}"
        if f == theme / "style.css":
            z.writestr(path, style)
        else:
            z.write(f, path)
print(out, f"{out.stat().st_size / 1024:.0f} KB")
if not list(theme.glob("screenshot.*")):
    print("  CHECK no screenshot: Appearance → Themes shows an empty card. Photograph the home page at 1200 × 900 into screenshot.jpg.")
