// import { useEffect, useRef, useState } from 'react'
// import { Link } from 'react-router-dom'
// import Footer from '../components/Footer.jsx'
// import Navbar from '../components/Navbar.jsx'

// const card = 'rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900'
// const muted = 'text-slate-600 dark:text-slate-400'

// const reduced = () => typeof window !== 'undefined' && Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches)

// function useInView() {
//   const ref = useRef(null)
//   const [seen, setSeen] = useState(() => typeof IntersectionObserver === 'undefined' || reduced())
//   useEffect(() => {
//     const el = ref.current
//     if (seen || !el) return
//     const io = new IntersectionObserver(([e]) => {
//       if (e.isIntersecting) {
//         setSeen(true)
//         io.disconnect()
//       }
//     }, { threshold: 0.15 })
//     io.observe(el)
//     return () => io.disconnect()
//   }, [seen])
//   return [ref, seen]
// }

// // Image jo file na milne par band ho jati hai aur fallback (purana mock) dikhata hai
// function Pic({ name, alt, w = 1376, h = 768, className = '', eager, plain, children }) {
//   const [bad, setBad] = useState(false)
//   const [ref, seen] = useInView()
//   if (bad) return children ?? null
//   const shown = eager || plain || seen
//   return (
//     <div ref={ref} className={plain ? '' : `transition duration-700 motion-reduce:transition-none ${shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'}`}>
//       <img src={`/images/${name}.webp`} alt={alt} width={w} height={h} loading={eager ? 'eager' : 'lazy'} onError={() => setBad(true)} className={className} />
//     </div>
//   )
// }

// function CountUp({ value }) {
//   const [ref, seen] = useInView()
//   const target = parseInt(value, 10)
//   const suffix = String(value).replace(/^\d+/, '')
//   const [n, setN] = useState(reduced() ? target : 0)
//   useEffect(() => {
//     if (!seen || reduced()) {
//       setN(target)
//       return
//     }
//     const t0 = performance.now()
//     let raf
//     const tick = (t) => {
//       const k = Math.min(1, (t - t0) / 900)
//       setN(Math.round(target * (1 - (1 - k) ** 3)))
//       if (k < 1) raf = requestAnimationFrame(tick)
//     }
//     raf = requestAnimationFrame(tick)
//     return () => cancelAnimationFrame(raf)
//   }, [seen, target])
//   return <span ref={ref}>{n}{suffix}</span>
// }

// function Section({ id, title, subtitle, children }) {
//   return (
//     <section id={id} className="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
//       <div className="mx-auto max-w-2xl text-center">
//         <h2 className="text-3xl font-bold tracking-tight sm:text-4xl">{title}</h2>
//         {subtitle && <p className={`mt-4 ${muted}`}>{subtitle}</p>}
//       </div>
//       <div className="mt-12">{children}</div>
//     </section>
//   )
// }

// function Bubble({ who, children, dark }) {
//   if (who === 'system') {
//     return <p className="mx-auto w-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">{children}</p>
//   }
//   const me = who === 'customer'
//   const tone = me
//     ? 'rounded-br-md bg-teal-600 text-white'
//     : dark
//       ? 'rounded-bl-md bg-slate-800 text-slate-100'
//       : 'rounded-bl-md bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-100'
//   return (
//     <div className={`flex ${me ? 'justify-end' : 'justify-start'}`}>
//       <div className={`max-w-[82%] rounded-2xl px-3.5 py-2 text-sm leading-relaxed ${tone}`}>{children}</div>
//     </div>
//   )
// }

// function Badge({ children, tone = 'slate' }) {
//   const tones = {
//     slate: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
//     amber: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
//     green: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
//     red: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
//   }
//   return <span className={`shrink-0 rounded-md px-1.5 py-0.5 text-[11px] font-semibold ${tones[tone]}`}>{children}</span>
// }

// function Icon({ d, className = 'h-5 w-5' }) {
//   return (
//     <svg viewBox="0 0 24 24" className={className} fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
//       <path d={d} />
//     </svg>
//   )
// }

// /* ---------- hero ---------- */

