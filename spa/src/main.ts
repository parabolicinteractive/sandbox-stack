import { createApp } from 'vue'
import { VueQueryPlugin } from '@tanstack/vue-query'
import './style.css'
import App from './App.vue'

// VueQueryPlugin provides the QueryClient (the shared request cache) to every
// component via inject — useQuery/useInfiniteQuery throw without it. Tests
// install the same plugin with their own client; see OrdersTable.spec.ts.
createApp(App).use(VueQueryPlugin).mount('#app')
