# Sharing the Fleur de Lys project

The Git repository already exists at `https://github.com/khalil-feki/spa`, with `origin` configured. Check `git status` before pushing. The database dump should be transferred separately and only after sanitizing it.

## 1. Verify and push the source

Before sharing, confirm the GitHub repository is private and inspect `.env` locally. **`.env` is tracked in the remote repository and is not ignored.** Share it only if it contains development defaults and no actual credentials. If it contains real secrets, rotate them; deleting the file in a later commit does not erase it from Git history. `.env.example` is the configuration template.

Run these commands in Git Bash:

```bash
cd /c/Users/death/Desktop/spa
git status -sb
git remote -v
```

After checking `.env` and repository privacy, commit the updated instructions and push:

```bash
git add integre.md
git commit -m "Add PowerShell database export instructions"
git push origin main
```

The remote is already configured as `origin`; do not run `git init` or `git remote add` again. The existing `.gitignore` excludes local overrides, `vendor/`, and `var/`.

## 2. Export the Docker database

The Compose database is named `spa`. Export it to a file outside the project folder:

```bash
cd /c/Users/death/Desktop/spa
docker compose exec -T database sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --databases spa' | gzip > ../spa-db.sql.gz
gzip -t ../spa-db.sql.gz
ls -lh ../spa-db.sql.gz
```

Send `spa-db.sql.gz` separately using a secure method, not through a public repository. Only share data you have permission to share. If the database contains real client names, phone numbers, emails, bookings, password-reset tokens, or other personal data, anonymize a copy first; do not send the raw database.

### PowerShell alternative (no `gzip`)

If running in Windows PowerShell, create an uncompressed SQL dump inside the database container and copy it out. Run from the project folder:

```powershell
docker compose exec -T database sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --databases spa > /tmp/spa-db.sql'
if ($LASTEXITCODE -ne 0) { throw 'mysqldump failed' }
docker compose cp database:/tmp/spa-db.sql ..\spa-db.sql
Get-Item ..\spa-db.sql | Select-Object Name, Length
```

Send `spa-db.sql` separately using a secure method. It is not compressed.

## 3. Instructions for the recipient

They need Git, Docker Desktop, and Git Bash. To get the project:

```bash
git clone https://github.com/YOURNAME/YOURREPO.git
cd YOURREPO
```

Save the database dump as `~/Downloads/spa-db.sql.gz`. Restore it **before starting the full app**:

```bash
docker compose up -d database
gzip -dc ~/Downloads/spa-db.sql.gz | docker compose exec -T database sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
docker compose up -d --build
docker compose ps
```

The dump includes the `spa` database. Do not run fixtures after restoring it: the fixture command purges existing database records. To check the app, open <http://localhost:8091/en>.

### Restore the uncompressed dump from PowerShell

Save `spa-db.sql` next to the project folder, then run from the project folder:

```powershell
docker compose up -d database
docker compose cp ..\spa-db.sql database:/tmp/spa-db.sql
docker compose exec -T database sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" < /tmp/spa-db.sql'
docker compose up -d --build
docker compose ps
```

### Fresh demo database instead of a restored copy

If they are not restoring your database and only want a fresh demo database, run:

```bash
docker compose up -d --build
docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -T php php bin/console doctrine:fixtures:load --no-interaction
```

Fixtures are only for a fresh/disposable database. `docker compose down` preserves the database volume; avoid `docker compose down -v` unless you intend to delete it.

## 4. Before production

The development Compose setup uses default credentials and exposes MySQL on host port `3307`; do not use those settings for a public deployment. Change the development admin password, configure production secrets/SMTP and `MAILER_FROM`, and use the real salon details, employee-location assignments, prices, hours, approved media, and social links. See `README.md` for the remaining client inputs. Use `.env.example` as the safe configuration template.
