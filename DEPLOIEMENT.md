# Mettre Hamiya Boutique en ligne gratuitement (Oracle Cloud)

Oracle Cloud offre à vie un serveur gratuit (« Always Free »). L'application y tourne 24h/24 avec Docker,
en HTTPS, sans que votre ordinateur reste allumé. Comptez environ 45 minutes la première fois.

---

## 1. Créer le compte Oracle Cloud

1. Allez sur **https://www.oracle.com/cloud/free/** → **Start for free**.
2. Remplissez le formulaire. **Région d'origine** : choisissez la plus proche de vous
   (ex. *France Central (Paris)*, *France South (Marseille)* ou *South Africa (Johannesburg)*).
   ⚠️ Elle ne peut plus être changée ensuite.
3. Une carte bancaire est demandée **uniquement pour vérifier votre identité** : rien n'est prélevé
   tant que vous utilisez des ressources marquées *Always Free*.

> Astuce : un compte gratuit inactif peut être récupéré par Oracle. Si cela vous inquiète, passez plus tard
> en « Pay As You Go » (menu *Billing*) : les ressources Always Free restent gratuites.

---

## 2. Créer le serveur (instance)

1. Menu ☰ → **Compute** → **Instances** → **Create instance**.
2. **Name** : `hamiya`.
3. **Image and shape** → *Edit* :
   - **Image** : *Change image* → **Canonical Ubuntu 24.04**.
   - **Shape** : *Change shape* → **Ampere** → **VM.Standard.A1.Flex** → **2 OCPU** et **12 GB** de mémoire
     (gratuit jusqu'à 4 OCPU / 24 GB).
4. **Networking** : laissez la création du réseau par défaut, vérifiez que **Assign a public IPv4 address** est coché.
5. **Add SSH keys** : choisissez **Generate a key pair for me** puis cliquez sur
   **Save private key**. Rangez ce fichier (`ssh-key-….key`) par exemple dans `C:\Users\VOUS\.ssh\hamiya.key`.
   ⚠️ Sans ce fichier vous ne pourrez plus vous connecter au serveur.
6. **Create**. Après 1 à 2 minutes l'état passe à **Running**. Notez l'**adresse IP publique** (ex. `141.145.12.34`).

> Message *« Out of capacity »* ? C'est fréquent sur l'offre gratuite : réessayez plus tard,
> ou choisissez un autre *Availability domain* (AD-2, AD-3) dans la section *Placement*.

---

## 3. Ouvrir les ports web (80 et 443) chez Oracle

1. Sur la page de l'instance, cliquez sur le **Subnet** (section *Primary VNIC*).
2. **Security Lists** → **Default Security List…** → **Add Ingress Rules** :
   - Source CIDR : `0.0.0.0/0` — IP Protocol : `TCP` — Destination Port Range : `80,443`
3. **Add Ingress Rules**.

---

## 4. Se connecter au serveur depuis Windows

Dans **PowerShell** (remplacez le chemin de la clé et l'IP) :

```powershell
icacls "$env:USERPROFILE\.ssh\hamiya.key" /inheritance:r /grant:r "$($env:USERNAME):R"
```

```powershell
ssh -i "$env:USERPROFILE\.ssh\hamiya.key" ubuntu@141.145.12.34
```

Répondez `yes` à la première question. Vous êtes maintenant **sur le serveur** (l'invite devient `ubuntu@hamiya:~$`).

---

## 5. Préparer le serveur (une seule fois)

Sur le serveur :

```bash
git clone https://github.com/angemiguelsoro/hamiya-boutique.git
cd hamiya-boutique
bash scripts/setup-server.sh
exit
```

Le script installe Docker, ouvre les ports 80/443 du pare-feu Ubuntu et ajoute de la mémoire swap.
Reconnectez-vous ensuite avec la même commande `ssh` qu'à l'étape 4.

---

## 6. Configurer l'application

Sur le serveur :

```bash
cd hamiya-boutique
cp .env.production.example .env
openssl rand -hex 20   # génère un mot de passe : lancez-la 2 fois et copiez les résultats
nano .env
```

Dans l'éditeur, remplacez **toutes** les valeurs `change_me` :

| Ligne | Valeur |
|---|---|
| `APP_DOMAIN` | votre IP avec des tirets + `.sslip.io` → ex. `141-145-12-34.sslip.io` |
| `APP_URL` | la même adresse avec `https://` → ex. `https://141-145-12-34.sslip.io` |
| `DB_PASSWORD` | 1er mot de passe généré |
| `DB_ROOT_PASSWORD` | 2e mot de passe généré |
| `SUPER_ADMIN_EMAIL` | votre e-mail de connexion |
| `SUPER_ADMIN_PASSWORD` | votre mot de passe de connexion (8 caractères minimum) |

Enregistrez : **Ctrl + O**, **Entrée**, puis quittez : **Ctrl + X**.

> `sslip.io` est un service gratuit qui donne un nom à votre adresse IP : cela permet d'obtenir
> automatiquement un certificat HTTPS sans acheter de nom de domaine.

---

## 7. Installer et lancer

```bash
bash scripts/install.sh
```

Après quelques minutes, ouvrez l'adresse affichée (ex. `https://141-145-12-34.sslip.io`) et connectez-vous
avec l'e-mail et le mot de passe Super Admin choisis à l'étape 6. 🎉

---

## 8. Sauvegardes automatiques (recommandé)

Sur le serveur :

```bash
crontab -e
```

Choisissez `nano` si on vous le demande, ajoutez cette ligne à la fin, enregistrez et quittez :

```
0 2 * * * bash /home/ubuntu/hamiya-boutique/scripts/backup.sh >> /home/ubuntu/backup.log 2>&1
```

Chaque nuit à 2 h, la base et les photos sont sauvegardées dans `~/hamiya-boutique/backups`
(14 jours conservés). Pour récupérer les sauvegardes sur votre PC (dans PowerShell) :

```powershell
scp -i "$env:USERPROFILE\.ssh\hamiya.key" -r ubuntu@141.145.12.34:hamiya-boutique/backups .
```

---

## Mettre à jour l'application

1. Sur votre PC : faites vos modifications puis `git add -A`, `git commit -m "…"`, `git push`.
2. Sur le serveur :

```bash
cd hamiya-boutique
bash scripts/deploy.sh
```

Le script sauvegarde la base, récupère la nouvelle version, applique les migrations et vide les caches.

---

## Plus tard : un vrai nom de domaine avec Cloudflare

1. Achetez un domaine (ex. sur Cloudflare, ~10 €/an) et créez un enregistrement **DNS A**
   `gestion` → IP du serveur, en mode **DNS only** (nuage gris).
2. Sur le serveur, dans `.env` : `APP_DOMAIN=gestion.votre-domaine.com` et `APP_URL=https://gestion.votre-domaine.com`, puis :
   ```bash
   docker compose -f docker-compose.prod.yml up -d --force-recreate caddy
   docker compose -f docker-compose.prod.yml exec app php artisan optimize
   ```
3. Une fois le site accessible en HTTPS, vous pouvez activer le **proxy Cloudflare** (nuage orange)
   avec le mode SSL/TLS **Full (strict)**.

---

## Commandes utiles (sur le serveur)

```bash
cd hamiya-boutique
docker compose -f docker-compose.prod.yml ps          # état des services
docker compose -f docker-compose.prod.yml logs -f app # journaux (Ctrl+C pour quitter)
docker compose -f docker-compose.prod.yml restart     # redémarrer
```
