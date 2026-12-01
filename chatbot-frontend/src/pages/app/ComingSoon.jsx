export default function ComingSoon({ title }) {
  return (
    <div className="rounded-2xl border border-dashed border-slate-300 p-12 text-center dark:border-slate-700">
      <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
      <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">This screen is coming in a later step.</p>
    </div>
  )
}