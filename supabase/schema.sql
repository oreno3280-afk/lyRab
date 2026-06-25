-- =====================================================================
-- FixNow - Supabase (PostgreSQL) schema
-- Migrated from the original MySQL `fixnow_db` dump.
-- Run this in the Supabase SQL Editor (Dashboard -> SQL -> New query).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. PROFILES  (extends Supabase auth.users with app data + role)
-- ---------------------------------------------------------------------
create table if not exists public.profiles (
  id           uuid primary key references auth.users (id) on delete cascade,
  nama_lengkap text not null default '',
  email        text,
  no_hp        text,
  alamat       text,
  role         text not null default 'pelanggan'
                 check (role in ('pelanggan', 'admin', 'super_admin')),
  foto_profil  text,
  status       text not null default 'aktif'
                 check (status in ('aktif', 'nonaktif')),
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now()
);

-- ---------------------------------------------------------------------
-- 2. TIKET_SERVICE
--    NOTE: contact number is now its own column (no_hp_kontak) instead of
--    being embedded inside `keluhan` as the PHP version did.
-- ---------------------------------------------------------------------
create table if not exists public.tiket_service (
  id              bigint generated always as identity primary key,
  user_id         uuid not null references public.profiles (id) on delete cascade,
  merk_hp         text not null,
  tipe_hp         text not null,
  imei            text,
  keluhan         text not null,
  no_hp_kontak    text,
  foto_kerusakan  text,
  status          text not null default 'menunggu'
                    check (status in ('menunggu','dicek','menunggu_persetujuan',
                                      'diperbaiki','selesai','diambil','ditolak')),
  created_at      timestamptz not null default now(),
  tanggal_masuk   date,
  tanggal_selesai date,
  nomor_nota      text
);

-- ---------------------------------------------------------------------
-- 3. CHAT_SERVICE  (per-ticket conversation between customer and admin)
-- ---------------------------------------------------------------------
create table if not exists public.chat_service (
  id          bigint generated always as identity primary key,
  tiket_id    bigint not null references public.tiket_service (id) on delete cascade,
  pengirim_id uuid not null references public.profiles (id) on delete cascade,
  pesan       text not null,
  waktu       timestamptz not null default now()
);

-- ---------------------------------------------------------------------
-- 4. LAPORAN_KEUANGAN  (one financial record per completed ticket)
-- ---------------------------------------------------------------------
create table if not exists public.laporan_keuangan (
  id                bigint generated always as identity primary key,
  tiket_id          bigint not null unique references public.tiket_service (id) on delete cascade,
  harga_sparepart   bigint not null default 0,
  harga_jasa        bigint not null default 0,
  total_bayar       bigint not null default 0,
  tanggal_transaksi timestamptz not null default now()
);

create index if not exists idx_tiket_user   on public.tiket_service (user_id);
create index if not exists idx_chat_tiket    on public.chat_service (tiket_id);
create index if not exists idx_laporan_tiket on public.laporan_keuangan (tiket_id);

-- ---------------------------------------------------------------------
-- 5. HELPER: current user's role (SECURITY DEFINER avoids RLS recursion)
-- ---------------------------------------------------------------------
create or replace function public.user_role()
returns text
language sql
security definer
stable
set search_path = public
as $$
  select role from public.profiles where id = auth.uid();
$$;

-- ---------------------------------------------------------------------
-- 6. TRIGGER: auto-create a profile row on signup (role = pelanggan)
-- ---------------------------------------------------------------------
create or replace function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
begin
  -- Always 'pelanggan' for self-signup. Never trust a client-supplied role here;
  -- staff roles are set server-side by the manage-users Edge Function.
  insert into public.profiles (id, nama_lengkap, email, no_hp, alamat, role)
  values (
    new.id,
    coalesce(new.raw_user_meta_data->>'nama_lengkap', ''),
    new.email,
    new.raw_user_meta_data->>'no_hp',
    new.raw_user_meta_data->>'alamat',
    'pelanggan'
  )
  on conflict (id) do nothing;
  return new;
end;
$$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created
  after insert on auth.users
  for each row execute function public.handle_new_user();

