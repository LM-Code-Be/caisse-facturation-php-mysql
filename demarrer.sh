#!/usr/bin/env sh
# ==========================================================================
#  Caisse LM : lanceur pour macOS et Linux
#  Auteur : LM-Code (https://lm-code.be)
#
#  Utilisation : ./demarrer.sh   (ou : sh demarrer.sh)
#  La caisse démarre et s'ouvre dans le navigateur. Ctrl+C pour l'arrêter.
# ==========================================================================
set -e
cd "$(dirname "$0")"
PORT="${PORT:-8000}"

if ! command -v php >/dev/null 2>&1; then
    echo "PHP est introuvable. Installez PHP 8.2 ou plus récent :"
    echo "  macOS  : brew install php"
    echo "  Ubuntu : sudo apt install php-cli php-sqlite3 php-mbstring"
    exit 1
fi

if ! php -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);'; then
    echo "Cette application nécessite PHP 8.2 ou plus récent (actuel : $(php -r 'echo PHP_VERSION;'))."
    exit 1
fi

if ! php -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"; then
    echo "Les extensions PHP pdo_sqlite et mbstring sont nécessaires."
    echo "  Ubuntu : sudo apt install php-sqlite3 php-mbstring"
    exit 1
fi

URL="http://localhost:$PORT"
echo ""
echo "  Caisse LM est en cours d'exécution : $URL"
echo "  Ctrl+C pour arrêter."
echo ""

# Ouverture du navigateur (si disponible), après le démarrage du serveur.
( sleep 1; (command -v open >/dev/null 2>&1 && open "$URL") || (command -v xdg-open >/dev/null 2>&1 && xdg-open "$URL") || true ) &

exec php -S "localhost:$PORT" -t public
