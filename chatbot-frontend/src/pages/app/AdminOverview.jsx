// import ErrorBox from '../../components/ErrorBox.jsx'
// import StatCard from '../../components/StatCard.jsx'
// import { useApi } from '../../useApi.js'

// export default function AdminOverview() {
//   const { data, error, loading } = useApi('/admin/stats')

//   return (
//     <div className="space-y-6">
//       <h1 className="text-2xl font-bold tracking-tight">Platform overview</h1>

//       <ErrorBox error={error} />
//       {loading && !data && <p className="text-sm text-slate-500">Loading...</p>}

//       {data && (
//         <>
//           <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
//             <StatCard label="Businesses" value={data.businesses_total} />
//             <StatCard label="Users" value={data.users_total} />
//             <StatCard label="Conversations" value={data.conversations_total} />
//             <StatCard label="Tickets" value={data.tickets_total} />
//             <StatCard label="New sales requests" value={data.sales_requests_new} />
//           </div>

//           <div className="rounded-2xl border border-slate-200 p-5 dark:border-slate-800">
//             <h3 className="font-semibold">Businesses by status</h3>
//             <ul className="mt-3 space-y-2 text-sm">
//               {Object.entries(data.by_status || {}).map(([k, v]) => (
//                 <li key={k} className="flex justify-between">
//                   <span className="capitalize text-slate-600 dark:text-slate-300">{k}</span>
//                   <span className="font-medium">{v}</span>
//                 </li>
//               ))}
//             </ul>
//           </div>
//         </>
//       )}
//     </div>
//   )
// }
import ErrorBox from '../../components/ErrorBox.jsx'
import StatCard from '../../components/StatCard.jsx'
import { useApi } from '../../useApi.js'

export default function AdminOverview() {
  const { data, error, loading } = useApi('/admin/stats')
  const statuses = Object.entries(data?.by_status || {})
  const total = statuses.reduce((sum, [, v]) => sum + Number(v), 0)

  return (
    <div className="rd-stack">
      <div className="rd-head">
        <div>
          <h1>Platform overview</h1>
          <p>All businesses on Replio at a glance.</p>
        </div>
      </div>

      <ErrorBox error={error} />
      {loading && !data && <p className="rd-muted">Loading...</p>}

      {data && (
        <>
          <div className="rd-stats">
            <StatCard label="Businesses" value={data.businesses_total} />
            <StatCard label="Users" value={data.users_total} />
            <StatCard label="Conversations" value={data.conversations_total} />
            <StatCard label="Tickets" value={data.tickets_total} />
            <StatCard label="New sales requests" value={data.sales_requests_new} />
          </div>

          <div className="rd-card">
            <h3>Businesses by status</h3>
            <ul className="rd-list">
              {statuses.map(([k, v]) => (
                <li key={k}>
                  <div className="rd-row">
                    <span className="capitalize">{k}</span>
                    <b>{v}</b>
                  </div>
                  <div className="rd-track">
                    <div className="rd-fill" style={{ width: `${total ? (v / total) * 100 : 0}%` }} />
                  </div>
                </li>
              ))}
            </ul>
          </div>
        </>
      )}
    </div>
  )
}