export interface UserProfileSettings {
  send_allocation_email: boolean
  view_custom_allocations: boolean
  view_umai_portfolios: boolean
  trading_access_enabled: boolean
}

export interface UserProfile {
  id: number
  name: string
  email: string
  type: string
  account_setup_pending: boolean
  roles: string[]
  settings: UserProfileSettings
}
