import { Link } from 'react-router-dom'

export default function Landing() {
  return (
    <div className="min-h-screen bg-white text-slate-800">
      <nav className="bg-slate-900 text-white">
        <div className="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
          <span className="text-xl font-extrabold text-blue-500">FixNow</span>
          <div className="flex gap-3">
            <Link to="/login" className="px-4 py-2 rounded-lg border border-slate-600 hover:bg-slate-800 text-sm">
              Login
            </Link>
            <Link to="/register" className="px-4 py-2 rounded-lg bg-amber-400 text-slate-900 font-semibold hover:bg-amber-300 text-sm">
              Daftar
            </Link>
          </div>
        </div>
      </nav>

      <section className="max-w-3xl mx-auto text-center px-6 mt-20">
        <h1 className="text-4xl font-black tracking-tight">Service HP Cepat &amp; Terpercaya</h1>
        <p className="text-slate-500 mt-4">
          Konsultasi kerusakan HP secara online, upload foto kerusakan dan pantau status service
          secara realtime.
        </p>
        <Link
          to="/register"
          className="inline-block mt-8 bg-blue-600 hover:bg-blue-700 text-white font-semibold px-8 py-3 rounded-xl shadow-lg"
        >
          Mulai Sekarang
        </Link>
      </section>

      <section className="max-w-5xl mx-auto px-6 mt-20 grid md:grid-cols-3 gap-6">
        {[
          ['Upload Foto Kerusakan', 'Kirim foto HP rusak untuk estimasi biaya awal.'],
          ['Chat Teknisi', 'Konsultasi langsung dengan admin service.'],
          ['Tracking Service', 'Pantau status perbaikan HP secara realtime.'],
        ].map(([title, desc]) => (
          <div key={title} className="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
            <h4 className="font-bold text-lg">{title}</h4>
            <p className="text-slate-500 text-sm mt-2">{desc}</p>
          </div>
        ))}
      </section>

      <footer className="bg-slate-900 text-white text-center p-4 mt-20 text-sm">
        © {new Date().getFullYear()} FixNow Service HP
      </footer>
    </div>
  )
}
