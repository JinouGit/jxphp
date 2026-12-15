#!/usr/bin/env bash
# Lance l'environnement local de Jxphp : MariaDB + serveur PHP
# Usage : ./start.sh [port]   (8000 par défaut)

SCRIPT="$(readlink -f "$0")"

# Lancé par un double-clic (sans terminal) : on ouvre une fenêtre Konsole
if [ ! -t 0 ] && [ ! -t 1 ] && [ -z "$JXPHP_TERMINAL" ]; then
    export JXPHP_TERMINAL=1
    exec konsole --separate --hold -e "$SCRIPT" "$@"
fi

cd "$(dirname "$SCRIPT")" || exit 1
PORT="${1:-8000}"

if systemctl is-active --quiet mariadb; then
    echo "MariaDB : déjà démarré"
else
    echo "MariaDB : démarrage (mot de passe sudo demandé)"
    sudo systemctl start mariadb || { echo "Erreur : MariaDB n'a pas démarré."; exit 1; }
fi

if [ -n "$(ss -ltnH "sport = :$PORT")" ]; then
    echo "Erreur : le port $PORT est déjà utilisé (serveur déjà lancé ?)."
    echo "Arrête-le avec Ctrl+C dans son terminal, ou choisis un autre port : ./start.sh 8001"
    exit 1
fi

echo "Site    : http://localhost:$PORT  (Ctrl+C pour arrêter)"
# opcache.revalidate_freq=0 : les modifications du code sont visibles tout de suite
exec php -d opcache.revalidate_freq=0 -S "127.0.0.1:$PORT" -t public
