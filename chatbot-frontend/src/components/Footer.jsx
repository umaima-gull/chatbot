import Logo from './Logo.jsx'
import { BRAND } from '../brand.js'

export default function Footer() {
  return (
    <footer className="border-t border-slate-200 dark:border-slate-800">
      <div className="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 py-10 sm:flex-row sm:items-center sm:px-6">
        <div className="space-y-2">
          <Logo />
          <p className="max-w-xs text-sm text-slate-500 dark:text-slate-400">{BRAND.tagline}</p>
        </div>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          &copy; {new Date().getFullYear()} {BRAND.name}. All rights reserved.
        </p>
      </div>
    </footer>
  )
}