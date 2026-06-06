<!--
  HALAMAN DASHBOARD DOKTER
  Sesuai Figma node 295-2.
  Fitur: Greeting, SOAP form pasien aktif, vital signs, antrean hari ini, jadwal praktik.
  
  TODO (Backend):
  - Fetch data pasien aktif dari API /api/doctor/current-patient
  - Fetch antrean hari ini dari API /api/doctor/queue/today
  - Submit SOAP via POST /api/doctor/soap
-->
<template>
  <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- LEFT: Main Content -->
    <div class="xl:col-span-2 space-y-6">
      <!-- Greeting + Stats -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-dark">{{ greeting }}, {{ doctorName }}</h1>
          <p class="text-sm text-gray-text mt-1">{{ doctorSpecialty }} • {{ currentDateStr }}</p>
        </div>
        <div class="flex gap-6">
          <div class="text-center">
            <p class="text-[10px] text-gray-text font-semibold uppercase tracking-wider">Antrean</p>
            <p class="text-3xl font-bold text-primary">{{ queueCount }}</p>
          </div>
          <div class="text-center">
            <p class="text-[10px] text-gray-text font-semibold uppercase tracking-wider">Selesai</p>
            <p class="text-3xl font-bold text-action">{{ doneCount }}</p>
          </div>
        </div>
      </div>

      <!-- Notification Banner -->
      <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 flex items-start gap-3">
        <Info class="w-5 h-5 text-blue-500 mt-0.5 shrink-0" />
        <div>
          <p class="text-sm font-semibold text-dark">Pembaruan Sistem Formularium</p>
          <p class="text-sm text-gray-text">Terdapat penambahan daftar obat BPJS terbaru bulan Oktober 2023. Sistem e-Resep telah diperbarui otomatis.</p>
        </div>
      </div>

      <!-- Current Patient -->
      <div class="bg-white rounded-2xl border border-light-border shadow-sm p-6">
        <!-- Patient Header -->
        <div v-if="currentPatient" class="flex items-center justify-between mb-5">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full bg-primary text-white flex items-center justify-center text-lg font-bold">{{ patientInitials }}</div>
            <div>
              <h3 class="text-lg font-bold text-dark">{{ currentPatient.name }}</h3>
              <p class="text-sm text-gray-text">{{ currentPatient.rm }} • {{ currentPatient.jenis }}</p>
            </div>
          </div>
          <div class="flex gap-2">
            <button @click="submitExamination" :disabled="submitting" class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-semibold hover:bg-primary-dark transition-colors shadow-md shadow-primary/20 disabled:opacity-50">
              {{ submitting ? 'Menyimpan...' : 'Selesai Periksa' }}
            </button>
          </div>
        </div>
        <div v-else class="text-center py-8 text-gray-text">
          <p>Tidak ada pasien yang sedang diperiksa.</p>
        </div>

        <!-- Vital Signs -->
        <div v-if="currentPatient" class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
          <div class="border border-light-border rounded-xl p-3 text-center">
            <p class="text-xs text-gray-text font-medium">Tekanan Darah</p>
            <p class="text-lg font-bold text-dark">{{ currentPatient.blood_pressure || '-' }} <span class="text-xs font-medium text-gray-text">mmHg</span></p>
          </div>
          <div class="border border-light-border rounded-xl p-3 text-center">
            <p class="text-xs text-gray-text font-medium">Nadi</p>
            <p class="text-lg font-bold text-dark">{{ currentPatient.pulse || '-' }} <span class="text-xs font-medium text-gray-text">x/mnt</span></p>
          </div>
          <div class="border border-light-border rounded-xl p-3 text-center">
            <p class="text-xs text-gray-text font-medium">Suhu</p>
            <p class="text-lg font-bold text-dark">{{ currentPatient.temperature || '-' }} <span class="text-xs font-medium text-gray-text">°C</span></p>
          </div>
          <div class="border border-light-border rounded-xl p-3 text-center">
            <p class="text-xs text-gray-text font-medium">SpO2</p>
            <p class="text-lg font-bold text-dark">{{ currentPatient.spo2 || '-' }} <span class="text-xs font-medium text-gray-text">%</span></p>
          </div>
        </div>

        <!-- SOAP Form -->
        <div class="space-y-5">
          <div>
            <h4 class="text-sm font-bold text-dark mb-2">Subjective (S)</h4>
            <textarea v-model="soap.subjective" rows="3" placeholder="Keluhan pasien..." class="w-full px-4 py-3 text-sm border border-light-border rounded-xl focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all resize-none bg-gray-50/50"></textarea>
          </div>
          <div>
            <h4 class="text-sm font-bold text-dark mb-2">Objective (O)</h4>
            <textarea v-model="soap.objective" rows="3" placeholder="Hasil pemeriksaan fisik..." class="w-full px-4 py-3 text-sm border border-light-border rounded-xl focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all resize-none bg-gray-50/50"></textarea>
          </div>
          <div>
            <h4 class="text-sm font-bold text-dark mb-2">Assessment (A)</h4>
            <textarea v-model="soap.assessment" rows="3" placeholder="Diagnosis..." class="w-full px-4 py-3 text-sm border border-light-border rounded-xl focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all resize-none bg-gray-50/50"></textarea>
          </div>
          <div>
            <h4 class="text-sm font-bold text-dark mb-2">Plan (P)</h4>
            <textarea v-model="soap.plan" rows="3" placeholder="Terapi dan tindakan..." class="w-full px-4 py-3 text-sm border border-light-border rounded-xl focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all resize-none bg-gray-50/50"></textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT: Sidebar Widgets -->
    <div class="space-y-6">
      <!-- Antrean Hari Ini -->
      <div class="bg-white rounded-2xl border border-light-border shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-bold text-dark">Antrean Hari Ini</h3>
          <button class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors">
            <SlidersHorizontal class="w-4 h-4 text-gray-text" />
          </button>
        </div>
        <div class="space-y-3">
          <div v-for="(q, i) in queueList" :key="q.id" class="p-3 rounded-xl border transition-all" :class="q.status === 'in_progress' || q.status === 'called' ? 'border-primary bg-mint/40' : 'border-light-border hover:bg-gray-50'">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <span class="text-sm font-bold text-primary w-6">{{ String(i + 1).padStart(2, '0') }}</span>
                <div>
                  <p class="text-sm font-semibold text-dark">{{ q.name }}</p>
                  <p class="text-xs text-gray-text">{{ q.type || q.jenis }} • {{ q.kunjungan || q.poli }}</p>
                </div>
              </div>
              <span v-if="q.status === 'in_progress' || q.status === 'called'" class="px-2.5 py-1 rounded-md text-[10px] font-bold border border-primary text-primary">Diperiksa</span>
              <span v-else-if="q.status === 'registered' || q.status === 'booked'" class="px-2.5 py-1 rounded-md text-[10px] font-bold border border-light-border text-gray-text">Menunggu</span>
            </div>
            <div v-if="(q.status === 'registered' || q.status === 'booked') && i === 1" class="flex gap-2 mt-3">
              <button @click="callNext(q)" class="flex-1 flex items-center justify-center gap-1.5 py-2 bg-primary text-white rounded-lg text-xs font-semibold hover:bg-primary-dark transition-colors">
                <Megaphone class="w-3.5 h-3.5" /> Panggil
              </button>
            </div>
          </div>
        </div>
        <button @click="$router.push('/dashboard/dokter/antrean')" class="w-full text-center text-sm font-semibold text-primary hover:text-primary-dark mt-4 transition-colors">
          Lihat Semua ({{ queueCount }})
        </button>
      </div>

      <!-- Jadwal Praktek Widget -->
      <div class="bg-white rounded-2xl border border-light-border shadow-sm p-5">
        <div class="flex flex-col items-center text-center">
          <div class="w-16 h-16 rounded-full bg-[#E8F5E9] flex flex-col items-center justify-center mb-3">
            <span class="text-[10px] font-bold text-primary uppercase leading-none">OKT</span>
            <span class="text-xl font-bold text-primary leading-tight">24</span>
          </div>
          <h4 class="text-base font-bold text-dark">Jadwal Praktek</h4>
          <p class="text-sm text-gray-text mt-1">{{ practiceSchedule }}</p>
          <div class="flex items-center gap-1.5 mt-2">
            <span class="w-2 h-2 bg-action rounded-full animate-pulse"></span>
            <span class="text-xs font-semibold text-action">Sedang praktek</span>
          </div>
        </div>
      </div>
    </div>
    <div v-if="toast.show" class="fixed top-20 right-6 z-50 bg-dark text-white px-5 py-3.5 rounded-xl shadow-xl flex items-center gap-3 transition-all">
      <p class="text-sm font-medium">{{ toast.message }}</p>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Info, SlidersHorizontal, FileText, Megaphone } from 'lucide-vue-next'
