import sys, numpy as np
from PIL import Image
a = np.array(Image.open(sys.argv[1]).convert("RGBA").getchannel("A")) >= 128
b = np.array(Image.open(sys.argv[2]).convert("RGBA").getchannel("A")) >= 128
inter = (a & b).sum(); union = (a | b).sum()
print(f"IoU={inter/union:.5f}  mismatch_px={int((a ^ b).sum())} of {int(a.sum())} filled")
