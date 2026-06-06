<!-- Struktur utama UI komponen ini -->
<template>
  <header class="h-20 bg-white border-b border-light-border flex items-center justify-between px-6 lg:px-8 shrink-0 sticky top-0 z-30">
    <div class="flex items-center gap-4">
      <button class="md:hidden text-gray-text hover:text-dark" @click="$emit('toggle-menu')">
        <Menu class="w-6 h-6" />
      </button>
      <div>
        <h2 class="text-xl font-bold text-dark hidden sm:block">{{ pageTitle }}</h2>
      </div>
    </div>

    <div class="flex items-center gap-4 sm:gap-6">
      <button @click="showNotifications" class="relative p-2 text-gray-text hover:text-action transition-colors rounded-full hover:bg-gray-50">
        <Bell class="w-5 h-5" />
      </button>
      
      <div class="flex items-center gap-3 pl-4 sm:pl-6 border-l border-light-border cursor-pointer group">
        <div class="w-8 h-8 bg-dark text-white rounded-full flex items-center justify-center font-bold text-sm">{{ adminName.charAt(0) }}</div>
        <div class="hidden sm:block text-left">
          <p class="text-sm font-bold text-dark group-hover:text-primary transition-colors leading-none mb-1">{{ adminName }}</p>
          <p class="text-xs text-gray-text leading-none font-medium">{{ adminRole }}</p>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import { Menu, Bell } from 'lucide-vue-next'
import { getUserData } from '../../../utils/auth'

defineProps({
  pageTitle: { type: String, required: true }
})
defineEmits(['toggle-menu'])

const userData = getUserData()
const adminName = computed(() => userData?.name || 'Administrator')
const adminRole = computed(() => userData?.role === 'admin' ? 'Super Admin' : userData?.role || 'Admin')

const showNotifications = () => {
  alert('Tidak ada notifikasi sistem saat ini.')
}
</script>
