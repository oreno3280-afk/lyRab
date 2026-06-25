# FixNow (Netlify + Supabase rewrite)

React (Vite) + Supabase rewrite of the original PHP/MySQL FixNow app. The old PHP source
has been removed; this React app is now the whole project (the original PHP is still
recoverable from git history if needed).

- **Frontend:** React 18 + React Router 6 + Tailwind CSS 4 (plain JavaScript, no TypeScript)
- **Backend:** Supabase — Auth, PostgreSQL (with Row Level Security), Storage, Realtime, Edge Functions
- **Hosting:** Netlify (static SPA)

## Features ported from the PHP app

| Role | Pages |
|------|-------|
| Public | Landing, Login, Register |
| Pelanggan | Dashboard (riwayat), Buat Tiket (+ upload foto), Chat realtime |
| Admin | Dashboard (filter status), Detail Tiket (+ keuangan), Chat, Laporan (+ grafik), Cetak Laporan, Cetak Nota (JPG) |
| Super Admin | Dashboard (statistik + grafik), Kelola Pengguna (CRUD), List Order, Detail Tiket |

---

## 1. Setup Supabase

1. Create a project at https://supabase.com.
2. Open **SQL Editor → New query**, paste the contents of [`supabase/schema.sql`](supabase/schema.sql), and run it. This creates all tables, RLS policies, the signup trigger, the storage bucket (`kerusakan`), and enables realtime on chat.
3. Open **Project Settings → API** and copy the **Project URL** and the **anon public** key.
4. (Recommended for the demo) **Authentication → Providers → Email**: turn **OFF** "Confirm email" so new registrations can log in immediately.

### Deploy the staff-management Edge Function

Creating/deleting admin accounts needs the service-role key, which must never be in the
frontend. It lives in an Edge Function instead.

```bash
npm install -g supabase          # if not installed
supabase login
supabase link --project-ref YOUR-PROJECT-REF
supabase functions deploy manage-users
```

`SUPABASE_URL`, `SUPABASE_ANON_KEY`, and `SUPABASE_SERVICE_ROLE_KEY` are injected
automatically into the Edge runtime — no extra config needed.

### Create the first Super Admin (one-time bootstrap)

Registration only creates `pelanggan` accounts, and staff creation requires an existing
super_admin. To break the chicken-and-egg:

1. Register normally through the app with the email you want as owner.
2. In Supabase **SQL Editor**, promote it:
   ```sql
   update public.profiles set role = 'super_admin' where email = 'you@example.com';
   ```
3. Log in again. You can now create other admins/super-admins from **Kelola Pengguna**.

---

## 2. Run locally

```bash
npm install
copy .env.example .env      # Windows  (use "cp" on macOS/Linux)
# edit .env and paste your VITE_SUPABASE_URL and VITE_SUPABASE_ANON_KEY
npm run dev
```

Open the URL Vite prints (default http://localhost:5173).

---

## 3. Deploy to Netlify

1. Push this repo to GitHub/GitLab.
2. In Netlify: **Add new site → Import an existing project**.
3. Build settings:
   - **Build command:** `npm run build`
   - **Publish directory:** `dist`
   (These are also encoded in [`netlify.toml`](netlify.toml).)
4. **Site settings → Environment variables**, add:
   - `VITE_SUPABASE_URL`
   - `VITE_SUPABASE_ANON_KEY`
5. Deploy. The SPA redirect rule in `netlify.toml` makes client-side routing work on refresh.

---

## Notes & known limitations

- **Passwords do not migrate** from the old MySQL `users` table (Supabase Auth hashes
  differently). Accounts must be re-created via register / Kelola Pengguna.
- **Privilege model (hardened):** self-signup always creates a `pelanggan` (the signup
  trigger ignores any client-supplied role), and only `super_admin` can update/delete
  `profiles` rows via RLS. Admin/super_admin accounts are created exclusively through the
  `manage-users` Edge Function (service-role, server-side).
- **`schema.sql` is idempotent** — safe to re-run (policies use `drop policy if exists`,
  the realtime publication add is guarded).
- Any authenticated user can read the `profiles` table (needed so chat can show staff
  names). Acceptable for this app's scope; tighten with stricter select policies if your
  data is sensitive.
- **Dead PHP files were not ported and have been deleted** from the old project (they used
  the old `$conn` variable, linked to pages that never existed, or were empty):
  `admin/tiket.php`, `admin/update_status.php`, `admin/service.php`, `admin/tracking.php`,
  `pelanggan/tiket.php`, `pelanggan/detail_tiket.php`, `pelanggan/profil.php`,
  `superadmin/tambah_admin.php`, `superadmin/hapus_admin.php`, plus the empty `database.sql`
  and the dev-only `generate_password.php` / `test_koneksi.php`.
- The JS bundle is ~800 kB (chart.js + html2canvas). Functional, but can be reduced later
  with route-level `React.lazy` code-splitting if you care about first-load size.
- Runtime was **not** verified against a live Supabase project from the build environment —
  the production build compiles cleanly; you'll validate end-to-end once your keys are set.
