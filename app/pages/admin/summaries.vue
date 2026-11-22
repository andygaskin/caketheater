<script setup lang="ts">
import { fetchSummaryAdminAccess, postSummaryAdmin } from "@/services/summaryAdmin";
import type { SummaryAdminAccess, SummaryAdminError } from "@/services/summaryAdmin";

useSeoMeta({ title: "Summary admin — Cake Theater", robots: "noindex, nofollow" });

type Batch = {
  id: number;
  status: string;
  active: number;
  created_at: number;
  completed_requests: number;
  total: number;
  saved: number;
  failed: number;
  skipped: number;
  message: string | null;
};

type BatchCake = {
  cake_id: number;
  slug: string;
  title: string;
  photo: string | null;
  ct_summary: string | null;
  status: "pending" | "saved" | "failed" | "skipped";
  message: string | null;
  editable: boolean;
  revision: string;
};

type BatchState = { eligible: number; batches: Batch[]; items: BatchCake[]; batchId: number };
type BatchAction = "batch_state" | "batch_start" | "batch_refresh" | "batch_edit" | "batch_regenerate";

const state = shallowRef<BatchState>();
const accessChecked = ref(false);
const authorized = ref(false);
const passphrase = ref("");
const limit = ref(20);
const page = ref(1);
const busy = ref("");
const busyCake = ref(0);
const editCake = ref(0);
const editText = ref("");
const error = ref("");
const notice = ref("");
const pageSize = 20;
const selectedBatch = computed(() => state.value?.batches.find((batch) => batch.id === state.value?.batchId));
const activeBatch = computed(() => state.value?.batches.find((batch) => batch.active));
const pageCount = computed(() => Math.max(1, Math.ceil((state.value?.items.length ?? 0) / pageSize)));
const visibleItems = computed(() => state.value?.items.slice((page.value - 1) * pageSize, page.value * pageSize) ?? []);
const wordCount = computed(() => editText.value.trim().split(/\s+/).filter(Boolean).length);
const dateFormat = new Intl.DateTimeFormat(undefined, { dateStyle: "medium", timeStyle: "short" });

function showError(cause: unknown, fallback: string) {
  const failure = cause as SummaryAdminError | undefined;
  error.value = failure?.data?.error || fallback;
  if (failure?.statusCode === 401) {
    authorized.value = false;
    state.value = undefined;
    editCake.value = 0;
    editText.value = "";
  }
}

async function load(action: BatchAction = "batch_state", fields: Record<string, unknown> = {}) {
  if (busy.value) return false;
  busy.value = action;
  error.value = "";
  try {
    const result = await postSummaryAdmin<BatchState>(action, { batchId: state.value?.batchId ?? 0, ...fields });
    if (result.batchId !== state.value?.batchId) page.value = 1;
    state.value = result;
    return true;
  } catch (cause) {
    showError(cause, "Unable to load summary batches.");
    // A submission can have reached OpenAI even if the response was interrupted.
    if (action === "batch_start" && authorized.value) {
      try {
        state.value = await postSummaryAdmin<BatchState>("batch_state");
        page.value = 1;
      } catch {
        // Keep the original error visible.
      }
    }
    return false;
  } finally {
    busy.value = "";
  }
}

async function checkAccess() {
  try {
    const result = await fetchSummaryAdminAccess();
    accessChecked.value = true;
    authorized.value = result.authorized;
    if (authorized.value && await load() && activeBatch.value) await refresh();
  } catch (cause) {
    showError(cause, "Unable to check summary admin access.");
  }
}

async function sign(action: "login" | "logout") {
  if (busy.value) return;
  busy.value = action;
  error.value = "";
  notice.value = "";
  try {
    const result = await postSummaryAdmin<SummaryAdminAccess>(
      action,
      action === "login" ? { passphrase: passphrase.value } : {},
    );
    authorized.value = result.authorized;
    if (!result.authorized) {
      state.value = undefined;
      editCake.value = 0;
      editText.value = "";
    }
  } catch (cause) {
    showError(cause, "Unable to update summary admin access.");
  } finally {
    passphrase.value = "";
    busy.value = "";
  }
  if (authorized.value && action === "login" && await load() && activeBatch.value) await refresh();
}

