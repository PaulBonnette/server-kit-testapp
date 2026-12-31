# server-kit-testapp

The Laravel app that [server-kit](https://github.com/PaulBonnette/server-kit)'s selftest (`composer server selftest`, run from any project with server-kit) deploys to a fresh server, to prove setup and deploy work end to end. It isn't meant for anything else, and doesn't need server-kit itself.

- **Laravel 13, Filament 5, SQLite.**
- **Login:** the Filament panel at `/admin`. There are no users until the exercises make one:
  `printf '%s' "$password" | php artisan testapp:user test@example.com`
- **Uploads:** Documents, each with a public file (public disk, served at `/storage/documents/...`) and a private file (local disk, only through `/documents/{id}/private` when logged in). Deleting a document deletes its files.
- **`/exercise/...`:** the same login and disks over plain HTTP, for the selftest: `GET session` (a CSRF token), `POST login`, `POST documents` (multipart), `DELETE documents/{id}`, `POST jobs` (puts a job in a queue), `GET runs`. JSON in and out.
- **What runs by itself:** a task every minute (the scheduler) and the jobs put in a queue each write to the table `runs` when they ran, and as which user. `GET /exercise/runs` shows them.
- **`/selfcheck`:** writes to the database, session, cache, log, both disks, Livewire's upload folder and compiled views, as PHP on the server. 200 with `"ok": true` when all of it works; 500 and the failing checks otherwise. File ownership mistakes show up here.
- **Largest upload:** `TESTAPP_MAX_UPLOAD_KB` (default 65536, 64 MB). The server must allow it too.

## License

[MIT](https://opensource.org/licenses/MIT)
