import { useState } from 'react'
import { Link } from 'react-router-dom'
import { supabase } from '../lib/supabase.js'

export default function Register() {
  const [form, setForm] = useState({
    nama_lengkap: '',
    email: '',
    password: '',
    no_hp: '',
    alamat: '',
  })
  const [pesan, setPesan] = useState('')
  const [status, setStatus] = useState('')
  const [loading, setLoading] = useState(false)

  function update(field, value) {
    setForm((prev) => ({ ...prev, [field]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setPesan('')
    setLoading(true)

    // Profile row (nama_lengkap, no_hp, alamat, role=pelanggan) is created by a
    // database trigger reading this user metadata. See supabase/schema.sql.
    const { error } = await supabase.auth.signUp({
      email: form.email,
      password: form.password,
      options: {
        data: {
          nama_lengkap: form.nama_lengkap,
          no_hp: form.no_hp,
          alamat: form.alamat,
        },
      },
    })

    setLoading(false)

    if (error) {
      setStatus('gagal')
      setPesan(
        error.message.includes('registered')
          ? 'Email sudah terdaftar! Silakan gunakan email lain.'
          : 'Gagal mendaftar: ' + error.message,
      )
      return
    }

    setStatus('sukses')
    setPesan('Registrasi sukses! Silakan login dengan akun Anda.')
  }

  return (
    <div className="bg-slate-100 flex items-center justify-center min-h-screen p-4">
      <div className="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border border-slate-200">
        <div className="text-center mb-6">
          <h1 className="text-3xl font-extrabold text-blue-600 tracking-tight">FixNow</h1>
          <p className="text-slate-500 text-sm mt-1">Buat akun pelanggan baru Anda</p>
        </div>

        {pesan && (
          <div
            className={
              'mb-4 p-3.5 rounded-xl text-sm font-medium border ' +
              (status === 'sukses'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-rose-50 text-rose-700 border-rose-200')
            }
          >
            {status === 'sukses' ? '🟢' : '🔴'} {pesan}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <Field label="Nama Lengkap" value={form.nama_lengkap} onChange={(v) => update('nama_lengkap', v)} placeholder="Contoh: Muhammad Firman" />
          <Field label="Email" type="email" value={form.email} onChange={(v) => update('email', v)} placeholder="nama@gmail.com" />
          <Field label="Password" type="password" value={form.password} onChange={(v) => update('password', v)} placeholder="Minimal 6 karakter" />
          <Field label="Nomor HP" value={form.no_hp} onChange={(v) => update('no_hp', v)} placeholder="08123456xxx" />
          <div>
            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Alamat</label>
            <textarea
              rows="2"
              value={form.alamat}
              onChange={(e) => update('alamat', e.target.value)}
              placeholder="Alamat rumah lengkap Anda..."
              className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
            />
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-semibold py-3 px-4 rounded-xl shadow-lg transition text-sm cursor-pointer"
          >
            {loading ? 'Memproses...' : 'Daftar Akun'}
          </button>
        </form>

        <div className="mt-6 text-center text-sm text-slate-500">
          Sudah punya akun?{' '}
          <Link to="/login" className="text-blue-600 hover:underline font-medium">
            Login disini
          </Link>
        </div>
      </div>
    </div>
  )
}

function Field({ label, type = 'text', value, onChange, placeholder }) {
  return (
    <div>
      <label className="block text-xs font-bold uppercase text-slate-600 mb-1">{label}</label>
      <input
        type={type}
        required
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
      />
    </div>
  )
}
