import { Navigate, Route, Routes } from 'react-router-dom'
import AppLayout from './components/AppLayout.jsx'
import ProtectedRoute from './components/ProtectedRoute.jsx'
import { useAuth } from './auth.jsx'
import { canAccess } from './nav.js'
import AcceptInvitation from './pages/AcceptInvitation.jsx'
import BusinessDetail from './pages/app/BusinessDetail.jsx'
import Businesses from './pages/app/Businesses.jsx'
import Chatbot from './pages/app/Chatbot.jsx'
import Home from './pages/app/Home.jsx'
import Inbox from './pages/app/Inbox.jsx'
import Knowledge from './pages/app/Knowledge.jsx'
import Plans from './pages/app/Plans.jsx'
import SalesRequests from './pages/app/SalesRequests.jsx'
import Stores from './pages/app/Stores.jsx'
import Team from './pages/app/Team.jsx'
import Tickets from './pages/app/Tickets.jsx'
import ContactSales from './pages/ContactSales.jsx'
import Landing from './pages/Landing.jsx'
import Login from './pages/Login.jsx'
import Placeholder from './pages/Placeholder.jsx'
import Register from './pages/Register.jsx'
import ForgotPassword from './pages/ForgotPassword.jsx'
import ResetPassword from './pages/ResetPassword.jsx'
import Orders from './pages/app/Orders.jsx'

// Jis role ke menu mein ye screen nahi, usay Home par bhej dete hain
function RequireAccess({ to, children }) {
  const { roles } = useAuth()

  if (!canAccess(roles, to)) return <Navigate to="/app" replace />

  return children
}

const guard = (to, element) => <RequireAccess to={to}>{element}</RequireAccess>

export default function App() {
  return (
    <Routes>
      <Route path="/" element={<Landing />} />
      <Route path="/login" element={<Login />} />
      <Route path="/forgot-password" element={<ForgotPassword />} />
<Route path="/reset-password" element={<ResetPassword />} />
      <Route path="/register" element={<Register />} />
      <Route path="/contact" element={<ContactSales />} />
      <Route path="/accept-invitation" element={<AcceptInvitation />} />

      <Route
        path="/app"
        element={
          <ProtectedRoute>
            <AppLayout />
          </ProtectedRoute>
        }
      >
        <Route index element={<Home />} />

        <Route path="inbox" element={guard('/app/inbox', <Inbox />)} />
        <Route path="inbox/:id" element={guard('/app/inbox', <Inbox />)} />
        <Route path="tickets" element={guard('/app/tickets', <Tickets />)} />
        <Route path="tickets/:id" element={guard('/app/tickets', <Tickets />)} />
        <Route path="team" element={guard('/app/team', <Team />)} />
        <Route path="chatbot" element={guard('/app/chatbot', <Chatbot />)} />
        <Route path="knowledge" element={guard('/app/knowledge', <Knowledge />)} />
        <Route path="stores" element={guard('/app/stores', <Stores />)} />
        <Route path="orders" element={guard('/app/orders', <Orders />)} />
        <Route path="businesses" element={guard('/app/businesses', <Businesses />)} />
        <Route path="businesses/:id" element={guard('/app/businesses', <BusinessDetail />)} />
        <Route path="plans" element={guard('/app/plans', <Plans />)} />
        <Route path="sales" element={guard('/app/sales', <SalesRequests />)} />
      </Route>

      <Route path="*" element={<Placeholder title="Page not found" />} />
    </Routes>
  )
}