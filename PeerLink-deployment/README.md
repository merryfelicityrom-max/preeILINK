# PeerLink – Peer Tutoring Management System

Full Laravel 12 project, including student, administrator, registrar and peer
tutor workspaces, booking management, and browser-based tutoring reminders.

**Online deployment:** Open [RAILWAY-SETUP.txt](RAILWAY-SETUP.txt) and follow the
numbered steps. Railway builds the provided Dockerfile. A separate MySQL service
holds persistent application data; no local database records are packaged.

**Local development:** Install PHP 8.2+ and Composer, copy .env.example to .env,
configure a fresh database, run composer install, php artisan key:generate,
php artisan migrate, and php artisan serve. Use php artisan peerly:staff admin
or registrar to provision local staff. The guarded PeerTutorDemoSeeder is
for local testing only. No demo accounts are used in the cloud.

Keep this package separate from your existing XAMPP project.