// function Hero() {
//   const chips = ['Embeds on any website', 'Hands over to your team', 'Replies in English']
//   return (
//     <section className="relative overflow-hidden">
//       <div className="absolute inset-0 -z-10 bg-gradient-to-b from-teal-50 via-white to-white dark:from-slate-900 dark:via-slate-950 dark:to-slate-950" />
//       <div className="mx-auto max-w-4xl px-4 pb-10 pt-16 text-center sm:px-6 sm:pt-24">
//         <a href="#widget" className="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-white px-3 py-1 text-xs font-medium text-teal-700 dark:border-teal-500/30 dark:bg-slate-900 dark:text-teal-300">
//           <span className="h-1.5 w-1.5 rounded-full bg-teal-500" />
//           New: chat widget for your website
//         </a>
//         <h1 className="mt-6 text-4xl font-bold tracking-tight sm:text-6xl">Every chat and ticket. One workspace behind them all.</h1>
//         <p className={`mx-auto mt-6 max-w-2xl text-lg ${muted}`}>
//           An assistant answers from your own policies, your team steps in when a person is needed, and nothing gets lost
//           between the chat and the ticket.
//         </p>
//         <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
//           <Link to="/register" className="w-full rounded-xl bg-teal-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-teal-600/20 transition hover:bg-teal-700 sm:w-auto">
//             Start free trial
//           </Link>
//           <Link to="/contact" className="w-full rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold transition hover:bg-slate-50 sm:w-auto dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800">
//             Talk to sales
//           </Link>
//         </div>
//         <ul className="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-slate-500 dark:text-slate-400">
//           {chips.map((c) => (
//             <li key={c} className="flex items-center gap-2">
//               <span className="text-teal-600 dark:text-teal-400">&#10003;</span>
//               {c}
//             </li>
//           ))}
//         </ul>
//       </div>
//       <div className="mx-auto max-w-5xl px-4 pb-16 sm:px-6">
//         <Pic eager name="social-share" alt="Shared inbox showing a list of chats and an open conversation" className="w-full rounded-2xl border border-slate-200 shadow-2xl shadow-slate-900/10 dark:border-slate-800 dark:shadow-black/40" />
//       </div>
//     </section>
//   )
// }

// /* ---------- product tour ---------- */

// const TABS = ['Dashboard', 'Inbox', 'Tickets', 'Knowledge', 'Team']
// const SHOTS = { Dashboard: 'dashboard', Inbox: 'inbox', Tickets: 'tickets', Knowledge: 'knowledge', Team: 'team' }

// function Stat({ label, value, count }) {
//   return (
//     <div className={`${card} p-4`}>
//       <p className="text-xs text-slate-500 dark:text-slate-400">{label}</p>
//       <p className="mt-1 text-2xl font-bold">{count ? <CountUp value={value} /> : value}</p>
//     </div>
//   )
// }

// function TourPanel({ tab }) {
//   if (tab === 'Dashboard') {
//     const bars = [30, 45, 38, 60, 52, 75, 64, 82, 70, 90]
//     return (
//       <div className="space-y-4">
//         <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
//           <Stat label="Chats" value="248" />
//           <Stat label="Handled by the assistant" value="71%" />
//           <Stat label="Waiting for a person" value="3" />
//           <Stat label="Open tickets" value="7" />
//         </div>
//         <div className={`${card} p-4`}>
//           <p className="text-sm font-semibold">Chats per day</p>
//           <div className="mt-4 flex h-28 items-end gap-2">
//             {bars.map((h, i) => (
//               <div key={i} className="flex-1 rounded-t bg-teal-500/80" style={{ height: `${h}%` }} />
//             ))}
//           </div>
//         </div>
//       </div>
//     )
//   }
//   if (tab === 'Inbox') {
//     const rows = [['Ayesha K.', 'How long does delivery take?', 'Assistant', 'slate'], ['Bilal A.', 'I want to talk to a person', 'Waiting', 'amber'], ['Sana J.', 'Thanks, received!', 'Closed', 'green']]
//     return (
//       <div className="grid gap-4 md:grid-cols-[15rem_1fr]">
//         <ul className={`${card} divide-y divide-slate-100 dark:divide-slate-800`}>
//           {rows.map(([n, t, b, tone]) => (
//             <li key={n} className="p-3">
//               <div className="flex items-center justify-between gap-2">
//                 <span className="text-sm font-medium">{n}</span>
//                 <Badge tone={tone}>{b}</Badge>
//               </div>
//               <p className="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{t}</p>
//             </li>
//           ))}
//         </ul>
//         <div className={`${card} space-y-3 p-4`}>
//           <Bubble who="customer">I want to talk to a person.</Bubble>
//           <Bubble who="ai">Sure, I'm connecting you with a human agent. Please wait a moment.</Bubble>
//           <Bubble who="system">Assigned to Agent Two</Bubble>
//           <Bubble who="ai">Hi Bilal, this is Agent Two. How can I help?</Bubble>
//         </div>
//       </div>
//     )
//   }
//   const lists = {
//     Tickets: [['TKT-4F8K2Q1A', 'Parcel has not arrived', 'Open', 'red'], ['TKT-9B3M7XZP', 'Wrong size delivered', 'In progress', 'amber'], ['TKT-2C6D1NWE', 'Refund status', 'Resolved', 'green']],
//     Knowledge: [['Return policy', 'Text', 'Ready', 'green'], ['Delivery and shipping', 'Text', 'Ready', 'green'], ['FAQ.txt', 'File', 'Processing', 'amber']],
//     Team: [['Ali (you)', 'Owner', 'Online', 'green'], ['Agent Two', 'Agent', 'Online', 'green'], ['Sara', 'Manager', 'Offline', 'slate']],
//   }
//   return (
//     <ul className={`${card} divide-y divide-slate-100 dark:divide-slate-800`}>
//       {lists[tab].map(([a, b, c, tone]) => (
//         <li key={a} className="flex items-center justify-between gap-3 px-5 py-4">
//           <div className="min-w-0">
//             <p className="truncate text-sm font-semibold">{a}</p>
//             <p className="text-xs text-slate-500 dark:text-slate-400">{b}</p>
//           </div>
//           <Badge tone={tone}>{c}</Badge>
//         </li>
//       ))}
//     </ul>
//   )
// }

