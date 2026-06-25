import Sidebar from './Sidebar.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function PelangganLayout({ children }) {
  const { profile } = useAuth()
  const groups = [
    {
      label: 'Menu Pelanggan',
      items: [
        { to: '/pelanggan/dashboard', label: '📱 Riwayat Service', end: true },
        { to: '/pelanggan/buat-tiket', label: '➕ Ajukan Perbaikan' },
      ],
    },
  ]

  return (
    <div className="bg-slate-50 min-h-screen">
      <Sidebar
        title="FixNow"
        subtitle="Selamat Datang"
        name={profile?.nama_lengkap ?? 'Pelanggan'}
        groups={groups}
      />
      <div className="pl-64">
        <div className="p-8">{children}</div>
      </div>
    </div>
  )
}
