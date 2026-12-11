# Woodson Chapel Website & Bible Basics Game (`/study`)

Standalone PHP/Apache web application for Woodson Chapel, including the **Bible Basics Game** (`/study`) with:
- Standalone **User Registration & Login** backed by **SQLite** (`study/data/woodson_study.sqlite`) with **Argon2id/Bcrypt** password hashing and HTTP-only PHP sessions (no external OAuth or database server required).
- **Pillars of the Faith** (Church of Christ), Worship & Church Life, Miracles & Parables, Prophets & Kings, 66 Books Sorter, and Bible Characters.
- **Lightning Blitz** (60s timed mode), **Daily Challenge**, combo multipliers, and overall **Leaderboard**.
- **Clickable Scripture Reader** using public-domain **WEB** (modern) and **KJV** translations with local caching.

## Run with Docker Compose

```bash
docker compose up -d --build
```

By default the app listens on port `8080` (`http://localhost:8080` and `http://localhost:8080/study/`). To use a different host port:

```bash
PORT=8085 docker compose up -d --build
```

User accounts, leaderboard progress, and cached Bible verses are persisted in the `woodson_study_data` Docker volume (`/var/www/html/study/data`).

## Push to GitHub

Create an empty repository on GitHub, then run:

```bash
git remote add origin https://github.com/<your-username>/<your-repo>.git
git branch -M main
git push -u origin main
```
