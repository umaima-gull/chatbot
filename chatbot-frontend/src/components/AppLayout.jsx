// import { useState } from 'react'
// import { NavLink, Outlet, useNavigate } from 'react-router-dom'
// import { useAuth } from '../auth.jsx'
// import { navFor, primaryRole, ROLE_LABELS } from '../nav.js'
// import Logo from './Logo.jsx'
// import PresenceToggle from './PresenceToggle.jsx'
// import ThemeToggle from './ThemeToggle.jsx'

// function Sidebar({ items, user, role, onLogout, onNavigate }) {
//   return (
//     <div className="flex h-full flex-col">
//       <div className="flex h-16 items-center px-5">
//         <Logo />
//       </div>

//       <nav className="flex-1 space-y-1 px-3 py-2">
//         {items.map((item) => (
//           <NavLink
//             key={item.to + item.label}
//             to={item.to}
//             end={item.to === '/app'}
//             onClick={onNavigate}
//             className={({ isActive }) =>
//               `flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
//                 isActive
//                   ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300'
//                   : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
//               }`
//             }
//           >
//             <svg viewBox="0 0 24 24" className="h-5 w-5 shrink-0" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
//               <path d={item.icon} />
//             </svg>
//             {item.label}
//           </NavLink>
//         ))}
//       </nav>

//       <div className="border-t border-slate-200 p-4 dark:border-slate-800">
//         <p className="truncate text-sm font-semibold">{user.name}</p>
//         <p className="truncate text-xs text-slate-500 dark:text-slate-400">
//           {ROLE_LABELS[role] || 'User'}
//           {user.business ? ` at ${user.business.name}` : ''}
//         </p>
//         <button
//           type="button"
//           onClick={onLogout}
//           className="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
//         >
//           Log out
//         </button>
//       </div>
//     </div>
//   )
// }

// export default function AppLayout() {
//   const { user, roles, logout } = useAuth()
//   const navigate = useNavigate()
//   const [open, setOpen] = useState(false)

//   const items = navFor(roles)
//   const role = primaryRole(roles)

//   async function onLogout() {
//     await logout()
//     navigate('/login', { replace: true })
//   }

//   const sidebar = (onNavigate) => (
//     <Sidebar items={items} user={user} role={role} onLogout={onLogout} onNavigate={onNavigate} />
//   )

//   return (
//     <div className="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
//       <aside className="sticky top-0 hidden h-screen border-r border-slate-200 bg-white lg:block dark:border-slate-800 dark:bg-slate-950">
//         {sidebar()}
//       </aside>

//       {open && (
//         <div className="fixed inset-0 z-50 lg:hidden">
//           <div className="absolute inset-0 bg-slate-900/50" onClick={() => setOpen(false)} />
//           <aside className="absolute left-0 top-0 h-full w-64 border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
//             {sidebar(() => setOpen(false))}
//           </aside>
//         </div>
//       )}

//       <div className="min-w-0">
//         <header className="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-950/80">
//           <button
//             type="button"
//             onClick={() => setOpen(true)}
//             aria-label="Open menu"
//             className="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-600 lg:hidden dark:border-slate-800 dark:text-slate-300"
//           >
//             <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
//               <path d="M4 7h16M4 12h16M4 17h16" />
//             </svg>
//           </button>
//           <div className="flex-1" />
//           <PresenceToggle />
//           <ThemeToggle />
//         </header>

//         <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
//           <Outlet />
//         </main>
//       </div>
//     </div>
//   )
// }
import { useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth.jsx'
import { BRAND } from '../brand.js'
import { navFor, primaryRole, ROLE_LABELS } from '../nav.js'
import PresenceToggle from './PresenceToggle.jsx'
import ThemeToggle from './ThemeToggle.jsx'
import './AppLayout.css'

export default function AppLayout() {
  const { user, roles, logout } = useAuth()
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)

  const items = navFor(roles)
  const role = primaryRole(roles)
  const section = pathname.split('/')[2] || ''
  const current = items.find((i) => i.to === (section ? `/app/${section}` : '/app'))
  const today = new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' })
  const initials = (user.name || 'U').split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase()

  async function onLogout() {
    await logout()
    navigate('/login', { replace: true })
  }

  return (
    <div className="rd">
      {open && <div className="rd-shade" onClick={() => setOpen(false)} />}

      <aside className={open ? 'rd-side open' : 'rd-side'}>
        <Link to="/" className="rd-logo">{BRAND.name}<i>.</i></Link>

        <nav className="rd-nav">
          {items.map((item) => (
            <NavLink
              key={item.to + item.label}
              to={item.to}
              end={item.to === '/app'}
              onClick={() => setOpen(false)}
              className={({ isActive }) => (isActive ? 'rd-link active' : 'rd-link')}
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                <path d={item.icon} />
              </svg>
              {item.label}
            </NavLink>
          ))}
        </nav>

        <div className="rd-user">
          <div className="rd-who">
            <span className="rd-avatar">{initials}</span>
            <div>
              <p className="rd-name">{user.name}</p>
              <p className="rd-role">
                {ROLE_LABELS[role] || 'User'}
                {user.business ? ` at ${user.business.name}` : ''}
              </p>
            </div>
          </div>
          <button type="button" onClick={onLogout} className="rd-logout">Log out</button>
        </div>
      </aside>

      <div className="rd-body">
        <header className="rd-top">
          <button type="button" className="rd-menu" onClick={() => setOpen(true)} aria-label="Open menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
              <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>
          <div className="rd-title">
            <p>{current?.label || BRAND.name}</p>
            <span>{today}</span>
          </div>
          <PresenceToggle />
          <ThemeToggle />
        </header>

        <main className="rd-main">
          <div key={section} className="rd-page">
            <Outlet />
          </div>
        </main>
      </div>
    </div>
  )
}