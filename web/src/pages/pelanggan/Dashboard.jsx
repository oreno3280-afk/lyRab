import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import PelangganLayout from '../../components/PelangganLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'
import { supabase } from '../../lib/supabase.js'
import { useAuth } from '../../context/AuthContext.jsx'
import { formatTanggal } from '../../lib/helpers.js'

export default function Dashboard() {
  const { user } = useAuth()
  const [tickets, setTickets] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!user) return
    let active = true
    setLoading(true)
    supabase
      .from('tiket_service')
      .select('*')
      .eq('user_id', user.id)
      .order('created_at', { ascending: false })
      .then(({ data }) => {
        if (!active) return
        setTickets(data ?? [])
        setLoading(false)
      })
    return () => {
      active = false
    }
  }, [user])

  return (
    <PelangganLayout>
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-800">Status Perbaikan Gadget</h1>
        <p className="text-sm text-slate-500">Pantau riwayat dan status perbaikan HP Anda.</p>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-slate-50 text-left text-slate-500">
              <th className="px-4 py-3 font-semibold">Perangkat</th>
              <th className="px-4 py-3 font-semibold">Keluhan</th>
              <th className="px-4 py-3 font-semibold">Tanggal Masuk</th>
              <th className="px-4 py-3 font-semibold">Status</th>
              <th className="px-4 py-3 font-semibold">Konsultasi</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                  Memuat...
                </td>
              </tr>
            ) : tickets.length === 0 ? (
              <tr>
                <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                  Anda belum pernah mengajukan perbaikan service HP.
                </td>
              </tr>
            ) : (
              tickets.map((t) => (
                <tr key={t.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3">
                    <div className="font-bold text-slate-800">{t.merk_hp}</div>
                    <div className="text-xs text-slate-500">{t.tipe_hp}</div>
                  </td>
                  <td className="px-4 py-3 text-slate-600 max-w-xs truncate">{t.keluhan}</td>
                  <td className="px-4 py-3 text-slate-600">{formatTanggal(t.created_at)}</td>
                  <td className="px-4 py-3">
                    <StatusBadge status={t.status} />
                  </td>
                  <td className="px-4 py-3">
                    <Link
                      to={`/pelanggan/chat/${t.id}`}
                      className="text-blue-600 font-semibold hover:underline"
                    >
                      💬 Hubungi Admin
                    </Link>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </PelangganLayout>
  )
}
