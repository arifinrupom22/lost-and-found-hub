# Lost & Found Hub — Railway / Render Deploy Guide (Docker + MySQL)

Ei guide follow korle apnar PHP + MySQL project Railway ba Render e Docker diye deploy korte parben.
Local XAMPP setup e kono change lagbe na. Cloud e sob connection info environment variable theke ashe.

---

## 1. Ki ki file add kora hoyeche

| File | Kaj |
|---|---|
| `Dockerfile` | PHP 8.3 + Apache + `pdo_mysql` image banay, app root e DocumentRoot set kore |
| `docker/entrypoint.sh` | Platform er `PORT` variable dhore Apache ke oi port e chalu kore |
| `docker/apache.conf` | Apache vhost; `/database`, `/data`, `/app`, `.sql`, `.md` etc. public access block kore |
| `docker/php.ini` | Upload limit 8 MB, error hide, Dhaka timezone |
| `.dockerignore` | Local temp/shot/backup file image e dhukbe na |
| `.gitignore` | Git e temp file, backup SQL, `.env`, `vendor/` commit hobe na |
| `.env.example` | Clerk keys bosanor template; copy kore `.env` banan |
| `composer.json` / `composer.lock` | Clerk PHP Backend SDK (`clerkinc/backend-php`) dependency |
| `app/lib/clerk.php` | Clerk token verify, Clerk profile fetch, local user sync |
| `api/clerk-session.php` | Browser theke asha Clerk session token verify kore PHP session banay |
| `settings.php` | Login er por Clerk profile edit page (name, Student ID, email, password) |
| `database/lost_and_found_db.sql` | 9 ta table er schema (ER diagram onujayi; `users.clerk_user_id` soho) |
| `database/seed_data.sql` | Demo data: 3 student, 2 admin, 8 category, 6 location, 6 item, 6 image, 3 claim, 3 notification |

### Database env kivabe kaj kore

`app/config.php` e local XAMPP er default ache (`127.0.0.1`, `root`, `12145`).
Cloud e `app/config.php` edit korar dorkar nei. `app/lib/Store.php` age environment variable check kore:

```php
$host = env_value('DB_HOST', env_value('MYSQLHOST', DB_HOST));
$port = env_value('DB_PORT', env_value('MYSQLPORT', DB_PORT));
$name = env_value('DB_NAME', env_value('MYSQLDATABASE', DB_NAME));
$user = env_value('DB_USER', env_value('MYSQLUSER', DB_USER));
$pass = env_value('DB_PASS', env_value('MYSQLPASSWORD', DB_PASS));
```

Tai hosting dashboard e nicher 5 ta variable boslei hobe:

| Variable | Man |
|---|---|
| `DB_HOST` | MySQL host (Railway e `${{MySQL.MYSQLHOST}}`) |
| `DB_PORT` | MySQL port (Railway e `${{MySQL.MYSQLPORT}}`) |
| `DB_NAME` | Database name (Railway e `${{MySQL.MYSQLDATABASE}}`) |
| `DB_USER` | Database user (Railway e `${{MySQL.MYSQLUSER}}`) |
| `DB_PASS` | Database password (Railway e `${{MySQL.MYSQLPASSWORD}}`) |

> Railway MySQL er nijer variable gulo (`MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`) o direct kaj kore. Kintu `DB_*` set korle sob hosting e ek niyome kaj korbe.

App nijei table banay (`CREATE TABLE IF NOT EXISTS`), kintu data ashe na. Tai deploy er por duita SQL import korte hobe:
1. `database/lost_and_found_db.sql` — table banay
2. `database/seed_data.sql` — demo data dhukay (na chaile baad dite paren)

Purono database e `users.clerk_user_id` column na thakle app nijei `ALTER TABLE` kore column add kore.

### Clerk env kivabe kaj kore

Student login/signup Clerk diye hoy. Clerk Dashboard → **API Keys** theke duita key copy korun:

| Variable | Man |
|---|---|
| `CLERK_PUBLISHABLE_KEY` | `pk_test_...` ba `pk_live_...` (public key) |
| `CLERK_SECRET_KEY` | `sk_test_...` ba `sk_live_...` (secret key; kokhono chat/repo te diben na) |
| `CLERK_AUTHORIZED_PARTIES` | Optional: comma-separated origin, jemon `https://your-app.up.railway.app`; usually lage na |

