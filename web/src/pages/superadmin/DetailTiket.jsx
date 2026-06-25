import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import SuperadminLayout from '../../components/SuperadminLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'
import { supabase, fotoUrl } from '../../lib/supabase.js'

function InfoRow({ label, value }) {
  return (
    <div className="flex justify-between gap-4 py-2 border-b border-slate-100 last:border-0">
      <span className="text-xs font-semibold text-slate-500">{label}</span>
      <span className="text-sm font-medium text-slate-800 text-right">{value || '-'}</span>
    </div>
  )
}

export default function DetailTiket() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [tiket, setTiket] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    let active = true
    async function load() {
      setLoading(true)
      const { data, error } = await supabase
        .from('tiket_service')
        .select('*, profiles(nama_lengkap, email, no_hp)')
        .eq('id', id)
        .single()
      if (!active) return
      if (error) setError('Tiket tidak ditemukan: ' + error.message)
      else setTiket(data)
      setLoading(false)
    }
    load()
    return () => {
      active = false
    }
  }, [id])

  async function hapus() {
    if (!confirm('Hapus tiket ini? Data laporan & chat terkait ikut terhapus.')) return
    setBusy(true)
    const { error } = await supabase.from('tiket_service').delete().eq('id', id)
    if (error) {
      setBusy(false)
      setError('Gagal menghapus: ' + error.message)
      return
    }
    navigate('/superadmin/list-order')
  }

  const foto = tiket ? fotoUrl(tiket.foto_kerusakan) : null

  return (
    <SuperadminLayout>
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-2xl font-black text-slate-800">Detail Tiket Servis</h1>
          <p className="text-sm text-slate-500">Informasi lengkap tiket #{id}.</p>
        </div>
        <div className="flex items-center gap-2">
          <Link
            to="/superadmin/list-order"
            className="px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
          >
            ← Kembali
          </Link>
          {tiket && (
            <button
              onClick={hapus}
              disabled={busy}
              className="px-4 py-2 rounded-xl text-sm font-semibold bg-rose-600 text-white hover:bg-rose-700 transition disabled:opacity-50"
            >
              {busy ? 'Menghapus...' : 'Hapus Tiket'}
            </button>
          )}
        </div>
      </div>

      {error && (
        <div className="mb-4 px-4 py-3 rounded-xl text-sm font-medium border bg-rose-50 text-rose-700 border-rose-200">
          {error}
        </div>
      )}

      {loading ? (
        <p className="text-slate-400 text-sm">Memuat...</p>
      ) : tiket ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 className="text-sm font-bold text-slate-600 uppercase tracking-wider mb-3">
              Data Pelanggan
            </h2>
            <InfoRow label="Nama" value={tiket.profiles?.nama_lengkap} />
            <InfoRow label="Email" value={tiket.profiles?.email} />
            <InfoRow label="No HP" value={tiket.profiles?.no_hp} />
          </div>

          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 className="text-sm font-bold text-slate-600 uppercase tracking-wider mb-3">
              Data Perangkat
            </h2>
            <InfoRow label="Merk" value={tiket.merk_hp} />
            <InfoRow label="Tipe" value={tiket.tipe_hp} />
            <InfoRow label="IMEI" value={tiket.imei} />
            <div className="flex justify-between items-center gap-4 py-2">
              <span className="text-xs font-semibold text-slate-500">Status</span>
              <StatusBadge status={tiket.status} />
            </div>
          </div>

          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 lg:col-span-2">
            <h2 className="text-sm font-bold text-slate-600 uppercase tracking-wider mb-3">
              Keluhan
            </h2>
            <p className="text-sm text-slate-700 whitespace-pre-wrap">{tiket.keluhan || '-'}</p>
          </div>

          {foto && (
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 lg:col-span-2">
              <h2 className="text-sm font-bold text-slate-600 uppercase tracking-wider mb-3">
                Foto Kerusakan
              </h2>
              <img
                src={foto}
                alt="Foto kerusakan perangkat"
                className="max-h-96 rounded-xl border border-slate-200"
              />
            </div>
          )}
        </div>
      ) : null}
    </SuperadminLayout>
  )
}
