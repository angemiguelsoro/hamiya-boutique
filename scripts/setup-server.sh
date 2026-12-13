#!/usr/bin/env bash
# Prépare un serveur Ubuntu (Oracle Cloud) : Docker, pare-feu, mémoire swap.
# Usage : bash scripts/setup-server.sh
set -euo pipefail

echo "==> Mise à jour du système"
sudo apt-get update -y && sudo apt-get upgrade -y
sudo apt-get install -y git curl ca-certificates iptables-persistent

echo "==> Installation de Docker"
if ! command -v docker >/dev/null; then
    curl -fsSL https://get.docker.com | sudo sh
fi
sudo usermod -aG docker "$USER"

echo "==> Ouverture des ports 80 (HTTP) et 443 (HTTPS) dans le pare-feu du serveur"
for port in 80 443; do
    if ! sudo iptables -C INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null; then
        sudo iptables -I INPUT 5 -p tcp --dport "$port" -m state --state NEW -j ACCEPT
    fi
done
sudo netfilter-persistent save

echo "==> Mémoire swap (2 Go) si absente"
if ! swapon --show | grep -q .; then
    sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
    sudo mkswap /swapfile && sudo swapon /swapfile
    echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

echo
echo "Serveur prêt. Déconnectez-vous puis reconnectez-vous (exit, puis ssh) pour utiliser Docker sans sudo."
