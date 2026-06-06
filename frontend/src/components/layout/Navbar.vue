<!-- Struktur utama UI komponen ini -->
<template>
  <nav
    class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-light-border transition-shadow duration-300"
    :class="{ 'shadow-md': scrolled }"
  >
    <div class="section-container flex items-center justify-between h-14">
      <!-- Logo -->
      <a href="/" class="flex items-center gap-2 group" id="navbar-logo">
        <img
          src="/images/logo-rs.jpg"
          alt="Logo RS Umum Rahman Rahim"
          class="h-8 w-8 rounded-full object-cover ring-2 ring-primary/20 group-hover:ring-action transition-all duration-300"
        />
        <div class="hidden sm:block">
          <span class="text-primary font-bold text-sm leading-tight block">RS Umum Rahman Rahim</span>
          <span class="text-action text-xs font-medium">Sistem ARIA</span>
        </div>
      </a>

      <!-- Desktop Navigation -->
      <div v-if="!isAuthPage" class="hidden lg:flex items-center gap-1">
        <router-link
          v-for="link in navLinks"
          :key="link.id"
          :to="link.to"
          :id="link.id"
          class="px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-200 text-gray-text hover:text-primary hover:bg-mint/50"
          active-class="!text-primary !bg-mint"
        >
          {{ link.label }}
        </router-link>
      </div>

      <!-- Right Actions -->
      <div v-if="!isAuthPage" class="flex items-center gap-3">
        <router-link
          to="/login"
          id="btn-masuk"
          class="hidden sm:inline-flex text-sm font-medium text-gray-text hover:text-primary transition-colors duration-200 px-4 py-2"
        >
          Masuk
        </router-link>
        <button
          id="btn-ambil-antrean-nav"
          @click="$router.push('/ambil-antrean')"
          class="bg-action hover:bg-action-hover text-white text-sm font-medium px-4 py-2 rounded-lg transition-all duration-300 hover:shadow-sm active:scale-95"
        >
          Ambil Antrean
        </button>

        <!-- Mobile hamburger -->
        <button
          id="btn-mobile-menu"
          class="lg:hidden p-2 rounded-md hover:bg-mint transition-colors"
          @click="mobileOpen = !mobileOpen"
        >
          <Menu v-if="!mobileOpen" class="w-5 h-5 text-dark" />
          <X v-else class="w-5 h-5 text-dark" />
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 -translate-y-2"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 -translate-y-2"
    >
      <div
        v-if="mobileOpen"
        class="lg:hidden bg-white border-t border-light-border shadow-lg"
      >
        <div class="section-container py-4 space-y-1">
          <router-link
            v-for="link in navLinks"
            :key="link.id"
            :to="link.to"
            class="block px-4 py-3 text-sm font-medium rounded-xl transition-colors text-gray-text hover:text-primary hover:bg-mint/50"
            active-class="!text-primary !bg-mint"
            @click="mobileOpen = false"
          >
            {{ link.label }}
          </router-link>
          <router-link to="/login" class="block mt-3 text-sm font-medium text-gray-text hover:text-primary py-3 px-4 rounded-xl hover:bg-mint/50 text-left" @click="mobileOpen = false">
            Masuk
          </router-link>
        </div>
      </div>
    </transition>
  </nav>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import { Menu, X } from 'lucide-vue-next'

// Inisialisasi route buat ngambil parameter dari URL
const route = useRoute()
// Bikin computed property 'isAuthPage' yang otomatis ngalkulasi ulang kalau state berubah
const isAuthPage = computed(() => {
  return route.path === '/login' || route.path === '/register' || route.path === '/ambil-antrean'
})

// Bikin state reaktif 'scrolled' buat nyimpen data / status UI

const scrolled = ref(false)
// Bikin state reaktif 'mobileOpen' buat nyimpen data / status UI
const mobileOpen = ref(false)

const navLinks = [
  { id: 'nav-beranda', label: 'Beranda', to: '/' },
  { id: 'nav-jadwal-poli', label: 'Jadwal Poli', to: '/#jadwal-poli' },
  { id: 'nav-profil-rs', label: 'Profil RS', to: '/profil-rs' },
  { id: 'nav-kontak', label: 'Kontak', to: '/#footer' },
]

// Fungsi 'handleScroll' buat nge-handle event Scroll (klik/submit/dll)

const handleScroll = () => {
  scrolled.value = window.scrollY > 10
}

// Bakal jalan otomatis pas komponen udah selesai di-render di browser (mounted)

onMounted(() => window.addEventListener('scroll', handleScroll))
onUnmounted(() => window.removeEventListener('scroll', handleScroll))
</script>
