<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-dark">Database Pasien</h1>
        <p class="text-sm text-gray-text mt-1">Kelola dan cari rekam medis pasien yang pernah Anda tangani.</p>
      </div>
      <div class="flex gap-3">
        <div class="relative">
          <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
          <input v-model="searchQuery" type="text" placeholder="Cari nama pasien atau NIK..." class="pl-10 pr-4 py-2.5 text-sm border border-light-border rounded-xl focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all bg-gray-50/50 w-72" />
        </div>
        <button class="flex items-center gap-2 bg-primary text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-primary-dark transition-colors shadow-md shadow-primary/20">
          <SlidersHorizontal class="w-4 h-4" /> Filter
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center"><UsersRound class="w-6 h-6 text-primary" /></div>
        <div>
          <p class="text-sm text-gray-text font-medium">Total Pasien</p>
          <p class="text-3xl font-bold text-dark">{{ patients.length }}</p>
        </div>
      </div>
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-[#E8F5E9] flex items-center justify-center"><UserPlus class="w-6 h-6 text-action" /></div>
        <div>
          <p class="text-sm text-gray-text font-medium">Total Kunjungan</p>
          <p class="text-3xl font-bold text-dark">{{ totalVisits }}</p>
        </div>
      </div>
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center"><CalendarCheck class="w-6 h-6 text-primary" /></div>
        <div>
          <p class="text-sm text-gray-text font-medium">Kunjungan Hari Ini</p>
          <p class="text-3xl font-bold text-dark">{{ todayVisits }}</p>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-light-border shadow-sm overflow-hidden">
      <div v-if="loading" class="text-center py-12">
        <div class="w-8 h-8 border-4 border-primary/30 border-t-primary rounded-full animate-spin mx-auto"></div>
      </div>
      <div v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-light-border bg-gray-50/50">
              <th class="text-left px-5 py-4 font-semibold text-gray-text text-xs uppercase tracking-wider">NIK / ID</th>
              <th class="text-left px-5 py-4 font-semibold text-gray-text text-xs uppercase tracking-wider">Nama Pasien</th>
              <th class="text-left px-5 py-4 font-semibold text-gray-text text-xs uppercase tracking-wider">Kunjungan Terakhir</th>
              <th class="text-left px-5 py-4 font-semibold text-gray-text text-xs uppercase tracking-wider">Diagnosa Terakhir</th>
              <th class="text-right px-5 py-4 font-semibold text-gray-text text-xs uppercase tracking-wider">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-light-border">
            <tr v-for="p in paginatedPatients" :key="p.id" class="hover:bg-mint/30 transition-colors">
              <td class="px-5 py-4 font-medium text-dark font-mono text-xs">{{ p.nik }}</td>
              <td class="px-5 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white bg-primary">{{ p.name.charAt(0) }}</div>
                  <div>
                    <p class="font-semibold text-dark">{{ p.name }}</p>
                    <p class="text-xs text-gray-text">{{ p.gender }}, {{ p.age }} thn</p>
                  </div>
                </div>
              </td>
              <td class="px-5 py-4">
                <p class="text-sm text-dark font-medium">{{ p.last_visit }}</p>
                <p class="text-xs text-gray-text">{{ p.visit_count }}x kunjungan</p>
              </td>
              <td class="px-5 py-4">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-text">{{ p.last_diagnosis }}</span>
              </td>
              <td class="px-5 py-4 text-right">
                <button class="text-sm font-semibold text-primary hover:text-primary-dark transition-colors flex items-center gap-1 ml-auto">
                  Lihat Rekam Medis <ArrowRight class="w-3.5 h-3.5" />
                </button>
              </td>
            </tr>
            <tr v-if="paginatedPatients.length === 0">
              <td colspan="5" class="px-5 py-12 text-center text-gray-text text-sm">Belum ada pasien yang ditangani.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="px-5 py-4 border-t border-light-border flex items-center justify-between">
        <p class="text-sm text-gray-text">Menampilkan {{ paginationStart }}-{{ paginationEnd }} dari {{ filteredPatients.length }} pasien</p>
        <div class="flex gap-1.5">
          <button @click="currentPage > 1 && currentPage--" :disabled="currentPage === 1" class="p-2 rounded-lg border border-light-border text-gray-text hover:bg-gray-50 disabled:opacity-40"><ChevronLeft class="w-4 h-4" /></button>
          <button v-for="p in totalPages" :key="p" @click="currentPage = p" class="w-9 h-9 rounded-lg text-sm font-semibold transition-all" :class="currentPage === p ? 'bg-primary text-white shadow-md shadow-primary/20' : 'border border-light-border text-gray-text hover:bg-gray-100'">{{ p }}</button>
          <button @click="currentPage < totalPages && currentPage++" :disabled="currentPage === totalPages" class="p-2 rounded-lg border border-light-border text-gray-text hover:bg-gray-50 disabled:opacity-40"><ChevronRight class="w-4 h-4" /></button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Search, SlidersHorizontal, UsersRound, UserPlus, CalendarCheck, ArrowRight, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { api } from '../../../utils/api'

const searchQuery = ref('')
const currentPage = ref(1)
const perPage = 10
const loading = ref(false)

const patients = ref([])
const totalVisits = ref(0)
const todayVisits = ref(0)

const fetchPatients = async () => {
  loading.value = true
  try {
    const result = await api.get('/api/doctor/patients')
    patients.value = result?.data || []
    totalVisits.value = patients.value.reduce((sum, p) => sum + (p.visit_count || 0), 0)
    const today = new Date().toISOString().split('T')[0]
    todayVisits.value = patients.value.filter(p => p.last_visit === today).length
  } catch (e) {
    console.error('Gagal fetch pasien:', e)
  } finally {
    loading.value = false
  }
}

const filteredPatients = computed(() => {
  const q = searchQuery.value.toLowerCase()
  if (!q) return patients.value
  return patients.value.filter(p => p.name.toLowerCase().includes(q) || p.nik.includes(q))
})

const totalPages = computed(() => Math.ceil(filteredPatients.value.length / perPage) || 1)
const paginationStart = computed(() => (currentPage.value - 1) * perPage + 1)
const paginationEnd = computed(() => Math.min(currentPage.value * perPage, filteredPatients.value.length))
const paginatedPatients = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredPatients.value.slice(start, start + perPage)
})

onMounted(fetchPatients)
</script>
