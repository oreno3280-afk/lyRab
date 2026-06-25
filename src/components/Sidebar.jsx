import { NavLink } from 'react-router-dom'
import { useAuth } from '../context/AuthContext.jsx'

// Generic dark sidebar shell reused by every role area.
// Props:
//   title    - brand title (e.g. "FixNow Admin")
//   subtitle - small uppercase label under brand
//   name     - logged-in user's display name
//   groups   - [{ label, items: [{ to, label, end }] }]
export default function Sidebar({ title, subtitle, name, groups = [] }) {
  const { signOut } = useAuth()

  const linkClass = ({ isActive }) =>
    'flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition ' +
    (isActive
      ? 'bg-blue-600 text-white font-semibold shadow-md'
      : 'text-slate-400 hover:bg-slate-800 hover:text-white')

  return (
    <div className="w-64 bg-[#0f172a] text-white p-5 flex flex-col justify-between min-h-screen fixed left-0 top-0 z-40">
      <div className="space-y-6 overflow-y-auto">
        <div>
          <h1 className="text-2xl font-black text-blue-500 text-center tracking-tight">{title}</h1>
          <div className="border-b border-slate-800 pb-4 text-center mt-4">
            <p className="text-[11px] uppercase tracking-wider text-slate-500 font-bold">{subtitle}</p>
            <p className="text-sm font-semibold text-slate-200 mt-1">{name}</p>
          </div>
        </div>

        <nav className="space-y-4">
          {groups.map((group) => (
            <div key={group.label} className="space-y-1.5">
              <p className="text-[10px] font-bold text-slate-500 uppercase px-4 tracking-wider mb-1">
                {group.label}
              </p>
              {group.items.map((item) => (
                <NavLink key={item.to} to={item.to} end={item.end} className={linkClass}>
                  <span>{item.label}</span>
                </NavLink>
              ))}
            </div>
          ))}
        </nav>
      </div>

      <button
        onClick={() => {
          if (confirm('Yakin ingin keluar?')) signOut()
        }}
        className="block w-full py-2.5 px-4 rounded-xl text-center font-medium bg-rose-950 text-rose-400 hover:bg-rose-900 transition text-sm"
      >
        Keluar Sistem
      </button>
    </div>
  )
}
