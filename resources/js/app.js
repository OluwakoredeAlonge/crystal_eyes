import Alpine from 'alpinejs'

import './refs'
import './util'
import './api'
import './password-toggle'
import './tooltip'
import { copyText } from './clipboard'
window.copyText = copyText
import { keepGuestPageFresh } from './session'
import { registerStore } from './store'
import { registerShell } from './pages/shell'
import { registerQueues } from './pages/queues'
import { registerTriage } from './pages/triage'
import { registerConsult } from './pages/consult'
import { registerRecords } from './pages/records'
import { registerInventory } from './pages/inventory'
import { registerStaff } from './pages/staff'

window.Alpine = Alpine

// Guest pages (login, password reset) have no EMR context; only wire the app on authenticated screens.
if (window.EMR) {
  registerStore(Alpine)
  registerShell(Alpine)
  registerQueues(Alpine)
  registerTriage(Alpine)
  registerConsult(Alpine)
  registerRecords(Alpine)
  registerInventory(Alpine)
  registerStaff(Alpine)
}

// Guest pages (sign in, set-up, reset): quietly refresh before their security token expires.
if (!window.EMR) keepGuestPageFresh()

Alpine.start()
