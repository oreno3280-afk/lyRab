import { useEffect, useRef, useState } from 'react'
import { useParams } from 'react-router-dom'
import html2canvas from 'html2canvas'
import { supabase } from '../../lib/supabase.js'
import { formatRupiah, formatTanggal } from '../../lib/helpers.js'

export default function CetakNota() {
  const { id } = useParams()
  const [tiket, setTiket] = useState(null)
  const [loading, setLoading] = useState(true)
  const downloaded = useRef(false)

  useEffect(() => {
    let active = true
    async function load() {
      const { data } = await supabase
        .from('tiket_service')
        .select('*, profiles(nama_lengkap, no_hp), laporan_keuangan(harga_sparepart, harga_jasa, total_bayar, tanggal_transaksi)')
        .eq('id', id)
        .single()
      if (!active) return
      setTiket(data || null)
      setLoading(false)
    }
    load()
    return () => {
      active = false
    }
  }, [id])

  async function downloadJpg() {
    const el = document.getElementById('nota-box')
    if (!el) return
    const canvas = await html2canvas(el, { scale: 3, backgroundColor: '#fff' })
    const link = document.createElement('a')
    link.download = `nota-FN-${id}.jpg`
    link.href = canvas.toDataURL('image/jpeg', 0.95)
    link.click()
  }

  // Auto-download shortly after the nota renders, like the original.
  useEffect(() => {
    if (loading || !tiket || downloaded.current) return
    downloaded.current = true
    const t = setTimeout(() => {
      downloadJpg()
    }, 600)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [loading, tiket])

  if (loading) {
    return <div style={{ padding: 32, fontFamily: 'Arial, sans-serif' }}>Memuat nota...</div>
  }
  if (!tiket) {
    return <div style={{ padding: 32, fontFamily: 'Arial, sans-serif' }}>Nota tidak ditemukan.</div>
  }

  const lap = Array.isArray(tiket.laporan_keuangan)
    ? tiket.laporan_keuangan[0]
    : tiket.laporan_keuangan

  return (
    <div style={{ background: '#f1f5f9', minHeight: '100vh', padding: 24, fontFamily: 'Arial, sans-serif' }}>
      <div style={{ maxWidth: 380, margin: '0 auto' }}>
        <div
          id="nota-box"
          style={{
            background: '#fff',
            borderRadius: 16,
            padding: 24,
            boxShadow: '0 1px 3px rgba(0,0,0,0.1)',
            color: '#0f172a',
          }}
        >
          <div style={{ textAlign: 'center', borderBottom: '2px dashed #cbd5e1', paddingBottom: 12, marginBottom: 12 }}>
            <h1 style={{ margin: 0, fontSize: 20, fontWeight: 800 }}>FIXNOW</h1>
            <p style={{ margin: '2px 0 0', fontSize: 11, color: '#64748b' }}>Gadget Repair Center</p>
            <p style={{ margin: '8px 0 0', fontSize: 13, fontWeight: 700 }}>NOTA #FN-{tiket.id}</p>
            <p style={{ margin: '2px 0 0', fontSize: 11, color: '#64748b' }}>
              {formatTanggal(lap?.tanggal_transaksi || tiket.tanggal_selesai || tiket.created_at, true)}
            </p>
          </div>

          <InfoRow label="Pelanggan" value={tiket.profiles?.nama_lengkap || '-'} />
          <InfoRow label="Kontak" value={tiket.no_hp_kontak || tiket.profiles?.no_hp || '-'} />
          <InfoRow label="Device" value={`${tiket.merk_hp} ${tiket.tipe_hp}`} />
          <InfoRow label="Keluhan" value={tiket.keluhan || '-'} />

          <div style={{ borderTop: '2px dashed #cbd5e1', margin: '12px 0', paddingTop: 12 }}>
            <BiayaRow label="Sparepart" value={formatRupiah(lap?.harga_sparepart)} />
            <BiayaRow label="Jasa" value={formatRupiah(lap?.harga_jasa)} />
            <div style={{ display: 'flex', justifyContent: 'space-between', marginTop: 8, paddingTop: 8, borderTop: '1px solid #e2e8f0', fontWeight: 800, fontSize: 16 }}>
              <span>TOTAL</span>
              <span style={{ color: '#2563eb' }}>{formatRupiah(lap?.total_bayar)}</span>
            </div>
          </div>

          <p style={{ textAlign: 'center', fontSize: 11, color: '#64748b', marginTop: 16, marginBottom: 0 }}>
            Terima kasih atas kepercayaan Anda 🙏
          </p>
        </div>

        {/* Action buttons (hidden when printing) */}
        <div className="no-print" style={{ display: 'flex', gap: 8, marginTop: 16 }}>
          <button onClick={downloadJpg} style={btnStyle('#2563eb')}>Download JPG</button>
          <button onClick={() => window.print()} style={btnStyle('#475569')}>Cetak</button>
          <button onClick={() => window.close()} style={btnStyle('#94a3b8')}>Tutup</button>
        </div>
      </div>

      <style>{`@media print { .no-print { display: none !important; } body { background: #fff; } }`}</style>
    </div>
  )
}

function btnStyle(bg) {
  return {
    flex: 1,
    background: bg,
    color: '#fff',
    border: 'none',
    borderRadius: 10,
    padding: '10px 0',
    fontWeight: 700,
    fontSize: 13,
    cursor: 'pointer',
  }
}

function InfoRow({ label, value }) {
  return (
    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 12, padding: '3px 0' }}>
      <span style={{ color: '#64748b' }}>{label}</span>
      <span style={{ fontWeight: 600, textAlign: 'right', maxWidth: '60%' }}>{value}</span>
    </div>
  )
}

function BiayaRow({ label, value }) {
  return (
    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, padding: '3px 0' }}>
      <span style={{ color: '#475569' }}>{label}</span>
      <span style={{ fontWeight: 600 }}>{value}</span>
    </div>
  )
}