import { api, getUserData } from '../../../utils/api'

const userData = getUserData()
const soap = ref({ subjective: '', objective: '', assessment: '', plan: '' })
const queueList = ref([])
const currentPatient = ref(null)
const submitting = ref(false)
const selectedQueueId = ref(null)
const toast = ref({ show: false, message: '' })

const doctorName = computed(() => userData?.name || 'dr. Hendra')
const doctorSpecialty = ref('-')

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 10) return 'Selamat Pagi'
  if (hour < 15) return 'Selamat Siang'
  return 'Selamat Sore'
})

const currentDateStr = computed(() => {
  return new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })
})

const todaySchedule = ref('Memuat...')
const queueCount = computed(() => queueList.value.length)
const doneCount = computed(() => queueList.value.filter(q => q.status === 'done').length)
const practiceSchedule = computed(() => todaySchedule.value)

const patientInitials = computed(() => {
  if (!currentPatient.value?.name) return '--'
  return currentPatient.value.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase()
})

const fetchData = async () => {
  try {
    const today = new Date().toISOString().split('T')[0]
    const [queueResult, scheduleResult] = await Promise.all([
      api.get('/api/queue', { appointment_date: today }),
      api.get('/doctor/schedules'),
    ])
    const sched = scheduleResult?.data || []
    const todaysSched = sched.find(s => s.day_of_week === new Date().getDay())
    todaySchedule.value = todaysSched
      ? `${todaysSched.start_time.slice(0, 5)} - ${todaysSched.end_time.slice(0, 5)} • ${todaysSched.poli_name}`
      : 'Tidak ada jadwal hari ini'
    doctorSpecialty.value = todaysSched?.poli_name || userData?.specialty || 'Poli'
    const data = queueResult?.data || []
    queueList.value = data.map((q, i) => ({
      id: q.id,
      name: q.patient?.name || q.name || '-',
      type: q.jenis || q.patient?.jenis || 'Umum',
      kunjungan: q.poli_name || q.doctor_schedule?.poli?.name || '-',
      status: q.status,
      no: q.queue_number || q.queue_estimate || i + 1,
      rm: q.patient?.rm || q.rm || '-',
      selectionId: q.id,
      scheduleId: q.doctor_schedule?.id,
      poliName: q.doctor_schedule?.poli_name,
    }))
    const inProgress = queueList.value.find(q => q.status === 'in_progress' || q.status === 'called')
    if (inProgress) {
      selectedQueueId.value = inProgress.selectionId
      try {
        const detail = await api.get(`/api/doctor/queues/${inProgress.selectionId}/detail`)
        const d = detail?.data || detail
        currentPatient.value = {
          id: d.id,
          name: d.patient?.name || d.name || inProgress.name,
          rm: d.patient?.rm || d.rm || inProgress.rm,
          jenis: d.jenis || inProgress.type,
          blood_pressure: d.screening?.blood_pressure || d.blood_pressure,
          pulse: d.screening?.pulse || d.pulse,
          temperature: d.screening?.temperature_c || d.temperature,
          spo2: d.screening?.oxygen_saturation || d.spo2,
        }
        soap.value = {
          subjective: d.subjective || '',
          objective: d.objective || '',
          assessment: d.assessment || '',
          plan: d.plan || '',
        }
      } catch (_) {}
    }
  } catch (e) {
    console.error('Gagal fetch data dokter:', e)
  }
}

const callNext = async (q) => {
  try {
    await api.post('/api/queue/call-next', { doctor_schedule_id: q.scheduleId })
    showToast(`Memanggil ${q.name}...`)
    await fetchData()
  } catch (e) {
    showToast(e.message)
  }
}

const submitExamination = async () => {
  if (!selectedQueueId.value) return
  submitting.value = true
  try {
    await api.post(`/api/doctor/queues/${selectedQueueId.value}/examination`, {
      subjective: soap.value.subjective,
      objective: soap.value.objective,
      assessment: soap.value.assessment,
      plan: soap.value.plan,
    })
    showToast('Pemeriksaan berhasil disimpan!')
    soap.value = { subjective: '', objective: '', assessment: '', plan: '' }
    currentPatient.value = null
    selectedQueueId.value = null
    await fetchData()
  } catch (e) {
    showToast('Gagal: ' + e.message)
  } finally {
    submitting.value = false
  }
}

let pollTimer = null

const showToast = (message) => {
  toast.value = { show: true, message }
  setTimeout(() => { toast.value.show = false }, 3000)
}

onMounted(() => {
  fetchData()
  pollTimer = setInterval(fetchData, 15000)
})
onUnmounted(() => { if (pollTimer) clearInterval(pollTimer) })
</script>
