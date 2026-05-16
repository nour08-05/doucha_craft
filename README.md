# 🧶 Doucha's Craft — Site E-commerce Crochet

Site e-commerce de créations artisanales en crochet, développé dans le cadre d'un projet académique.

---

## 🛠️ Technologies utilisées

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat&logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)

---

## ✨ Fonctionnalités

### Côté Client
- 🛍️ Catalogue de produits dynamique avec filtres par catégorie
- 🛒 Panier d'achat (localStorage, sans rechargement)
- 💳 Passage de commande avec choix du mode de paiement
- 🎟️ Codes promotionnels (réduction en % ou montant fixe)
- 🔍 Recherche de produits en temps réel
- 👤 Inscription et connexion sécurisées
- 📦 Suivi des commandes avec barre de progression
- ✉️ Messagerie avec l'admin (envoi + lecture des réponses)

### Côté Administration
- 📊 Dashboard avec statistiques et graphiques (Chart.js)
- 🧶 Gestion des produits (ajout, modification, suppression, upload image)
- 📋 Gestion des commandes (changement de statut)
- 💬 Réponses aux messages clients
- 🎁 Gestion des codes promo
- 🔔 Notifications en temps réel

---

## 📁 Structure du projet

```
doucha_craft/
├── index.html              # Page d'accueil
├── produits.html           # Catalogue produits
├── produit.html            # Détail produit
├── panier.html             # Panier d'achat
├── commande.html           # Finaliser commande
├── contact.html            # Formulaire contact
├── a-propos.html           # À propos
├── recherche.html          # Résultats recherche
├── compte.html             # Connexion / Inscription
├── mon-compte.html         # Espace client
├── reset_admin.php         # Reset mot de passe admin
│
├── css/
│   └── app.css             # Styles principaux + JS styles
│
├── js/
│   ├── cart.js             # Panier dynamique
│   └── main.js             # Navigation, recherche, toast
│
├── php/
│   ├── products.php        # API produits
│   ├── order.php           # Traitement commandes
│   ├── contact.php         # Formulaire contact
│   ├── auth.php            # Authentification clients
│   ├── apply_promo.php     # Codes promo
│   ├── search.php          # Recherche
│   └── notifications.php  # Notifications admin
│
├── admin/
│   ├── login.php           # Connexion admin
│   ├── index.php           # Dashboard
│   ├── products.php        # Gestion produits
│   ├── orders.php          # Gestion commandes
│   ├── contacts.php        # Messages
│   ├── promos.php          # Codes promo
│   ├── _sidebar.php        # Menu latéral partagé
│   └── _admin.css          # Styles admin
│
├── db/
│   ├── config.php          # Connexion PDO (ne pas publier)
│   └── database.sql        # Structure base de données
│
└── images/                 # Images produits uploadées
```

---

## ⚙️ Installation

### Prérequis
- XAMPP (Apache + MySQL + PHP 7.4+)

### Étapes

**1. Cloner le dépôt**
```bash
git clone https://github.com/TON-USERNAME/doucha-craft.git
```

**2. Copier dans htdocs**
```
C:/xampp/htdocs/doucha_craft/
```

**3. Configurer la base de données**
- Ouvrir phpMyAdmin → `http://localhost/phpmyadmin`
- Créer une base nommée `doucha_craft`
- Importer le fichier `db/database.sql`

**4. Configurer la connexion**

Copier `db/config.example.php` → `db/config.php` et modifier :
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'doucha_craft');
define('DB_USER', 'root');
define('DB_PASS', '');
```

**5. Définir le mot de passe admin**
```
http://localhost/doucha_craft/reset_admin.php
```
⚠️ Supprimer ce fichier après usage.

---

## 🌐 Accès

| Page | URL |
|------|-----|
| Site public | `http://localhost/doucha_craft/` |
| Espace client | `http://localhost/doucha_craft/compte.html` |
| Admin | `http://localhost/doucha_craft/admin/login.php` |

---

## 🗄️ Base de données

9 tables : `admins`, `customers`, `categories`, `products`, `orders`, `order_items`, `contacts`, `contact_replies`, `promo_codes`, `notifications`

**Codes promo disponibles par défaut :**

| Code | Réduction | Condition |
|------|-----------|-----------|
| `BIENVENUE10` | -10% | Aucune |
| `ETE2025` | -15 DT | Commande ≥ 80 DT |
| `DOUCHA20` | -20% | Commande ≥ 150 DT |
| `LIVRAISON` | -7 DT | Aucune |

---

## 🔒 Sécurité

- Mots de passe hashés avec **bcrypt**
- Requêtes SQL avec **PDO préparé** (anti-injection)
- Protection **XSS** avec `htmlspecialchars()`
- Sessions sécurisées avec `session_regenerate_id()`
- Token **CSRF** sur les formulaires admin
- Champ **honeypot** anti-spam

---

## 👩‍💻 Auteur

**Doucha** — Projet académique PHP/JS/HTML/CSS

---

*© 2025 Doucha's Craft — Tous droits réservés*
