import { useEffect, useMemo, useState } from 'react'
import { Bar } from 'react-chartjs-2'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  BarElement,
  Tooltip,
  Legend,
} from 'chart.js'
import { supabase } from '../../lib/supabase.js'
import { formatRupiah, formatTanggal } from '../../lib/helpers.js'
import AdminLayout from '../../components/AdminLayout.jsx'

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip, Legend)

const BULAN_LABEL = [
  'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
  'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
]

// Build the gte/lte tanggal_transaksi range for the selected period.
function periodRange({ filter_tipe, hari, bulan, tahun }) {
  if (filter_tipe === 'hari') {
    return { gte: `${hari}T00:00:00`, lte: `${hari}T23:59:59` }
  }
  const lastDay = new Date(Number(tahun), Number(bulan), 0).getDate()
  return {
    gte: `${tahun}-${bulan}-01T00:00:00`,
    lte: `${tahun}-${bulan}-${String(lastDay).padStart(2, '0')}T23:59:59`,
  }
}

const SELECT =
  '*, tiket_service(merk_hp, tipe_hp, keluhan, profiles(nama_lengkap))'

export default function Laporan() {
  const today = new Date()
  const [filterTipe, setFilterTipe] = useState('bulan')
  const [hari, setHari] = useState(today.toISOString().slice(0, 10))
  const [bulan, setBulan] = useState(String(today.getMonth() + 1).padStart(2, '0'))
  const [tahun, setTahun] = useState(String(today.getFullYear()))

  const [rows, setRows] = useState([])
  const [yearRows, setYearRows] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true
    async function load() {
      setLoading(true)
      const { gte, lte } = periodRange({ filter_tipe: filterTipe, hari, bulan, tahun })
      const periodReq = supabase
        .from('laporan_keuangan')
        .select(SELECT)
        .gte('tanggal_transaksi', gte)
        .lte('tanggal_transaksi', lte)
        .order('tanggal_transaksi', { ascending: false })
      const yearReq = supabase
        .from('laporan_keuangan')
        .select('total_bayar, tanggal_transaksi')
        .gte('tanggal_transaksi', `${tahun}-01-01T00:00:00`)
        .lte('tanggal_transaksi', `${tahun}-12-31T23:59:59`)

      const [{ data: pData }, { data: yData }] = await Promise.all([periodReq, yearReq])
      if (!active) return
      setRows(pData || [])
      setYearRows(yData || [])
      setLoading(false)
    }
    load()
    return () => {
      active = false
    }
  }, [filterTipe, hari, bulan, tahun])

  const stats = useMemo(() => {
    return rows.reduce(
      (acc, r) => {
        acc.total_kotor += Number(r.total_bayar) || 0
        acc.total_jasa += Number(r.harga_jasa) || 0
        acc.total_sparepart += Number(r.harga_sparepart) || 0
        acc.count += 1
        return acc
      },
      { total_kotor: 0, total_jasa: 0, total_sparepart: 0, count: 0 },
    )
  }, [rows])

  const monthly = useMemo(() => {
    const arr = new Array(12).fill(0)
    yearRows.forEach((r) => {
      const m = new Date(r.tanggal_transaksi).getMonth()
      arr[m] += Number(r.total_bayar) || 0
    })
    return arr
  }, [yearRows])

  const cetakUrl = `/admin/cetak-laporan?filter_tipe=${filterTipe}&hari=${hari}&bulan=${bulan}&tahun=${tahun}`

  return (
    <AdminLayout>
      <div className="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-800">Laporan Keuangan</h1>
          <p className="text-sm text-slate-500 mt-1">Rekap pemasukan service per periode.</p>
        </div>
        <a
          href={cetakUrl}
          target="_blank"
          rel="noreferrer"
          className="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-bold hover:bg-slate-900"
        >
          🖨️ Cetak Dokumen
        </a>
      </div>

      {/* Filters */}
      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-4">
        <div>
          <label className="block text-xs font-semibold text-slate-500 mb-1">Tipe Filter</label>
          <select
            value={filterTipe}
            onChange={(e) => setFilterTipe(e.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="bulan">Per Bulan</option>
            <option value="hari">Per Hari</option>
          </select>
        </div>

        {filterTipe === 'hari' ? (
          <div>
            <label className="block text-xs font-semibold text-slate-500 mb-1">Tanggal</label>
            <input
              type="date"
              value={hari}
              onChange={(e) => setHari(e.target.value)}
              className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        ) : (
          <div>
            <label className="block text-xs font-semibold text-slate-500 mb-1">Bulan</label>
            <select
              value={bulan}
              onChange={(e) => setBulan(e.target.value)}
              className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              {BULAN_LABEL.map((b, i) => (
                <option key={b} value={String(i + 1).padStart(2, '0')}>
                  {b}
                </option>
              ))}
            </select>
          </div>
        )}

        <div>
          <label className="block text-xs font-semibold text-slate-500 mb-1">Tahun</label>
          <select
            value={tahun}
            onChange={(e) => setTahun(e.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="2025">2025</option>
            <option value="2026">2026</option>
          </select>
        </div>
      </div>

      {/* Stat cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <StatCard label="Total Uang Masuk" value={formatRupiah(stats.total_kotor)} accent="blue" sub={`${stats.count} transaksi`} />
        <StatCard label="Omset Jasa" value={formatRupiah(stats.total_jasa)} accent="emerald" />
        <StatCard label="Perputaran Sparepart" value={formatRupiah(stats.total_sparepart)} accent="indigo" />
      </div>

      {/* Bar chart */}
      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
        <h2 className="font-bold text-slate-800 mb-4">Grafik Pemasukan {tahun}</h2>
        <Bar
          data={{
            labels: BULAN_LABEL,
            datasets: [
              {
                label: 'Total Pemasukan',
                data: monthly,
                backgroundColor: '#2563eb',
                borderRadius: 6,
              },
            ],
          }}
          options={{
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } },
          }}
        />
      </div>

      {/* Detail table */}
      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-slate-50 text-slate-500 text-left">
              <tr>
                <th className="px-4 py-3 font-semibold">No</th>
                <th className="px-4 py-3 font-semibold">Tanggal</th>
                <th className="px-4 py-3 font-semibold">Pelanggan</th>
                <th className="px-4 py-3 font-semibold">Unit Device</th>
                <th className="px-4 py-3 font-semibold">Kerusakan</th>
                <th className="px-4 py-3 font-semibold text-right">Sparepart</th>
                <th className="px-4 py-3 font-semibold text-right">Jasa</th>
                <th className="px-4 py-3 font-semibold text-right">Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {loading ? (
                <tr>
                  <td colSpan={8} className="px-4 py-10 text-center text-slate-400">
                    Memuat data...
                  </td>
                </tr>
              ) : rows.length === 0 ? (
                <tr>
                  <td colSpan={8} className="px-4 py-10 text-center text-slate-400">
                    Tidak ada transaksi pada periode ini.
                  </td>
                </tr>
              ) : (
                rows.map((r, i) => (
                  <tr key={r.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3 text-slate-500">{i + 1}</td>
                    <td className="px-4 py-3 text-slate-500">{formatTanggal(r.tanggal_transaksi)}</td>
                    <td className="px-4 py-3 font-semibold text-slate-700">
                      {r.tiket_service?.profiles?.nama_lengkap || '-'}
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      {r.tiket_service ? `${r.tiket_service.merk_hp} ${r.tiket_service.tipe_hp}` : '-'}
                    </td>
                    <td className="px-4 py-3 text-slate-600 max-w-xs truncate">
                      {r.tiket_service?.keluhan || '-'}
                    </td>
                    <td className="px-4 py-3 text-right text-slate-600">{formatRupiah(r.harga_sparepart)}</td>
                    <td className="px-4 py-3 text-right text-slate-600">{formatRupiah(r.harga_jasa)}</td>
                    <td className="px-4 py-3 text-right font-bold text-slate-800">{formatRupiah(r.total_bayar)}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </AdminLayout>
  )
}

function StatCard({ label, value, accent, sub }) {
  const accents = {
    blue: 'text-blue-600',
    emerald: 'text-emerald-600',
    indigo: 'text-indigo-600',
  }
  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
      <p className="text-sm text-slate-500">{label}</p>
      <p className={`text-2xl font-bold mt-1 ${accents[accent] || 'text-slate-800'}`}>{value}</p>
      {sub && <p className="text-xs text-slate-400 mt-1">{sub}</p>}
    </div>
  )
}
