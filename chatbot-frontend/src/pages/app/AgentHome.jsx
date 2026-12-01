// import { Link } from 'react-router-dom'
// import { useAuth } from '../../auth.jsx'

// export default function AgentHome() {
//   const { user } = useAuth()
//   const available = Boolean(user.is_available)

//   return (
//     <div className="space-y-6">
//       <div>
//         <h1 className="text-2xl font-bold tracking-tight">Hello, {user.name}</h1>
//         <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
//           You are currently <strong>{available ? 'online' : 'offline'}</strong>. Switch to Online in the top bar when you
//           are ready to take chats. If nobody is online, customers who ask for a person get a ticket instead.
//         </p>
//       </div>

//       <div className="grid gap-4 sm:grid-cols-2">
//         {[
//           ['/app/inbox', 'Inbox', 'Chats waiting for you and chats assigned to you.'],
//           ['/app/tickets', 'Tickets', 'Open tickets you can pick up.'],
//         ].map(([to, title, text]) => (
//           <Link
//             key={to}
//             to={to}
//             className="rounded-2xl border border-slate-200 p-5 transition hover:-translate-y-0.5 hover:shadow-lg dark:border-slate-800"
//           >
//             <p className="font-semibold">{title}</p>
//             <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">{text}</p>
//           </Link>
//         ))}
//       </div>
//     </div>
//   )
// }
import { Link } from 'react-router-dom'
import { useAuth } from '../../auth.jsx'

const PHOTO = 'https://images.unsplash.com/photo-1626863905121-3b0c0ed7b94c?auto=format&fit=crop&w=1400&q=80'

export default function AgentHome() {
  const { user } = useAuth()
  const available = Boolean(user.is_available)

  return (
    <div className="rd-stack">
      <div className="rd-hero">
        <img src={PHOTO} alt="" />
        <span className={available ? 'rd-status on' : 'rd-status'}>
          You are {available ? 'online' : 'offline'}
        </span>
        <h1>Hello, {user.name}</h1>
        <p>
          Switch to Online in the top bar when you are ready to take chats. If nobody is online, customers who ask for a
          person get a ticket instead.
        </p>
      </div>

      <div className="rd-tiles">
        <Link to="/app/inbox" className="rd-tile">
          <strong>Inbox</strong>
          <span>Chats waiting for you and chats assigned to you.</span>
        </Link>
        <Link to="/app/tickets" className="rd-tile">
          <strong>Tickets</strong>
          <span>Open tickets you can pick up.</span>
        </Link>
      </div>
    </div>
  )
}