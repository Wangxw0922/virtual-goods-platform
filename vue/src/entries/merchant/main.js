import { createApp } from 'vue'
import { createPinia } from 'pinia'
import '@/shared/styles/tailwind.css'
import '@/shared/styles/global.css'
import '@/shared/styles/animations.css'
import router from './router'
import App from './App.vue'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

app.mount('#app')
