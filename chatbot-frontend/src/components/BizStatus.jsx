const MAP = {
  trial: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
  active: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
  expired: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
  suspended: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
}

export default function BizStatus({ status }) {
  return (
    <span className={`rounded-md px-2 py-1 text-xs font-semibold capitalize ${MAP[status] || MAP.expired}`}>{status}</span>
  )
}