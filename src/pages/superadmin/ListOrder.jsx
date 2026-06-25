import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import SuperadminLayout from '../../components/SuperadminLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'
import { supabase } from '../../lib/supabase.js'
import { formatTanggal } from '../../lib/helpers.js'

const FILTERS = {
  menunggu: { title: 'Antrian Menunggu', statuses: ['menunggu'] },
  proses: { title: 'Dalam Proses', statuses: ['diperbaiki', 'dicek', 'menunggu_persetujuan'] },
  selesai: { title: 'Service Selesai', statuses: ['selesai'] },
  ditolak: { title: 'Service Ditolak', statuses: ['ditolak', 'diambil'] },
}

function truncate(text, n = 60) {
  if (!text) return '-'
  return text.length > n ? text.slice(0, n) + '…' : text
}

export default function ListOrder() {
  const [searchParams] = useSearchParams()
  const statusKey = FILTERS[searchParams.get('status')] ? searchParams.get('status') : 'menunggu'
  const filter = FILTERS[statusKey]

  const [rows, setRows] = useState([])
  const [loading, setLoading] = useState(true)
  const [alert, setAlert] = useState(null)
  const [busy, setBusy] = useState(false)

  async function load() {
    setLoading(true)
    const { data, error } = await supabase
      .from('tiket_service')
      .select('*, profiles(nama_lengkap, no_hp)')
      .in('status', filter.statuses)
      .order('created_at', { ascending: false })
    if (error) setAlert({ type: 'err', msg: 'Gagal memuat data: ' + error.message })
    else setRows(data ?? [])
    setLoading(false)
  }

  useEffect(() => {
    load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [statusKey])

  async function hapus(row) {
    if (
      !confirm(
        `Hapus tiket "${row.merk_hp} ${row.tipe_hp}"? Data laporan & chat terkait ikut terhapus.`,
      )
    )
      return
    setBusy(true)
    setAlert(null)
    const { error } = await supabase.from('tiket_service').delete().eq('id', row.id)
    setBusy(false)
    if (error) {
      setAlert({ type: 'err', msg: 'Gagal menghapus: ' + error.message })
      return
    }
    setAlert({ type: 'ok', msg: 'Tiket berhasil dihapus.' })
    load()
  }

  return (
    <SuperadminLayout>
      <div className="mb-6">
        <h1 className="text-2xl font-black text-slate-800">{filter.title}</h1>
        <p className="text-sm text-slate-500">Kontrol penuh seluruh tiket servis.</p>
      </div>

      {alert && (
        <div
          className={`mb-4 px-4 py-3 rounded-xl text-sm font-medium border ${
            alert.type === 'ok'
              ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
              : 'bg-rose-50 text-rose-700 border-rose-200'
          }`}
        >
          {alert.msg}
        </div>
      )}

      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-slate-50 text-slate-500 text-left text-xs uppercase tracking-wider">
              <th className="px-4 py-3 font-bold">Pelanggan</th>
              <th className="px-4 py-3 font-bold">No HP</th>
              <th className="px-4 py-3 font-bold">Perangkat</th>
              <th className="px-4 py-3 font-bold">Keluhan</th>
              <th className="px-4 py-3 font-bold">Tanggal</th>
              <th className="px-4 py-3 font-bold">Status</th>
              <th className="px-4 py-3 font-bold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-400">
                  Memuat...
                </td>
              </tr>
            ) : rows.length === 0 ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-400">
                  Tidak ada tiket pada kategori ini.
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr key={row.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-semibold text-slate-800">
                    {row.profiles?.nama_lengkap || '-'}
                  </td>
                  <td className="px-4 py-3 text-slate-600">{row.no_hp_kontak || '-'}</td>
                  <td className="px-4 py-3 text-slate-600">
                    {row.merk_hp} - {row.tipe_hp}
                  </td>
                  <td className="px-4 py-3 text-slate-600">{truncate(row.keluhan)}</td>
                  <td className="px-4 py-3 text-slate-600">{formatTanggal(row.created_at, true)}</td>
                  <td className="px-4 py-3">
                    <StatusBadge status={row.status} />
                  </td>
                  <td className="px-4 py-3">
                    <div className="flex items-center justify-end gap-2">
                      <Link
                        to={`/superadmin/tiket/${row.id}`}
                        className="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 transition"
                      >
                        Detail
                      </Link>
                      <button
                        onClick={() => hapus(row)}
                        disabled={busy}
                        className="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition disabled:opacity-50"
                      >
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </SuperadminLayout>
  )
}
