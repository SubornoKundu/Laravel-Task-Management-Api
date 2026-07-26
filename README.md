<div align="center">

# 🧭 Waypoint

**A team task-management REST API — with a full web app built on top of it.**

Token-authenticated JSON API first, Inertia/Vue client second: every screen in the
web UI is just another consumer of the same endpoints, routes, Policies and Form
Requests that back the API.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat&logo=laravel&logoColor=white)
![Sanctum](https://img.shields.io/badge/Auth-Sanctum-FF2D20?style=flat&logo=laravel&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?style=flat&logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-9553E9?style=flat)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=flat&logo=tailwindcss&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=flat)

</div>

---

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Data model](#data-model)
- [Getting started](#getting-started)
- [Web UI](#web-ui)
- [Authentication](#authentication)
- [API reference](#api-reference)
- [Authorization rules](#authorization-rules)
- [Postman collection](#postman-collection)
- [Project structure](#project-structure)
- [Roadmap](#roadmap)

## Features

- 🔑 **Token authentication** — registration and login issue Sanctum Bearer
  tokens; `logout` revokes the current token, `logout-all` revokes every
  token for that user.
- 🧩 **Two-layer roles**
  - System role (`users.role`): `admin` sees and manages everything;
    `member` only sees what they belong to.
  - Team role (`team_user.role`): `owner` (the team's creator, or anyone
    promoted) manages the team and its membership; `member` just
    participates.
- 🛡️ **RESTful CRUD** for Teams, Projects and Tasks, enforced with Laravel
  Policies (`app/Policies`) instead of scattered `if` statements.
- ✅ **Validation** via Form Request classes, including a custom rule that
  rejects assigning a task to someone outside that task's team.
- 🔍 **Filtering, sorting & pagination** on every index endpoint (see the
  reference table below).
- 🖥️ **Web UI** — a full Inertia + Vue 3 + Tailwind frontend on top of the same
  backend: sign in, a dashboard, team/member management, and a drag-and-drop
  kanban board per project. Session-based, and completely independent of
  the Bearer-token API (see [Web UI](#web-ui) below).
- 📬 **Postman collection** with 29 pre-built requests that auto-chain —
  logging in saves the token, creating a team/project/task saves its id —
  so the whole collection can be run top to bottom with no manual editing.
- 🌱 **Seeder** with predictable demo accounts, teams, projects and tasks so
  both the UI and the collection are populated immediately after
  `migrate --seed`.
- 🚦 **Rate limiting** on every API route (60 req/min per user/IP), on top
  of Sanctum token auth.

## Screenshots

<!--
  Add a few screenshots here before publishing - a good set is usually:
    1. The dashboard (stat cards + recent tasks)
    2. A team page (members + projects)
    3. The kanban board on a project

  ![Dashboard](docs/screenshots/dashboard.png)
  ![Team page](docs/screenshots/team.png)
  ![Kanban board](docs/screenshots/kanban.png)
-->

*(Screenshots coming soon — drop a few PNGs in `docs/screenshots/` and
link them above.)*

## Tech stack

| | |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) |
| API auth | Laravel Sanctum 4 (Bearer tokens) |
| Web UI auth | Laravel session auth (`web` guard) + Inertia.js |
| Frontend | Vue 3, Tailwind CSS v4, Vite |
| Database | MySQL 8 |
| API docs | Postman Collection v2.1 |

## Data model

```
User ──owns──> Team <──team_user (pivot: role owner|member)──> User
                │
                └──< Project ──< Task >── assignee (User, nullable)

User.role: admin | member   (system-wide)
```

- A **Team** belongs to the user who created it (`created_by`) and has
  many **members** through the `team_user` pivot table, which also stores
  each member's team-level `role` (`owner` or `member`).
- A **Project** belongs to exactly one **Team**.
- A **Task** belongs to exactly one **Project**, and is optionally
  assigned to one **User**, who must belong to that project's team.
- Deleting a Team cascades to its Projects, which cascades to their Tasks
  (enforced at the database level — see the migrations).

## Getting started

### Requirements
- PHP 8.3+
- Composer
- Node.js 20+ and npm
- MySQL 8 (or MariaDB)

### Setup

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Point .env at your database, then create it
#    (DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env)
mysql -u root -p -e "CREATE DATABASE task_management_api"

# 4. Migrate + seed demo data
php artisan migrate --seed

# 5. Build the frontend (one-off) or watch it while you work
npm run build     # or: npm run dev

# 6. Serve
php artisan serve
# Web UI:  http://localhost:8000
# API:     http://localhost:8000/api
```

> Using Laravel Herd, Valet, or another local server instead of
> `artisan serve`? Skip step 6 - your site's usual URL already works,
> just make sure `npm run build` (or `npm run dev`) has been run at
> least once so `public/build` exists.

> **Deploying somewhere public?** Double-check `.env` first:
> `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` /
> `SANCTUM_STATEFUL_DOMAINS` / `FRONTEND_URL` set to your real domain
> rather than `localhost`.

### Seeded test accounts

Password for all of them is `password`.

| Role | Email | Notes |
|---|---|---|
| admin | admin@example.com | Full access to everything |
| member | alice@example.com | Owns **Engineering**, member of **Marketing** |
| member | bob@example.com | Owns **Marketing**, member of **Engineering** |
| member | carol@example.com | Member of **Engineering** only |

## Web UI

Visiting `/` sends you to `/login` (or `/dashboard` if you're already
signed in). This is a normal server-rendered-then-hydrated Inertia app —
no separate SPA build to deploy, no client-side router, just Vue pages
returned by Laravel controllers in `app/Http/Controllers/Web/`.

| Page | Route | What it does |
|---|---|---|
| Sign in / Register | `/login`, `/register` | Session auth (`web` guard) - unrelated to the API's Sanctum tokens |
| Dashboard | `/dashboard` | Stat cards + recent tasks + your teams |
| Teams | `/teams` | Every team you belong to (or all of them, as admin); create a team here |
| Team detail | `/teams/{team}` | Members (add/remove if you're the owner/admin) and the team's projects |
| Projects | `/projects` | A flat, sortable list of every project you can see |
| Project detail | `/projects/{project}` | The kanban board - drag a card between columns to change its status, click a card to edit or delete it |

Notes on how it's wired up:
- **Authorization is identical to the API** - the web controllers call the
  exact same `TeamPolicy` / `ProjectPolicy` / `TaskPolicy` and the exact
  same Form Request classes (`StoreTaskRequest`, `UpdateTeamRequest`, ...)
  as `routes/api.php`. There's one set of business rules, two ways to
  reach them.
- **Two independent auth systems, on purpose.** The web UI uses Laravel's
  ordinary session cookie (`auth` / `guest` middleware); the API uses
  Sanctum Bearer tokens. Signing in on one doesn't sign you in on the
  other - a browser session shouldn't hand out API tokens, and Postman
  shouldn't need cookies.
- **The kanban drag-and-drop** updates local state immediately for a snappy
  feel, then persists with `PATCH /tasks/{task}` in the background; the
  page's props resync automatically once that resolves.

## Authentication

Every endpoint except register/login requires:

```
Authorization: Bearer <token>
```

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password","device_name":"curl"}'
```

```json
{
  "message": "Logged in successfully.",
  "data": { "id": 1, "name": "Admin User", "email": "admin@example.com", "role": "admin" },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer"
}
```

## API reference

Base URL: `/api`

#### Auth
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/auth/register` | – | Create a member account |
| POST | `/auth/login` | – | Exchange credentials for a Bearer token |
| POST | `/auth/logout` | ✓ | Revoke the current token |
| POST | `/auth/logout-all` | ✓ | Revoke every token for this user |
| GET | `/auth/me` | ✓ | Current authenticated user |

#### Teams
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/teams` | ✓ | List teams — `search`, `per_page` |
| POST | `/teams` | ✓ | Create a team (creator becomes owner) |
| GET | `/teams/{team}` | member/admin | Team details + members |
| PUT/PATCH | `/teams/{team}` | owner/admin | Update a team |
| DELETE | `/teams/{team}` | owner/admin | Delete a team (cascades) |
| POST | `/teams/{team}/members` | owner/admin | Add a member |
| DELETE | `/teams/{team}/members/{user}` | owner/admin | Remove a member |

#### Projects
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/projects` | ✓ | List — `team_id`, `status`, `search`, `sort_by`, `sort_order`, `per_page` |
| POST | `/projects` | team member/admin | Create a project |
| GET | `/projects/{project}` | team member/admin | Project details |
| PUT/PATCH | `/projects/{project}` | team member/admin | Update a project |
| DELETE | `/projects/{project}` | owner/creator/admin | Delete a project (cascades) |

#### Tasks
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/tasks` | ✓ | List — `project_id`, `status`, `priority`, `assigned_to`, `search`, `sort_by`, `sort_order`, `per_page` |
| POST | `/tasks` | team member/admin | Create a task |
| GET | `/tasks/{task}` | team member/admin | Task details |
| PUT/PATCH | `/tasks/{task}` | team member/admin | Update a task |
| DELETE | `/tasks/{task}` | owner/creator/admin | Delete a task |

#### Admin
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/users` | admin | List/search all users |
| PATCH | `/users/{user}/role` | admin | Promote/demote a user |

`status` — projects: `active`, `on_hold`, `completed`, `cancelled`. tasks:
`todo`, `in_progress`, `in_review`, `done`. `priority` — `low`, `medium`,
`high`, `urgent`.

Every list endpoint returns Laravel's standard paginated shape:

```json
{
  "data": [ ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "last_page": 3, "per_page": 15, "total": 41 }
}
```

## Authorization rules

Enforced in `app/Policies/{Team,Project,Task}Policy.php`:

- **Admins** can do anything, everywhere.
- A **team owner** can update/delete their team and manage its members.
- A **team member** can view, create and update projects/tasks for any
  team they belong to.
- Deleting a project or task is additionally allowed for whoever
  originally created it, even if they're not the team owner.
- A task can only be assigned to a user who belongs to that task's
  project's team — enforced by a custom validation rule, not just hidden
  by the UI.

## Postman collection

Import [`postman/Task-Management-API.postman_collection.json`](postman/Task-Management-API.postman_collection.json).

1. Run **Auth → Login as Admin** (or **Login as Member (Alice)**) once —
   it saves the token into the `token` collection variable, which every
   other request inherits through the collection's Bearer auth.
2. **Create Team / Create Project / Create Task** save their new id into
   `team_id` / `project_id` / `task_id`, so the requests below them
   (Get/Update/Delete/Assign/...) already point at the right record.
3. Change the `base_url` collection variable if the API isn't running on
   `http://localhost:8000`.

## Project structure

```
app/
  Http/
    Controllers/
      Api/               Auth, Team, Project, Task, User - JSON, Sanctum tokens
      Web/               Auth, Dashboard, Team, Project, Task - Inertia, session auth
    Requests/            Form Request validation, grouped by resource - shared by Api & Web
    Resources/           JSON response shaping - shared by Api & Web
    Middleware/           EnsureUserIsAdmin ('admin' route alias), HandleInertiaRequests
  Models/                 User, Team, Project, Task
  Policies/               TeamPolicy, ProjectPolicy, TaskPolicy - shared by Api & Web
database/
  migrations/             users, personal_access_tokens, teams, team_user, projects, tasks
  factories/, seeders/    demo data
resources/
  js/
    Pages/                Vue page components (Auth, Dashboard, Teams, Projects)
    Layouts/AppLayout.vue Sidebar + topbar shell
    Components/           Icon, Avatar, Badge, Modal, InputField
  css/app.css             Tailwind v4 import + design tokens (@theme)
  views/app.blade.php     Root template Inertia renders into
routes/
  api.php                 Every /api/* endpoint (Sanctum)
  web.php                 Every page route (session auth)
postman/                  Postman collection for the API
```

## Roadmap

- Stricter, separate throttling on `/auth/login` specifically (brute-force
  protection beyond the general 60 req/min API limit already in place).
- Email verification and password-reset flows.
- Automated tests (Feature tests per controller, Unit tests per Policy).
- An admin-only "manage all users" page in the web UI (the API already
  has the endpoints - `GET /api/users`, `PATCH /api/users/{user}/role`).
- Task comments / activity log.
- Replace the `admin`/`member` pair with a full permissions table if the
  role list ever needs to grow past two.

---

<div align="center">

Built with Laravel, Inertia.js, and Vue 3.

</div>
