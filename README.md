# cl-notes

[Русская версия](README.ru.md)

cl-notes is a small personal web app for editing Markdown and JSON files directly on disk. Your notes remain ordinary files. You can use them in another editor, back them up with your usual tools, and keep their history in a local Git repository. Markdown is rendered for reading and edited as source text. There is no import step.

![cl-notes — Markdown reading view](docs/screenshots/reading.png)

## Features

- Create, edit, rename, move, and delete notes. Organize them in a directory tree.
- Read rendered Markdown, view highlighted source, or download the original file.
- Search the original text of notes. Results show the first matching line and its line number.
- Record file operations in a local Git repository, browse the history, and push manually.
- Use the interface in English or Russian.

Supported files use the lowercase extensions `.md` and `.json`.

## Screenshots

### Editing original Markdown

![Markdown editor](docs/screenshots/editing.png)

### Full-text search

![Full-text search across Markdown and JSON notes](docs/screenshots/search.png)

## Requirements

Use Docker Engine 28.0 or later (minimum recommended), Docker Compose v2, and Git on the host. With older Docker Engine versions, other hosts on the same L2 segment may reach ports published to loopback. [Docker port publishing](https://docs.docker.com/engine/network/port-publishing/)

Run the commands below from a shell on Linux or WSL2, in the application checkout. For WSL2, keep the checkout and notes on the Linux filesystem. The container provides PHP 8.4.1 or later, Composer, and the PHP extensions the app needs. Initial setup needs access to public image and package registries.

> **cl-notes has no built-in authentication.** Keep it local by default. See [Security](#security) before allowing remote access.

## Quick start

1. Set up the Compose environment and create the working directories. Matching the PHP container's UID and GID to your Linux account gives it write access to the files you own, including `app/vendor/`, `app/var/`, and `notes/`.

   ```sh
   cp .env.example .env
   printf '\nPHP_UID=%s\nPHP_GID=%s\n' "$(id -u)" "$(id -g)" >> .env
   mkdir -p app/var notes
   ```

2. If you want sample notes, [copy them into the working directory](#sample-notes). To enable local versioning, initialize a separate repository in that directory.

   ```sh
   git init ./notes
   ```

3. Build the PHP image, generate a random Symfony secret in a local file, and install production dependencies from the lock file. The secret step skips an existing `app/.env.local`. Keep the same secret on later starts.

   ```sh
   docker compose build php-fpm &&
   if [ ! -e app/.env.local ] && [ ! -L app/.env.local ]; then
       (
           set +x
           set -C
           umask 077
           app_secret=$(docker compose run --rm --no-deps -T php-fpm php -r 'echo bin2hex(random_bytes(32));') &&
               [ "${#app_secret}" -eq 64 ] &&
               printf 'APP_SECRET=%s\n' "$app_secret" > app/.env.local
       )
   fi &&
   docker compose run --rm --no-deps -T -e COMPOSER_HOME=/tmp/composer php-fpm composer install --no-dev --no-interaction
   ```

4. Start the app and open [http://127.0.0.1:8080](http://127.0.0.1:8080). Select **New note**, enter a name and some Markdown, then save. If you initialized the notes repository, the new note should appear in the Git history.

   ```sh
   docker compose up -d
   ```

`app/.env.dist` provides the production defaults. Keep local Symfony settings in `app/.env.local`. Use the root `.env` for Compose settings such as the host address, port, and notes mount. If a configured path is writable only by another user, give the PHP UID access to the necessary files and directories or choose a UID/GID that already has access.

## Use an existing notes directory

Back up the directory first. Set `NOTES_PATH` in the root `.env` to its absolute path on the host, then run `docker compose up -d` again. The directory appears to PHP as `/var/notes`, so keep that value in the Symfony configuration. The PHP UID needs access to traverse the directory and read notes. Editing requires write access to the files and their parent directories. For Git commits it also needs write access to the directory's `.git`.

During testing with Docker Desktop on WSL2, the missing directory specified by `NOTES_PATH` was created with `root:root` ownership despite `bind.create_host_path: false`, and the app started with empty storage. In a separate test on native Docker Engine 29.1.3 with Docker Compose 2.40.3 on Ubuntu Server 24.04.4 LTS, the container correctly refused to start and the missing directory was not created. Before starting Compose, especially after changing `NOTES_PATH`, check that the intended host directory exists and that the PHP-FPM user can write to it. An unexpectedly empty notes tree can indicate an incorrect mount path. [Docker Compose issue #13602](https://github.com/docker/compose/issues/13602)

## Sample notes

[examples/notes/](examples/notes/) contains synthetic Markdown and JSON, including a table, a quote, a code block, and a nested project directory. From the root of the checkout, copy the examples into an empty default working directory.

```sh
cp -R examples/notes/. notes/
```

Open the examples in the tree and search for `paper lantern`. The examples are distributed separately from `notes/`, which is ignored by the application repository. Compose mounts the working directory you prepare.

## Git versioning and push

The application checkout and the notes directory have separate Git repositories. Create the notes repository at the root of the mounted directory. An initial commit is optional. The app can make the first commit when you create a note or make a change. To record the entire starting set of files, make an initial commit manually with your own Git identity.

The app uses its own service identity for automatic commits and commits the paths affected by the operation. If Git fails after a file operation, including when the notes directory has no `.git`, the app keeps the changes on disk and shows a versioning warning.

The notes repository must be an ordinary, case-sensitive working tree with a physical `.git` directory at its root. Linked worktrees, symlinks within the storage, nested repositories, submodules, external object stores, and sparse checkout are outside the supported model. Keep `core.ignorecase` and `core.ignorestat` disabled. Resolve index conflicts before editing affected files, and clear assume-unchanged or skip-worktree flags on those paths. The files and index should stay stable during app operations.

A remote is optional. For manual push, configure a remote and an upstream for the notes branch. For example, after an initial commit and with an empty remote, run the following with your own URL.

```sh
git -C notes remote add origin https://example.org/your/notes.git
git -C notes push -u origin HEAD
```

For push from the UI, the container also needs network access and credentials for that remote. Keep credentials outside the repository. The app pushes when you explicitly choose **Push**.

## Backup and restore

Back up the full working notes directory, including its hidden `.git` directory if present. Pause edits or stop the app while copying so the backup captures a consistent tree. Keep backups separately and protect them as private data. Git history does not replace a backup and can omit untracked files.

To restore, stop the app, restore the files and Git metadata together to a writable directory, check permissions, then point `NOTES_PATH` at that directory and restart.

## Updates

Back up the notes and keep a secure copy of your local configuration. From the application checkout, update to the release you want, rebuild the image, reinstall locked dependencies, clear the production cache, and restart the services.

```sh
docker compose stop
docker compose build --pull php-fpm
docker compose run --rm --no-deps -T -e COMPOSER_HOME=/tmp/composer php-fpm composer install --no-dev --no-interaction
docker compose run --rm --no-deps -T php-fpm php bin/console cache:clear
docker compose up -d
```

## Security

**cl-notes has no built-in authentication. Anyone who can reach it over HTTP can read, download, and change notes, and can use Git actions available in the interface.**

The default endpoint binds to `127.0.0.1:8080`. Change `HTTP_BIND` and `HTTP_PORT` in the root `.env` only deliberately. For remote access, use trusted external controls, such as a restricted VPN or an authenticating HTTPS reverse proxy. A reverse proxy must protect every route and direct access to the backend must be blocked. Keep the Symfony secret, local configuration, credentials, and logs private. Access logs may contain note paths and search terms.

Mount only trusted notes directories with trusted Git configuration. cl-notes does not sandbox Git hooks or external commands that Git may run.

Symfony runs in production mode and Xdebug is off by default. For local development, set `XDEBUG_MODE=debug` in the root `.env` and recreate the PHP container to opt in to PHP debugging.

## Supported environment and limitations

- The application targets personal, single-user use on Linux and WSL2 with Docker Compose. Concurrent edits carry no consistency guarantees.
- Use ordinary files and directories on a case-sensitive filesystem. Some external Linux filenames cannot be represented in HTTP or HTML and may appear without links. A browser or client filesystem may adjust a downloaded filename.
- Push failures have limited detail in the UI. A system write failure can discard unsaved editor text.
- A page restored from a browser's back/forward cache may display the previous language until the next HTTP request.

## License

The application code is available under the [MIT License](LICENSE). The [third-party notices](THIRD-PARTY-NOTICES.md) list the bundled PrismJS and font licenses.
