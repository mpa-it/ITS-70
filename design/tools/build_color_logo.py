"""Rebuild the colour logo as clean vector regions with fitted gradients.

Input : colour PNG (RGBA, 2000x2000; shape in alpha)  -> sampled for gradient colours
Output: JSON with one traced path per region and a fitted linear gradient per region.

Regions are separated by cutting the glyph along the seams visible in the master PNG
(coordinates read from a gridded crop of the master, see docs/gate-2-desain.md), labelling
connected components, and assigning the cut pixels to the nearest region.
Usage: build_color_logo.py <colour.png> <out.json>
"""
import sys, json
import numpy as np
from PIL import Image, ImageDraw, ImageFilter
from scipy import ndimage as ndi
import potrace

src, out = sys.argv[1], sys.argv[2]
rgba = np.array(Image.open(src).convert("RGBA"))
W = rgba.shape[1]
alpha = rgba[..., 3]
M = alpha >= 128

# ---- seams (pixel coordinates in the 2000x2000 master) -------------------------------
SEAMS = {
    "L1": [(1112, 100), (930, 440), (880, 532), (866, 560)],           # 7 | ring wedge
    "S_H": [(1422, 485), (1403, 489), (1350, 492), (1300, 496), (1250, 502), (1200, 512),
            (1150, 535), (1100, 562), (1075, 577), (1058, 592)],        # lower span | hook
    "H_R": [(1040, 716), (1026, 727), (1000, 765), (975, 800), (950, 840), (925, 880),
            (900, 920), (880, 960), (864, 1002), (855, 1022)],          # hook | ring
}
cut_img = Image.new("L", (W, W), 0)
d = ImageDraw.Draw(cut_img)
for pts in SEAMS.values():
    d.line(pts, fill=255, width=3)
cut = np.array(cut_img) > 0

lab, n = ndi.label(M & ~cut)
SEEDS = {"seven": (500, 300), "ring": (1700, 700), "hook": (1200, 560), "span": (850, 650)}
ids = {k: lab[y, x] for k, (x, y) in SEEDS.items()}
assert all(v > 0 for v in ids.values()), ids
assert len(set(ids.values())) == 4, f"seeds fall in the same component: {ids}"

# nearest-label assignment for every glyph pixel (cut pixels included)
big = np.zeros_like(lab)
for k, i in ids.items():
    big[lab == i] = {"seven": 1, "ring": 2, "hook": 3, "span": 4}[k]
yy0 = np.mgrid[0:W, 0:W][0]
other = (lab > 0) & (big == 0) & (yy0 > 1330)
big[other] = 5  # lettering only; tiny fragments along the cuts are re-assigned to the nearest region
known = big > 0
_, (iy, ix) = ndi.distance_transform_edt(~known, return_indices=True)
region = big[iy, ix]
region[~M] = 0
NAMES = {1: "seven", 2: "ring", 3: "hook", 4: "span", 5: "text"}


def trace(mask, S=4, blur=8):
    # mask is float 0..1 so the source anti-aliasing is kept (smoother curves, far fewer segments)
    img = Image.fromarray((mask * 255).astype(np.uint8)).resize((W * S, W * S), Image.LANCZOS)
    img = img.filter(ImageFilter.GaussianBlur(blur))
    bm = potrace.Bitmap(np.array(img) < 128)  # potracer: False == filled
    pl = bm.trace(turdsize=40, turnpolicy=potrace.POTRACE_TURNPOLICY_MINORITY,
                  alphamax=1.0, opticurve=True, opttolerance=2.0)
    f = lambda p: f"{p.x / S:.1f} {p.y / S:.1f}"
    parts = []
    for c in pl:
        parts.append("M" + f(c.start_point))
        for s in c.segments:
            parts.append(("L" + f(s.c) + "L" + f(s.end_point)) if s.is_corner else
                         "C" + f(s.c1) + "," + f(s.c2) + "," + f(s.end_point))
        parts.append("Z")
    return "".join(parts)


# ---- gradient fit ---------------------------------------------------------------------
rgb = rgba[..., :3].astype(float)
yy, xx = np.mgrid[0:W, 0:W]


def fit(name_id, flat=False):
    core = ndi.binary_erosion(region == name_id, iterations=3) & (alpha >= 250)
    px = rgb[core]; X = xx[core]; Y = yy[core]
    if flat:
        c = np.median(px, axis=0).round().astype(int)
        return {"flat": "#%02X%02X%02X" % tuple(c)}
    lum = 0.2126 * px[:, 0] + 0.7152 * px[:, 1] + 0.0722 * px[:, 2]
    A = np.c_[X, Y, np.ones_like(X)]
    a, b, _ = np.linalg.lstsq(A, lum, rcond=None)[0]
    g = np.array([a, b]) / np.hypot(a, b)
    t = X * g[0] + Y * g[1]
    t0, t1 = np.percentile(t, [0.5, 99.5])
    edges = np.linspace(t0, t1, 13)
    stops = []
    for lo, hi in zip(edges[:-1], edges[1:]):
        sel = (t >= lo) & (t < hi)
        if sel.sum() < 30:
            continue
        c = np.median(px[sel], axis=0).round().astype(int)
        stops.append([round(float((lo + hi) / 2 - t0) / (t1 - t0), 3), "#%02X%02X%02X" % tuple(c)])
    # gradient line through the region centroid
    cx, cy = X.mean(), Y.mean()
    tc = cx * g[0] + cy * g[1]
    p0 = (cx + (t0 - tc) * g[0], cy + (t0 - tc) * g[1])
    p1 = (cx + (t1 - tc) * g[0], cy + (t1 - tc) * g[1])
    return {"x1": round(p0[0], 1), "y1": round(p0[1], 1), "x2": round(p1[0], 1), "y2": round(p1[1], 1),
            "stops": stops}


res = {"w": W, "regions": {}}
for i, name in NAMES.items():
    m = region == i
    if name != "text":  # dilate 1px (inside glyph) so abutting regions overlap, no hairline seams
        m = ndi.binary_dilation(m, iterations=1) & M
    res["regions"][name] = {"d": trace(ndi.gaussian_filter(m.astype(float), 1.2) * (alpha / 255.0)), "paint": fit(i, flat=name in ("seven", "text"))}
    print(name, int(m.sum()), "px", len(res["regions"][name]["d"]), "chars", res["regions"][name]["paint"].get("flat", "gradient"))
json.dump(res, open(out, "w"))
