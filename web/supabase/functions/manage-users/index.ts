// Supabase Edge Function: manage-users
// Lets a super_admin create or delete staff (admin / super_admin) accounts.
// Uses the service-role key, which MUST stay server-side (never in the frontend).
//
// Deploy:  supabase functions deploy manage-users
// Secrets needed (auto-available in Edge runtime):
//   SUPABASE_URL, SUPABASE_SERVICE_ROLE_KEY, SUPABASE_ANON_KEY

import { createClient } from 'https://esm.sh/@supabase/supabase-js@2'

const cors = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Headers': 'authorization, x-client-info, apikey, content-type',
  'Access-Control-Allow-Methods': 'POST, OPTIONS',
}

Deno.serve(async (req) => {
  if (req.method === 'OPTIONS') return new Response('ok', { headers: cors })

  try {
    const url = Deno.env.get('SUPABASE_URL')!
    const serviceKey = Deno.env.get('SUPABASE_SERVICE_ROLE_KEY')!
    const anonKey = Deno.env.get('SUPABASE_ANON_KEY')!

    // Verify the caller is an authenticated super_admin.
    const authHeader = req.headers.get('Authorization') ?? ''
    const callerClient = createClient(url, anonKey, {
      global: { headers: { Authorization: authHeader } },
    })
    const { data: userData } = await callerClient.auth.getUser()
    if (!userData?.user) return json({ error: 'Unauthorized' }, 401)

    const { data: prof } = await callerClient
      .from('profiles')
      .select('role')
      .eq('id', userData.user.id)
      .single()
    if (prof?.role !== 'super_admin') return json({ error: 'Forbidden' }, 403)

    const admin = createClient(url, serviceKey)
    const body = await req.json()
    const { action } = body

    if (action === 'create') {
      const { email, password, nama_lengkap, no_hp, role } = body
      if (!['admin', 'super_admin'].includes(role)) return json({ error: 'Role tidak valid' }, 400)

      const { data: created, error } = await admin.auth.admin.createUser({
        email,
        password,
        email_confirm: true,
        user_metadata: { nama_lengkap, no_hp, role },
      })
      if (error) return json({ error: error.message }, 400)

      // Ensure the profile reflects the requested staff role.
      await admin
        .from('profiles')
        .update({ nama_lengkap, no_hp, role, status: 'aktif' })
        .eq('id', created.user.id)

      return json({ ok: true, id: created.user.id })
    }

    if (action === 'delete') {
      const { id } = body
      if (id === userData.user.id) return json({ error: 'Tidak bisa menghapus akun sendiri' }, 400)
      const { error } = await admin.auth.admin.deleteUser(id)
      if (error) return json({ error: error.message }, 400)
      return json({ ok: true })
    }

    return json({ error: 'Unknown action' }, 400)
  } catch (e) {
    return json({ error: String(e) }, 500)
  }
})

function json(payload: unknown, status = 200) {
  return new Response(JSON.stringify(payload), {
    status,
    headers: { ...cors, 'Content-Type': 'application/json' },
  })
}