// function Tour() {
//   const [tab, setTab] = useState('Dashboard')
//   const [manual, setManual] = useState(false)
//   const [ref, seen] = useInView()
//   useEffect(() => {
//     if (!seen || manual || reduced()) return
//     const id = setInterval(() => {
//       if (document.visibilityState === 'visible') setTab((t) => TABS[(TABS.indexOf(t) + 1) % TABS.length])
//     }, 6000)
//     return () => clearInterval(id)
//   }, [seen, manual])
//   return (
//     <Section id="tour" title="Everything your support team needs, in one place" subtitle="Click through a sample workspace. The numbers and names are made up.">
//       <div role="tablist" aria-label="Product tour" className="mb-6 flex flex-wrap justify-center gap-2">
//         {TABS.map((t) => (
//           <button
//             key={t}
//             type="button"
//             role="tab"
//             aria-selected={tab === t}
//             onClick={() => {
//               setManual(true)
//               setTab(t)
//             }}
//             className={`rounded-full px-4 py-2 text-sm font-medium transition ${tab === t ? 'bg-teal-600 text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'}`}
//           >
//             {t}
//           </button>
//         ))}
//       </div>
//       <div ref={ref} className="mx-auto max-w-5xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-2xl shadow-slate-900/10 dark:border-slate-800 dark:bg-slate-950 dark:shadow-black/40">
//         <div className="flex items-center gap-1.5 border-b border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
//           <span className="h-2.5 w-2.5 rounded-full bg-red-400" />
//           <span className="h-2.5 w-2.5 rounded-full bg-amber-400" />
//           <span className="h-2.5 w-2.5 rounded-full bg-emerald-400" />
//           <span className="ml-3 text-xs text-slate-400">Replio workspace / {tab}</span>
//         </div>
//         <div role="tabpanel" className="min-h-72 p-4 sm:p-6">
//           <Pic key={tab} plain name={SHOTS[tab]} alt={`${tab} screen of the Replio workspace`} className="w-full rounded-xl">
//             <TourPanel tab={tab} />
//           </Pic>
//         </div>
//       </div>
//     </Section>
//   )
// }

// /* ---------- split rows ---------- */

// function Row({ title, text, points, flip, children, id }) {
//   return (
//     <div id={id} className="mx-auto grid max-w-6xl scroll-mt-20 items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2">
//       <div className={flip ? 'lg:order-2' : ''}>
//         <h2 className="text-3xl font-bold tracking-tight">{title}</h2>
//         <p className={`mt-4 ${muted}`}>{text}</p>
//         <ul className="mt-6 space-y-3 text-sm">
//           {points.map(([t, d]) => (
//             <li key={t}>
//               <span className="font-semibold">{t}</span> <span className={muted}>{d}</span>
//             </li>
//           ))}
//         </ul>
//       </div>
//       <div className={flip ? 'lg:order-1' : ''}>{children}</div>
//     </div>
//   )
// }

// function Rows() {
//   return (
//     <>
//       <Row
//         id="widget"
//         title="Put the chat on your website"
//         text="Paste one line of code and a chat button appears in the corner of your store. It uses your color, name and welcome message."
//         points={[
//           ['One script tag.', 'No plugin, and nothing for your developer to maintain.'],
//           ['Remembers the visitor.', 'Refresh the page and the conversation is still there.'],
//           ['Works on phones.', 'The chat opens full width on small screens.'],
//         ]}
//       >
//         <Pic name="widget" alt="Chat widget open on a store website" className="w-full rounded-2xl border border-slate-200 shadow-xl dark:border-slate-800">
//         <div className={`${card} mx-auto max-w-sm overflow-hidden shadow-xl`}>
//           <div className="bg-teal-600 px-4 py-3 text-white">
//             <p className="text-sm font-semibold">Glow Support</p>
//             <p className="text-xs text-teal-50">Usually replies instantly</p>
//           </div>
//           <div className="space-y-3 bg-slate-50 p-4 dark:bg-slate-950">
//             <Bubble who="ai">Hello! How can I help you today?</Bubble>
//             <Bubble who="customer">Can I pay with Easypaisa?</Bubble>
//             <Bubble who="ai">According to our information: We accept cash on delivery, Visa, Mastercard, JazzCash and Easypaisa.</Bubble>
//           </div>
//         </div>
//         </Pic>
//       </Row>
//       <Row
//         flip
//         title="Never lose a conversation"
//         text="When a customer asks for a person, the chat goes to your team's queue. If nobody is online, a ticket is created for them automatically."
//         points={[
//           ['Online and offline.', 'Agents choose when they take chats.'],
//           ['Full history.', 'The agent sees everything the assistant already said.'],
//           ['Email updates.', 'Customers who share an email hear back when you reply to their ticket.'],
//         ]}
//       >
//         <div className={`${card} mx-auto max-w-sm space-y-3 p-5 shadow-xl`}>
//           <Bubble who="customer">Where is my order?</Bubble>
//           <Bubble who="ai">To look up your order I need your order number. Would you like to talk to a human agent?</Bubble>
//           <Bubble who="customer">Yes please</Bubble>
//           <Bubble who="system">Ticket TKT-4F8K2Q1A created</Bubble>
//         </div>
//       </Row>
//     </>
//   )
// }

