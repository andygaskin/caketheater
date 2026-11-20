<script setup lang="ts">
const props = defineProps<{
  slug: string;
  hasDescription: boolean;
  hasImage: boolean;
  hasSummary: boolean;
}>();

const emit = defineEmits<{ saved: [slug: string, summary: string] }>();

const endpoint = "/api/cake-summary.php";
const authorized = ref(false);
const ready = ref(false);
const passphrase = ref("");
const draft = ref("");
const busy = ref("");
const error = ref("");
const notice = ref("");
const wordCount = computed(() => draft.value.trim().split(/\s+/).filter(Boolean).length);

type AdminResponse = { authorized: boolean };
type SummaryResponse = { summary: string };
type RequestError = { data?: { error?: string }; statusCode?: number };

function showError(cause: unknown, fallback: string) {
  const failure = cause as RequestError | undefined;
  error.value = failure?.data?.error || fallback;
  if (failure?.statusCode === 401) authorized.value = false;
}

onMounted(async () => {
  try {
    const result = await $fetch<AdminResponse>(endpoint);
    authorized.value = result.authorized;
    ready.value = true;
  } catch (cause) {
    showError(cause, "Unable to check summary admin access.");
  }
});

async function submit(action: "login" | "logout" | "generate" | "save") {
  if (busy.value) return;
  busy.value = action;
  error.value = "";
  notice.value = "";

  const body = { action, slug: props.slug };
  const options = {
    method: "POST" as const,
    headers: { "X-CT-Summary-Admin": "1" },
  };
  try {
    if (action === "login" || action === "logout") {
      const result = await $fetch<AdminResponse>(endpoint, {
        ...options,
        body: { action, ...(action === "login" ? { passphrase: passphrase.value } : {}) },
      });
      authorized.value = result.authorized;
      if (action === "logout") draft.value = "";
    } else {
      const result = await $fetch<SummaryResponse>(endpoint, {
        ...options,
        body: { ...body, ...(action === "save" ? { summary: draft.value } : {}) },
      });
      draft.value = result.summary;
      if (action === "save") {
        emit("saved", body.slug, result.summary);
        notice.value = "Summary saved.";
      }
    }
  } catch (cause) {
    showError(cause, "Unable to complete the summary request. Please try again.");
  } finally {
    passphrase.value = "";
    busy.value = "";
  }
}
</script>

<template>
  <section id="summary-admin" class="summary-admin" aria-labelledby="summary-tools-heading">
    <h2 id="summary-tools-heading">Summary tools</h2>

    <form v-if="ready && !authorized" @submit.prevent="submit('login')">
      <label for="summary-passphrase">Admin passphrase</label>
      <input id="summary-passphrase" v-model="passphrase" type="password" required>
      <button type="submit" :disabled="!!busy">Sign in</button>
    </form>

    <template v-else-if="authorized">
      <p v-if="hasDescription">This cake has a baker description.</p>
      <p v-else-if="hasSummary && !notice">This cake has a saved summary.</p>
      <p v-else-if="!hasImage">Add a cake photo before generating a summary.</p>

      <template v-else-if="!hasSummary">
        <button type="button" :disabled="!!busy" @click="submit('generate')">
          {{ busy === 'generate' ? 'Generating…' : draft ? 'Regenerate summary' : 'Generate summary' }}
        </button>
        <label for="summary-draft">Summary draft</label>
        <textarea
          id="summary-draft"
          v-model="draft"
          rows="4"
          maxlength="1500"
          :disabled="!!busy"
        ></textarea>
        <button type="button" :disabled="!!busy || wordCount === 0 || wordCount >= 100" @click="submit('save')">
          {{ busy === 'save' ? 'Saving…' : 'Save summary' }}
        </button>
        <p v-if="wordCount >= 100">Keep the summary under 100 words.</p>
      </template>

      <button type="button" :disabled="!!busy" @click="submit('logout')">Sign out</button>
    </template>

    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>
  </section>
</template>

<style scoped>
.summary-admin {
  display: grid;
  justify-items: start;
  gap: var(--gap_small);
  margin-block: var(--gap_medium);
}

.summary-admin textarea {
  width: 100%;
  font: inherit;
  resize: vertical;
}

.summary-admin form {
  display: grid;
  justify-items: start;
  gap: var(--gap_small);
}
</style>