function refresh() {
  const action = activeBatch.value ? "batch_refresh" : "batch_state";
  return load(action);
}

function selectBatch(event: Event) {
  const batchId = Number((event.target as HTMLSelectElement).value);
  notice.value = "";
  void load("batch_state", { batchId });
}

function beginEdit(item: BatchCake) {
  notice.value = "";
  editCake.value = item.cake_id;
  editText.value = item.ct_summary ?? "";
}

async function revise(item: BatchCake, action: "batch_edit" | "batch_regenerate") {
  notice.value = "";
  busyCake.value = item.cake_id;
  const ok = await load(action, {
    cakeId: item.cake_id,
    revision: item.revision,
    ...(action === "batch_edit" ? { summary: editText.value } : {}),
  });
  busyCake.value = 0;
  if (ok) {
    editCake.value = 0;
    editText.value = "";
    notice.value = `Summary saved for ${item.title}.`;
  }
}

let pollTimer: ReturnType<typeof setInterval>;
onMounted(() => {
  void checkAccess();
  pollTimer = setInterval(() => {
    if (authorized.value && activeBatch.value && !busy.value && !editCake.value && !document.hidden) void refresh();
  }, 30_000);
});
onBeforeUnmount(() => clearInterval(pollTimer));
</script>

<template>
  <section class="batch-admin" aria-labelledby="batch-heading">
    <header class="batch-bar">
      <h1 id="batch-heading">Cake summaries</h1>
      <button v-if="authorized" type="button" :disabled="!!busy" @click="sign('logout')">Sign out</button>
    </header>

    <p v-if="error" class="batch-error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>

    <form v-if="accessChecked && !authorized" class="batch-login" @submit.prevent="sign('login')">
      <label for="batch-passphrase">Admin passphrase</label>
      <input id="batch-passphrase" v-model="passphrase" type="password" autocomplete="current-password" required>
      <button type="submit" :disabled="!!busy">{{ busy === 'login' ? 'Signing in…' : 'Sign in' }}</button>
    </form>
    <p v-else-if="!accessChecked && !error" role="status">Checking access…</p>
    <button v-else-if="!accessChecked" type="button" @click="checkAccess">Retry</button>

    <template v-if="authorized">
      <div class="batch-bar">
        <p v-if="state">{{ state.eligible }} unprocessed cakes with a photo and no description or summary</p>
        <button type="button" :disabled="!!busy || !!editCake" @click="refresh()">
          {{ busy === 'batch_refresh' ? 'Checking…' : 'Refresh results' }}
        </button>
      </div>

      <form class="batch-start" @submit.prevent="load('batch_start', { limit })">
        <label for="batch-limit">Batch size</label>
        <select id="batch-limit" v-model="limit" :disabled="!!busy || !!activeBatch">
          <option :value="20">Up to 20 cakes</option>
          <option :value="100">Up to 100 cakes</option>
        </select>
        <button type="submit" :disabled="!state?.eligible || !!busy || !!activeBatch || !!editCake">
          {{ busy === 'batch_start' ? 'Submitting…' : 'Start batch' }}
        </button>
      </form>
      <p class="batch-help">Successful summaries publish when results are imported. This page checks automatically while it’s open.</p>
      <p v-if="activeBatch" role="status">
        Batch {{ activeBatch.id }} is {{ activeBatch.status.replaceAll('_', ' ') }}.
        {{ activeBatch.completed_requests }} of {{ activeBatch.total - activeBatch.skipped }} requests processed.
      </p>

      <div v-if="selectedBatch && state" class="batch-bar batch-history">
        <label for="batch-history">Batch results</label>
        <select id="batch-history" :value="state.batchId" :disabled="!!busy || !!editCake" @change="selectBatch">
          <option v-for="batch in state.batches" :key="batch.id" :value="batch.id">
            Batch {{ batch.id }} · {{ dateFormat.format(batch.created_at * 1000) }}
          </option>
        </select>
        <p v-if="selectedBatch.message">{{ selectedBatch.message }}</p>
        <p>{{ selectedBatch.saved }} saved · {{ selectedBatch.failed }} failed · {{ selectedBatch.skipped }} skipped</p>
      </div>
      <p v-else-if="state">No batches yet.</p>
      <p v-else-if="!error" role="status">Loading batches…</p>

      <ul v-if="visibleItems.length" class="batch-list">
        <li v-for="item in visibleItems" :key="item.cake_id" class="batch-cake">
          <img v-if="item.photo" :src="`/cake_images/${item.photo}_medium.jpg`" :alt="item.title" loading="lazy">
          <div>
            <h2><NuxtLink :to="`/cakes/${encodeURIComponent(item.slug)}`">{{ item.title }}</NuxtLink></h2>
            <p v-if="item.status === 'saved' && item.ct_summary && editCake !== item.cake_id">{{ item.ct_summary }}</p>
            <p v-else-if="item.message">{{ item.message }}</p>
            <p v-else-if="item.status === 'pending'">Waiting for results</p>
            <p v-else-if="item.status === 'saved' && editCake !== item.cake_id">Summary was cleared.</p>

            <form v-if="editCake === item.cake_id" class="batch-edit" @submit.prevent="revise(item, 'batch_edit')">
              <label :for="`summary-${item.cake_id}`">Saved summary</label>
              <textarea :id="`summary-${item.cake_id}`" v-model="editText" rows="4" maxlength="1500" :disabled="!!busy"></textarea>
              <div class="batch-actions">
                <button type="submit" :disabled="!!busy || wordCount === 0 || wordCount >= 100">Save edit</button>
                <button type="button" :disabled="!!busy" @click="editCake = 0">Cancel</button>
              </div>
              <p v-if="wordCount >= 100">Keep the summary under 100 words.</p>
            </form>
            <div v-else-if="item.editable" class="batch-actions">
              <button v-if="item.status === 'saved'" type="button" :disabled="!!busy || !!editCake" @click="beginEdit(item)">Edit</button>
              <button type="button" :disabled="!!busy || !!editCake" @click="revise(item, 'batch_regenerate')">
                {{ busyCake === item.cake_id ? 'Generating…' : item.status === 'failed' ? 'Retry generation' : 'Regenerate' }}
              </button>
            </div>
          </div>
        </li>
      </ul>

      <nav v-if="pageCount > 1" class="batch-actions" aria-label="Batch results pages">
        <button type="button" :disabled="page <= 1 || !!editCake || !!busy" @click="page--">Previous</button>
        <span>Page {{ page }} of {{ pageCount }}</span>
        <button type="button" :disabled="page >= pageCount || !!editCake || !!busy" @click="page++">Next</button>
      </nav>
    </template>
  </section>