// /* ---------- assistant ---------- */

// const ASSISTANT = [
//   ['Answer from your policies', 'Returns, delivery and payment answers come from the knowledge you add.', [['customer', 'How many days do I have to return an item?'], ['ai', 'According to our information: Returns are accepted within 7 days of delivery.']]],
//   ['Hand over to a person', 'Customers can ask for an agent at any point, in plain words.', [['customer', 'I want to talk to a human agent'], ['ai', "Sure, I'm connecting you with a human agent. Please wait a moment."], ['system', 'Waiting for a team member']]],
//   ['Say when it does not know', 'If your knowledge has no answer, it says so instead of guessing.', [['customer', 'What is the weather like today?'], ['ai', "I couldn't find an answer to that in my information. Would you like to talk to a human agent?"]]],
// ]

// function Assistant() {
//   const [i, setI] = useState(0)
//   const [shown, setShown] = useState(1)
//   useEffect(() => {
//     if (reduced()) {
//       setShown(99)
//       return
//     }
//     setShown(1)
//     const ids = ASSISTANT[i][2].slice(1).map((_, k) => setTimeout(() => setShown(k + 2), 700 * (k + 1)))
//     return () => ids.forEach(clearTimeout)
//   }, [i])
//   return (
//     <section id="ai" className="scroll-mt-20 bg-slate-900 text-white dark:bg-slate-900/60">
//       <div className="mx-auto grid max-w-6xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2">
//         <div>
//           <h2 className="text-3xl font-bold tracking-tight sm:text-4xl">An assistant that sticks to what you wrote</h2>
//           <p className="mt-4 text-slate-300">It answers from your knowledge base and only says what it can back up. Tap through what it handles.</p>
//           <div className="mt-8 space-y-3" role="tablist" aria-label="Assistant abilities">
//             {ASSISTANT.map(([t, d], n) => (
//               <button
//                 key={t}
//                 type="button"
//                 role="tab"
//                 aria-selected={i === n}
//                 onClick={() => setI(n)}
//                 className={`block w-full rounded-xl border p-4 text-left transition ${i === n ? 'border-teal-400 bg-white/5' : 'border-white/10 hover:bg-white/5'}`}
//               >
//                 <span className="font-semibold">{t}</span>
//                 <span className="mt-1 block text-sm text-slate-400">{d}</span>
//               </button>
//             ))}
//           </div>
//         </div>
//         <div className="rounded-2xl border border-white/10 bg-slate-950 p-5 shadow-2xl">
//           <div className="mb-4 flex items-center gap-3 border-b border-white/10 pb-4">
//             <span className="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-teal-500 to-emerald-600 text-sm font-bold">R</span>
//             <div>
//               <p className="text-sm font-semibold">Replio assistant</p>
//               <p className="text-xs text-emerald-400">Replies instantly</p>
//             </div>
//           </div>
//           <div className="min-h-48 space-y-3">
//             {ASSISTANT[i][2].slice(0, shown).map(([who, text]) => (
//               <Bubble key={text} who={who} dark>
//                 {text}
//               </Bubble>
//             ))}
//           </div>
//         </div>
//       </div>
//     </section>
//   )
// }

// /* ---------- numbers ---------- */

// const PERIODS = { 7: ['58', '68%', '2'], 30: ['248', '71%', '3'], 90: ['690', '66%', '5'] }

// function Numbers() {
//   const [p, setP] = useState(30)
//   return (
//     <Section id="numbers" title="Numbers you can act on" subtitle="See how many chats the assistant handled and what is waiting for your team. Sample figures shown.">
//       <div className="mb-6 flex justify-center gap-2" role="group" aria-label="Period">
//         {Object.keys(PERIODS).map((d) => (
//           <button key={d} type="button" aria-pressed={String(p) === d} onClick={() => setP(Number(d))} className={`rounded-lg px-4 py-2 text-sm font-medium ${String(p) === d ? 'bg-teal-600 text-white' : 'border border-slate-200 dark:border-slate-700'}`}>
//             {d} days
//           </button>
//         ))}
//       </div>
//       <div className="mx-auto grid max-w-3xl gap-4 sm:grid-cols-3">
//         {['Chats', 'Handled by the assistant', 'Waiting for a person'].map((l, n) => (
//           <Stat key={l} count label={l} value={PERIODS[p][n]} />
//         ))}
//       </div>
//     </Section>
//   )
// }

