# Hamiya Boutique — Gestion de boutique

Application Laravel 13 + Blade, entièrement sous Docker (PHP 8.4-FPM, Nginx, MySQL 8.4, phpMyAdmin).

> 🌐 Mise en ligne : sur un hébergement **Hostinger** → [DEPLOIEMENT-HOSTINGER.md](DEPLOIEMENT-HOSTINGER.md) · gratuitement sur **Oracle Cloud** → [DEPLOIEMENT.md](DEPLOIEMENT.md).

## Démarrer

Copiez le fichier d'exemple puis remplacez les valeurs `change_me` (mots de passe MySQL et Super Admin) :

```powershell
Copy-Item .env.example .env
```

```powershell
docker compose up -d --build
```

Première installation uniquement :

```powershell
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate --seed
```

| Service      | Adresse                 |
|--------------|-------------------------|
| Application  | http://localhost:8080   |
| phpMyAdmin   | http://localhost:8081   |
| MySQL (hôte) | localhost:3307          |

Le compte **Super Admin** est créé par le seeder à partir des variables `SUPER_ADMIN_*` du fichier `.env`.
Changez le mot de passe dans « Mon profil » après la première connexion.

## Rôles

| Rôle        | Droits                                                        |
|-------------|---------------------------------------------------------------|
| Super Admin | Tout, y compris la création des profils utilisateurs          |
| Admin       | Saisir, modifier, supprimer (catalogue, achats, dépenses…)    |
| Voyeur      | Consultation uniquement                                       |

## Modules

- **Catalogue** : catégories de produits.
- **Produits** : prix d'achat, prix de vente, quantité, seuil d'alerte, photo.
- **Achats** : achats des clients ; le stock diminue automatiquement. Un achat « à crédit » crée un crédit.
- **Dépenses** : dépenses quotidiennes, somme par jour, vue du mois avec les dépenses fixes.
- **Dépenses fixes** : loyer, électricité, salaires… comptées chaque mois de leur période.
- **Crédits** : sommes dues par les clients et remboursements.
- **Épargne** : versements mensuels et retraits ; l'argent épargné sort de la caisse.
- **Caisse actuelle** (tableau de bord) : espèces + Mobile Money encaissés − dépenses (quotidiennes et fixes) − épargne.
- **Journal des activités** (Super Admin) : chaque ajout, modification et suppression, avec l'auteur, le jour, l'heure et les valeurs avant / après.
- **Comptabilité** : entrées / sorties / solde jour par jour, résultat net du mois, bilan annuel.

**Entrées** = achats payés comptant + remboursements de crédits.
**Sorties** = dépenses quotidiennes + dépenses fixes.

## Commandes utiles

```powershell
docker compose exec app php artisan test                          # tests
docker compose exec app php artisan db:seed --class=DemoSeeder     # données d'exemple
docker compose exec app php artisan migrate:fresh --seed           # remise à zéro (efface tout)
docker compose down                                                # arrêter
```

La devise et le fuseau horaire se règlent dans `.env` (`APP_CURRENCY`, `APP_TIMEZONE`).
