import { createContext, useContext, useEffect, useState } from 'react'
import { supabase } from '../lib/supabase.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [session, setSession] = useState(null)
  const [profile, setProfile] = useState(null)
  const [loading, setLoading] = useState(true)

  // Load the profile row (role, nama_lengkap, etc.) for the logged-in user.
  async function loadProfile(userId) {
    if (!userId) {
      setProfile(null)
      return
    }
    const { data, error } = await supabase
      .from('profiles')
      .select('*')
      .eq('id', userId)
      .single()
    if (error) {
      console.error('Gagal memuat profil:', error.message)
      setProfile(null)
    } else {
      setProfile(data)
    }
  }

  useEffect(() => {
    let active = true

    // Initial determination: resolve session + profile, then release the gate.
    supabase.auth.getSession().then(async ({ data }) => {
      if (!active) return
      setSession(data.session)
      await loadProfile(data.session?.user?.id)
      setLoading(false)
    })

    const { data: sub } = supabase.auth.onAuthStateChange((event, newSession) => {
      // INITIAL_SESSION is already handled by getSession above.
      if (event === 'INITIAL_SESSION') return
      setSession(newSession)
      // Token refresh / user metadata update don't change the profile we hold,
      // so don't re-gate the whole app (avoids a "Memuat..." flicker).
      if (event === 'TOKEN_REFRESHED' || event === 'USER_UPDATED') return
      // SIGNED_IN / SIGNED_OUT: gate until the new profile (and role) is loaded
      // so ProtectedRoute never evaluates a stale/null role.
      setLoading(true)
      loadProfile(newSession?.user?.id).finally(() => {
        if (active) setLoading(false)
      })
    })

    return () => {
      active = false
      sub.subscription.unsubscribe()
    }
  }, [])

  async function signOut() {
    await supabase.auth.signOut()
    setProfile(null)
    setSession(null)
  }

  const value = {
    session,
    user: session?.user ?? null,
    profile,
    role: profile?.role ?? null,
    loading,
    refreshProfile: () => loadProfile(session?.user?.id),
    signOut,
  }

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used within AuthProvider')
  return ctx
}
