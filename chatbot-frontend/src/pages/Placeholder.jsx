import { Link } from 'react-router-dom'
import Logo from '../components/Logo.jsx'

export default function Placeholder({ title }) {
  return (
    <div className="grid min-h-screen place-items-center px-4">
      <div className="w-full max-w-sm space-y-6 text-center">
        <div className="flex justify-center">
          <Logo />
        </div>
        <h1 className="text-2xl font-semibold">{title}</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">This screen is coming in the next step.</p>
        <Link to="/" className="inline-block rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
          Back to home
        </Link>
      </div>
    </div>
  )
}