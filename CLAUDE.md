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
4. ~~Livraison / courses~~ : **retirée du site pour le moment** (décision du propriétaire, 2026-12-01). Le code reste dans l'historique Git si on la réactive.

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
- Paramètres du site (coordonnées, réseaux, chiffres clés), médiathèque (faite le 2026-12-16)
- Interrupteur de publication par pôle (livraison masquée)

Ordre de réalisation convenu : **1) vitrine + demandes de devis**, 2) publications, 3) formations & inscriptions.

## Contenu du site (où ça se règle)

- **Pôles** : table `poles` (back-office → Pôles) — textes, offres, étapes, questions du formulaire de devis, photo, SEO, adresse, ordre, publication. Clé interne `key` stable (utilisée par demandes/FAQ/témoignages/réalisations). Les choix des questions sont stockés en liste `[{value,label}]` (MySQL réordonne les objets JSON) → lire avec `Pole::optionsMap()`.
- **Textes des pages, coordonnées, chiffres clés, SEO, logos clients** : table `settings` (back-office → Pages du site / Paramètres). Valeurs par défaut dans `config/eden.php` (`settings`), utilisées tant que rien n'est enregistré.
- **Publications (blog)** : tables `posts` / `post_categories`, Markdown, statut brouillon / publié / programmé (`published_at` futur = programmé, visible automatiquement à la date). Articles de départ dans `BlogSeeder` (appelé par `ContentSeeder`).
- **Formations** : tables `trainings` (catalogue, prix vide = « sur devis »), `training_sessions` (dates, places, ouverte/fermée) et `registrations` (statuts nouveau → contacté → confirmé → payé / attente / annulé). Places restantes = places − participants des inscriptions hors « annulé » et « attente » ; session pleine → nouvelle inscription en « attente ». E-mail d'alerte + confirmation au participant. Export CSV des participants par session. Catalogue de départ dans `TrainingSeeder` (sans prix ni dates). Adresses `/formations` et `/publications` réservées (pas utilisables comme adresse de pôle).
- **Modèles gratuits** (back-office → Contenu du site → Modèles gratuits, permission `modeles-gerer`) : table `downloads`, fichier sur le disque **privé** `local` (`storage/app/private/modeles`), jamais servi directement. Pages `/modeles-gratuits` et `/modeles-gratuits/{slug}` (adresse réservée aux pôles) ; encart sur la page du pôle choisi. Formulaire nom + WhatsApp + e-mail → prospect dans `quote_requests` (`download_id`, `downloaded_at`), alerte e-mail + cloche comme une demande, filtre `?modele=tous|id` dans Demandes. Lien de téléchargement **signé, 7 jours** (`Download::signedUrl`), affiché à l'écran et envoyé par e-mail ; le premier téléchargement s'inscrit dans l'historique. Pas de mise en ligne sans fichier.
- **Vente des modèles Excel** (back-office → Clients → **Commandes**, permissions `commandes-voir` / `commandes-gerer`, données au rôle Commercial) : `downloads.price` (vide = gratuit). Modèle payant → formulaire `POST /modeles-gratuits/{slug}/commander` → table `orders` (référence `EP-aammjj-XXXXX`, statuts en_attente → paye / annule). Le formulaire gratuit refuse un modèle payant. Fichier seulement si payée : lien signé 7 j (`Order::fileUrl`), page de suivi signée `/commande/{ref}` (signature tolérante aux paramètres ajoutés par le prestataire). Paiement : **PayTech** si `PAYTECH_API_KEY` / `PAYTECH_API_SECRET` dans le `.env` du serveur (`PAYTECH_ENV=test|prod`, `App\Support\PayTech`, IPN `POST /paiement/paytech/ipn` hors CSRF, montant recontrôlé en prod) ; sinon numéros Wave / Orange Money (Paramètres → Paiement des modèles) et bouton « Paiement reçu » au back-office. `App\Support\Orders::markPaid` = une seule fois, envoie le fichier (`OrderMail` payee) + alerte équipe + cloche `order.paid`. ⚠ Vérification IPN PayTech écrite d'après des intégrations non officielles (doc officielle injoignable le 2026-12-16) : **à valider en mode test avant `PAYTECH_ENV=prod`**.
- **Paiement des formations** : même table `orders` avec `registration_id` (+ `is_deposit`, `total_amount`). À l'inscription, si le tarif est connu (prix de la session ou de la formation × participants) et qu'il reste de la place → lien de paiement créé (`Orders::forRegistration`) et redirection vers `/commande/{ref}` ; sinon page Merci. Acompte = réglage `training_deposit_percent` (Paramètres → Paiements, vide = totalité, arrondi à la centaine). Fiche d'inscription → encart « Paiement » (créer / changer le montant, envoyer le lien WhatsApp, « Paiement reçu », solde). Paiement → acompte : statut « confirmée », totalité ou solde : « payée », note dans l'historique, reçu par e-mail, cloche `registration.paid`. Encaisser une inscription : `inscriptions-traiter` suffit (pas besoin de `commandes-gerer`). Statistiques : carte « Encaissé sur la période » (modèles / formations).
- **Impayés** (modèles et inscriptions) : commande `eden:impayes`, planifiée **toutes les heures** (même cron `schedule:run`). Après `unpaid_reminder_hours` (défaut 24 h) → `Orders::remind` : e-mail `OrderMail` « rappel » au client s'il a un e-mail, `orders.reminded_at`, cloche `order.unpaid` / `registration.unpaid` (+ note dans l'historique de l'inscription). Après `unpaid_cancel_days` (défaut 7 j) → `Orders::cancel` (statut annulée, note ; l'inscription garde son statut). Réglages vides = désactivé (Paramètres → Paiements). Attention : un écouteur `deleting` qui **renvoie une valeur** arrête les écouteurs suivants (Laravel) → toujours une fonction `: void`.
- **Avis clients** : `App\Support\Reviews` → lien personnel signé 60 j `/avis/{formation|projet}/{id}` (formulaire note 1-5 + texte + nom + consentement). L'avis devient un `Testimonial` `source = client`, **masqué** (`is_published = false`), lié à `training_id` / `registration_id` / `quote_request_id` ; un seul avis par dossier ; cloche `review.new` (temoignages-gerer) + note dans l'historique. Demande : **automatique** le lendemain de la fin de session (`eden:avis`, chaque jour 10 h Dakar, inscriptions confirmées/payées avec e-mail, sessions finies depuis < 30 j, une seule fois : `review_requested_at`), ou **manuelle** depuis la fiche inscription (confirmée/payée) ou demande (gagnée) : e-mail, WhatsApp, copie du lien. Témoignages : filtre « À valider » + pastille dans le menu. Page formation : section « L'avis des participants » + `aggregateRating` du `Course` (avis réels uniquement). Accueil et pôles : 6 avis max.
- **Médiathèque** (back-office → Contenu du site → Médiathèque, permission `mediatheque-gerer`) : **pas de table**, `App\Support\MediaLibrary` lit les images du disque `public` (sauf `equipe/`) et calcule où chacune est utilisée (colonnes image des modèles, images `/storage/…` dans les textes Markdown, valeurs des `settings`). Suppression refusée si l'image est utilisée. Envois dans `mediatheque/` via `Media::replace` (WebP). Bouton « Image » `<x-admin.media-insert />` dans les textes Markdown (articles, réalisations, modèles) → insère `![description](/storage/…)` (adresse relative) ; autorisé aussi avec publications/realisations/modeles-gerer.
- **Statistiques commerciales** (back-office → Clients → Statistiques, `devis-voir` ou `inscriptions-voir`) : `StatsController`, sans table dédiée. Période 30 j / 3 / 6 / 12 mois / année ; demandes, prospects modèles, inscriptions, taux de réussite, entonnoir, pages d'origine (`source_url`), par pôle, par modèle, par formation, délai de 1re réponse (1re activité d'un membre de l'équipe). **Chiffre d'affaires = colonne `quote_requests.amount`** (F CFA), saisie sur la fiche d'une demande (« Montant du devis », `PATCH /admin/demandes/{id}/montant`).
- **Origine des visiteurs** : middleware `RememberOrigin` (groupe web, hors admin) → `App\Support\Origin` note dans la session la source (referer, `utm_*`, `gclid`, `fbclid`) et la page d'arrivée ; une visite « directe » n'efface pas une source connue. Enregistrée dans `origin` / `origin_detail` / `landing_url` des demandes et inscriptions, affichée sur la fiche (« Venu par ») et dans Statistiques (« D'où viennent les prospects »). Pas de cookie en plus.
- **Suivi des demandes et inscriptions** (trait `HasFollowUp`) : historique dans la table `activities` (notes, changements de statut, relances, messages ouverts), relance = colonnes `remind_at` / `remind_note` / `reminder_sent_at`. Statuts finaux (gagné/perdu, payée/annulée) → relance retirée. Messages tout prêts = réglage `message_templates` (Paramètres), variables `{prenom}`, `{sujet}`, `{session}`, `{signature}`… Rappel e-mail : commande `eden:relances`, planifiée toutes les 15 min → **en prod, tâche cron `php artisan schedule:run` chaque minute** (à créer dans StackCP).
- **Utilisateurs, rôles et permissions** (même principe que Restaurant Chez Sarah) : tables `roles` (nom, couleur, `is_system` = Administrateur protégé), `permissions` (catalogue dans `App\Support\PermissionCatalog` : devis-voir/traiter/supprimer, inscriptions-…, formations-…, publications-…, pages/poles/realisations/temoignages/faq-gerer, parametres-gerer, utilisateurs-…, roles-…, journal-voir), `role_permission`, `users.role_id`. `Gate::before` : Administrateur = tout, compte désactivé = rien, sinon permissions du rôle → `can:slug` sur les routes et `@can` dans les vues. Nouvelle permission = l'ajouter au catalogue **et** l'insérer en base (migration). Invitation par e-mail = lien de choix du mot de passe (48 h). Garde-fous : on ne change pas son propre rôle, toujours un admin actif. **Journal d'activité** (`audit_logs`, trait `Auditable` + `App\Support\Audit`) : créations, modifications avant → après, suppressions, connexions ; page Équipe & sécurité → Journal.
- **Notifications (cloche)** : table `notifications` de Laravel, `App\Support\Notifier::send(type, titre, texte, lien)` → toutes les personnes actives ayant la permission du type (`Notifier::TYPES`), sauf l'auteur de l'action et sauf type désactivé dans leurs réglages (`users.notification_prefs`). Types : nouvelle demande, relances (via `eden:relances`), inscription / liste d'attente / session complète, compte activé / invité / désactivé, droits d'un rôle modifiés, 5 mots de passe erronés. Cloche + panneau + alertes sans rechargement (flux JSON toutes les 45 s), page Réglages → Notifications.
- **Back-office, composants partagés** (`resources/views/components/admin/`) : `topbar` (barre du haut : fil d'Ariane, rôle, cloche, menu du profil), `logout-confirm` (confirmation sur tout formulaire `data-logout`), `section` (carte de formulaire), `form-nav` (sommaire collant), `image-field` (glisser-déposer + aperçu), `slug-field`, `seo` (aperçu Google), `save-bar` (barre d'enregistrement + « modifications non enregistrées », dans un `<form data-dirty-form>`), `visibility` (interrupteur En ligne / Masqué dans les listes → `PATCH /admin/visibilite/{type}/{id}`), `toolbar` (recherche + filtres instantanés via `data-search` / `data-filter`), `kpis`, `empty`. Les réutiliser pour toute nouvelle page.
- `ContentSeeder` est non destructif (`firstOrCreate`) : le relancer n'écrase pas ce qui a été modifié au back-office.
- Docker sous Windows : si une vue modifiée ne change pas à l'écran, `docker compose -f docker-compose.local.yml exec app php artisan view:clear` (décalage d'horloge hôte/conteneur).

