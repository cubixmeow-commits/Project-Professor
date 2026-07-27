# Project Professor

Turn a public GitHub repository into a durable learning project.

Version 1 is a small, dependency-free PHP application designed for local use or
ordinary cPanel hosting. Paste a public GitHub URL and Project Professor will:

- validate the repository with GitHub;
- add it to the Projects Library;
- save its metadata and processing state in SQLite;
- create a durable `projects/<owner>-<repository>/` artifact workspace; and
- seed the analysis, knowledge, curriculum, progress, and site directories that
  later Professor workers can fill.

The source repository is never modified.

## Requirements

- PHP 8.2 or newer
- PDO SQLite and cURL PHP extensions
- Write access to `data/` and `projects/`

No Composer or Node.js installation is required.

## Local setup

1. Copy `.env.example` to `.env`.
2. Optionally add a GitHub personal access token. Public repositories work
   without one, but GitHub applies a lower anonymous API rate limit.
3. Start the app:

   ```bash
   php -S 127.0.0.1:8080 -t public
   ```

4. Open `http://127.0.0.1:8080`.

The database and schema are created automatically on first request.

To run the automated checks:

```bash
php tests/run.php
```

## Data model

SQLite stores library records and status history in `data/professor.sqlite`.
Generated knowledge remains portable, inspectable files under `projects/`.

Each project receives:

```text
projects/owner-repository/
├── project.json
├── source/README.md
├── analysis/{overview.md,architecture.md,components.json,flows.json,dependencies.json,risks.md,glossary.json}
├── knowledge/{concepts.json,graph.json,prerequisites.json}
├── curriculum/{curriculum.md,module-01/README.md}
├── progress/learner.json
└── site/README.md
```

`project.json` records the repository URL, default branch, analyzed commit,
languages, license, timestamps, and pipeline state. Placeholder files explicitly
mark future analysis work as pending; V1 does not pretend that analysis has
already happened.

## Namecheap / cPanel deployment

This repository includes `.cpanel.yml`, the deployment descriptor understood by
cPanel's Git Version Control feature.

1. In cPanel, create or clone the repository through **Git Version Control**.
2. The included deployment target is `/home/iainmcok/public_html/pp/`.
3. Ensure the domain document root points at the deployed `public/` directory.
   If cPanel cannot point there, use a subdomain whose root can be configured to
   the deployed `public` folder.
4. In cPanel, choose **Update from Remote**, then **Deploy HEAD Commit**.
5. Confirm PHP 8.2+ and enable `pdo_sqlite`, `sqlite3`, and `curl`.
6. Make `data/` and `projects/` writable by the PHP process.
7. Create `.env` on the server only if you want a GitHub token. Never commit it.

The deployment task uses `rsync`, excludes `.git`, local state, tests, and
secrets, and creates the writable runtime directories. No password, API token,
SSH key, or hostname is stored in the repository.

## Configuration

Supported `.env` values:

```text
APP_NAME=Project Professor
APP_ENV=production
GITHUB_TOKEN=
```

For production, keep `.env` outside version control. The application also
accepts values supplied directly by the hosting environment.

## V1 boundaries

V1 creates the library, retrieves trustworthy repository metadata, and
establishes the artifact contract. Automated cloning, code analysis, concept
extraction, curriculum generation, learner assessment, and repo chat are
deliberately left for later stages.
