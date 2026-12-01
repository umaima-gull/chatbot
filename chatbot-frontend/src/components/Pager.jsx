import './Pager.css'

export default function Pager({ page, last, onPage }) {
  if (!last || last <= 1) return null

  return (
    <div className="pg">
      <button type="button" disabled={page <= 1} onClick={() => onPage(page - 1)}>Previous</button>
      <span>Page {page} of {last}</span>
      <button type="button" disabled={page >= last} onClick={() => onPage(page + 1)}>Next</button>
    </div>
  )
}