// /* ---------- who it is for ---------- */

// const PEOPLE = [
//   ['owner', 'Store owners', 'Set up your workspace in minutes and add your policies.', 'A store owner packing an order'],
//   ['agent', 'Support teams', 'Pick up the chats that need a person, with the full history.', 'A support agent at her desk'],
//   ['customer', 'Customers', 'Get an answer straight away, on any device.', 'A customer chatting on her phone'],
// ]

// function People() {
//   return (
//     <Section id="who" title="Made for online stores" subtitle="Photos are illustrative.">
//       <div className="grid gap-6 md:grid-cols-3">
//         {PEOPLE.map(([img, t, d, alt]) => (
//           <div key={t}>
//             <Pic name={img} w={1000} h={558} alt={alt} className="aspect-[4/3] w-full rounded-2xl object-cover" />
//             <h3 className="mt-4 font-semibold">{t}</h3>
//             <p className={`mt-1 text-sm ${muted}`}>{d}</p>
//           </div>
//         ))}
//       </div>
//     </Section>
//   )
// }

// /* ---------- team features ---------- */

// const TEAM = [
//   ['Numbered tickets', 'Status, assignee and replies for every request.', 'M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4Z'],
//   ['Assign to a teammate', 'Hand a chat or ticket to the right person.', 'M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
//   ['Roles and access', 'Owner, manager and agent see only what they need.', 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z'],
//   ['Online status', 'Agents switch online or offline in one click.', 'M12 2v10M6.3 6.3a8 8 0 1 0 11.4 0'],
//   ['Knowledge base', 'Add text or a file and the assistant uses it.', 'M5 4h10l4 4v12H5zM9 12h6M9 16h6'],
//   ['Email updates', 'Customers and your team hear about new tickets.', 'M3 6h18v12H3zM3 7l9 6 9-6'],
//   ['Plan limits', 'See team, knowledge and chat usage at a glance.', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
//   ['Embeddable chat', 'Add the chat to your site with one line.', 'M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z'],
// ]

// function TeamGrid() {
//   return (
//     <Section id="features" title="Built for teams that take speed seriously" subtitle="The everyday tools of a help desk, without leaving the conversation.">
//       <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
//         {TEAM.map(([t, d, icon]) => (
//           <div key={t} className={`${card} p-5`}>
//             <span className="grid h-10 w-10 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300">
//               <Icon d={icon} />
//             </span>
//             <h3 className="mt-4 font-semibold">{t}</h3>
//             <p className={`mt-1 text-sm ${muted}`}>{d}</p>
//           </div>
//         ))}
//       </div>
//       <p className={`mt-8 text-center text-sm ${muted}`}>Coming next: Shopify and WooCommerce order lookups, and WhatsApp.</p>
//     </Section>
//   )
// }

// function Security() {
//   const items = ['Every business has its own isolated data', 'Role-based access for owners, managers and agents', 'Store keys are stored encrypted and never shown again', 'Rate limits protect the chat from abuse']
//   return (
//     <section className="border-y border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/40">
//       <div className="mx-auto grid max-w-6xl gap-8 px-4 py-16 sm:px-6 lg:grid-cols-2">
//         <div>
//           <h2 className="text-3xl font-bold tracking-tight">Secure by default</h2>
//           <p className={`mt-3 ${muted}`}>Your customers trust you with their questions. We keep each business separate.</p>
//         </div>
//         <ul className="grid gap-3 sm:grid-cols-2">
//           {items.map((x) => (
//             <li key={x} className={`${card} flex gap-3 p-4 text-sm`}>
//               <span className="text-teal-600 dark:text-teal-400">&#10003;</span>
//               {x}
//             </li>
//           ))}
//         </ul>
//       </div>
//     </section>
//   )
// }

// /* ---------- pricing, faq, cta ---------- */

// const PLANS = [
//   ['Free trial', '14 days, no card needed', ['Inbox and tickets', 'Knowledge base', 'Team invitations'], 'Start free trial', '/register', false],
//   ['Starter', 'For small stores', ['Everything in the trial', 'Higher team and chat limits', 'Email support'], 'Talk to sales', '/contact', true],
//   ['Growth', 'For growing teams', ['Everything in Starter', 'Larger limits', 'Priority onboarding'], 'Talk to sales', '/contact', false],
// ]

// function Pricing() {
//   return (
//     <Section id="pricing" title="Start free, upgrade when you are ready" subtitle="Plans are set up with our team, so the limits fit your store.">
//       <div className="mx-auto grid max-w-5xl gap-6 md:grid-cols-3">
//         {PLANS.map(([name, note, items, cta, to, hot]) => (
//           <div key={name} className={`flex flex-col rounded-2xl border p-6 ${hot ? 'border-teal-500 bg-teal-50/50 shadow-lg dark:bg-teal-500/5' : 'border-slate-200 dark:border-slate-800'}`}>
//             <h3 className="text-lg font-semibold">{name}</h3>
//             <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{note}</p>
//             <ul className="mt-6 flex-1 space-y-3 text-sm">
//               {items.map((x) => (
//                 <li key={x} className="flex gap-2">
//                   <span className="text-teal-600 dark:text-teal-400">&#10003;</span>
//                   {x}
//                 </li>
//               ))}
//             </ul>
//             <Link to={to} className={`mt-8 rounded-xl px-4 py-2.5 text-center text-sm font-semibold ${hot ? 'bg-teal-600 text-white hover:bg-teal-700' : 'border border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800'}`}>
//               {cta}
//             </Link>
//           </div>
//         ))}
//       </div>
//     </Section>
//   )
// }

