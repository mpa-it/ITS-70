"""Trace the mono (black) logo PNG into clean Bezier paths with potrace.
Usage: trace_mono.py <logo-with-alpha.png> <out.json>
Output coordinates are in the source image's pixel space (2000x2000)."""
import sys, json
import numpy as np
from PIL import Image, ImageFilter
import potrace

src, out = sys.argv[1], sys.argv[2]
im = Image.open(src).convert("RGBA").getchannel("A")  # shape lives in alpha
W, H = im.size
S = 4  # supersample for sub-pixel accuracy
big = im.resize((W * S, H * S), Image.LANCZOS).filter(ImageFilter.GaussianBlur(3))
bm = potrace.Bitmap(np.array(big) < 128)
plist = bm.trace(turdsize=40, turnpolicy=potrace.POTRACE_TURNPOLICY_MINORITY,
                 alphamax=1.0, opticurve=True, opttolerance=1.0)
def f(p): return f"{p.x / S:.2f} {p.y / S:.2f}"
d = []
for c in plist:
    d.append("M" + f(c.start_point))
    for s in c.segments:
        if s.is_corner:
            d.append("L" + f(s.c) + "L" + f(s.end_point))
        else:
            d.append("C" + f(s.c1) + "," + f(s.c2) + "," + f(s.end_point))
    d.append("Z")
json.dump({"w": W, "h": H, "d": "".join(d), "n_curves": len(plist)}, open(out, "w"))
print("curves:", len(plist), "path chars:", len("".join(d)))
