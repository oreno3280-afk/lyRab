-- =====================================================================
-- FixNow - SEED data for Supabase (run AFTER schema.sql)
--
-- IMPORTANT: Supabase Auth users (with passwords) must be created first,
-- because the old MySQL bcrypt passwords cannot be migrated. Create these
-- 3 login accounts in the Supabase Dashboard:
--   Authentication -> Users -> Add user  (tick "Auto Confirm User")
--     1) superadmin@fixnow.com   password: superadmin123
--     2) admin@fixnow.com        password: admin123
--     3) jeki@gmail.com          password: pelanggan123   (a sample customer)
--
-- Creating each user auto-creates a row in public.profiles (role 'pelanggan').
-- Then run THIS script once in the SQL Editor to set roles + sample data.
-- =====================================================================

-- 1) Promote / fill the staff + customer profiles (matched by email) ----
update public.profiles
  set role = 'super_admin', nama_lengkap = 'Super Admin', no_hp = '081234567891'
  where email = 'superadmin@fixnow.com';

update public.profiles
  set role = 'admin', nama_lengkap = 'Admin FixNow', no_hp = '081234567890'
  where email = 'admin@fixnow.com';

update public.profiles
  set role = 'pelanggan', nama_lengkap = 'jeki', no_hp = '08234567654',
      alamat = 'kutisari gg 2'
  where email = 'jeki@gmail.com';

-- 2) Sample tickets for the customer (one per status, like the old data) --
--    Run once. Re-running will create duplicates.

-- a) Menunggu
insert into public.tiket_service (user_id, merk_hp, tipe_hp, imei, keluhan, no_hp_kontak, status)
select id, 'iphone', '15', '09876543567', 'lcd pecah', '082345789987', 'menunggu'
from public.profiles where email = 'jeki@gmail.com';

-- b) Diperbaiki (+ a couple of chat messages between customer and admin)
with t as (
  insert into public.tiket_service (user_id, merk_hp, tipe_hp, imei, keluhan, no_hp_kontak, status)
  select id, 'iphone', '15', '09876543567', 'lcd mati total', '082345789987', 'diperbaiki'
  from public.profiles where email = 'jeki@gmail.com'
  returning id
),
msgs (email, pesan) as (
  values ('jeki@gmail.com',  'bang mau order'),
         ('admin@fixnow.com', 'siap mas, ditunggu')
)
insert into public.chat_service (tiket_id, pengirim_id, pesan)
select t.id, p.id, msgs.pesan
from t
cross join msgs
join public.profiles p on p.email = msgs.email;

-- c) Selesai (+ financial record so the Laporan & Dashboard charts have data)
with t as (
  insert into public.tiket_service (user_id, merk_hp, tipe_hp, imei, keluhan, no_hp_kontak, status, tanggal_selesai)
  select id, 'samsung', 's21', '13124355678', 'ganti lcd', '082334973337', 'selesai', current_date
  from public.profiles where email = 'jeki@gmail.com'
  returning id
)
insert into public.laporan_keuangan (tiket_id, harga_sparepart, harga_jasa, total_bayar)
select id, 500000, 200000, 700000 from t;

-- d) Ditolak
insert into public.tiket_service (user_id, merk_hp, tipe_hp, imei, keluhan, no_hp_kontak, status)
select id, 'oppo', 'reno11', '12345678', 'kena air', '08234546234', 'ditolak'
from public.profiles where email = 'jeki@gmail.com';
