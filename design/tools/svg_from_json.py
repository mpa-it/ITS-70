import sys, json
d = json.load(open(sys.argv[1]))
open(sys.argv[2], "w").write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {d["w"]} {d["h"]}"><path fill="#000" fill-rule="evenodd" d="{d["d"]}"/></svg>')
