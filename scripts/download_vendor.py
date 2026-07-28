#!/usr/bin/env python3
import os, sys, urllib.request, ssl, io, gzip

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
V = os.path.join(ROOT, 'assets', 'vendor')
os.makedirs(V, exist_ok=True)
ctx = ssl.create_default_context()
ctx.check_hostname = False
ctx.verify_mode = ssl.CERT_NONE

ASSETS = [
    ("tailwind/tailwind.js", "https://cdn.tailwindcss.com"),
    ("daisyui/full.min.css", "https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css"),
    ("datatables/css/dataTables.tailwindcss.min.css", "https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css"),
    ("datatables/css/buttons.tailwindcss.min.css", "https://cdn.datatables.net/buttons/2.4.2/css/buttons.tailwindcss.min.css"),
    ("datatables/css/responsive.dataTables.min.css", "https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css"),
    ("datatables/js/jquery.dataTables.min.js", "https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"),
    ("datatables/js/dataTables.tailwindcss.min.js", "https://cdn.datatables.net/1.13.7/js/dataTables.tailwindcss.min.js"),
    ("datatables/js/dataTables.buttons.min.js", "https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"),
    ("datatables/js/buttons.html5.min.js", "https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"),
    ("datatables/js/buttons.print.min.js", "https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"),
    ("datatables/js/dataTables.responsive.min.js", "https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"),
    ("chart/chart.umd.min.js", "https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"),
    ("sweetalert2/sweetalert2.all.min.js", "https://cdn.jsdelivr.net/npm/sweetalert2@11"),
    ("jspdf/jspdf.umd.min.js", "https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"),
    ("jspdf-autotable/jspdf.plugin.autotable.min.js", "https://cdn.jsdelivr.net/npm/jspdf-autotable@3.6.0/dist/jspdf.plugin.autotable.min.js"),
    ("sheetjs/xlsx.full.min.js", "https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"),
    ("jszip/jszip.min.js", "https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"),
    ("fontawesome/css/all.min.css", "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"),
    ("fonts/inter/inter.css", "https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"),
]

def fetch(url, dest):
    try:
        req = urllib.request.Request(url, headers={
            'User-Agent': 'Mozilla/5.0', 'Accept-Encoding': 'gzip, identity'})
        with urllib.request.urlopen(req, context=ctx, timeout=60) as r:
            data = r.read()
            if r.headers.get('Content-Encoding') == 'gzip':
                data = gzip.decompress(data)
        with open(dest, 'wb') as f:
            f.write(data)
        print(f"OK  {len(data):>8}  {dest}")
        return True, data
    except Exception as e:
        print(f"FAIL {url} -> {e}")
        return False, b''

# fontawesome webfonts
fa_path = os.path.join(V, "fontawesome", "css", "all.min.css")
ok, css = fetch(ASSETS[-2][1], fa_path)
if ok:
    import re
    wfs = re.findall(r"url\((['\"]?)([^'\")]+\.woff2?)\1\)", css.decode('utf-8', 'ignore'))
    seen=set()
    for _, w in wfs:
        if w in seen: continue
        seen.add(w)
        fn = os.path.basename(w)
        fetch(f"https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/{fn}",
              os.path.join(V, "fontawesome", "webfonts", fn))

# inter webfonts
inter_path = os.path.join(V, "fonts", "inter", "inter.css")
ok2, icss = fetch(ASSETS[-1][1], inter_path)
if ok2:
    import re
    wfs = re.findall(r"url\((https://fonts\.gstatic\.com/[^)]+\.woff2)\)", icss.decode('utf-8','ignore'))
    seen=set()
    for w in wfs:
        if w in seen: continue
        seen.add(w)
        fn = os.path.basename(w)
        fetch(w, os.path.join(V, "fonts", "inter", fn))
    # rewrite css to local woff2
    txt = icss.decode('utf-8','ignore')
    def rep(m):
        return 'url(' + m.group(1).split('/')[-1] + ')'
    txt = re.sub(r'url\((https://fonts\.gstatic\.com/[^)]+\.woff2)\)', rep, txt)
    with open(inter_path,'w',encoding='utf-8') as f: f.write(txt)
    print("rewrote inter.css to local woff2")

print("== non-font downloads ==")
for rel, url in ASSETS[:-2]:
    fetch(url, os.path.join(V, *rel.split('/')))
print("== DONE ==")
