<!-- Struktur utama UI komponen ini -->
<template>
  <div class="space-y-6 max-w-4xl mx-auto">
    <div
      v-if="loading"
      class="bg-white rounded-2xl border border-light-border p-8 text-sm text-gray-text"
    >
      Memuat data antrean...
    </div>
    <div
      v-else-if="errorMessage"
      class="bg-white rounded-2xl border border-light-border p-8 text-sm text-error"
    >
      {{ errorMessage }}
    </div>
    <div
      v-else-if="!activeQueue"
      class="bg-white rounded-2xl border border-light-border p-8 text-sm text-gray-text"
    >
      Belum ada antrean aktif.
    </div>

    <!-- Active Queue Ticket -->
    <div
      v-else
      class="bg-white rounded-2xl border border-light-border shadow-sm overflow-hidden flex flex-col md:flex-row relative"
    >
      <!-- Decor left -->
      <div class="hidden md:block w-3 bg-action shrink-0"></div>

      <div
        class="p-6 md:p-8 flex-1 border-b md:border-b-0 md:border-r border-dashed border-gray-200 relative"
      >
        <div class="flex justify-between items-start mb-6">
          <div>
            <h3 class="font-bold text-dark text-lg mb-1">{{ activeQueue.poli }}</h3>
            <p class="text-gray-text text-sm flex items-center gap-1.5">
              <Stethoscope class="w-4 h-4 text-action" />
              {{ activeQueue.doctor }}
            </p>
          </div>
          <span
            class="bg-blue-50 text-blue-600 px-3 py-1.5 rounded-lg text-xs font-bold tracking-wide"
            >AKTIF</span
          >
        </div>

        <div class="text-left my-8">
          <p class="text-sm font-semibold text-gray-500 uppercase tracking-widest mb-2">
            Nomor Antrean Anda
          </p>
          <div
            class="inline-flex items-center justify-center bg-mint text-primary rounded-3xl px-8 py-4 mb-2"
          >
            <span class="text-6xl font-black tracking-tighter">{{ activeQueue.myNumber }}</span>
          </div>
          <p class="text-sm text-gray-text mt-4">
            Panggilan saat ini:
            <span class="font-bold text-dark text-lg">{{ activeQueue.currentNumber }}</span>
          </p>
        </div>

        <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-gray-100">
          <div>
            <p class="text-xs text-gray-400 mb-1">Estimasi Dilayani</p>
            <p class="font-bold text-dark text-sm">{{ activeQueue.estimatedTime }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-400 mb-1">Tanggal</p>
            <p class="font-bold text-dark text-sm">{{ activeQueue.date }}</p>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="p-6 md:p-8 w-full md:w-72 bg-gray-50 flex flex-col justify-center gap-4 shrink-0">
        <div class="text-center mb-4">
          <div
            class="w-16 h-16 bg-white rounded-2xl mx-auto shadow-sm border border-gray-100 flex items-center justify-center p-2 mb-3"
          >
            <QrCode class="w-full h-full text-dark" />
          </div>
          <p class="text-xs text-gray-500">Tunjukkan QR ini saat dipanggil</p>
        </div>

        <button
          @click="downloadTicket"
          class="w-full bg-white border border-light-border hover:border-action text-action font-semibold py-2.5 rounded-lg text-sm transition-colors shadow-sm active:scale-95 flex items-center justify-center gap-2"
        >
          <Download class="w-4 h-4" /> Unduh Tiket
        </button>
        <button
          @click="cancelQueue"
          class="w-full text-red-500 hover:bg-red-50 font-semibold py-2.5 rounded-lg text-sm transition-colors active:scale-95 flex items-center justify-center gap-2"
        >
          <XCircle class="w-4 h-4" /> Batalkan Antrean
        </button>
      </div>

      <!-- Half circle cutouts for ticket effect -->
      <div
        class="absolute -top-3 right-0 md:right-72 w-6 h-6 bg-[#F8FAFC] rounded-full border-b border-light-border hidden md:block"
      ></div>
      <div
        class="absolute -bottom-3 right-0 md:right-72 w-6 h-6 bg-[#F8FAFC] rounded-full border-t border-light-border hidden md:block"
      ></div>
    </div>

    <!-- Info Box -->
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 flex gap-3">
      <Info class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" />
      <div>
        <h4 class="text-sm font-bold text-blue-900 mb-1">Informasi Antrean</h4>
        <p class="text-xs text-blue-800 leading-relaxed">
          Mohon hadir 15 menit sebelum estimasi waktu panggilan Anda. Jika Anda terlewat 3 panggilan
          berturut-turut, antrean akan otomatis diulang dari awal.
        </p>
      </div>
    </div>
    <!-- Local Toast -->
    <div
      v-if="toast.show"
      class="fixed top-20 right-6 z-50 bg-dark text-white px-5 py-3.5 rounded-xl shadow-xl flex items-center gap-3 transition-all"
    >
      <component :is="toast.icon" class="w-5 h-5 text-action" />
      <p class="text-sm font-medium">{{ toast.message }}</p>
    </div>
  </div>
</template>

<script setup>
/*
 * HALAMAN TIKET ANTREAN AKTIF (PASIEN)
 * Halaman ini nampilin tiket digital antrean pasien yang belum selesai.
 * Lengkap dengan QR Code palsu dan informasi estimasi waktu.
 * Animasi dan styling menggunakan Tailwind CSS.
 */

import { computed, onMounted, ref } from 'vue';
import {
  Stethoscope,
  QrCode,
  Download,
  XCircle,
  Info,
  CheckCircle2,
  AlertCircle,
} from 'lucide-vue-next';
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000';

// State untuk menyimpan data tiket antrean yang sedang aktif
// TODO (Backend): Tarik data antrean terbaru (status = 'menunggu') milik pasien dari database

const loading = ref(false);
const errorMessage = ref('');
const activeQueueRaw = ref(null);

const activeQueue = computed(() => {
  if (!activeQueueRaw.value) return null;

  const queueNumber = Number(activeQueueRaw.value.queue_estimate || 0);
  const currentNumber = Number(activeQueueRaw.value.current_number || 0);
  const startTime = String(activeQueueRaw.value.start_time || '').slice(0, 5);
  const date = activeQueueRaw.value.appointment_date || '-';

  return {
    poli: activeQueueRaw.value.poli_name || '-',
    doctor: activeQueueRaw.value.doctor_name || '-',
    myNumber: `A-${String(queueNumber).padStart(2, '0')}`,
    currentNumber: `A-${String(currentNumber).padStart(2, '0')}`,
    estimatedTime: startTime ? `${startTime} WIB` : '-',
    date,
  };
});

// State UI untuk menampilkan notifikasi toast kecil di sudut kanan atas
const toast = ref({ show: false, message: '', icon: null });
let toastTimeout = null;

// Fungsi helper buat nampilin Toast notifikasi dengan durasi 3 detik
// type bisa 'success' atau 'error'
const showToast = (message, type = 'success') => {
  toast.value = {
    show: true,
    message,
    icon: type === 'success' ? CheckCircle2 : AlertCircle,
  };
  if (toastTimeout) clearTimeout(toastTimeout);
  toastTimeout = setTimeout(() => {
    toast.value.show = false;
  }, 3000);
};

const fetchJson = async (url, options = {}) => {
  const response = await fetch(url, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    credentials: 'include',
    ...options,
  });

  const result = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(result?.message || 'Terjadi kesalahan.');
  return result;
};

