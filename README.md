# 🏨 Hôtel Paradise — Guide d'installation

## Structure du projet
```
hotel/
├── backend/               ← Code PHP (serveur)
│   ├── api/
│   │   ├── auth.php       ← Connexion / Inscription / Session
│   │   ├── chambres.php   ← CRUD Chambres (Ajouter/Modifier/Supprimer/Afficher)
│   │   ├── reservations.php
│   │   └── contact.php
│   └── includes/
│       ├── db.php         ← Connexion base de données
│       ├── session.php    ← Gestion sessions
│       └── cors.php       ← Headers API
│
├── frontend/              ← Code HTML/CSS/JS (client)
│   ├── index.html         ← Page d'accueil
│   ├── admin.html         ← Panel Admin (CRUD Chambres)
│   ├── pages/
│   │   ├── chambres.html  ← Liste chambres (chargées depuis l'API)
│   │   ├── reservation.html
│   │   ├── contact.html
│   │   ├── login.html
│   │   ├── register.html
│   │   ├── restaurant.html
│   │   └── spa.html
│   ├── css/style.css
│   ├── js/auth.js         ← Gestion session (navbar dynamique)
│   └── images/
│
├── uploads/               ← Images uploadées par l'admin
└── database.sql           ← Script SQL à importer
```

---

## ✅ ÉTAPES D'INSTALLATION (XAMPP)

### Étape 1 — Copier le projet
Copiez le dossier `hotel/` dans :
```
C:\xampp\htdocs\hotel\
```

### Étape 2 — Créer la base de données
1. Ouvrez **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Cliquez sur **"Importer"**
3. Choisissez le fichier `database.sql`
4. Cliquez **"Exécuter"**

### Étape 3 — Créer le compte admin
Dans phpMyAdmin, exécutez cette requête SQL :
```sql
UPDATE users SET password = '$2y$10$...' WHERE email = 'admin@hotel.tn';
```
Ou plus simple, dans le fichier `database.sql`, remplacez le hash par :
```php
// Dans un fichier PHP temporaire :
echo password_hash('votre_mot_de_passe', PASSWORD_DEFAULT);
```

**Compte admin de test :**
- Email : `admin@hotel.tn`
- Mot de passe : `password` (hash par défaut dans le SQL)

### Étape 4 — Démarrer XAMPP
- Démarrez **Apache** et **MySQL** dans XAMPP Control Panel

### Étape 5 — Accéder au site
- **Site public :** `http://localhost/hotel/frontend/`
- **Panel Admin :** `http://localhost/hotel/frontend/admin.html`
- **Connexion :** `http://localhost/hotel/frontend/pages/login.html`

---

## 🔧 Problèmes courants

### Les chambres ne s'affichent pas
→ Vérifiez que MySQL est démarré dans XAMPP
→ Vérifiez les identifiants dans `backend/includes/db.php`

### Erreur 403 sur l'admin
→ Connectez-vous d'abord avec un compte `admin`

### Images ne s'affichent pas
→ Créez le dossier `uploads/` à la racine du projet avec les permissions d'écriture

---

## 📋 Fonctionnalités CRUD Admin

| Action    | Bouton      | Description                          |
|-----------|-------------|--------------------------------------|
| Afficher  | Auto        | Chargement automatique depuis la BDD |
| Ajouter   | ➕ Ajouter  | Formulaire en haut de la page        |
| Modifier  | ✏️ Modifier | Ouvre une modal avec les données     |
| Supprimer | 🗑️ Supprimer| Confirmation avant suppression       |
