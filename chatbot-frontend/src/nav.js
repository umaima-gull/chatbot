const HOME_ICON = 'M4 13h6V4H4zM14 20h6v-9h-6zM14 4v4h6V4zM4 20h6v-3H4z'

const ITEMS = {
  overview: { to: '/app', label: 'Overview', icon: HOME_ICON },
  home: { to: '/app', label: 'Home', icon: HOME_ICON },
  inbox: { to: '/app/inbox', label: 'Inbox', icon: 'M4 5h16v11h-5l-3 3-3-3H4z' },
  tickets: {
    to: '/app/tickets',
    label: 'Tickets',
    icon: 'M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4Z',
  },
    orders: { to: '/app/orders', label: 'Orders', icon: 'M6 7h12l1 13H5zM9 7a3 3 0 0 1 6 0' },
  chatbot: {
    to: '/app/chatbot',
    label: 'Chatbot',
    icon: 'M12 3v3M8 6h8a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3V9a3 3 0 0 1 3-3zM9 12h.01M15 12h.01',
  },
  knowledge: { to: '/app/knowledge', label: 'Knowledge', icon: 'M5 4h10l4 4v12H5zM9 12h6M9 16h6' },
  team: { to: '/app/team', label: 'Team', icon: 'M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8' },
  stores: { to: '/app/stores', label: 'Stores', icon: 'M3 9l1-5h16l1 5M4 9v11h16V9M9 20v-6h6v6' },
  businesses: { to: '/app/businesses', label: 'Businesses', icon: 'M4 21V7l8-4 8 4v14M9 21v-6h6v6' },
  plans: { to: '/app/plans', label: 'Plans', icon: 'M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6' },
  sales: { to: '/app/sales', label: 'Sales requests', icon: 'M4 4h16v12H7l-3 3z' },
}

export function primaryRole(roles) {
  return ['super_admin', 'owner', 'manager', 'agent'].find((r) => roles.includes(r)) || null
}

export function navFor(roles) {
  switch (primaryRole(roles)) {
    case 'super_admin':
      return [ITEMS.overview, ITEMS.businesses, ITEMS.plans, ITEMS.sales]
    case 'owner':
      return [ITEMS.overview, ITEMS.inbox, ITEMS.tickets,ITEMS.orders, ITEMS.chatbot, ITEMS.knowledge, ITEMS.team, ITEMS.stores]
    case 'manager':
      return [ITEMS.overview, ITEMS.inbox, ITEMS.tickets,ITEMS.orders, ITEMS.chatbot, ITEMS.knowledge, ITEMS.team]
    case 'agent':
      return [ITEMS.home, ITEMS.inbox, ITEMS.tickets]
    default:
      return []
  }
}

export function canAccess(roles, to) {
  return navFor(roles).some((i) => i.to === to)
}

export const ROLE_LABELS = {
  super_admin: 'Super Admin',
  owner: 'Owner',
  manager: 'Manager',
  agent: 'Agent',
}