const loadActiveQueue = async () => {
  loading.value = true;
  errorMessage.value = '';
  try {
    const patientData = JSON.parse(localStorage.getItem('patientData') || '{}');
    const patientId = patientData?.id;
    const url = patientId
      ? `${API_BASE_URL}/api/patient/queues/active?patient_id=${patientId}`
      : `${API_BASE_URL}/api/patient/queues/active`;

    const result = await fetchJson(url);
    activeQueueRaw.value = result?.data || null;
  } catch (error) {
    errorMessage.value = error.message || 'Gagal memuat antrean.';
  } finally {
    loading.value = false;
  }
};

const downloadTicket = () => {
  if (!activeQueueRaw.value?.id) {
    showToast('Data antrean tidak ditemukan.', 'error')
    return
  }
  showToast('Mengunduh tiket antrean digital...', 'success')
  window.open(`${API_BASE_URL}/api/queue/${activeQueueRaw.value.id}/ticket`, '_blank')
}

const cancelQueue = async () => {
  if (!activeQueueRaw.value?.id) return
  const confirmCancel = confirm(
    'Apakah Anda yakin ingin membatalkan antrean ini? Tindakan ini tidak dapat diurungkan.',
  )
  if (!confirmCancel) return
  try {
    await fetch(`${API_BASE_URL}/api/queue/${activeQueueRaw.value.id}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ status: 'cancelled' }),
    })
    showToast('Antrean berhasil dibatalkan.', 'success')
    activeQueueRaw.value = null
  } catch (e) {
    showToast('Gagal membatalkan antrean.', 'error')
  }
}

onMounted(loadActiveQueue);
</script>
