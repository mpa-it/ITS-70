"""Assemble final logo SVG variants from regions.json (output of build_color_logo.py).
Usage: make_logo_svgs.py <regions.json> <master-colour.png> <outdir>
Variants: logo-color, logo-mono (currentColor), logo-black, logo-white, mark-color, mark-mono, mark-white
"""
import sys, json, os
import numpy as np
from PIL import Image

reg_path, png_path, outdir = sys.argv[1:4]
os.makedirs(outdir, exist_ok=True)
R = json.load(open(reg_path))["regions"]
a = np.array(Image.open(png_path).convert("RGBA").getchannel("A")) >= 128
H = a.shape[0]
rows = np.where(a.any(1))[0]; cols = np.where(a.any(0))[0]
# mark = everything above the lettering (lettering starts below y=1330 in the master)
am = a.copy(); am[1330:, :] = False
mr = np.where(am.any(1))[0]; mc = np.where(am.any(0))[0]


def vb(x0, y0, x1, y1):
    return f"{x0} {y0} {x1 - x0 + 1} {y1 - y0 + 1}"


FULL = vb(cols[0], rows[0], cols[-1], rows[-1])
MARK = vb(mc[0], mr[0], mc[-1], mr[-1])
TITLE = "Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus"
MARK_TITLE = "Logo 70 Tahun Teknik Sipil ITS"
ORDER = ["ring", "span", "hook", "seven"]  # paint order: later layers overlap earlier ones


def paint_defs():
    out = []
    for n in ORDER:
        p = R[n]["paint"]
        if "stops" in p:
            st = "".join(f'<stop offset="{o}" stop-color="{c}"/>' for o, c in p["stops"])
            out.append(f'<linearGradient id="g-{n}" gradientUnits="userSpaceOnUse" '
                       f'x1="{p["x1"]}" y1="{p["y1"]}" x2="{p["x2"]}" y2="{p["y2"]}">{st}</linearGradient>')
    return "<defs>" + "".join(out) + "</defs>"


def fill_of(n):
    p = R[n]["paint"]
    return f"url(#g-{n})" if "stops" in p else p["flat"]


def svg(viewbox, body, title, defs="", extra=""):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{viewbox}" role="img" '
            f'aria-labelledby="t"{extra}><title id="t">{title}</title>{defs}{body}</svg>')


def color(with_text):
    body = "".join(f'<path fill="{fill_of(n)}" d="{R[n]["d"]}"/>' for n in ORDER)
    if with_text:
        body += f'<path fill="{R["text"]["paint"]["flat"]}" d="{R["text"]["d"]}"/>'
    return body


def mono(fill, with_text):
    d = "".join(R[n]["d"] for n in ORDER) + (R["text"]["d"] if with_text else "")
    return f'<path fill="{fill}" fill-rule="nonzero" d="{d}"/>'


files = {
    "logo-color.svg": svg(FULL, color(True), TITLE, paint_defs()),
    "logo-black.svg": svg(FULL, mono("#000", True), TITLE),
    "logo-white.svg": svg(FULL, mono("#fff", True), TITLE),
    "logo-mono.svg": svg(FULL, mono("currentColor", True), TITLE),
    "mark-color.svg": svg(MARK, color(False), MARK_TITLE, paint_defs()),
    "mark-white.svg": svg(MARK, mono("#fff", False), MARK_TITLE),
    "mark-mono.svg": svg(MARK, mono("currentColor", False), MARK_TITLE),
}
for name, content in files.items():
    open(os.path.join(outdir, name), "w").write(content)
    print(name, len(content), "bytes")
print("FULL viewBox:", FULL, "| MARK viewBox:", MARK)
