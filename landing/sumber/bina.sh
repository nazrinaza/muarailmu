#!/usr/bin/env bash
# Bina semula gambar kongsi dan favicon. Perlu Google Chrome di macOS. Guna: landing/sumber/bina.sh
set -euo pipefail
cd "$(dirname "$0")"; sumber="$PWD"; aset="$sumber/../public_html/aset"; laman="$sumber/../../website/public"
kerja="$(mktemp -d)"; trap 'rm -rf "$kerja"' EXIT
chrome() { "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --user-data-dir="$kerja/profil" --default-background-color=00000000 "$@" 2>/dev/null; }

chrome --window-size=1200,630 --force-device-scale-factor=2 --virtual-time-budget=5000 --screenshot="$kerja/kongsi.png" "file://$sumber/kongsi.html"
sips -z 630 1200 -s format jpeg -s formatOptions 88 "$kerja/kongsi.png" --out "$aset/kongsi.jpg" >/dev/null

# Satu tangkapan besar, kemudian dikecilkan. iOS membulatkan bucu sendiri, jadi ikonnya petak penuh.
printf '<style>*{margin:0}svg{display:block;width:512px;height:512px}</style>' > "$kerja/i.html"; cp "$kerja/i.html" "$kerja/a.html"
cat ikon.svg >> "$kerja/i.html"; sed 's/ rx="14"//; s/viewBox="0 0 64 64"/viewBox="-4 -4 72 72"/; s/<rect width="64" height="64"/<rect x="-4" y="-4" width="72" height="72"/' ikon.svg >> "$kerja/a.html"
for n in i a; do chrome --window-size=512,512 --force-device-scale-factor=1 --screenshot="$kerja/$n.png" "file://$kerja/$n.html"; done
for s in 16 32 48; do sips -z $s $s "$kerja/i.png" --out "$kerja/$s.png" >/dev/null; done
sips -z 180 180 "$kerja/a.png" --out "$aset/ikon-apple.png" >/dev/null
python3 - "$kerja" "$sumber/../public_html/favicon.ico" <<'P'
import struct, sys
d = [(s, open(f'{sys.argv[1]}/{s}.png', 'rb').read()) for s in (16, 32, 48)]
kepala, pos = struct.pack('<HHH', 0, 1, len(d)), 6 + 16 * len(d)
for s, b in d:
    kepala += struct.pack('<BBBBHHII', s, s, 0, 0, 1, 32, len(b), pos); pos += len(b)
open(sys.argv[2], 'wb').write(kepala + b''.join(b for _, b in d))
P
cp ikon.svg "$aset/ikon.svg"
cp "$sumber/../public_html/favicon.ico" "$laman/favicon.ico"; cp ikon.svg "$laman/favicon.svg"
cp "$aset/ikon-apple.png" "$laman/apple-touch-icon.png"; cp "$aset/kongsi.jpg" "$laman/images/kongsi.jpg"
