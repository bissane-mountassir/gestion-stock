#!/bin/bash
# Usage : bash installer.sh   (sans sudo devant)
set -e
cd "$(dirname "$0")"
DEST=/var/www/html/stock
read -rsp "Mot de passe MySQL pour l'application (8 caractères min.) : " MDP; echo
[[ "$MDP" =~ ^[A-Za-z0-9@_.-]{8,}$ ]] || { echo "Lettres, chiffres et @ _ . - uniquement."; exit 1; }
[ -d "$DEST" ] && sudo cp -a "$DEST" "$HOME/stock_sauvegarde_$(date +%F_%H%M%S)"
# Base : créée seulement si elle n'existe pas (les données sont conservées)
sudo mysql -N -e "SHOW TABLES FROM stock_info LIKE 'articles'" 2>/dev/null | grep -q articles || sudo mysql < database.sql
sudo mysql <<SQL
CREATE USER IF NOT EXISTS 'stock'@'localhost' IDENTIFIED BY '$MDP';
ALTER USER 'stock'@'localhost' IDENTIFIED BY '$MDP';
GRANT ALL ON stock_info.* TO 'stock'@'localhost';
SQL
sudo mkdir -p "$DEST"
sudo cp ./*.php style.css database.sql "$DEST"/
sudo cp -r vendor "$DEST"/
sudo sed -i "s|'root', ''|'stock', '$MDP'|" "$DEST/inc.php"
sudo chown -R "$USER": "$DEST"
chmod -R a+rX "$DEST"
echo "Terminé. Ouvrez http://localhost/stock/"
