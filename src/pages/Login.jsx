import { useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
import { supabase } from '../lib/supabase.js'
import { useAuth } from '../context/AuthContext.jsx'
import { homeForRole } from '../lib/helpers.js'

export default function Login() {
  const { user, role, loading: authLoading } = useAuth()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [pesan, setPesan] = useState('')
  const [loading, setLoading] = useState(false)

  // Once auth context is settled and a user is present, route by role.
  // Reacting to context state (instead of navigating manually right after
  // sign-in) avoids the race where role/session aren't loaded yet.
  if (!authLoading && user) {
    return <Navigate to={homeForRole(role)} replace />
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setPesan('')
    setLoading(true)

    const { data, error } = await supabase.auth.signInWithPassword({ email, password })

    if (error) {
      setPesan('Email atau password salah.')
      setLoading(false)
      return
    }

    // Block deactivated accounts (mirrors the original status = 'aktif' check).
    const { data: profile } = await supabase
      .from('profiles')
      .select('status')
      .eq('id', data.user.id)
      .single()

    if (profile && profile.status !== 'aktif') {
      await supabase.auth.signOut()
      setPesan('Akun Anda dinonaktifkan.')
      setLoading(false)
      return
    }

    // No manual navigate: the auth listener loads the profile and the
    // reactive <Navigate> above sends the user to their role's home.
    setLoading(false)
  }

  return (
    <div className="bg-slate-100 flex items-center justify-center min-h-screen p-4">
      <div className="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border border-slate-200">
        <div className="text-center mb-6">
          <h1 className="text-3xl font-extrabold text-blue-600 tracking-tight">FixNow</h1>
          <p className="text-slate-500 text-sm mt-1">Silakan masuk ke akun Anda</p>
        </div>

        {pesan && (
          <div className="mb-4 p-3.5 rounded-xl text-sm font-medium bg-rose-50 text-rose-700 border border-rose-200">
            ⚠️ {pesan}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Alamat Email</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="admin@fixnow.com"
              className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="••••••••"
              className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
            />
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-semibold py-3 px-4 rounded-xl shadow-lg transition text-sm cursor-pointer"
          >
            {loading ? 'Memproses...' : 'Masuk Aplikasi'}
          </button>
        </form>

        <div className="mt-6 text-center text-sm text-slate-500">
          Belum punya akun?{' '}
          <Link to="/register" className="text-blue-600 hover:underline font-medium">
            Daftar sekarang
          </Link>
        </div>
      </div>
    </div>
  )
}
