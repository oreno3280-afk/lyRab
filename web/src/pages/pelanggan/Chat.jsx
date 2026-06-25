import { useEffect, useRef, useState } from 'react'
import { useParams } from 'react-router-dom'
import PelangganLayout from '../../components/PelangganLayout.jsx'
import StatusBadge from '../../components/StatusBadge.jsx'
import { supabase } from '../../lib/supabase.js'
import { useAuth } from '../../context/AuthContext.jsx'
import { formatJam } from '../../lib/helpers.js'

export default function Chat() {
  const { tiketId } = useParams()
  const { user } = useAuth()
  const [ticket, setTicket] = useState(null)
  const [loading, setLoading] = useState(true)
  const [messages, setMessages] = useState([])
  const [pesan, setPesan] = useState('')
  const [sending, setSending] = useState(false)
  const bottomRef = useRef(null)

  async function loadMessages() {
    const { data } = await supabase
      .from('chat_service')
      .select('*, profiles(nama_lengkap, role)')
      .eq('tiket_id', tiketId)
      .order('waktu', { ascending: true })
    setMessages(data ?? [])
  }

  useEffect(() => {
    let active = true
    setLoading(true)
    supabase
      .from('tiket_service')
      .select('*')
      .eq('id', tiketId)
      .single()
      .then(({ data }) => {
        if (!active) return
        setTicket(data ?? null)
        setLoading(false)
      })
    loadMessages()

    const channel = supabase
      .channel('chat-' + tiketId)
      .on(
        'postgres_changes',
        { event: 'INSERT', schema: 'public', table: 'chat_service', filter: 'tiket_id=eq.' + tiketId },
        () => loadMessages(),
      )
      .subscribe()

    return () => {
      active = false
      supabase.removeChannel(channel)
    }
  }, [tiketId])

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages])

  async function handleSend(e) {
    e.preventDefault()
    const text = pesan.trim()
    if (!text) return
    setSending(true)
    const { error } = await supabase.from('chat_service').insert({
      tiket_id: Number(tiketId),
      pengirim_id: user.id,
      pesan: text,
    })
    if (!error) setPesan('')
    setSending(false)
  }

  if (loading) {
    return (
      <PelangganLayout>
        <p className="text-slate-400">Memuat...</p>
      </PelangganLayout>
    )
  }

  if (!ticket) {
    return (
      <PelangganLayout>
        <p className="text-slate-400">Tiket tidak ditemukan.</p>
      </PelangganLayout>
    )
  }

  return (
    <PelangganLayout>
      <div className="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col h-[calc(100vh-8rem)]">
        <div className="border-b border-slate-200 px-6 py-4 flex items-center justify-between">
          <div>
            <h1 className="text-lg font-bold text-slate-800">
              Konsultasi: {ticket.merk_hp} {ticket.tipe_hp}
            </h1>
            <p className="text-xs text-slate-400">Tiket #{ticket.id}</p>
          </div>
          <StatusBadge status={ticket.status} />
        </div>

        <div className="flex-1 overflow-y-auto px-6 py-4 space-y-3 bg-slate-50">
          {messages.length === 0 ? (
            <p className="text-center text-sm text-slate-400">Belum ada pesan.</p>
          ) : (
            messages.map((m) => {
              const mine = m.pengirim_id === user.id
              return (
                <div key={m.id} className={`flex ${mine ? 'justify-end' : 'justify-start'}`}>
                  <div
                    className={`max-w-[75%] rounded-2xl px-4 py-2 ${
                      mine
                        ? 'bg-blue-600 text-white'
                        : 'bg-white text-slate-700 border border-slate-200'
                    }`}
                  >
                    <div
                      className={`text-xs font-semibold mb-0.5 ${
                        mine ? 'text-blue-100' : 'text-slate-500'
                      }`}
                    >
                      {mine ? 'Anda' : m.profiles?.nama_lengkap ?? 'Admin'}
                    </div>
                    <div className="text-sm whitespace-pre-wrap break-words">{m.pesan}</div>
                    <div className={`text-[10px] mt-1 ${mine ? 'text-blue-100' : 'text-slate-400'}`}>
                      {formatJam(m.waktu)}
                    </div>
                  </div>
                </div>
              )
            })
          )}
          <div ref={bottomRef} />
        </div>

        <form onSubmit={handleSend} className="border-t border-slate-200 px-6 py-4 flex gap-3">
          <input
            type="text"
            value={pesan}
            onChange={(e) => setPesan(e.target.value)}
            placeholder="Tulis pesan..."
            className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <button
            type="submit"
            disabled={sending}
            className="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
          >
            Kirim
          </button>
        </form>
      </div>
    </PelangganLayout>
  )
}
