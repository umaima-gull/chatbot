export function problems(err) {
  if (err.status === 402) return ['Your trial or subscription has ended.']
  if (err.status === 429) return ['Too many requests. Please wait a minute and try again.']

  if (err.status === 422) {
    const list = Object.values(err.errors || {}).map((m) => m[0])
    if (list.length) return list
  }

  return [err.message]
}