Local e `.env` file e bosan (`.env.example` copy korun). Cloud e hosting dashboard er Variables e bosan. Duita key na thakle Clerk auto-disable thake ar purono local login form dekha jay, tai site bhange na.

**Clerk Dashboard e ekbar ei setting gulo kore nin:**
1. **User & Authentication → Email, phone, username** e **Username** enable korun (required korle valo). Username e space allow kore na, tai Student ID `CS2405006` format e (space chara) likhte bolun.
2. **First and last name** enable korle student sign-up e full name dite parbe; na dile username/email theke name ashe.
3. Student ID jodi fixed rakhte chan, tahole Username er **Restrict changes** toggle on korun. Na korle settings theke Student ID change kora jabe.
4. Clerk usernames ke app e **Student ID** hisebe dekhano hoy (`assets/js/clerk-auth.js` e `formFieldLabel__username: 'Student ID'`). Dashboard er nijer label change kora jay na; app er component e label change kora hoyeche.
5. Purono demo student der report/claim thik rakhte hole Clerk e signup korar somoy same campus email (`arifin.cs2405006@niter.edu.bd` etc.) use korun. Email match korle purono `users` row er sathe auto-link hobe.
6. Admin login local thake: `https://YOUR-URL/login.php?admin=1`.

---

## 2. Age GitHub e code push korun

Railway/Render GitHub repo theke deploy kore. Project folder e terminal khule:

```bash
git init
git add .
git commit -m "Prepare Lost and Found Hub for Docker deploy"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/lost-found-hub.git
git push -u origin main
```

`.gitignore` thik moto `_shots/`, `data/`, backup SQL ar `.env` bad diye debe.
Jodi `.git` already thake tahole sudhu `git add . && git commit -m "..." && git push`.

---

## 3. Option A — Railway (recommended, MySQL same project e)

### 3.1 Web service deploy
1. https://railway.com e login korun → **New Project** → **Deploy from GitHub repo**.
2. Apnar repo select korun. Railway root e `Dockerfile` dekhe automatic Docker build korbe.
3. Service er nam `web` rakhte paren (default repo name hobe).

### 3.2 Clerk keys add korun
`web` service → **Variables** e add korun:

```env
CLERK_PUBLISHABLE_KEY=pk_test_your_key
CLERK_SECRET_KEY=sk_test_your_key
```

(Optional) origin mismatch ashe tahole `CLERK_AUTHORIZED_PARTIES=https://your-app.up.railway.app` add korun.

### 3.3 MySQL add korun
1. Project canvas e **+ New** → **Database** → **Add MySQL**.
2. MySQL service er nam `MySQL` rakhen (reference variable ei nam use kore).
3. Wait korun jotokkhon MySQL service chalu hoy.

### 3.4 Web service e DB variables bosan
`web` service → **Variables** → **Raw Editor** e nicher gulo boshan:

```env
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_NAME=${{MySQL.MYSQLDATABASE}}
DB_USER=${{MySQL.MYSQLUSER}}
DB_PASS=${{MySQL.MYSQLPASSWORD}}
```

Service er nam `MySQL` na hole reference o sei nam hobe (jemon `${{LostFoundDB.MYSQLHOST}}`).
Railway nijei `PORT` variable dey; `docker/entrypoint.sh` oi port e Apache chalu korbe. Alada kichu set korte hobe na.

### 3.5 Domain create korun
`web` service → **Settings** → **Networking** → **Generate Domain**.
Jei URL pabe (jemon `https://lost-found-hub-production.up.railway.app`) seta khulben.

### 3.6 Database e SQL import korun
MySQL service er public address lagbe:
1. MySQL service → **Settings** → **Networking** → **Public Networking** → **Generate Domain** (TCP proxy).
2. Host ar Port copy korun. Password paben MySQL service → **Variables** → `MYSQL_ROOT_PASSWORD` (ba `MYSQLPASSWORD`).
3. Nijer PC theke repo folder e terminal khule (XAMPP MySQL client diye):

