# 🎮 Arcade Hub — Plataforma de Videojocs

Projecte d'exemple per a l'aprenentatge de **posada en producció segura** amb Docker, GitHub Actions i self-hosted runner.

## 🏗️ Arquitectura

```
Internet
    │
    ▼
┌─────────┐
│  Nginx  │  ← Reverse proxy (port 80)
│  1.25   │  ← Serveix fitxers estàtics directament
└────┬────┘
     │ xarxa-frontend (Docker network)
     ▼
┌─────────┐
│ Apache  │  ← Servidor PHP 8.3
│ PHP 8.3 │  ← Processa tota la lògica de l'app
└────┬────┘
     │ xarxa-backend (Docker network)
     ▼
┌─────────┐
│ MariaDB │  ← Base de dades (inaccessible des d'internet)
│  11.4   │
└─────────┘
```

**Per què dues xarxes?**

- `nginx` pertany a `xarxa-frontend` → pot parlar amb `apache`
- `apache` pertany a les dues xarxes → intermediari
- `mariadb` pertany a `xarxa-backend` → **no és accessible des de Nginx i des d'Internet**

## 📁 Estructura del projecte

```
videojocs-app/
├── app/
│   ├── frontend/
│   │   ├── index.php        # Login
│   │   └── registre.php     # Registre de nous usuaris
│   ├── backend/
│   │   ├── plataforma.php   # 5 jocs JS + endpoint AJAX puntuacions
│   │   ├── perfil.php       # Estadístiques de l'usuari
│   │   └── ranking.php      # Rànquing global per joc
│   ├── includes/
│   │   ├── db.php           # Connexió PDO (singleton)
│   │   └── auth.php         # Autenticació, sessions, puntuacions
│   └── static/
│       ├── css/main.css     # Estils globals (tema fosc modern)
│       └── js/main.js       # JS general (UX, utilitats)
├── nginx/
│   ├── Dockerfile           # Imatge nginx:1.25-alpine
│   └── nginx.conf           # Reverse proxy + seguretat
├── apache/
│   ├── Dockerfile           # php:8.3-apache + extensions
│   └── vhost.conf           # VirtualHost + aliases de rutes
├── database/
│   └── init.sql             # Esquema + dades d'exemple
├── docker-compose.yml       # Entorn de desenvolupament
├── docker-compose.prod.yml  # Entorn de producció
├── .env.example             # Plantilla de variables d'entorn
└── README.md
```

## 🎯 Funcionalitats

### Autenticació

- Registre amb validació de servidor i client
- Login segur amb bcrypt (cost 12)
- Protecció de sessions (session fixation, CSRF, XSS)
- Logout complet (cookie + sessió servidor)

### Jocs disponibles

| Joc       | Controls        | Puntuació             |
| --------- | --------------- | --------------------- |
| 🐍 Snake  | Fletxes         | +10 per fruit         |
| 🟦 Tetris | Fletxes + Espai | Per línies eliminades |
| 🏓 Pong   | ↑ ↓             | Primer a 5 punts      |
| 🃏 Memory | Ratolí          | 1000 - 50 per intent  |
| 🔢 2048   | Fletxes         | Fusió de fitxes       |

### Perfil i rànquing

- Estadístiques per joc (màxima, mitjana, partides)
- Historial de les últimes 10 partides
- Rànquing global TOP 10 per joc
- Ressalt de la pròpia posició

## 🚀 Posada en marxa

### Prerequisits

- Docker >= 24.0
- Docker Compose >= 2.0
- Git

### Desenvolupament local

```bash
# 1. Clona el repositori
git clone https://github.com/el-teu-usuari/videojocs-app.git
cd videojocs-app

# 2. Crea el fitxer .env amb les teves credencials
cp .env.example .env
# Edita .env i canvia les contrasenyes!

# 3. Construeix i arrencat els contenidors
docker compose up -d --build

# 4. Comprova que tots els serveis estan en marxa
docker compose ps

# 5. Obre el navegador
# http://localhost
```

**Usuari de prova:**

- Email: `demo@arcade.cat`
- Contrasenya: `Demo1234!`

### Comandos útils

```bash
# Veure logs en temps real
docker compose logs -f

# Logs d'un servei concret
docker compose logs -f apache

# Accedir al contenidor Apache
docker compose exec apache bash

# Accedir a la BD
docker compose exec mariadb mariadb -u videojocs_user -p videojocs

# Reiniciar un servei
docker compose restart nginx

# Aturar tot i eliminar contenidors (les dades de la BD es conserven)
docker compose down

# Aturar tot i ELIMINAR volums (PERILL: esborra la BD!)
docker compose down -v
```

## 🔧 Self-hosted Runner (GitHub Actions)

El projecte utilitza un self-hosted runner instal·lat a la VM de Proxmox per desplegar automàticament a producció.

### Instal·lació del runner

```bash
# Al servidor Proxmox (VM Ubuntu)
# 1. A GitHub: Settings → Actions → Runners → New self-hosted runner
# 2. Segueix les instruccions de GitHub per al teu OS
# 3. Instal·la com a servei:
sudo ./svc.sh install
sudo ./svc.sh start
```

### Flux de desplegament (CI/CD)

```
git push → GitHub Actions → self-hosted runner → docker compose up
```

El workflow de GitHub Actions (.github/workflows/deploy.yml) fa:

1. **Test**: comprova que el codi és correcte
2. **Build**: construeix les imatges Docker
3. **Deploy**: executa docker compose al servidor de producció

## 🔒 Bones pràctiques implementades

### PHP

- [ ] Contrasenyes amb `password_hash()` bcrypt (cost 12)
- [ ] Prepared statements PDO (prevenció SQL Injection)
- [ ] `htmlspecialchars()` a tots els outputs (prevenció XSS)
- [ ] `session_regenerate_id()` en fer login (prevenció Session Fixation)
- [ ] Variables d'entorn per a secrets (no al codi font)
- [ ] `expose_php = Off` (no filtrem versió)

### Docker / Nginx

- [ ] Nginx com a única porta d'entrada
- [ ] MariaDB inaccessible des d'internet (xarxa backend)
- [ ] Capçaleres HTTP de seguretat (`X-Frame-Options`, `X-Content-Type-Options`)
- [ ] `server_tokens off` (no filtrem versió de Nginx)
- [ ] Fitxers sensibles bloquejats (`.env`, `.git`)

### Base de dades

- [ ] Usuari de l'app sense privilegis de root
- [ ] Claus foranes amb `ON DELETE CASCADE`
- [ ] Índexs per a les consultes freqüents
- [ ] `utf8mb4` per suport complet d'Unicode

## 📚 Tecnologies

| Capa          | Tecnologia                | Versió |
| ------------- | ------------------------- | ------ |
| Proxy invers  | Nginx                     | 1.25   |
| Servidor web  | Apache                    | 2.4    |
| Backend       | PHP                       | 8.3    |
| Base de dades | MariaDB                   | 11.4   |
| Contenidors   | Docker                    | 24+    |
| CI/CD         | GitHub Actions            | -      |
| Frontend      | HTML5 + CSS3 + JS vanilla | -      |