## Hébergement (production)

- Hébergeur **HostMaria** (revendeur de la plateforme **20i / StackCP**), offre « Business Plan SSD Cloud », serveurs à Londres. Panneau : https://www.stackcp.com/services/a6ff0077b7367b34
- PHP 8.3 (jusqu'à 8.6 disponible), **MySQL** illimité (phpMyAdmin), Git, Composer, tâches planifiées (cron). **Pas de Node** sur le serveur → compiler les assets (Vite) en local avant déploiement.
- **SSH** : `ssh edenperf` depuis le PC du propriétaire (alias dans ~/.ssh/config → `edenperf.com@ssh.gb.stackcp.com`, clé RSA `~/.ssh/edenperf_pc`). StackCP n'accepte que des clés RSA.
- DNS chez **Cloudflare** (proxy activé). E-mails via 20i (mx.stackmail.com).
- Le compte héberge **d'autres projets** (agrigovconnect, mercato, sama_stock, charles_ciss, marketing, sarah/laravel12, tests…) et l'ancien site (`eden_performances`, PHP maison ; `public_html` contient une ancienne appli Laravel). **Ne rien modifier ni supprimer** de ces dossiers. Déployer le nouveau site dans un **dossier séparé**, vérifier quel dossier sert edenperf.com, puis **basculer** à la fin avec retour arrière possible.

## Local — Docker (en place depuis 2026-12-01)

- `docker-compose.local.yml` + `deploy/` (php/Dockerfile PHP 8.3-FPM, nginx/local.conf) : app, nginx, **MySQL 8.0**, redis.
- Site : **http://localhost:8090** — MySQL exposé sur **127.0.0.1:13306** (base/utilisateur `edenperf`, mdp local `secret`). Le `.env` pointe aussi dessus, donc Herd et `php artisan` côté Windows utilisent la même base.
- Démarrer : `docker compose -f docker-compose.local.yml up -d --build` — artisan : `docker compose -f docker-compose.local.yml exec app php artisan …`
- `vendor/` du conteneur dans un volume Docker (réinstallé auto quand composer.lock change). Cache + sessions en redis **en local seulement** (la prod mutualisée n'a pas redis → database/file).
- `composer.json` fixe `config.platform.php = 8.3.0` : ne pas retirer (sinon le lock tire des paquets PHP 8.4 incompatibles avec la prod).
- Prod sans Docker (HostMaria/20i) : déploiement SSH/Git + Composer, assets Vite compilés en local.

## Références

- **Site actuel à refondre : https://edenperf.com** (page unique : services, pourquoi nous, FAQ, témoignages, contact ; textes, logo et images à récupérer, sans l'électrotechnique).
- Projet frère pour reprendre les bonnes pratiques (SEO, back-office mobile, alertes, Docker) : `C:\Users\banga\Herd\restaurant-api` (Restaurant Chez Sarah, en ligne sur restaurantchezsarah.com — à citer en réalisation).
