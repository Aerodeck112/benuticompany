#!/bin/sh
# Dezvoltare: copiază codul curent în instalarea de test (structura cPanel: benuti-app + public_html).
# Utilizare: tools/dev-sync.sh /srv/sim/home/benuti
set -e
T="${1:?director țintă}"
R="$(cd "$(dirname "$0")/.." && pwd)"
rsync -a --delete "$R/app/" "$T/benuti-app/app/"
rsync -a --delete "$R/vendor/" "$T/benuti-app/vendor/"
rsync -a --exclude uploads --exclude app-path.php "$R/public/" "$T/public_html/"
