export default function Problems({ list }) {
  if (!list || list.length === 0) return null

  return (
    <ul role="alert" className="space-y-1 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
      {list.map((p) => (
        <li key={p}>{p}</li>
      ))}
    </ul>
  )
}