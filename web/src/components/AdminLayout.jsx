import Sidebar from './Sidebar.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function AdminLayout({ children }) {
  const { profile } = useAuth()
  const groups = [
    {
      label: 'Manajemen Service',
      items: [
        { to: '/admin/dashboard?status=menunggu', label: '📋 Antrian Menunggu' },
        { to: '/admin/dashboard?status=proses', label: '⚙️ Dalam Proses' },
        { to: '/admin/dashboard?status=selesai', label: '✅ Service Selesai' },
        { to: '/admin/dashboard?status=ditolak', label: '❌ Service Ditolak' },
      ],
    },
    {
      label: 'Pelaporan Keuangan',
      items: [{ to: '/admin/laporan', label: '📊 Laporan Keuangan' }],
    },
  ]

  return (
    <div className="bg-slate-50 min-h-screen">
      <Sidebar
        title="FixNow Admin"
        subtitle="Teknisi Bengkel"
        name={profile?.nama_lengkap ?? 'Admin'}
        groups={groups}
      />
      <div className="pl-64">
        <div className="p-8">{children}</div>
      </div>
    </div>
  )
}
