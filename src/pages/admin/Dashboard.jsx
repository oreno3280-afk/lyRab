import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { supabase } from '../../lib/supabase.js'
import { formatTanggal } from '../../lib/helpers.js'
import AdminLayout from '../../components/AdminLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'

// Maps the UI filter (?status=...) to the DB status + panel title.
const FILTER_MAP = {
  menunggu: { db: 'menunggu', title: 'Panel Antrian Menunggu Konfirmasi' },
  proses: { db: 'diperbaiki', title: 'Panel Gadget Dalam Proses Pengerjaan' },
  selesai: { db: 'selesai', title: 'Panel Riwayat Service Selesai' },
  ditolak: { db: 'ditolak', title: 'Panel Daftar Service Ditolak' },
}

export default function Dashboard() {
  const [params] = useSearchParams()
  const statusFilter = params.get('status') || 'menunggu'
  const { db: dbStatus, title } = FILTER_MAP[statusFilter] || FILTER_MAP.menunggu

  const [tikets, setTikets] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true
    async function load() {
      setLoading(true)
      const { data, error } = await supabase
        .from('tiket_service')
        .select('*, profiles(nama_lengkap, no_hp)')
        .eq('status', dbStatus)
        .order('created_at', { ascending: false })
      if (!active) return
      if (error) console.error('Gagal memuat tiket:', error.message)
      setTikets(data || [])
      setLoading(false)
    }
    load()
    return () => {
      active = false
    }
  }, [dbStatus])

  return (
    <AdminLayout>
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-800">{title}</h1>
        <p className="text-sm text-slate-500 mt-1">
          Kelola tiket service pelanggan sesuai statusnya.
        </p>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-slate-50 text-slate-500 text-left">
              <tr>
                <th className="px-4 py-3 font-semibold">Pelanggan</th>
                <th className="px-4 py-3 font-semibold">Hubungi</th>
                <th className="px-4 py-3 font-semibold">Gadget</th>
                <th className="px-4 py-3 font-semibold">Keluhan</th>
                <th className="px-4 py-3 font-semibold">Tanggal Masuk</th>
                <th className="px-4 py-3 font-semibold">Status</th>
                <th className="px-4 py-3 font-semibold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {loading ? (
                <tr>
                  <td colSpan={7} className="px-4 py-10 text-center text-slate-400">
                    Memuat data...
                  </td>
                </tr>
              ) : tikets.length === 0 ? (
                <tr>
                  <td colSpan={7} className="px-4 py-10 text-center text-slate-400">
                    Tidak ada tiket pada panel ini.
                  </td>
                </tr>
              ) : (
                tikets.map((t) => {
                  const digits = (t.no_hp_kontak || '').replace(/\D/g, '')
                  return (
                    <tr key={t.id} className="hover:bg-slate-50">
                      <td className="px-4 py-3 font-semibold text-slate-700">
                        {t.profiles?.nama_lengkap || '-'}
                      </td>
                      <td className="px-4 py-3">
                        {digits ? (
                          <a
                            href={`https://wa.me/${digits}`}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold"
                          >
                            <i className="fa-brands fa-whatsapp" /> {t.no_hp_kontak}
                          </a>
                        ) : (
                          <span className="text-xs text-slate-400">No kontak kosong</span>
                        )}
                      </td>
                      <td className="px-4 py-3">
                        <span className="font-bold text-blue-600">{t.merk_hp}</span>{' '}
                        <span className="text-slate-500">{t.tipe_hp}</span>
                      </td>
                      <td className="px-4 py-3 text-slate-600 max-w-xs truncate">{t.keluhan}</td>
                      <td className="px-4 py-3 text-slate-500">
                        {formatTanggal(t.created_at, true)}
                      </td>
                      <td className="px-4 py-3">
                        <StatusBadge status={t.status} />
                      </td>
                      <td className="px-4 py-3">
                        <div className="flex justify-end gap-2">
                          <Link
                            to={`/admin/tiket/${t.id}`}
                            className="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold hover:bg-blue-700"
                          >
                            ⚙️ Proses
                          </Link>
                          <Link
                            to={`/admin/chat/${t.id}`}
                            className="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200"
                          >
                            💬 Chat
                          </Link>
                        </div>
                      </td>
                    </tr>
                  )
                })
              )}
            </tbody>
          </table>
        </div>
      </div>
    </AdminLayout>
  )
}
