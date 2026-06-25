import Sidebar from './Sidebar.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function SuperadminLayout({ children }) {
  const { profile } = useAuth()
  const groups = [
    {
      label: 'Analisis & Bisnis',
      items: [
        { to: '/superadmin/dashboard', label: '📊 Ringkasan Bisnis', end: true },
        { to: '/superadmin/kelola-pengguna', label: '👥 Kelola Pengguna' },
      ],
    },
    {
      label: 'Kontrol Penuh Servis',
      items: [
        { to: '/superadmin/list-order?status=menunggu', label: '⏳ Antrian Menunggu' },
        { to: '/superadmin/list-order?status=proses', label: '🛠️ Dalam Proses' },
        { to: '/superadmin/list-order?status=selesai', label: '✅ Service Selesai' },
        { to: '/superadmin/list-order?status=ditolak', label: '❌ Service Ditolak' },
      ],
    },
  ]

  return (
    <div className="bg-slate-100 min-h-screen">
      <Sidebar
        title="FixNow Owner"
        subtitle="Hak Akses Tertinggi"
        name={profile?.nama_lengkap ?? 'Super Admin'}
        groups={groups}
      />
      <div className="pl-64">
        <div className="p-8">{children}</div>
      </div>
    </div>
  )
}