```bash
"C:/xampp/mysql/bin/mysql.exe" -h PUBLIC_HOST -P PUBLIC_PORT -u root -p DB_NAME < database/lost_and_found_db.sql
"C:/xampp/mysql/bin/mysql.exe" -h PUBLIC_HOST -P PUBLIC_PORT -u root -p DB_NAME < database/seed_data.sql
```

- `DB_NAME` holo MySQL service er `MYSQLDATABASE` value (Railway e sadharonoto `railway`).
- Prompt e password chaile `MYSQL_ROOT_PASSWORD` boshan.
- Terminal e `mysql.exe` na thakle XAMPP MySQL client path use korun (upor e dewa ache). `-p` er por password likhben na, Enter diye prompt e likhben.
- Railway CLI install thakle `railway connect MySQL` diyeo DB shell e jete paren; tobe upor er `mysql.exe` command shobcheye simple.

### 3.7 Uploaded photo save rakhar jonno Volume (important)
Container restart/redeploy hole uploaded chobi hariye jay. Tai:
1. `web` service → **Settings** → **Volumes** → **Add Volume**.
2. Mount path din: `/var/www/html/assets/uploads`.
3. Volume add korar por service redeploy hobe.

### 3.8 Check korun
- Site URL khulun.
- `https://YOUR-URL/inspect.php` khulun → `STORE MODE: mysql`, `CLERK AUTH: enabled` ar `TOTAL ITEMS: 6` dekhabe.
- `STORE MODE: json` dekhal DB connect hoyni; Variables ar MySQL service logs check korun.
- Student login page e Clerk sign-in dekhabe; admin login `login.php?admin=1` e.

---

## 4. Option B — Render (Docker web service + external MySQL)

Render e managed MySQL free plan e nai. Tai MySQL er jonno **Railway MySQL** (ba onno managed MySQL jate SSL mandatory na) use korun. Aiven MySQL SSL chay, ar ei code e SSL option nai, tai Aiven lagle alada code change lagbe.

### 4.1 MySQL banan
Railway e ekta project khule **Add MySQL** korun, ar upor 3.6 er moto **Public Networking** enable korun. Host, Port, DB name, user, password note korun.

### 4.2 Render web service
1. https://render.com → **New** → **Web Service**.
2. GitHub repo connect korun.
3. **Runtime / Language**: Docker (Render `Dockerfile` dekhe nijei detect korbe).
4. Root Directory khali rakhen, Dockerfile Path `./Dockerfile`.
5. Instance type: Free (test er jonno) ba Starter.
6. **Health Check Path**: `/`
7. **Environment Variables** e add korun:

```env
DB_HOST=your-mysql-host
DB_PORT=your-mysql-port
DB_NAME=your-db-name
DB_USER=your-db-user
DB_PASS=your-db-password
CLERK_PUBLISHABLE_KEY=pk_test_your_key
CLERK_SECRET_KEY=sk_test_your_key
```

8. **Create Web Service** chapun. Render `PORT` env nijei dey; container oi port e cholbe.

### 4.3 SQL import korun
Render theke alada, apnar PC theke external MySQL er public host/port diye:

```bash
"C:/xampp/mysql/bin/mysql.exe" -h DB_HOST -P DB_PORT -u DB_USER -p DB_NAME < database/lost_and_found_db.sql
"C:/xampp/mysql/bin/mysql.exe" -h DB_HOST -P DB_PORT -u DB_USER -p DB_NAME < database/seed_data.sql
```

Import er age Render web service chalu thakle o somossa nai; app table na pele nijei banay, kintu data import korle count thik ashe.

### 4.4 Uploaded photo
Render e Free instance e persistent disk nai; paid Persistent Disk add kore mount path `/var/www/html/assets/uploads` din. Na dile redeploy/restart e uploaded chobi chole jabe.

### 4.5 Check
- Render URL khulun.
- `https://YOUR-SERVICE.onrender.com/inspect.php` → `STORE MODE: mysql`, `TOTAL ITEMS: 6`.
- Free instance idle hole sleep e jay; first request e 30–60 second lagte pare.

---

## 5. Local Docker test (optional, Docker Desktop chalu thakle)

