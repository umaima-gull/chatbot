export function timeAgo(iso) {
  if (!iso) return ''

  const seconds = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000))
  if (seconds < 60) return 'just now'

  const minutes = Math.floor(seconds / 60)
  if (minutes < 60) return `${minutes}m ago`

  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours}h ago`

  const days = Math.floor(hours / 24)
  if (days < 7) return `${days}d ago`

  return new Date(iso).toLocaleDateString()
}

export function clock(iso) {
  return iso ? new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : ''
}

// Server ki tareekhein UTC mein hain; date ko UTC mein hi dikhate hain taake din aage peechhe na ho
export function dateOnly(iso) {
  return iso ? new Date(iso).toISOString().slice(0, 10) : ''
}