import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { supabase, fotoUrl } from '../../lib/supabase.js'
import { formatRupiah } from '../../lib/helpers.js'
import AdminLayout from '../../components/AdminLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'

const STATUS_OPTIONS = ['menunggu', 'diperbaiki', 'selesai', 'ditolak']

export default function DetailTiket() {
  const { id } = useParams()
  const [tiket, setTiket] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [pesan, setPesan] = useState(null)

  const [status, setStatus] = useState('menunggu')
  const [hargaSparepart, setHargaSparepart] = useState(0)
  const [hargaJasa, setHargaJasa] = useState(0)

  async function load() {
    setLoading(true)
    const { data, error } = await supabase
      .from('tiket_service')
      .select('*, profiles(nama_lengkap, no_hp), laporan_keuangan(harga_sparepart, harga_jasa, total_bayar)')
      .eq('id', id)
      .single()
    if (error) console.error('Gagal memuat tiket:', error.message)
    setTiket(data || null)
    if (data) {
      setStatus(data.status)
      const lap = Array.isArray(data.laporan_keuangan)
        ? data.laporan_keuangan[0]
        : data.laporan_keuangan
      setHargaSparepart(lap?.harga_sparepart || 0)
      setHargaJasa(lap?.harga_jasa || 0)
    }
    setLoading(false)
  }

  useEffect(() => {
    load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id])

  const totalBayar = Number(hargaSparepart) + Number(hargaJasa)

  async function handleSave(e) {
    e.preventDefault()
    setSaving(true)
    setPesan(null)

    const { error: upErr } = await supabase
      .from('tiket_service')
      .update({ status })
      .eq('id', id)
    if (upErr) {
      setPesan({ type: 'error', text: 'Gagal memperbarui status: ' + upErr.message })
      setSaving(false)
      return
    }

    if (status === 'selesai') {
      const { error: lapErr } = await supabase.from('laporan_keuangan').upsert(
        {
          tiket_id: Number(id),
          harga_sparepart: Number(hargaSparepart),
          harga_jasa: Number(hargaJasa),
          total_bayar: totalBayar,
        },
        { onConflict: 'tiket_id' },
      )
      if (lapErr) {
        setPesan({ type: 'error', text: 'Gagal menyimpan laporan: ' + lapErr.message })
        setSaving(false)
        return
      }
    } else {
      await supabase.from('laporan_keuangan').delete().eq('tiket_id', id)
    }

    setPesan({ type: 'success', text: 'Perubahan berhasil disimpan.' })
    setSaving(false)
    await load()
  }

  if (loading) {
    return (
      <AdminLayout>
        <p className="text-slate-400">Memuat detail tiket...</p>
      </AdminLayout>
    )
  }

  if (!tiket) {
    return (
      <AdminLayout>
        <p className="text-slate-400">Tiket tidak ditemukan.</p>
        <Link to="/admin/dashboard" className="text-blue-600 text-sm font-bold">
          Kembali ke Dashboard
        </Link>
      </AdminLayout>
    )
  }

  const lap = Array.isArray(tiket.laporan_keuangan)
    ? tiket.laporan_keuangan[0]
    : tiket.laporan_keuangan
  const foto = fotoUrl(tiket.foto_kerusakan)

  return (
    <AdminLayout>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-800">Detail Tiket Service</h1>
          <p className="text-sm text-slate-500 mt-1">ID Tiket #{tiket.id}</p>
        </div>
        <Link to="/admin/dashboard" className="text-sm font-bold text-blue-600">
          ← Kembali ke Dashboard
        </Link>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Left: detail */}
        <div className="lg:col-span-2 space-y-6">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="font-bold text-slate-800">Informasi Service</h2>
              <StatusBadge status={tiket.status} />
            </div>
            <dl className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
              <Field label="Pelanggan" value={tiket.profiles?.nama_lengkap} />
              <Field label="Kontak" value={tiket.no_hp_kontak} />
              <Field label="Merk" value={tiket.merk_hp} />
              <Field label="Tipe" value={tiket.tipe_hp} />
              <div className="sm:col-span-2">
                <dt className="text-slate-400 font-semibold mb-1">Keluhan</dt>
                <dd className="text-slate-700">{tiket.keluhan || '-'}</dd>
              </div>
            </dl>
            {foto && (
              <div className="mt-4">
                <p className="text-slate-400 font-semibold text-sm mb-2">Foto Kerusakan</p>
                <img
                  src={foto}
                  alt="Foto kerusakan"
                  className="rounded-xl border border-slate-200 max-h-80 object-contain"
                />
              </div>
            )}
          </div>

          {tiket.status === 'selesai' && lap && (
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
              <div className="flex items-center justify-between mb-4">
                <h2 className="font-bold text-slate-800">Rincian Biaya</h2>
                <a
                  href={`/admin/cetak-nota/${tiket.id}`}
                  target="_blank"
                  rel="noreferrer"
                  className="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold hover:bg-slate-900"
                >
                  🧾 Cetak Nota
                </a>
              </div>
              <dl className="space-y-2 text-sm">
                <Row label="Harga Sparepart" value={formatRupiah(lap.harga_sparepart)} />
                <Row label="Harga Jasa" value={formatRupiah(lap.harga_jasa)} />
                <div className="border-t border-slate-200 pt-2 flex justify-between font-bold text-slate-800">
                  <span>Total Bayar</span>
                  <span className="text-blue-600">{formatRupiah(lap.total_bayar)}</span>
                </div>
              </dl>
            </div>
          )}
        </div>

        {/* Right: status control */}
        <div className="lg:col-span-1">
          <form
            onSubmit={handleSave}
            className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4 sticky top-8"
          >
            <h2 className="font-bold text-slate-800">Kontrol Status</h2>

            {pesan && (
              <div
                className={`text-sm rounded-lg px-3 py-2 ${
                  pesan.type === 'success'
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-rose-50 text-rose-700 border border-rose-200'
                }`}
              >
                {pesan.text}
              </div>
            )}

            <div>
              <label className="block text-sm font-semibold text-slate-600 mb-1">Status</label>
              <select
                value={status}
                onChange={(e) => setStatus(e.target.value)}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              >
                {STATUS_OPTIONS.map((s) => (
                  <option key={s} value={s}>
                    {s}
                  </option>
                ))}
              </select>
            </div>

            {status === 'selesai' && (
              <div className="space-y-3 border-t border-slate-200 pt-4">
                <div>
                  <label className="block text-sm font-semibold text-slate-600 mb-1">
                    Harga Sparepart
                  </label>
                  <input
                    type="number"
                    min="0"
                    value={hargaSparepart}
                    onChange={(e) => setHargaSparepart(e.target.value)}
                    className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-sm font-semibold text-slate-600 mb-1">
                    Harga Jasa
                  </label>
                  <input
                    type="number"
                    min="0"
                    value={hargaJasa}
                    onChange={(e) => setHargaJasa(e.target.value)}
                    className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  />
                </div>
                <div className="flex justify-between font-bold text-slate-800 bg-slate-50 rounded-lg px-3 py-2">
                  <span>Total</span>
                  <span className="text-blue-600">{formatRupiah(totalBayar)}</span>
                </div>
              </div>
            )}

            <button
              type="submit"
              disabled={saving}
              className="w-full rounded-lg bg-blue-600 text-white font-bold py-2.5 text-sm hover:bg-blue-700 disabled:opacity-60"
            >
              {saving ? 'Menyimpan...' : 'Simpan Perubahan'}
            </button>
          </form>
        </div>
      </div>
    </AdminLayout>
  )
}

function Field({ label, value }) {
  return (
    <div>
      <dt className="text-slate-400 font-semibold mb-1">{label}</dt>
      <dd className="text-slate-700">{value || '-'}</dd>
    </div>
  )
}

function Row({ label, value }) {
  return (
    <div className="flex justify-between text-slate-600">
      <span>{label}</span>
      <span className="font-semibold text-slate-800">{value}</span>
    </div>
  )
}