```bash
docker build -t lost-found-hub .
docker run --rm -p 8080:80 \
  -e DB_HOST=host.docker.internal \
  -e DB_PORT=3306 \
  -e DB_NAME=lost_and_found_db \
  -e DB_USER=root \
  -e DB_PASS=12145 \
  -e CLERK_PUBLISHABLE_KEY=pk_test_your_key \
  -e CLERK_SECRET_KEY=sk_test_your_key \
  lost-found-hub
```

Tarpor `http://localhost:8080` khulun. (XAMPP MySQL port 3306 host e listen korle `host.docker.internal` kaj kore.)

---

## 6. Deploy er por check list

| Check | Kothay |
|---|---|
| Site load hoy | `https://YOUR-URL/` |
| DB MySQL e ache | `https://YOUR-URL/inspect.php` → `STORE MODE: mysql`, `CLERK AUTH: enabled` |
| Table gulo ache (9 ta) | phpMyAdmin / MySQL client: `SHOW TABLES;` |
| Data ashe | `inspect.php` e `TOTAL ITEMS: 6`, browse page e item dekha jay |
| Student Clerk login | Sign up / login korun; username er label **Student ID** hobe (jemon `CS2405006`) |
| Settings | Login er por **Settings** e name, Student ID, email, password change kore Save korun; DB row update hoy |
| Admin login | `https://YOUR-URL/login.php?admin=1` → `admin.lostfound@niter.edu.bd` / `admin123` |
| Report + photo upload | Login kore Report form fill korun, photo upload korun |
| Claim + admin approve | Found item e onno student claim koruk, admin approve koruk |
| Photo url | `https://YOUR-URL/assets/uploads/...` 200 ashe |

Demo password gulo public site e use korben na; real use er age password change korun. `inspect.php` diag er jonno; chaile deploy er por file ta delete korte paren.

---

## 7. Common somossa

| Somossa | Karon / Samadhan |
|---|---|
| `STORE MODE: json` | MySQL env variable bhul ba DB reachable na. `DB_*` value abar check korun; Railway/Render logs dekhen. Note: DB fail korle app silently JSON fallback e chole jay, tai inspect.php must check korun. |
| Site 502 / port error | Container start hocche na. Logs dekhen; `PORT` env thik ache kina; Dockerfile root e ache kina. |
| SQL import e `Access denied` | Vul user/password ba public networking off. `MYSQL_ROOT_PASSWORD` diye root user try korun. |
| Import e `Table already exists` | Schema file `CREATE TABLE IF NOT EXISTS` use kore tai error ashe na; tabuo fresh DB e import korai best. |
| Seed import e duplicate error | Seed data already import hoyeche; notun DB te abar korben na. |
| Uploaded photo redeploy er por 404 | Volume mount kora nai (`/var/www/html/assets/uploads`). |
| Local XAMPP e kichui change hoyni | Thik ache; env variable na thakle `app/config.php` er local default (`127.0.0.1`, `root`, `12145`) use hoy. |
| Student login page e purono form ashe | `.env` (local) ba hosting Variables e `CLERK_PUBLISHABLE_KEY` + `CLERK_SECRET_KEY` duita ache kina check korun; `inspect.php` e `CLERK AUTH: disabled` thakle key missing. |
| Clerk sign-in er por error ashe | `CLERK_SECRET_KEY` vul ba missing; `CLERK_AUTHORIZED_PARTIES` e apnar public URL din. Server log o check korun. |
| "Student ID already linked to a different campus email" | Purono DB row er email ar Clerk email alada. Same campus email diye Clerk e signup/sign-in korun, ba admin ke bole purono row update koran. |
| `vendor/autoload.php` missing | Project folder e `composer install` run korun; Docker build nijei composer install kore. |

---

## 8. Security notes

- Password ba DB credential kokhono repo te commit korben na; sudhu hosting dashboard er env variable e rakhen.
- `.env` file `.gitignore` e ache.
- Container e `/database`, `/data`, `/app`, `docker/`, `.sql`, `.md`, `Dockerfile` public URL theke block kora ache (`docker/apache.conf`).
- Production e demo admin password change korun, ar `inspect.php` chaile remove korun.
- `CLERK_SECRET_KEY` shudhu `.env` ba hosting Variables e rakhen; repo/chat e diben na. `.env`, `vendor/`, `app/`, `database/` public URL theke blocked (`.htaccess` + Docker Apache config).
