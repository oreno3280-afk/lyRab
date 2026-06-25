import { statusBadge } from '../lib/helpers.js'

export default function StatusBadge({ status }) {
  const { label, cls } = statusBadge(status)
  return (
    <span className={`px-2.5 py-1 text-xs font-bold rounded-md border ${cls}`}>{label}</span>
  )
}
