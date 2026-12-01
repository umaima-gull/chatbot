export default function ErrorBox({ error }) {
  if (!error) return null

  const expired = error.status === 402

  return (
    <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
      {expired ? (
        <>
          <p className="font-semibold">Your trial or subscription has ended.</p>
          <p className="mt-1">Please contact sales to activate a plan. Your data is safe and will be there when you come back.</p>
        </>
      ) : (
        <p>{error.message}</p>
      )}
    </div>
  )
}