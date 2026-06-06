<!--
  HALAMAN UTAMA DASHBOARD ADMIN
  Redesign sesuai Figma node 241-5017.
  Menampilkan: Stat cards, Analisis Operasional (chart placeholder), Log Aktivitas, Quick Actions.
  
  TODO (Backend): 
  - Fetch statistik real-time dari API /api/admin/stats
  - Fetch log aktivitas dari API /api/admin/logs
  - Fetch data chart dari API /api/admin/analytics
-->
<template>
  <div class="space-y-6">
    <!-- Stat Cards Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
      <!-- Kunjungan Harian -->
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between mb-3">
          <div class="w-11 h-11 rounded-xl bg-primary/10 flex items-center justify-center">
            <UsersRound class="w-5 h-5 text-primary" />
          </div>
          <span class="text-xs font-semibold text-action bg-action/10 px-2 py-0.5 rounded-full flex items-center gap-1">
            <TrendingUp class="w-3 h-3" /> +12%
          </span>
        </div>
        <p class="text-xs font-semibold text-gray-text uppercase tracking-wider mb-1">Kunjungan Harian</p>
        <div class="flex items-baseline gap-1.5">
          <p class="text-3xl font-bold text-dark">{{ stats.dailyVisits.toLocaleString() }}</p>
          <span class="text-sm text-gray-text font-medium">Pasien</span>
        </div>
      </div>

      <!-- Status Sistem -->
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between mb-3">
          <div class="w-11 h-11 rounded-xl bg-action/10 flex items-center justify-center">
            <ShieldCheck class="w-5 h-5 text-action" />
          </div>
          <span class="text-xs font-bold text-white bg-action px-2.5 py-0.5 rounded-full">ONLINE</span>
        </div>
        <p class="text-xs font-semibold text-gray-text uppercase tracking-wider mb-1">Status Sistem</p>
        <p class="text-3xl font-bold text-dark">{{ stats.systemStatus }}</p>
      </div>

      <!-- Server Load -->
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between mb-3">
          <div class="w-11 h-11 rounded-xl bg-red-50 flex items-center justify-center">
            <Server class="w-5 h-5 text-error" />
          </div>
          <div class="w-12 h-2 rounded-full bg-gray-200 overflow-hidden">
            <div class="w-1/3 h-full bg-error rounded-full"></div>
          </div>
        </div>
        <p class="text-xs font-semibold text-gray-text uppercase tracking-wider mb-1">Server Load</p>
        <div class="flex items-baseline gap-1.5">
          <p class="text-3xl font-bold text-dark">{{ stats.serverLoad }}%</p>
          <span class="text-sm text-gray-text font-medium">Healthy</span>
        </div>
      </div>

      <!-- Staff Aktif -->
      <div class="bg-white rounded-2xl p-5 border border-light-border shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between mb-3">
          <div class="w-11 h-11 rounded-xl bg-primary/10 flex items-center justify-center">
            <UserCog class="w-5 h-5 text-primary" />
          </div>
        </div>
        <p class="text-xs font-semibold text-gray-text uppercase tracking-wider mb-1">Staff Aktif</p>
        <div class="flex items-baseline gap-1.5">
          <p class="text-3xl font-bold text-dark">{{ stats.activeStaff }}</p>
          <span class="text-sm text-gray-text font-medium">Petugas</span>
        </div>
      </div>
    </div>

    <!-- Analisis Operasional + Log Aktivitas -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
      <!-- Analisis Operasional (Chart Area) -->
      <div class="xl:col-span-2 bg-white rounded-2xl border border-light-border shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h3 class="text-lg font-bold text-dark">Analisis Operasional</h3>
            <p class="text-sm text-gray-text">Trafik kunjungan & efisiensi antrean 7 hari terakhir</p>
          </div>
          <select class="text-sm border border-light-border rounded-lg px-3 py-2 bg-white text-dark font-medium focus:border-primary outline-none">
            <option>7 Hari Terakhir</option>
            <option>30 Hari Terakhir</option>
            <option>Bulan Ini</option>
          </select>
        </div>
        <!-- Chart Placeholder -->
        <div class="h-64 flex items-end justify-between gap-3 px-2">
          <div v-for="(bar, index) in chartData" :key="index" class="flex-1 flex flex-col items-center gap-2">
            <div class="relative w-full group">
              <!-- Tooltip -->
              <div class="absolute -top-8 left-1/2 -translate-x-1/2 bg-dark text-white text-xs font-bold px-2 py-1 rounded-md opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10">
                {{ bar.value.toLocaleString() }}
              </div>
              <div 
                class="w-full rounded-t-lg transition-all duration-500 hover:opacity-80 cursor-pointer"
                :class="bar.isHighlight ? 'bg-primary' : 'bg-surface'"
                :style="{ height: (bar.value / maxChartValue * 200) + 'px' }"
              ></div>
            </div>
            <span class="text-xs font-semibold" :class="bar.isHighlight ? 'text-dark' : 'text-gray-text'">{{ bar.label }}</span>
          </div>
        </div>
      </div>

      <!-- Log Aktivitas -->
      <div class="bg-white rounded-2xl border border-light-border shadow-sm p-6">
        <h3 class="text-lg font-bold text-dark mb-5">Log Aktivitas</h3>
        <div class="space-y-4">
          <div v-for="(log, i) in activityLogs" :key="i" class="flex gap-3">
            <div 
              class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 mt-0.5"
              :class="log.bgColor"
            >
              <component :is="log.icon" class="w-4 h-4" :class="log.iconColor" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-bold text-dark">{{ log.title }}</p>
              <p class="text-xs text-gray-text leading-relaxed">{{ log.description }}</p>
              <p class="text-xs font-semibold mt-1" :class="log.timeColor">{{ log.time }}</p>
            </div>
          </div>
        </div>
        <button class="w-full mt-5 py-2.5 text-sm font-semibold text-gray-text border border-light-border rounded-xl hover:bg-gray-50 transition-colors">
          Lihat Semua Log
        </button>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <!-- Manajemen Pengguna (featured) -->
      <router-link to="/dashboard/admin/users" class="relative bg-primary rounded-2xl p-6 shadow-sm hover:shadow-lg transition-all group overflow-hidden">
        <div class="relative z-10">
          <h3 class="text-xl font-bold text-white mb-1">Manajemen Pengguna</h3>
          <p class="text-sm text-white/70 mb-4">Kelola hak akses dan profil staff RS</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-white group-hover:gap-2 transition-all">
            Buka Sekarang <ArrowRight class="w-4 h-4" />
          </span>
        </div>
        <div class="absolute right-4 top-4 w-20 h-20 bg-white/10 rounded-2xl"></div>
      </router-link>

      <!-- Konfigurasi Poliklinik -->
      <router-link to="/dashboard/admin/poli" class="bg-white rounded-2xl p-6 border border-light-border shadow-sm hover:shadow-md transition-all group">
        <div class="w-11 h-11 rounded-xl bg-surface flex items-center justify-center mb-4">
          <Building2 class="w-5 h-5 text-primary" />
        </div>
        <h3 class="text-base font-bold text-dark group-hover:text-primary transition-colors">Konfigurasi Poliklinik</h3>
        <p class="text-sm text-gray-text mt-1">Update kuota antrean dan ketersediaan layanan</p>
      </router-link>

      <!-- Laporan Bulanan -->
      <router-link to="/dashboard/admin/laporan" class="bg-white rounded-2xl p-6 border border-light-border shadow-sm hover:shadow-md transition-all group">
        <div class="w-11 h-11 rounded-xl bg-surface flex items-center justify-center mb-4">
          <FileBarChart class="w-5 h-5 text-primary" />
        </div>
        <h3 class="text-base font-bold text-dark group-hover:text-primary transition-colors">Laporan Bulanan</h3>
        <p class="text-sm text-gray-text mt-1">Ekspor data statistik operasional rumah sakit</p>
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { 
  UsersRound, ShieldCheck, Server, UserCog, TrendingUp,
  Settings as SettingsIcon, RefreshCw, AlertTriangle, Shield,
  ArrowRight, Building2, FileBarChart
} from 'lucide-vue-next'
import { api, getUserData } from '../../../utils/api'