// const FAQS = [
//   ['Does the assistant make things up?', 'It answers only from the knowledge you add. When it cannot find an answer, it says so and offers a person.'],
//   ['Which language does it reply in?', 'English.'],
//   ['What if no agent is online?', 'The customer is told, and a ticket is created so nobody is left without a follow-up.'],
//   ['Is my data separate from other businesses?', 'Yes. Every business has its own isolated data, knowledge, chats and team.'],
//   ['Can I connect Shopify or WooCommerce?', 'Order lookups are on the roadmap and are not available yet.'],
//   ['How do paid plans work?', 'You start with a free trial. When you are ready, contact us and we set up a plan that fits.'],
// ]

// function Faq() {
//   return (
//     <Section id="faq" title="Questions, answered">
//       <div className="mx-auto max-w-3xl divide-y divide-slate-200 rounded-2xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
//         {FAQS.map(([q, a]) => (
//           <details key={q} className="group p-5">
//             <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">
//               {q}
//               <span className="text-slate-400 transition group-open:rotate-45">+</span>
//             </summary>
//             <p className={`mt-3 text-sm leading-relaxed ${muted}`}>{a}</p>
//           </details>
//         ))}
//       </div>
//     </Section>
//   )
// }

// function Cta() {
//   return (
//     <section className="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
//       <div className="rounded-3xl bg-gradient-to-br from-teal-600 to-emerald-600 px-6 py-14 text-center text-white">
//         <h2 className="text-3xl font-bold tracking-tight sm:text-4xl">Give your customers instant answers</h2>
//         <p className="mx-auto mt-3 max-w-xl text-teal-50">Set up your workspace in minutes and let your team focus on conversations that need a person.</p>
//         <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
//           <Link to="/register" className="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-teal-700 hover:bg-teal-50">Start free trial</Link>
//           <Link to="/contact" className="rounded-xl border border-white/60 px-6 py-3 text-sm font-semibold hover:bg-white/10">Talk to sales</Link>
//         </div>
//       </div>
//     </section>
//   )
// }

// export default function Landing() {
//   return (
//     <div className="min-h-screen">
//       <Navbar />
//       <main>
//         <Hero />
//         <Tour />
//         <Rows />
//         <Assistant />
//         <Numbers />
//         <People />
//         <TeamGrid />
//         <Security />
//         <Pricing />
//         <Faq />
//         <Cta />
//       </main>
//       <Footer />
//     </div>
//   )
// }
import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import './Landing.css'

const photo = (id, w = 900) => `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&w=${w}&q=80`
const P = {
  agent: '1766066014237-00645c74e9c6',
  duo: '1626863905121-3b0c0ed7b94c',
  shop: '1556745753-b2904692b3cd',
  man: '1712159018726-4564d92f3ec2',
  office: '1560264280-88b68371db39',
  store: '1762401244552-9eb61a7f9416',
  headset: '1553775282-20af80779df7',
  desk: '1454165804606-c3d57bc86b40',
}
const WALL = [P.agent, P.duo, P.shop, P.man, P.office, P.store, P.headset]
const TOP = ['Start your 14 day free trial', 'AI answers, human backup', 'Chat widget for your website']
const STRIP = ['Website chat', 'Shared inbox', 'Tickets', 'Knowledge base', 'Team roles']
const COUNTS = [[14, 'Day free trial'], [3, 'Team roles'], [1, 'Script tag to embed']]