-- ---------------------------------------------------------------------
-- 7. ROW LEVEL SECURITY
-- ---------------------------------------------------------------------
alter table public.profiles         enable row level security;
alter table public.tiket_service    enable row level security;
alter table public.chat_service     enable row level security;
alter table public.laporan_keuangan enable row level security;

-- profiles -------------------------------------------------------------
drop policy if exists "profiles_select_authenticated" on public.profiles;
create policy "profiles_select_authenticated"
  on public.profiles for select
  to authenticated
  using (true);

-- Only super_admin may update profiles. There is no self-service profile edit,
-- and allowing self-update would let a user change their own role/status.
drop policy if exists "profiles_update_self_or_superadmin" on public.profiles;
drop policy if exists "profiles_update_superadmin" on public.profiles;
create policy "profiles_update_superadmin"
  on public.profiles for update
  to authenticated
  using (public.user_role() = 'super_admin')
  with check (public.user_role() = 'super_admin');

drop policy if exists "profiles_delete_superadmin" on public.profiles;
create policy "profiles_delete_superadmin"
  on public.profiles for delete
  to authenticated
  using (public.user_role() = 'super_admin');

-- tiket_service --------------------------------------------------------
drop policy if exists "tiket_select" on public.tiket_service;
create policy "tiket_select"
  on public.tiket_service for select
  to authenticated
  using (user_id = auth.uid() or public.user_role() in ('admin','super_admin'));

drop policy if exists "tiket_insert_own" on public.tiket_service;
create policy "tiket_insert_own"
  on public.tiket_service for insert
  to authenticated
  with check (user_id = auth.uid());

drop policy if exists "tiket_update_staff" on public.tiket_service;
create policy "tiket_update_staff"
  on public.tiket_service for update
  to authenticated
  using (public.user_role() in ('admin','super_admin'))
  with check (public.user_role() in ('admin','super_admin'));

drop policy if exists "tiket_delete_superadmin" on public.tiket_service;
create policy "tiket_delete_superadmin"
  on public.tiket_service for delete
  to authenticated
  using (public.user_role() = 'super_admin');

-- chat_service ---------------------------------------------------------
drop policy if exists "chat_select" on public.chat_service;
create policy "chat_select"
  on public.chat_service for select
  to authenticated
  using (
    public.user_role() in ('admin','super_admin')
    or exists (
      select 1 from public.tiket_service t
      where t.id = chat_service.tiket_id and t.user_id = auth.uid()
    )
  );

drop policy if exists "chat_insert" on public.chat_service;
create policy "chat_insert"
  on public.chat_service for insert
  to authenticated
  with check (
    pengirim_id = auth.uid()
    and (
      public.user_role() in ('admin','super_admin')
      or exists (
        select 1 from public.tiket_service t
        where t.id = chat_service.tiket_id and t.user_id = auth.uid()
      )
    )
  );

-- laporan_keuangan -----------------------------------------------------
drop policy if exists "laporan_select_staff" on public.laporan_keuangan;
create policy "laporan_select_staff"
  on public.laporan_keuangan for select
  to authenticated
  using (public.user_role() in ('admin','super_admin'));

drop policy if exists "laporan_write_staff" on public.laporan_keuangan;
create policy "laporan_write_staff"
  on public.laporan_keuangan for all
  to authenticated
  using (public.user_role() in ('admin','super_admin'))
  with check (public.user_role() in ('admin','super_admin'));

-- ---------------------------------------------------------------------
-- 8. STORAGE bucket for damage photos
-- ---------------------------------------------------------------------
insert into storage.buckets (id, name, public)
values ('kerusakan', 'kerusakan', true)
on conflict (id) do nothing;

drop policy if exists "kerusakan_public_read" on storage.objects;
create policy "kerusakan_public_read"
  on storage.objects for select
  using (bucket_id = 'kerusakan');

drop policy if exists "kerusakan_auth_insert" on storage.objects;
create policy "kerusakan_auth_insert"
  on storage.objects for insert
  to authenticated
  with check (bucket_id = 'kerusakan');

-- ---------------------------------------------------------------------
-- 9. REALTIME for live chat (safe to re-run)
-- ---------------------------------------------------------------------
do $$
begin
  alter publication supabase_realtime add table public.chat_service;
exception
  when duplicate_object then null;  -- already added
  when others then null;            -- publication missing / insufficient priv: ignore
end $$;
