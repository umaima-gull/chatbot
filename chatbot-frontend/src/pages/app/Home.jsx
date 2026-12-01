import { useAuth } from '../../auth.jsx'
import AdminOverview from './AdminOverview.jsx'
import AgentHome from './AgentHome.jsx'
import Overview from './Overview.jsx'

export default function Home() {
  const { roles } = useAuth()

  if (roles.includes('super_admin')) return <AdminOverview />
  if (roles.includes('owner') || roles.includes('manager')) return <Overview />

  return <AgentHome />
}