#!/usr/bin/env bash
# Download semua aset CDN ke assets/vendor/ agar aplikasi bisa jalan OFFLINE.
set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
V="$ROOT/assets/vendor"
mkdir -p "$V"/{tailwind,daisyui,datatables/css,datatables/js,chart,sweetalert2,jspdf,jspdf-autotable,sheetjs,fontawesome/css,fontawesome/webfonts,jszip,fonts/inter}

dl() { # url dest
  curl -fsSL "$1" -o "$2" && echo "OK  $2" || echo "FAIL $1"
}

echo "== Tailwind =="
dl "https://cdn.tailwindcss.com" "$V/tailwind/tailwind.js"

echo "== DaisyUI =="
dl "https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" "$V/daisyui/full.min.css"

echo "== DataTables =="
dl "https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css" "$V/datatables/css/dataTables.tailwindcss.min.css"
dl "https://cdn.datatables.net/buttons/2.4.2/css/buttons.tailwindcss.min.css" "$V/datatables/css/buttons.tailwindcss.min.css"
dl "https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css" "$V/datatables/css/responsive.dataTables.min.css"
dl "https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js" "$V/datatables/js/jquery.dataTables.min.js"
dl "https://cdn.datatables.net/1.13.7/js/dataTables.tailwindcss.min.js" "$V/datatables/js/dataTables.tailwindcss.min.js"
dl "https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js" "$V/datatables/js/dataTables.buttons.min.js"
dl "https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js" "$V/datatables/js/buttons.html5.min.js"
dl "https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js" "$V/datatables/js/buttons.print.min.js"
dl "https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js" "$V/datatables/js/dataTables.responsive.min.js"

echo "== Chart.js =="
dl "https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" "$V/chart/chart.umd.min.js"

echo "== SweetAlert2 =="
dl "https://cdn.jsdelivr.net/npm/sweetalert2@11" "$V/sweetalert2/sweetalert2.all.min.js"

echo "== jsPDF + autotable =="
dl "https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" "$V/jspdf/jspdf.umd.min.js"
dl "https://cdn.jsdelivr.net/npm/jspdf-autotable@3.6.0/dist/jspdf.plugin.autotable.min.js" "$V/jspdf-autotable/jspdf.plugin.autotable.min.js"

echo "== SheetJS =="
dl "https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js" "$V/sheetjs/xlsx.full.min.js"

echo "== JSZip =="
dl "https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" "$V/jszip/jszip.min.js"

echo "== FontAwesome =="
dl "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" "$V/fontawesome/css/all.min.css"
# download webfonts referenced by all.min.css
grep -oE "url\(([^)]+\.woff2?)\)" "$V/fontawesome/css/all.min.css" | sed -E "s/url\((['\"]?)([^'\"]+)\1\)/\2/" | while read -r wf; do
  fn="$(basename "$wf")"
  dl "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/$fn" "$V/fontawesome/webfonts/$fn"
done

echo "== Google Fonts (Inter) =="
INTER_CSS="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
curl -fsSL "$INTER_CSS" -o "$V/fonts/inter/inter.css" && echo "OK inter.css" || echo "FAIL inter css"
# download woff2 referenced
grep -oE "url\((https://[^)]+\.woff2)\)" "$V/fonts/inter/inter.css" | sed -E "s/url\((['\"]?)([^'\"]+)\1\)/\2/" | while read -r wf; do
  fn="$(basename "$wf")"
  dl "$wf" "$V/fonts/inter/$fn"
done
# rewrite css to use local woff2
sed -i -E "s#https://fonts.gstatic.com/[^\"')]+/(fin/[^'\")]+\.woff2)#\1#g" "$V/fonts/inter/inter.css" 2>/dev/null || true
# simpler rewrite: replace full gstatic url with local filename
python3 - "$V/fonts/inter/inter.css" <<'PY'
import sys,re
p=sys.argv[1]
s=open(p,encoding='utf-8').read()
def rep(m):
    fn=m.group(1).split('/')[-1]
    return 'url('+fn+')'
s=re.sub(r'url\((https://fonts\.gstatic\.com/[^)]+\.woff2)\)', rep, s)
open(p,'w',encoding='utf-8').write(s)
print("rewrote inter.css")
PY

echo "== DONE =="
ls -R "$V" | head -60