</template>

<style scoped>
.batch-admin {
  max-width: 1000px;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, 2rem);
  background: #fffaf4;
  color: #36233a;
  border-radius: 12px;
}

.batch-admin h1,
.batch-admin h2,
.batch-admin p {
  margin: 0;
}

.batch-admin h2 {
  font-size: 1.2rem;
  margin-bottom: .4rem;
}

.batch-admin button,
.batch-admin select,
.batch-admin input,
.batch-admin textarea {
  font: inherit;
  padding: .4rem .65rem;
}

.batch-admin a {
  color: #65236e;
}

.batch-bar,
.batch-start,
.batch-login,
.batch-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: .65rem;
  margin-block: .8rem;
}

.batch-bar {
  justify-content: space-between;
}

.batch-admin .batch-help,
.batch-admin .batch-error {
  margin-block: .75rem;
}

.batch-error {
  color: #921730;
}

.batch-history {
  padding-top: .8rem;
  border-top: 1px solid #d8c8d7;
}

.batch-list {
  list-style: none;
  padding: 0;
}

.batch-cake {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: .9rem;
  padding-block: .9rem;
  border-bottom: 1px solid #d8c8d7;
}

.batch-cake:has(img) {
  grid-template-columns: clamp(5rem, 20vw, 9rem) minmax(0, 1fr);
}

.batch-cake img {
  width: 100%;
  height: auto;
  border-radius: 6px;
}

.batch-edit label,
.batch-edit textarea {
  display: block;
  width: 100%;
}
</style>
