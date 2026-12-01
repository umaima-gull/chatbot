import { useRef, useState } from 'react'

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'
const SERVER = new URL(API_URL, window.location.href).origin

export default function EmbedCard({ bot }) {
  const area = useRef(null)
  const [copied, setCopied] = useState(false)

  const snippet = `<script src="${SERVER}/widget.js" data-key="${bot.public_key}" defer></script>`

  async function copy() {
    try {
      await navigator.clipboard.writeText(snippet)
      setCopied(true)
      setTimeout(() => setCopied(false), 2000)
    } catch {
      area.current?.select()
    }
  }

  return (
    <div className="space-y-3 rounded-2xl border border-slate-200 p-5 text-sm dark:border-slate-800">
      <h2 className="font-semibold">Add the chat to your website</h2>
      <p className="text-slate-600 dark:text-slate-400">
        Paste this just before the closing &lt;/body&gt; tag on every page where the chat should appear. The button uses your
        brand color and the name and welcome message above.
      </p>

      <textarea
        ref={area}
        readOnly
        value={snippet}
        rows={3}
        onFocus={(e) => e.target.select()}
        className="w-full resize-none rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-900"
      />

      <div className="flex flex-wrap items-center gap-3">
        <button
          type="button"
          onClick={copy}
          className="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
        >
          {copied ? 'Copied' : 'Copy code'}
        </button>
        <a
          href={`/widget-demo.html?key=${encodeURIComponent(bot.public_key)}`}
          target="_blank"
          rel="noreferrer"
          className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
        >
          Open demo page
        </a>
      </div>

      <p className="text-xs text-slate-500 dark:text-slate-400">
        Add {'data-position="left"'} to the script tag to show the button on the left. If the chatbot is turned off, the
        button does not appear. Changes to name, color or welcome message show up when the page is reloaded.
      </p>
    </div>
  )
}