# Eden Performances — refonte d'edenperf.com

Site vitrine + back-office de **Eden Performances SARL** (Fass Delorme, Dakar, Sénégal).
Projet démarré le 2026-11-30. Laravel 12, PHP 8.3+ en prod (8.4 en local via Herd : http://edenperf.test).

## Règles de travail (important)

- **Toujours répondre en français.** Tout le site et le back-office sont en français.
- **Tester dans Chrome en local** (bureau + largeur téléphone 390 px) avant de proposer un commit.
- **Demander avant chaque commit / push / déploiement.** Le propriétaire valide, puis teste lui-même en prod.
- Ne jamais demander ni recopier de mot de passe, jeton ou clé secrète dans le chat. Pour les secrets côté serveur : commandes que le propriétaire lance lui-même (saisie masquée), **commandes courtes, une par ligne** (les longues lignes collées sont coupées par son terminal).
- Le propriétaire n'est pas développeur au quotidien : expliquer simplement, étape par étape.

## L'entreprise et l'offre

Pôles mis en avant :
1. **Sites & applications web** (sur mesure). Réalisation vitrine : le système du **Restaurant Chez Sarah** (restaurantchezsarah.com : site de commande, back-office, caisse, écran cuisine, livreurs, WhatsApp intégré) — à présenter en étude de cas.
2. **Formations** informatiques : pack Office, algorithmique / programmation, **Excel tableaux de bord pour PME**…
3. **Dashboards Excel pour PME** — en 3 temps : (a) **sur mesure sur devis** (cœur de l'offre : ventes, stocks, trésorerie, clients, RH à partir des fichiers du client) ; (b) **formation** associée ; (c) plus tard **modèles à vendre** (nécessite paiement Wave / Orange Money). En attendant : **1 modèle gratuit** à télécharger contre nom + WhatsApp + e-mail (prospect suivi au back-office).
4. **Livraison / courses** : à développer mais **non publiée** (interrupteur « Publier » dans le back-office).

**Plus d'électrotechnique** (abandonné).

Coordonnées actuelles : tél. / WhatsApp +221 78 383 91 62, Facebook et Instagram. RCCM et NINEA dans le pied de page de l'ancien site.

## Fonctionnalités demandées

Site public :
- Accueil (pôles, chiffres clés, réalisations, avis, dernières publications)
- Une page par pôle avec FAQ et **formulaire de devis adapté** au pôle
- Formations : catalogue, sessions (dates, prix, places), **inscription en ligne**
- Réalisations (portfolio) + témoignages
- Publications / blog (catégories, images) — pour le référencement
- Contact (formulaire, WhatsApp, carte), mentions légales, politique de confidentialité
- SEO soigné : sitemap, robots, Open Graph, JSON-LD (LocalBusiness / Organization), canonique

Back-office (français, utilisable sur téléphone) :
- Publications, réalisations, témoignages, FAQ, formations & sessions
- **Inscriptions** et **demandes de devis** avec statuts (nouveau → contacté → devis envoyé → gagné / perdu) et **alerte e-mail**
- Paramètres du site (coordonnées, réseaux, chiffres clés), médiathèque
- Interrupteur de publication par pôle (livraison masquée)

Ordre de réalisation convenu : **1) vitrine + demandes de devis**, 2) publications, 3) formations & inscriptions.

## Hébergement (production)

- Hébergeur **HostMaria** (revendeur de la plateforme **20i / StackCP**), offre « Business Plan SSD Cloud », serveurs à Londres. Panneau : https://www.stackcp.com/services/a6ff0077b7367b34
- PHP 8.3 (jusqu'à 8.6 disponible), **MySQL** illimité (phpMyAdmin), Git, Composer, tâches planifiées (cron). **Pas de Node** sur le serveur → compiler les assets (Vite) en local avant déploiement.
- **SSH** : `ssh edenperf` depuis le PC du propriétaire (alias dans ~/.ssh/config → `edenperf.com@ssh.gb.stackcp.com`, clé RSA `~/.ssh/edenperf_pc`). StackCP n'accepte que des clés RSA.
- DNS chez **Cloudflare** (proxy activé). E-mails via 20i (mx.stackmail.com).
- Le compte héberge **d'autres projets** (agrigovconnect, mercato, sama_stock, charles_ciss, marketing, sarah/laravel12, tests…) et l'ancien site (`eden_performances`, PHP maison ; `public_html` contient une ancienne appli Laravel). **Ne rien modifier ni supprimer** de ces dossiers. Déployer le nouveau site dans un **dossier séparé**, vérifier quel dossier sert edenperf.com, puis **basculer** à la fin avec retour arrière possible.

## Local — à DOCKERISER (demande du propriétaire, 2026-11-30)

- **Première tâche de la prochaine session : dockeriser tout le projet** pour le développement local, sur le modèle du projet Restaurant Chez Sarah (`C:\Users\banga\Herd\restaurant-api\docker-compose.local.yml` + `deploy/` : conteneurs app PHP-FPM, nginx, base, redis ; port local dédié, ex. 8090, différent de Chez Sarah qui utilise 8088).
- La stack Docker doit **reproduire la prod** : **PHP 8.3** + **MySQL 8** (pas PostgreSQL, pas SQLite), pour éviter les surprises au déploiement chez HostMaria.
- La prod reste un **hébergement mutualisé sans Docker** (HostMaria/20i) : Docker sert au développement ; le déploiement se fait par SSH/Git + Composer, assets Vite compilés en local.
- `APP_LOCALE=fr`, fuseau `Africa/Dakar`. (Actuellement `.env` = SQLite par défaut de Laravel → passer sur MySQL avec Docker.)

## Références

- **Site actuel à refondre : https://edenperf.com** (page unique : services, pourquoi nous, FAQ, témoignages, contact ; textes, logo et images à récupérer, sans l'électrotechnique).
- Projet frère pour reprendre les bonnes pratiques (SEO, back-office mobile, alertes, Docker) : `C:\Users\banga\Herd\restaurant-api` (Restaurant Chez Sarah, en ligne sur restaurantchezsarah.com — à citer en réalisation).
