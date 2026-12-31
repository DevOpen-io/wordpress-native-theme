"""Gives a copy of assets/theme its own prefix: every xx becomes the letters of the brand, every XX the same in capitals.

python rename.py <theme folder> <two to four small letters>
"""
import pathlib, re, sys

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
if len(sys.argv) != 3 or not re.fullmatch(r"[a-z]{2,4}", sys.argv[2]) or sys.argv[2] == "xx":
    sys.exit(__doc__)
theme, new = pathlib.Path(sys.argv[1]), sys.argv[2]
if "function xx_lang(" not in (theme / "functions.php").read_text(encoding="utf-8"):
    sys.exit("No xx_ prefix in functions.php: already renamed, or not a copy of assets/theme.")
if (theme / "parts").exists():
    sys.exit("The parts are already built with the old prefix; rename first, then run build.py.")
for f in [*theme.glob("*.php"), *theme.glob("assets/customizer-*.js")]:
    s = f.read_text(encoding="utf-8")
    f.write_text(s.replace("xx", new).replace("XX", new.upper()), encoding="utf-8", newline="\n")
    print("renamed", f.relative_to(theme).as_posix(), s.lower().count("xx"))