const PROBLEMS = [
  ['Tired of answering', 'the same questions?', 'Replio answers return, delivery and payment questions from the knowledge you add.', P.shop],
  ['Customers waiting', 'for a person?', 'The chat joins your team queue. If nobody is online, a ticket is created.', P.desk],
  ['Losing track of', 'requests?', 'Chats and numbered tickets stay in one workspace with their full history.', P.office],
]
const ROLES = [
  ['Business owner', 'Set up your workspace, add your policies and invite your team.', P.store],
  ['Manager', 'Assign chats and tickets and see what is waiting for your team.', P.duo],
  ['Support agent', 'Go online, pick up chats with the full history and reply.', P.man],
]
const SERVICES = [
  ['Smart', 'AI chatbot', 'Answers from your own policies and says so when it does not know.', ['Your knowledge', 'Your colors', 'Welcome message', 'English replies'], P.headset],
  ['Reliable', 'human support', 'Customers can ask for a person at any point, in plain words.', ['Handover', 'Queue', 'Tickets', 'Email updates'], P.duo],
  ['One shared', 'workspace', 'Give each teammate the access they need.', ['Inbox', 'Roles', 'Online status', 'Plan limits'], P.desk],
]
const SCREENS = [
  ['dashboard', 'Dashboard', 'See how support is doing.'],
  ['inbox', 'Shared inbox', 'Reply to customers from one place.'],
  ['tickets', 'Tickets', 'Track status and assignee.'],
  ['knowledge', 'Knowledge base', 'Organize the answers your team relies on.'],
  ['team', 'Team', 'Invite members and assign conversations.'],
  ['widget', 'Chat widget', 'Help shoppers right inside your store.'],
]
const PLANS = [
  ['Free trial', '14 days, no card needed', ['Inbox and tickets', 'Knowledge base', 'Team invitations'], 'Start free trial', '/register'],
  ['Starter', 'For small stores', ['Everything in the trial', 'Higher team and chat limits', 'Email support'], 'Talk to sales', '/contact'],
  ['Growth', 'For growing teams', ['Everything in Starter', 'Larger limits', 'Priority onboarding'], 'Talk to sales', '/contact'],
]
const FAQS = [
  ['Does the assistant make things up?', 'It answers from the knowledge you add. When it cannot find an answer, it says so and offers a person.'],
  ['Which language does it reply in?', 'English.'],
  ['What if no agent is online?', 'The customer is told, and a ticket is created.'],
  ['Is my business data separate?', 'Yes. Every business has its own knowledge, chats and team.'],
  ['Can I connect Shopify, WooCommerce or WhatsApp?', 'Order lookups and WhatsApp are coming soon and are not available yet.'],
]
const QA = [
  ['How long do I have to return an item?', 'Demo answer: returns are accepted within 7 days of delivery.'],
  ['Which payments do you accept?', 'Demo answer: cash on delivery and cards.'],
  ['Talk to a person', 'No problem. I am connecting you to a support agent.'],
]

function Ticker({ items, className }) {
  return (
    <div className={`ticker ${className}`}>
      <div>{[...items, ...items].map((t, i) => <span key={i}>{t}</span>)}</div>
    </div>
  )
}

function Count({ to }) {
  const [n, setN] = useState(0)
  useEffect(() => {
    const id = setInterval(() => setN((v) => Math.min(to, v + 1)), 90)
    return () => clearInterval(id)
  }, [to])
  return <strong>{n}</strong>
}

function Screens() {
  const box = useRef(null)
  useEffect(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    const move = () => {
      box.current?.querySelectorAll('.shot').forEach((s) => {
        const top = s.getBoundingClientRect().top
        const p = Math.min(1, Math.max(0, (window.innerHeight - top) / (window.innerHeight - 100)))
        s.firstElementChild.style.transform = `rotateX(${(1 - p) * 28}deg) scale(${0.82 + p * 0.18})`
      })
    }
    move()
    window.addEventListener('scroll', move, { passive: true })
    window.addEventListener('resize', move)
    return () => {
      window.removeEventListener('scroll', move)
      window.removeEventListener('resize', move)
    }
  }, [])
  return (
    <section id="product" className="screens">
      <div className="wrap" ref={box}>
        <h2>Inside Replio, <b>powerful results</b></h2>
        {SCREENS.map(([file, title, text]) => (
          <figure className="shot" key={file}>
            <div>
              <figcaption><b>{title}</b>{text}</figcaption>
              <img src={`/images/${file}.jpg`} alt={`Replio ${title}`} />
            </div>
          </figure>
        ))}
      </div>
    </section>
  )
}

function Chat() {
  const [open, setOpen] = useState(false)
  const [msgs, setMsgs] = useState([{ text: 'Hi there! How can I help you today?' }])
  const log = useRef(null)
  const timers = useRef([])
  useEffect(() => {
    if (log.current) log.current.scrollTop = log.current.scrollHeight
  }, [msgs, open])
  useEffect(() => () => timers.current.forEach(clearTimeout), [])
  const ask = ([q, a]) => {
    setMsgs((m) => [...m, { text: q, me: true }])
    timers.current.push(setTimeout(() => setMsgs((m) => [...m, { text: a }]), 600))
  }
  return (
    <>
      {open && (
        <div className="chat">
          <div className="chead">Replio Assistant (demo)</div>
          <div className="log" ref={log} aria-live="polite">
            {msgs.map((m, i) => <div key={i} className={m.me ? 'msg me' : 'msg'}>{m.text}</div>)}
          </div>
          <div className="quick">
            {QA.map((x) => <button type="button" key={x[0]} onClick={() => ask(x)}>{x[0]}</button>)}
          </div>
        </div>
      )}
      <button type="button" className="fab" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
        {open ? 'Close chat' : 'Chat with us'}
      </button>
    </>
  )
}

