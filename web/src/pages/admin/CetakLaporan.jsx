import { useEffect, useMemo, useRef, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { supabase } from '../../lib/supabase.js'
import { formatRupiah, formatTanggal } from '../../lib/helpers.js'

const BULAN_LABEL = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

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

function periodLabel({ filter_tipe, hari, bulan, tahun }) {
  if (filter_tipe === 'hari') return formatTanggal(hari)
  return `${BULAN_LABEL[Number(bulan) - 1] || ''} ${tahun}`
}

export default function CetakLaporan() {
  const [params] = useSearchParams()
  const filter = {
    filter_tipe: params.get('filter_tipe') || 'bulan',
    hari: params.get('hari') || new Date().toISOString().slice(0, 10),
    bulan: params.get('bulan') || String(new Date().getMonth() + 1).padStart(2, '0'),
    tahun: params.get('tahun') || String(new Date().getFullYear()),
  }

  const [rows, setRows] = useState([])
  const [loading, setLoading] = useState(true)
  const printed = useRef(false)

  useEffect(() => {
    let active = true
    async function load() {
      const { gte, lte } = periodRange(filter)
      const { data } = await supabase
        .from('laporan_keuangan')
        .select('*, tiket_service(merk_hp, tipe_hp, keluhan, profiles(nama_lengkap))')
        .gte('tanggal_transaksi', gte)
        .lte('tanggal_transaksi', lte)
        .order('tanggal_transaksi', { ascending: true })
      if (!active) return
      setRows(data || [])
      setLoading(false)
    }
    load()
    return () => {
      active = false
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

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

  // Print once after the data has finished loading.
  useEffect(() => {
    if (!loading && !printed.current) {
      printed.current = true
      window.print()
    }
  }, [loading])

  return (
    <div style={{ background: '#fff', minHeight: '100vh', padding: '32px', color: '#0f172a' }}>
      <div style={{ maxWidth: 800, margin: '0 auto', fontFamily: 'Arial, sans-serif' }}>
        <div style={{ textAlign: 'center', borderBottom: '3px solid #2563eb', paddingBottom: 12, marginBottom: 20 }}>
          <h1 style={{ margin: 0, fontSize: 22, fontWeight: 700 }}>FIXNOW GADGET REPAIR CENTER</h1>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: '#475569' }}>Laporan Keuangan Service</p>
          <p style={{ margin: '4px 0 0', fontSize: 13, fontWeight: 700 }}>
            Periode: {periodLabel(filter)}
          </p>
        </div>

        {/* Summary */}
        <div style={{ display: 'flex', gap: 12, marginBottom: 20 }}>
          <SummaryBox label="Total Uang Masuk" value={formatRupiah(stats.total_kotor)} />
          <SummaryBox label="Omset Jasa" value={formatRupiah(stats.total_jasa)} />
          <SummaryBox label="Sparepart" value={formatRupiah(stats.total_sparepart)} />
        </div>

        {/* Table */}
        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 12 }}>
          <thead>
            <tr style={{ background: '#f1f5f9' }}>
              <Th>No</Th>
              <Th>Tanggal</Th>
              <Th>Pelanggan</Th>
              <Th>Unit Device</Th>
              <Th>Kerusakan</Th>
              <Th align="right">Sparepart</Th>
              <Th align="right">Jasa</Th>
              <Th align="right">Total</Th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr><Td colSpan={8} center>Memuat data...</Td></tr>
            ) : rows.length === 0 ? (
              <tr><Td colSpan={8} center>Tidak ada transaksi pada periode ini.</Td></tr>
            ) : (
              rows.map((r, i) => (
                <tr key={r.id}>
                  <Td>{i + 1}</Td>
                  <Td>{formatTanggal(r.tanggal_transaksi)}</Td>
                  <Td>{r.tiket_service?.profiles?.nama_lengkap || '-'}</Td>
                  <Td>{r.tiket_service ? `${r.tiket_service.merk_hp} ${r.tiket_service.tipe_hp}` : '-'}</Td>
                  <Td>{r.tiket_service?.keluhan || '-'}</Td>
                  <Td align="right">{formatRupiah(r.harga_sparepart)}</Td>
                  <Td align="right">{formatRupiah(r.harga_jasa)}</Td>
                  <Td align="right">{formatRupiah(r.total_bayar)}</Td>
                </tr>
              ))
            )}
          </tbody>
          {rows.length > 0 && (
            <tfoot>
              <tr style={{ background: '#f1f5f9', fontWeight: 700 }}>
                <Td colSpan={5} align="right">TOTAL</Td>
                <Td align="right">{formatRupiah(stats.total_sparepart)}</Td>
                <Td align="right">{formatRupiah(stats.total_jasa)}</Td>
                <Td align="right">{formatRupiah(stats.total_kotor)}</Td>
              </tr>
            </tfoot>
          )}
        </table>

        {/* Signature */}
        <div style={{ marginTop: 48, textAlign: 'right', fontSize: 13 }}>
          <p style={{ margin: 0 }}>Hormat kami,</p>
          <div style={{ height: 56 }} />
          <p style={{ margin: 0, fontWeight: 700, borderTop: '1px solid #0f172a', display: 'inline-block', paddingTop: 4 }}>
            Admin FixNow
          </p>
        </div>
      </div>
    </div>
  )
}

function SummaryBox({ label, value }) {
  return (
    <div style={{ flex: 1, border: '1px solid #e2e8f0', borderRadius: 10, padding: 12 }}>
      <p style={{ margin: 0, fontSize: 11, color: '#64748b' }}>{label}</p>
      <p style={{ margin: '4px 0 0', fontSize: 16, fontWeight: 700, color: '#2563eb' }}>{value}</p>
    </div>
  )
}

function Th({ children, align }) {
  return (
    <th style={{ border: '1px solid #e2e8f0', padding: '6px 8px', textAlign: align || 'left' }}>
      {children}
    </th>
  )
}

function Td({ children, align, center, colSpan }) {
  return (
    <td
      colSpan={colSpan}
      style={{
        border: '1px solid #e2e8f0',
        padding: '6px 8px',
        textAlign: center ? 'center' : align || 'left',
      }}
    >
      {children}
    </td>
  )
}
