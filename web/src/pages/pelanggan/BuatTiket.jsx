import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import PelangganLayout from '../../components/PelangganLayout.jsx'
import { supabase } from '../../lib/supabase.js'
import { useAuth } from '../../context/AuthContext.jsx'

const ALLOWED_EXT = ['png', 'jpg', 'jpeg']

export default function BuatTiket() {
  const { user } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({
    merk_hp: '',
    tipe_hp: '',
    no_hp_kontak: '',
    imei: '',
    keluhan: '',
  })
  const [file, setFile] = useState(null)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState(false)

  function update(key, value) {
    setForm((f) => ({ ...f, [key]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')

    if (!file) {
      setError('Foto kerusakan wajib diunggah.')
      return
    }
    const ext = file.name.split('.').pop().toLowerCase()
    if (!ALLOWED_EXT.includes(ext)) {
      setError('Format foto harus PNG, JPG, atau JPEG.')
      return
    }

    setSaving(true)
    const filename = `${Date.now()}_${Math.floor(Math.random() * 900 + 100)}.${ext}`

    const { error: uploadError } = await supabase.storage
      .from('kerusakan')
      .upload(filename, file)
    if (uploadError) {
      setError('Gagal mengunggah foto: ' + uploadError.message)
      setSaving(false)
      return
    }

    const { error: insertError } = await supabase.from('tiket_service').insert({
      user_id: user.id,
      merk_hp: form.merk_hp,
      tipe_hp: form.tipe_hp,
      imei: form.imei,
      keluhan: form.keluhan,
      no_hp_kontak: form.no_hp_kontak,
      foto_kerusakan: filename,
      status: 'menunggu',
    })
    if (insertError) {
      setError('Gagal menyimpan tiket: ' + insertError.message)
      setSaving(false)
      return
    }

    setSuccess(true)
    setSaving(false)
    setTimeout(() => navigate('/pelanggan/dashboard'), 1200)
  }

  const inputCls =
    'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500'

  return (
    <PelangganLayout>
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-800">Ajukan Perbaikan</h1>
        <p className="text-sm text-slate-500">Isi data perangkat dan keluhan Anda.</p>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 p-6 max-w-2xl">
        {success && (
          <div className="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
            Tiket berhasil diajukan. Mengalihkan ke riwayat service...
          </div>
        )}
        {error && (
          <div className="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-semibold text-slate-700 mb-1">Merk HP</label>
              <input
                type="text"
                required
                value={form.merk_hp}
                onChange={(e) => update('merk_hp', e.target.value)}
                className={inputCls}
              />
            </div>
            <div>
              <label className="block text-sm font-semibold text-slate-700 mb-1">Tipe HP</label>
              <input
                type="text"
                required
                value={form.tipe_hp}
                onChange={(e) => update('tipe_hp', e.target.value)}
                className={inputCls}
              />
            </div>
          </div>

          <div>
            <label className="block text-sm font-semibold text-slate-700 mb-1">
              Nomor HP/WhatsApp Aktif
            </label>
            <input
              type="text"
              required
              value={form.no_hp_kontak}
              onChange={(e) => update('no_hp_kontak', e.target.value)}
              className={inputCls}
            />
          </div>

          <div>
            <label className="block text-sm font-semibold text-slate-700 mb-1">
              IMEI <span className="font-normal text-slate-400">(opsional)</span>
            </label>
            <input
              type="text"
              value={form.imei}
              onChange={(e) => update('imei', e.target.value)}
              className={inputCls}
            />
          </div>

          <div>
            <label className="block text-sm font-semibold text-slate-700 mb-1">Keluhan</label>
            <textarea
              required
              rows={4}
              value={form.keluhan}
              onChange={(e) => update('keluhan', e.target.value)}
              className={inputCls}
            />
          </div>

          <div>
            <label className="block text-sm font-semibold text-slate-700 mb-1">
              Foto Kerusakan
            </label>
            <input
              type="file"
              required
              accept=".png,.jpg,.jpeg,image/png,image/jpeg"
              onChange={(e) => setFile(e.target.files?.[0] ?? null)}
              className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
            />
          </div>

          <button
            type="submit"
            disabled={saving}
            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
          >
            {saving ? 'Mengirim...' : 'Ajukan Perbaikan'}
          </button>
        </form>
      </div>
    </PelangganLayout>
  )
}