const stats = ref({
  dailyVisits: 0,
  systemStatus: 'Optimal',
  serverLoad: 0,
  activeStaff: 0,
})

const chartData = ref([
  { label: 'Sen', value: 0, isHighlight: false },
  { label: 'Sel', value: 0, isHighlight: false },
  { label: 'Rab', value: 0, isHighlight: true },
  { label: 'Kam', value: 0, isHighlight: false },
  { label: 'Jum', value: 0, isHighlight: false },
  { label: 'Sab', value: 0, isHighlight: false },
  { label: 'Min', value: 0, isHighlight: false }
])

const maxChartValue = computed(() => Math.max(...chartData.value.map(d => d.value), 1))

const activityLogs = ref([])

const fetchStats = async () => {
  try {
    const result = await api.get('/api/admin/stats/global')
    const data = result?.data || result
    if (data) {
      stats.value = {
        dailyVisits: data.daily_visits || data.dailyVisits || 0,
        systemStatus: data.system_status || data.systemStatus || 'Optimal',
        serverLoad: data.server_load || data.serverLoad || 0,
        activeStaff: data.active_staff || data.activeStaff || 0,
      }
      if (data.chart_data) {
        chartData.value = data.chart_data
      }
    }
  } catch (e) {
    console.error('Gagal fetch stats:', e)
  }
}

onMounted(fetchStats)
</script>
