"""Brings Google Fonts into the theme, so that visitors load nothing from Google (§8.2).

python fonts.py <theme folder> "https://fonts.googleapis.com/css2?family=…"

Writes assets/fonts/*.woff2 and adds the rules to assets/fonts.css. build.py uses the same function for a finished design.
"""
import pathlib, re, sys, urllib.request

CHROME = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36"


def fetch(address, folder):
    """(css with addresses under folder, {file name: bytes})"""
    if not address.startswith("https://fonts.googleapis.com/css"):
        raise ValueError("not a Google Fonts address: " + address)
    get = lambda u: urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": CHROME}), timeout=30).read()
    css, files = re.sub(r"/\*.*?\*/\s*", "", get(address).decode("utf-8"), flags=re.S), {}
    for u in sorted(set(re.findall(r"url\((https://fonts\.gstatic\.com/[^)]+)\)", css))):
        name = re.sub(r"[^\w.-]+", "-", u.split("/s/")[-1])
        files[name] = get(u)
        css = css.replace(u, folder + name)
    return css.strip(), files


if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    assets = pathlib.Path(sys.argv[1]) / "assets"
    css, files = fetch(sys.argv[2], "fonts/")
    (assets / "fonts").mkdir(parents=True, exist_ok=True)
    for name, data in files.items():
        (assets / "fonts" / name).write_bytes(data)
    out = assets / "fonts.css"
    old = out.read_text(encoding="utf-8") if out.exists() else ""
    if css not in old:
        out.write_text(old + css + "\n", encoding="utf-8", newline="\n")
    print(f"{len(files)} files, {sum(map(len, files.values())) / 1024:.0f} KB; families: " + ", ".join(sorted(set(re.findall(r"font-family: *['\"]?([^;'\"]+)", css)))))
