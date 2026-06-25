import { createClient } from '@supabase/supabase-js'

const supabaseUrl = import.meta.env.VITE_SUPABASE_URL
const supabaseAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY

if (!supabaseUrl || !supabaseAnonKey) {
  // Fail loud during development so misconfiguration is obvious.
  console.error(
    'Missing Supabase env vars. Set VITE_SUPABASE_URL and VITE_SUPABASE_ANON_KEY in web/.env',
  )
}

export const supabase = createClient(supabaseUrl, supabaseAnonKey)

// Public URL helper for files stored in the "kerusakan" storage bucket.
export function fotoUrl(path) {
  if (!path) return null
  if (path.startsWith('http')) return path
  return supabase.storage.from('kerusakan').getPublicUrl(path).data.publicUrl
}
