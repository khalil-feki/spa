# Sharing the Fleur de Lys project

The project is not currently a Git repository. Share the source through a **private GitHub repository** and transfer a **sanitized database dump separately**.

## 1. Prepare and push the source

Run these commands in Git Bash:

```bash
cd /c/Users/your pc name /Desktop/spa

# Keep local secrets and database exports out of Git
printf '\n# Local secrets and database exports\n/.env\n/*.sql\n/*.sql.gz\n' >> .gitignore

git init -b main
git add -A
git status --short
git diff --cached --stat
git check-ignore -v .env
```

Review the staged files before committing. Confirm `.env` is ignored and not staged; commit `.env.example`, which is the template. The existing `.gitignore` already excludes local overrides, `vendor/`, and `var/`.

Create an **empty private GitHub repository** (do not initialize it with another README), then:

```bash
git commit -m "Share spa project"
git remote add origin https://github.com/YOURNAME/YOURREPO.git
git push -u origin main
```

Replace `YOURNAME/YOURREPO` with the private repository path. Do not push `.env`, credentials, or the database dump.

## 2. Export the Docker database

The Compose database is named `spa`. Export it to a file outside the project folder:

```bash
cd /c/Users/death/Desktop/spa
docker compose exec -T database sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --databases spa' | gzip > ../spa-db.sql.gz
gzip -t ../spa-db.sql.gz
ls -lh ../spa-db.sql.gz
```

Send `spa-db.sql.gz` separately using a secure method, not through a public repository. Only share data you have permission to share. If the database contains real client names, phone numbers, emails, bookings, password-reset tokens, or other personal data, anonymize a copy first; do not send the raw database.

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
