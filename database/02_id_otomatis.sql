-- Jalankan sekali setelah impor data Fase 3. Cadangkan database terlebih dahulu.
BEGIN;
SET LOCAL lock_timeout = '8s';
LOCK TABLE public.anak, public.orang_tua, public.kegiatan, public.mahasiswa_volunteer
IN ACCESS EXCLUSIVE MODE;

-- NIM tetap menjadi PK sekaligus FK.
ALTER TABLE public.mahasiswa_volunteer ADD COLUMN id_volunteer varchar(10);

CREATE FUNCTION public.format_id_lpk(awalan text, nomor bigint, lebar int)
RETURNS text LANGUAGE sql IMMUTABLE STRICT AS $$
  SELECT awalan || lpad(nomor::text, greatest(lebar, length(nomor::text)), '0')
$$;

CREATE SEQUENCE public.seq_lpk_id_anak MAXVALUE 999999999
  OWNED BY public.anak.id_anak;
SELECT setval('public.seq_lpk_id_anak',
  COALESCE(MAX(substring(id_anak FROM '^A([0-9]+)$')::bigint), 0) + 1, false)
FROM public.anak;
ALTER TABLE public.anak ALTER COLUMN id_anak
  SET DEFAULT public.format_id_lpk('A', nextval('public.seq_lpk_id_anak'), 3);

CREATE SEQUENCE public.seq_lpk_id_orangtua MAXVALUE 99999999
  OWNED BY public.orang_tua.id_orangtua;
SELECT setval('public.seq_lpk_id_orangtua',
  COALESCE(MAX(substring(id_orangtua FROM '^OT([0-9]+)$')::bigint), 0) + 1, false)
FROM public.orang_tua;
ALTER TABLE public.orang_tua ALTER COLUMN id_orangtua
  SET DEFAULT public.format_id_lpk('OT', nextval('public.seq_lpk_id_orangtua'), 1);

CREATE SEQUENCE public.seq_lpk_id_kegiatan MAXVALUE 999999999
  OWNED BY public.kegiatan.id_kegiatan;
SELECT setval('public.seq_lpk_id_kegiatan',
  COALESCE(MAX(substring(id_kegiatan FROM '^K([0-9]+)$')::bigint), 0) + 1, false)
FROM public.kegiatan;
ALTER TABLE public.kegiatan ALTER COLUMN id_kegiatan
  SET DEFAULT public.format_id_lpk('K', nextval('public.seq_lpk_id_kegiatan'), 3);

CREATE SEQUENCE public.seq_lpk_id_volunteer MAXVALUE 999999999
  OWNED BY public.mahasiswa_volunteer.id_volunteer;
SELECT setval('public.seq_lpk_id_volunteer',
  COALESCE(MAX(substring(id_volunteer FROM '^V([0-9]+)$')::bigint), 0) + 1, false)
FROM public.mahasiswa_volunteer;
ALTER TABLE public.mahasiswa_volunteer ALTER COLUMN id_volunteer
  SET DEFAULT public.format_id_lpk('V', nextval('public.seq_lpk_id_volunteer'), 3);

UPDATE public.mahasiswa_volunteer SET id_volunteer = DEFAULT WHERE id_volunteer IS NULL;
ALTER TABLE public.mahasiswa_volunteer
  ALTER COLUMN id_volunteer SET NOT NULL,
  ADD CONSTRAINT uq_lpk_id_volunteer UNIQUE (id_volunteer);
COMMIT;

SELECT id_volunteer, nim FROM public.mahasiswa_volunteer ORDER BY id_volunteer;

