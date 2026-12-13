# Mettre Hamiya Boutique en ligne sur Hostinger (plan Business)

L'application s'installe comme un site de plus sur votre hébergement, à côté de vos sites WordPress
(qui ne sont pas touchés), de préférence sur un **sous-domaine**, ex. `gestion.votre-domaine.com`.
Docker n'est pas utilisé ici : Hostinger fournit directement PHP et MySQL.

Dans ce guide, remplacez `gestion.votre-domaine.com` par votre vrai sous-domaine.

---

## Méthode recommandée : déploiement Git intégré à Hostinger

Si hPanel vous propose **« Connectez-vous avec GitHub »** pour votre site :

1. Cliquez sur **Connectez-vous avec GitHub**, autorisez Hostinger, choisissez le dépôt
   **hamiya-boutique** et la branche **main**. Hostinger copie le projet dans `public_html`.
   Le fichier `.htaccess` du projet fait automatiquement servir le dossier `public/`
   (le `.env`, `vendor`, `storage`… restent inaccessibles depuis Internet).
2. Faites ensuite les étapes **2 (PHP 8.4 ou 8.3)**, **3 (base de données)** et **4 (SSH)** ci-dessous.
3. En SSH, allez dans le dossier du site puis lancez l'installation :

   ```bash
   cd ~/domains/VOTRE-SITE/public_html     # ex. keen-coral-cheetah-75.hostingersite.com
   cp .env.hostinger.example .env
   nano .env                               # voir le tableau de l'étape 6 (APP_URL = adresse du site)
   bash scripts/deploy-hostinger.sh --premiere
   ```

4. Ouvrez l'adresse du site et connectez-vous. Les étapes 5, 7 et 8 ci-dessous ne sont **pas** nécessaires.

**Déploiement automatique à chaque push** : vous pouvez l'activer. Après un push qui ajoute
des tables (migrations) ou des dépendances, relancez simplement en SSH :
`cd ~/domains/VOTRE-SITE/public_html && bash scripts/deploy-hostinger.sh`

---

## Méthode manuelle (SSH uniquement)

## 1. Créer le sous-domaine

hPanel → **Sites web** → votre domaine → **Domaines** → **Sous-domaines** →
créez `gestion` (laissez le dossier proposé par défaut).

## 2. Choisir PHP 8.4 (ou 8.3 minimum)

hPanel → site **gestion.votre-domaine.com** → **Avancé** → **Configuration PHP** → **PHP 8.4** (ou 8.3) → Enregistrer. Faites-le **avant** de lancer le déploiement Git.
⚠️ L'application ne fonctionne pas avec une version inférieure à 8.3.

## 3. Créer la base de données

hPanel → **Bases de données** → **Bases de données MySQL** :
- Nom de la base : `hamiya` → devient par ex. `u123456789_hamiya`
- Utilisateur : `hamiya` → devient par ex. `u123456789_hamiya`
- Un mot de passe fort (notez-le)

Notez les **noms complets** affichés (avec le préfixe `u…_`).

## 4. Activer l'accès SSH

hPanel → **Avancé** → **Accès SSH** → **Activer**. Notez l'**IP**, le **port** (souvent `65002`)
et le **nom d'utilisateur** (ex. `u123456789`). Le mot de passe est celui de votre compte d'hébergement
(modifiable sur cette même page).

Connexion depuis **PowerShell** sur votre PC (remplacez les valeurs) :

```powershell
ssh -p 65002 u123456789@123.45.67.89
```

---

Les étapes suivantes se font **sur le serveur**, dans la session SSH.

## 5. Récupérer l'application (hors du dossier public)

```bash
cd ~
git clone https://github.com/angemiguelsoro/hamiya-boutique.git
cd hamiya-boutique
```

## 6. Configurer

```bash
cp .env.hostinger.example .env
nano .env
```

Remplacez **toutes** les valeurs `change_me` :

| Ligne | Valeur |
|---|---|
| `APP_URL` | `https://gestion.votre-domaine.com` |
| `DB_DATABASE` | nom complet de la base (ex. `u123456789_hamiya`) |
| `DB_USERNAME` | nom complet de l'utilisateur (ex. `u123456789_hamiya`) |
| `DB_PASSWORD` | mot de passe de la base (étape 3) |
| `SUPER_ADMIN_EMAIL` | votre e-mail de connexion |
| `SUPER_ADMIN_PASSWORD` | votre mot de passe de connexion (8 caractères minimum) |

Enregistrez : **Ctrl + O**, **Entrée**, quittez : **Ctrl + X**.

## 7. Installer

```bash
bash scripts/deploy-hostinger.sh --premiere
```

Le script trouve PHP (8.3 minimum), installe les dépendances, crée les tables et le compte Super Admin.

## 8. Brancher le sous-domaine sur l'application

Le site doit afficher uniquement le dossier `public` de l'application (le reste, dont le `.env`,
reste ainsi inaccessible depuis Internet). Repérez d'abord le dossier du sous-domaine :

```bash
ls ~/domains/
ls ~/domains/votre-domaine.com/public_html/
```

Selon la configuration, le dossier du sous-domaine est soit
`~/domains/gestion.votre-domaine.com/public_html`, soit `~/domains/votre-domaine.com/public_html/gestion`.
Remplacez-le par un lien vers l'application (adaptez `DOSSIER` au chemin trouvé) :

```bash
DOSSIER=~/domains/gestion.votre-domaine.com/public_html
rm -rf "$DOSSIER"
ln -s ~/hamiya-boutique/public "$DOSSIER"
```

⚠️ Vérifiez bien le chemin avant `rm -rf` : il doit s'agir du dossier **vide** du nouveau sous-domaine,
jamais d'un dossier d'un site WordPress.

## 9. HTTPS

hPanel → **Sécurité** → **SSL** → installez le certificat gratuit pour `gestion.votre-domaine.com`
(souvent déjà automatique).

Ouvrez **https://gestion.votre-domaine.com** et connectez-vous avec l'e-mail et le mot de passe de l'étape 6. 🎉

---

## Mettre à jour l'application

1. Sur votre PC : `git add -A`, `git commit -m "…"`, `git push`.
2. Sur Hostinger (SSH) :

```bash
cd ~/hamiya-boutique
bash scripts/deploy-hostinger.sh
```

## Sauvegardes

Le plan Business inclut des sauvegardes automatiques (hPanel → **Fichiers** → **Sauvegardes**),
base de données comprise. Pour une sauvegarde manuelle de la base :

```bash
cd ~/hamiya-boutique
mkdir -p backups
mysqldump -u u123456789_hamiya -p u123456789_hamiya | gzip > backups/db_$(date +%F).sql.gz
```

## En cas de problème

- **Erreur 500** : consultez `~/hamiya-boutique/storage/logs/` (`tail -50 storage/logs/laravel-*.log`).
- **« PHP 8.3 ou plus introuvable »** : vérifiez l'étape 2, puis relancez avec le chemin indiqué par Hostinger,
  ex. `PHP_BIN=/opt/alt/php84/usr/bin/php bash scripts/deploy-hostinger.sh --premiere`.
- **Photos de produits non affichées** : `cd ~/hamiya-boutique && php artisan storage:link`.
