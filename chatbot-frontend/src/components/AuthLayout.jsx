// import { useState } from 'react'
// import { Link } from 'react-router-dom'
// import { BRAND } from '../brand.js'
// import Logo from './Logo.jsx'
// import ThemeToggle from './ThemeToggle.jsx'

// const POINTS = [
//   'One inbox for chats and tickets',
//   'An assistant that answers from your own policies',
//   'Hand over to your team in one click',
// ]

// export default function AuthLayout({ title, subtitle, children, footer }) {
//   const [imageOk, setImageOk] = useState(true)

//   return (
//     <div className="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
//       <aside className="relative hidden overflow-hidden bg-gradient-to-br from-teal-600 to-emerald-700 text-white lg:flex lg:flex-col">
//         <div className="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10 blur-3xl" />

//         <div className="relative px-12 pt-12">
//           <Link to="/" className="text-xl font-semibold tracking-tight">
//             {BRAND.name}
//           </Link>
//           <h2 className="mt-10 max-w-md text-3xl font-bold leading-tight">
//             Answer customers instantly, hand over when it matters.
//           </h2>
//           <ul className="mt-6 space-y-3 text-teal-50">
//             {POINTS.map((p) => (
//               <li key={p} className="flex items-start gap-3">
//                 <span className="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-white/20 text-xs">&#10003;</span>
//                 {p}
//               </li>
//             ))}
//           </ul>
//         </div>

//         {imageOk && (
//           <div className="relative mt-10 min-h-0 flex-1 overflow-hidden pl-12">
//             <img
//               src="/images/dashboard.webp"
//               alt=""
//               onError={() => setImageOk(false)}
//               className="h-full w-full rounded-tl-2xl object-cover object-left-top shadow-2xl"
//             />
//           </div>
//         )}
//       </aside>

//       <div className="flex flex-col">
//         <div className="flex items-center justify-between p-4 sm:p-6">
//           <div className="lg:hidden">
//             <Logo />
//           </div>
//           <div className="ml-auto">
//             <ThemeToggle />
//           </div>
//         </div>

//         <div className="flex flex-1 items-center justify-center px-4 pb-12 sm:px-6">
//           <div className="w-full max-w-sm">
//             <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
//             {subtitle && <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">{subtitle}</p>}
//             <div className="mt-8">{children}</div>
//             {footer && <div className="mt-6 text-center text-sm text-slate-600 dark:text-slate-400">{footer}</div>}
//           </div>
//         </div>
//       </div>
//     </div>
//   )
// }
import { Link } from 'react-router-dom'
import { BRAND } from '../brand.js'
import './AuthLayout.css'

const photo = (id) => `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&w=500&q=70`
const WALL = [
  '1766066014237-00645c74e9c6',
  '1626863905121-3b0c0ed7b94c',
  '1556745753-b2904692b3cd',
  '1712159018726-4564d92f3ec2',
  '1560264280-88b68371db39',
  '1762401244552-9eb61a7f9416',
]
const STRIP = ['Website chat', 'Shared inbox', 'Tickets', 'Knowledge base', 'Team roles']

export default function AuthLayout({ title, subtitle, children, footer }) {
  // Heading ka aakhri lafz bold italic
  const words = typeof title === 'string' ? title.split(' ') : null
  const last = words && words.length > 1 ? words.pop() : null

  return (
    <div className="ra">
      <main className="ra-side">
        <div className="ra-top">
          <Link to="/" className="ra-logo">{BRAND.name}<i>.</i></Link>
          <Link to="/" className="ra-back">Back to website</Link>
        </div>

        <div className="ra-center">
          <div className="ra-form">
            <h1>{last ? <>{words.join(' ')} <b>{last}</b></> : title}</h1>
            {subtitle && <p className="ra-sub">{subtitle}</p>}
            <div className="ra-body">{children}</div>
            {footer && <div className="ra-foot">{footer}</div>}
          </div>
        </div>

        <a href="#ra-show" className="ra-more">Scroll to explore</a>
      </main>

      <aside className="ra-show" id="ra-show">
        <div className="ra-wall" aria-hidden="true">
          {[0, 1, 2].map((c) => (
            <div className="ra-col" key={c}>
              {[0, 1, 2, 3, 4, 5].map((i) => (
                <img key={i} src={photo(WALL[(c * 2 + i) % WALL.length])} alt="" />
              ))}
            </div>
          ))}
        </div>

        <div className="ra-content">
          <h2>Every customer gets <b>a quick reply.</b></h2>

          <div className="ra-stage">
            <img
              className="ra-dash"
              src="/images/dashboard.jpg"
              alt="Replio dashboard"
              onError={(e) => { e.currentTarget.style.display = 'none' }}
            />
            <div className="ra-chat">
              <p className="ra-bubble me">Can I return my order?</p>
              <p className="ra-bubble">Sure. Let me check our return policy for you.</p>
              <p className="ra-bubble">Need a person? I can connect you.</p>
            </div>
          </div>
        </div>

        <div className="ra-strip">
          <div>{[...STRIP, ...STRIP].map((t, i) => <span key={i}>{t}</span>)}</div>
        </div>
      </aside>
    </div>
  )
}