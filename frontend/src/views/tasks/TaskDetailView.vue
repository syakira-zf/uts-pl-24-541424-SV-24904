<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { createClosingNote, getTaskById } from '@/services/taskService'
import '@/assets/task-pages.css'

const route = useRoute()
const router = useRouter()

const task = ref(null)
const loading = ref(true)
const errorMessage = ref('')
const closingNoteInput = ref('')
const closingNoteError = ref('')
const savingClosingNote = ref(false)

async function loadTask() {
  try {
    task.value = await getTaskById(route.params.id)
  } catch (error) {
    if (error.response?.status === 401) {
      router.push('/login')
      return
    }

    errorMessage.value =
      error.response?.status === 404
        ? 'Tugas tidak ditemukan.'
        : 'Gagal mengambil detail tugas.'
  } finally {
    loading.value = false
  }
}

function formatDate(value) {
  if (!value) return '-'

  return new Date(
    `${String(value).slice(0, 10)}T00:00:00`,
  ).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

function formatDeadline(value) {
  if (!value) return '-'

  const normalized = String(value).replace(' ', 'T')
  const date = new Date(normalized)

  if (Number.isNaN(date.getTime())) {
    return String(value)
  }

  return date.toLocaleString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function statusLabel(value) {
  return {
    pending: 'To Do',
    in_progress: 'In Progress',
    completed: 'Completed',
  }[value] || value
}

function priorityLabel(value) {
  return {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
  }[value] || value
}

function typeLabel(value) {
  return {
    task: 'Task',
    meeting: 'Meeting',
    event: 'Event',
    study: 'Study',
    personal: 'Personal',
  }[value] || value
}

async function saveClosingNote() {
  const note = closingNoteInput.value.trim()
  if (!note || savingClosingNote.value) return

  savingClosingNote.value = true
  closingNoteError.value = ''

  try {
    task.value.closing_note = await createClosingNote(task.value.id, note)
    closingNoteInput.value = ''
  } catch (error) {
    const status = error.response?.status
    const data = error.response?.data

    if (status === 401) {
      router.push('/login')
      return
    }

    if (status === 409) {
      closingNoteError.value = 'Tugas ini sudah punya catatan. Muat ulang halaman untuk melihatnya.'
      return
    }

    closingNoteError.value =
      data?.errors?.note?.[0] ||
      data?.errors?.status?.[0] ||
      'Catatan gagal disimpan. Coba lagi.'
  } finally {
    savingClosingNote.value = false
  }
}

onMounted(loadTask)
</script>

<template>
  <main class="task-page">
    <div class="task-container">
      <RouterLink to="/tasks" class="task-back">
        ← Back to My Tasks
      </RouterLink>

      <div class="task-eyebrow">
        SYAKIRATASK / ACTIVITY DETAILS
      </div>

      <h1 class="task-heading">
        Task Details<span>.</span>
      </h1>

      <p class="task-subtitle">
        A closer look at your scheduled activity.
      </p>

      <section class="task-glass-card">
        <p v-if="loading" class="task-subtitle">
          Loading task details...
        </p>

        <div v-else-if="errorMessage" class="task-error">
          {{ errorMessage }}
        </div>

        <template v-else-if="task">
          <div class="task-eyebrow">
            ACTIVITY #{{ task.id }}
          </div>

          <h2
            class="task-section-title"
            style="font-size: 29px; margin-top: 15px"
          >
            {{ task.title }}
          </h2>

          <p class="task-section-description">
            {{ typeLabel(task.type) }} ·
            {{ formatDate(task.activity_date) }}
          </p>

          <div class="task-detail-grid">
            <div class="task-detail-item">
              <div class="task-detail-label">ACTIVITY TYPE</div>
              <div class="task-detail-value">
                {{ typeLabel(task.type) }}
              </div>
            </div>

            <div class="task-detail-item">
              <div class="task-detail-label">ACTIVITY DATE</div>
              <div class="task-detail-value">
                {{ formatDate(task.activity_date) }}
              </div>
            </div>

            <div class="task-detail-item">
              <div class="task-detail-label">START TIME</div>
              <div class="task-detail-value">
                {{ task.start_time?.slice(0, 5) || '-' }}
              </div>
            </div>

            <div class="task-detail-item">
              <div class="task-detail-label">END TIME</div>
              <div class="task-detail-value">
                {{ task.end_time?.slice(0, 5) || '-' }}
              </div>
            </div>

            <div class="task-detail-item">
              <div class="task-detail-label">PRIORITY</div>
              <div class="task-detail-value">
                <span
                  class="task-pill"
                  :class="{ dark: task.priority === 'high' }"
                >
                  {{ priorityLabel(task.priority) }}
                </span>
              </div>
            </div>

            <div class="task-detail-item">
              <div class="task-detail-label">STATUS</div>
              <div class="task-detail-value">
                <span
                  class="task-pill"
                  :class="{ dark: task.status === 'in_progress' }"
                >
                  {{ statusLabel(task.status) }}
                </span>
              </div>
            </div>

            <div class="task-detail-item full">
              <div class="task-detail-label">DEADLINE</div>
              <div class="task-detail-value">
                {{ formatDeadline(task.deadline) }}
              </div>
            </div>

            <div class="task-detail-item full">
              <div class="task-detail-label">DESCRIPTION</div>
              <div class="task-detail-value description">
                {{ task.description || 'No description available.' }}
              </div>
            </div>
          </div>

          <section
            v-if="task.closing_note || task.status === 'completed'"
            class="task-detail-item closing-note"
          >
            <h3 class="task-section-title">Catatan Penutupan</h3>

            <p v-if="task.closing_note" class="closing-note-text">
              {{ task.closing_note.note }}
            </p>

            <form v-else class="task-field" @submit.prevent="saveClosingNote">
              <label for="closing-note">Apa hasil akhir tugas ini?</label>
              <textarea
                id="closing-note"
                v-model="closingNoteInput"
                placeholder="Contoh: Laporan sudah dikumpulkan ke LMS."
                maxlength="250"
                rows="3"
                :disabled="savingClosingNote"
                required
              ></textarea>

              <p v-if="closingNoteError" class="task-error" role="alert">
                {{ closingNoteError }}
              </p>

              <button
                type="submit"
                class="task-btn task-btn-primary"
                :disabled="savingClosingNote || !closingNoteInput.trim()"
              >
                {{ savingClosingNote ? 'Menyimpan…' : 'Simpan catatan' }}
              </button>
            </form>
          </section>

          <div class="task-actions">
            <RouterLink
              to="/tasks"
              class="task-btn task-btn-secondary"
            >
              Back to Tasks
            </RouterLink>

            <RouterLink
              :to="`/tasks/${task.id}/edit`"
              class="task-btn task-btn-primary"
            >
              Edit Task ↗
            </RouterLink>
          </div>
        </template>
      </section>
    </div>
  </main>
</template>

<style scoped>
.task-detail-item.full {
  grid-column: 1 / -1;
}

.closing-note {
  margin-top: 1rem;
}

.closing-note-text {
  margin-top: 0.5rem;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}
</style>