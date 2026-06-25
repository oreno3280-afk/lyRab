import { useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { supabase } from '../../lib/supabase.js'
import { formatJam } from '../../lib/helpers.js'
import { useAuth } from '../../context/AuthContext.jsx'
import AdminLayout from '../../components/AdminLayout.jsx'

export default function Chat() {
  const { tiketId } = useParams()
  const { user } = useAuth()
  const [tiket, setTiket] = useState(null)
  const [messages, setMessages] = useState([])
  const [draft, setDraft] = useState('')
  const [sending, setSending] = useState(false)
  const endRef = useRef(null)

  useEffect(() => {
    let active = true

    async function loadTiket() {
      const { data } = await supabase
        .from('tiket_service')
        .select('*, profiles(nama_lengkap)')
        .eq('id', tiketId)
        .single()
      if (active) setTiket(data || null)
    }

    async function loadMessages() {
      const { data } = await supabase
        .from('chat_service')
        .select('*, profiles(nama_lengkap, role)')
        .eq('tiket_id', tiketId)
        .order('waktu', { ascending: true })
      if (active) setMessages(data || [])
    }

    loadTiket()
    loadMessages()

    const channel = supabase
      .channel(`chat-${tiketId}`)
      .on(
        'postgres_changes',
        {
          event: 'INSERT',
          schema: 'public',
          table: 'chat_service',
          filter: `tiket_id=eq.${tiketId}`,
        },
        async (payload) => {
          // Fetch the sender profile for the new row, then append.
          const { data } = await supabase
            .from('chat_service')
            .select('*, profiles(nama_lengkap, role)')
            .eq('id', payload.new.id)
            .single()
          if (data) setMessages((prev) => [...prev, data])
        },
      )
      .subscribe()

    return () => {
      active = false
      supabase.removeChannel(channel)
    }
  }, [tiketId])

  useEffect(() => {
    endRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages])

  async function handleSend(e) {
    e.preventDefault()
    const pesan = draft.trim()
    if (!pesan) return
    setSending(true)
    const { error } = await supabase.from('chat_service').insert({
      tiket_id: Number(tiketId),
      pengirim_id: user.id,
      pesan,
    })
    if (error) console.error('Gagal mengirim pesan:', error.message)
    else setDraft('')
    setSending(false)
  }

  return (
    <AdminLayout>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-800">
            Chat — {tiket?.profiles?.nama_lengkap || 'Pelanggan'}
          </h1>
          <p className="text-sm text-slate-500 mt-1">
            {tiket ? `${tiket.merk_hp} ${tiket.tipe_hp}` : 'Memuat...'}
          </p>
        </div>
        <Link to="/admin/dashboard" className="text-sm font-bold text-blue-600">
          ← Kembali ke Dashboard
        </Link>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col h-[70vh]">
        <div className="flex-1 overflow-y-auto p-6 space-y-3">
          {messages.length === 0 ? (
            <p className="text-center text-slate-400 text-sm mt-10">Belum ada pesan.</p>
          ) : (
            messages.map((m) => {
              const mine = m.pengirim_id === user.id
              return (
                <div key={m.id} className={`flex ${mine ? 'justify-end' : 'justify-start'}`}>
                  <div
                    className={`max-w-[75%] rounded-2xl px-4 py-2 text-sm ${
                      mine
                        ? 'bg-blue-600 text-white rounded-br-sm'
                        : 'bg-slate-100 text-slate-800 rounded-bl-sm border border-slate-200'
                    }`}
                  >
                    <p className={`text-xs font-bold mb-0.5 ${mine ? 'text-blue-100' : 'text-slate-500'}`}>
                      {m.profiles?.nama_lengkap || (mine ? 'Saya' : 'Pelanggan')}
                    </p>
                    <p className="whitespace-pre-wrap break-words">{m.pesan}</p>
                    <p className={`text-[10px] mt-1 text-right ${mine ? 'text-blue-100' : 'text-slate-400'}`}>
                      {formatJam(m.waktu)}
                    </p>
                  </div>
                </div>
              )
            })
          )}
          <div ref={endRef} />
        </div>

        <form onSubmit={handleSend} className="border-t border-slate-200 p-4 flex gap-3">
          <input
            type="text"
            value={draft}
            onChange={(e) => setDraft(e.target.value)}
            placeholder="Tulis pesan..."
            className="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
          />
          <button
            type="submit"
            disabled={sending}
            className="px-5 rounded-lg bg-blue-600 text-white font-bold text-sm hover:bg-blue-700 disabled:opacity-60"
          >
            Kirim
          </button>
        </form>
      </div>
    </AdminLayout>
  )
}
