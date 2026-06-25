import { useEffect, useState } from 'react'
import SuperadminLayout from '../../components/SuperadminLayout.jsx'
import { supabase } from '../../lib/supabase.js'
import { Bar } from 'react-chartjs-2'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  BarElement,
  Tooltip,
  Legend,
} from 'chart.js'

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip, Legend)

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des']

function StatCard({ icon, label, value, accent }) {
  return (
    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div className="flex items-center gap-3">
        <span className={`w-11 h-11 flex items-center justify-center rounded-xl text-lg ${accent}`}>
          {icon}
        </span>
        <div>
          <p className="text-xs font-semibold text-slate-500">{label}</p>
          <p className="text-2xl font-black text-slate-800">{value}</p>
        </div>
      </div>
    </div>
  )
}

async function countTiket(filter) {
  let q = supabase.from('tiket_service').select('*', { count: 'exact', head: true })
  if (filter) q = filter(q)
  const { count } = await q
  return count ?? 0
}

export default function Dashboard() {
  const [stats, setStats] = useState({
    pelanggan: 0,
    transaksi: 0,
    menunggu: 0,
    proses: 0,
    selesai: 0,
    ditolak: 0,
  })
  const [chart, setChart] = useState({ pendapatan: Array(12).fill(0), modal: Array(12).fill(0) })
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true

    async function load() {
      const now = new Date()
      const startOfDay = new Date(now.getFullYear(), now.getMonth(), now.getDate()).toISOString()
      const startOfNextDay = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate() + 1,
      ).toISOString()
      const startOfYear = new Date(now.getFullYear(), 0, 1).toISOString()
      const startOfNextYear = new Date(now.getFullYear() + 1, 0, 1).toISOString()

      const today = (q) => q.gte('created_at', startOfDay).lt('created_at', startOfNextDay)

      const [pelangganRes, transaksi, menunggu, proses, selesai, ditolak, laporan] =
        await Promise.all([
          supabase
            .from('profiles')
            .select('*', { count: 'exact', head: true })
            .eq('role', 'pelanggan'),
          countTiket(),
          countTiket((q) => today(q).eq('status', 'menunggu')),
          countTiket((q) => today(q).in('status', ['diperbaiki', 'dicek', 'menunggu_persetujuan'])),
          countTiket((q) => today(q).eq('status', 'selesai')),
          countTiket((q) => q.in('status', ['ditolak', 'diambil'])),
          supabase
            .from('laporan_keuangan')
            .select('total_bayar, harga_sparepart, tanggal_transaksi')
            .gte('tanggal_transaksi', startOfYear)
            .lt('tanggal_transaksi', startOfNextYear),
        ])

      if (!active) return

      const pendapatan = Array(12).fill(0)
      const modal = Array(12).fill(0)
      for (const row of laporan.data ?? []) {
        const m = new Date(row.tanggal_transaksi).getMonth()
        pendapatan[m] += Number(row.total_bayar) || 0
        modal[m] += Number(row.harga_sparepart) || 0
      }

      setStats({
        pelanggan: pelangganRes.count ?? 0,
        transaksi,
        menunggu,
        proses,
        selesai,
        ditolak,
      })
      setChart({ pendapatan, modal })
      setLoading(false)
    }

    load()
    return () => {
      active = false
    }
  }, [])

  const data = {
    labels: BULAN,
    datasets: [
      { label: 'Pendapatan', data: chart.pendapatan, backgroundColor: '#2563eb', borderRadius: 6 },
      {
        label: 'Pengeluaran Modal',
        data: chart.modal,
        backgroundColor: '#f43f5e',
        borderRadius: 6,
      },
    ],
  }

  const options = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'top' } },
    scales: {
      y: {
        beginAtZero: true,
        ticks: { callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID') },
      },
    },
  }

  return (
    <SuperadminLayout>
      <div className="mb-6">
        <h1 className="text-2xl font-black text-slate-800">Ringkasan Bisnis</h1>
        <p className="text-sm text-slate-500">Pantau performa servis dan keuangan FixNow.</p>
      </div>

      {loading ? (
        <p className="text-slate-400 text-sm">Memuat data...</p>
      ) : (
        <>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <StatCard
              icon="👥"
              label="Total Pelanggan"
              value={stats.pelanggan}
              accent="bg-blue-50 text-blue-600"
            />
            <StatCard
              icon="🧾"
              label="Total Transaksi Tiket"
              value={stats.transaksi}
              accent="bg-indigo-50 text-indigo-600"
            />
          </div>

          <h2 className="text-sm font-bold text-slate-600 uppercase tracking-wider mb-3">
            Aktivitas Monitor Pesanan
          </h2>
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <StatCard
              icon="⏳"
              label="Antrian Menunggu (Hari Ini)"
              value={stats.menunggu}
              accent="bg-amber-50 text-amber-600"
            />
            <StatCard
              icon="🛠️"
              label="Dalam Proses (Hari Ini)"
              value={stats.proses}
              accent="bg-indigo-50 text-indigo-600"
            />
            <StatCard
              icon="✅"
              label="Selesai (Hari Ini)"
              value={stats.selesai}
              accent="bg-emerald-50 text-emerald-600"
            />
            <StatCard
              icon="❌"
              label="Ditolak / Diambil"
              value={stats.ditolak}
              accent="bg-rose-50 text-rose-600"
            />
          </div>

          <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-base font-bold text-slate-800">
                Grafik Keuangan {new Date().getFullYear()}
              </h2>
              <p className="text-xs text-slate-500">
                Pendapatan vs Pengeluaran Modal per bulan
              </p>
            </div>
            <div className="h-80">
              <Bar data={data} options={options} />
            </div>
          </div>
        </>
      )}
    </SuperadminLayout>
  )
}