export default function Landing() {
  return (
    <div className="rp">
      <Ticker items={TOP} className="top" />

      <header>
        <div className="wrap">
          <Link to="/" className="logo">Replio<i>.</i></Link>
          <nav>
            <a href="#solutions">Solutions</a>
            <a href="#services">Services</a>
            <a href="#product">Product</a>
            <a href="#pricing">Pricing</a>
            <a href="#faq">FAQ</a>
          </nav>
          <div className="auth">
            <Link to="/login" className="login">Log in</Link>
            <Link to="/register" className="pill">Start free trial</Link>
          </div>
        </div>
      </header>

      <div className="mast">
        <div className="wall" aria-hidden="true">
          {[0, 1, 2, 3, 4].map((c) => (
            <div className="col" key={c}>
              {[0, 1, 2, 3, 4].map((i) => <img key={i} src={photo(WALL[(c * 2 + i) % WALL.length], 500)} alt="" />)}
            </div>
          ))}
        </div>
        <div className="wrap">
          <h1>Crafting <b>effortless support</b> with AI for <b>online stores</b></h1>
          <p>Replio answers customers from your own policies and hands over to your team when a human touch is needed.</p>
          <Link to="/register" className="pill">Let's talk</Link>
          <div className="counts">
            {COUNTS.map(([n, label]) => (
              <div key={label}><Count to={n} /><span>{label}</span></div>
            ))}
          </div>
        </div>
      </div>

      <Ticker items={STRIP} className="brands" />

      <section id="solutions" className="light">
        <div className="wrap">
          <h2>Outcome-driven support for <b>growing stores</b></h2>
          {PROBLEMS.map(([a, b, text, img]) => (
            <div className="card" key={a}>
              <div><h3>{a} <b>{b}</b></h3><p>{text}</p></div>
              <div className="ph"><img src={photo(img)} alt="" /></div>
            </div>
          ))}
        </div>
      </section>

      <section>
        <div className="wrap">
          <h2>One platform that <b>fits every role</b></h2>
          <div className="flips">
            {ROLES.map(([title, text, img]) => (
              <div className="flip" tabIndex={0} key={title}>
                <div className="inner">
                  <div className="face front"><img src={photo(img, 700)} alt="" /><h3><b>{title}</b></h3></div>
                  <div className="face back">{text}</div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="formula">
        <div className="wrap">
          <h2>Our <b>Replio formula</b></h2>
          <div className="bento">
            <div className="box pic wide tall"><img src={photo(P.agent, 1100)} alt="Smiling support agent" /></div>
            <div className="box hot"><strong>2</strong>ways to teach the AI: text or file</div>
            <div className="box white"><strong>1</strong>shared inbox for your team</div>
            <div className="box wide"><h3><b>AI first, human when needed</b></h3>The agent sees everything the assistant already said.</div>
          </div>
        </div>
      </section>

      <section id="services" className="light">
        <div className="wrap">
          <h2>Brand. Support. Tech. <b>Integrated with AI</b></h2>
          {SERVICES.map(([a, b, text, list, img]) => (
            <div className="service" key={b}>
              <div className="ph"><img src={photo(img)} alt="" /></div>
              <div>
                <h3>{a} <b>{b}</b></h3>
                <p>{text}</p>
                <ul className="slash">{list.map((x) => <li key={x}>{x}</li>)}</ul>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="ind">
        <div className="wrap">
          <h2>Made for every kind of <b>online store</b></h2>
          {['Fashion', 'Beauty', 'Electronics', 'Grocery', 'Home decor', 'Books', 'Sports'].map((x) => <span key={x}>{x}</span>)}
        </div>
      </section>

      <Screens />

      <section id="pricing">
        <div className="wrap">
          <h2>Start free, <b>upgrade when ready</b></h2>
          <div className="plans">
            {PLANS.map(([name, note, items, cta, to]) => (
              <div className="plan" key={name}>
                <h3><b>{name}</b></h3>
                <p>{note}</p>
                <ul>{items.map((x) => <li key={x}>{x}</li>)}</ul>
                <Link to={to} className="pill">{cta}</Link>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section id="faq">
        <div className="wrap faq">
          <div>
            <h2>Frequently asked <b>questions</b></h2>
            <div className="ph"><img src={photo(P.agent, 800)} alt="" /></div>
          </div>
          <div>
            {FAQS.map(([q, a]) => (
              <details key={q}><summary>{q}</summary><p>{a}</p></details>
            ))}
          </div>
        </div>
      </section>

      <div className="cta">
        <div className="wrap">
          <h2>Let's give wings <b>to your store!</b></h2>
          <Link to="/contact" className="pill">Talk to sales</Link>
        </div>
      </div>

      <footer>
        <div className="wrap cols">
          <div><strong>Replio</strong>Customer support for online stores.</div>
          <div><strong>Product</strong><a href="#solutions">Solutions</a><a href="#product">Screens</a><a href="#pricing">Pricing</a></div>
          <div><strong>Account</strong><Link to="/login">Log in</Link><Link to="/register">Register</Link></div>
          <div><strong>Contact</strong><Link to="/contact">Talk to sales</Link></div>
        </div>
        <div className="giant">Replio.</div>
      </footer>

      <Chat />
    </div>
  )
}