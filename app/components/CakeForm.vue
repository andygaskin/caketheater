<script setup lang="ts">
import type { CakeDetail } from "@/services/cakeDetails";
import { categoryGroups } from "@/constants/categories";
import ToggleSwitch from "primevue/toggleswitch";

const props = defineProps<{ cake?: CakeDetail }>();
const { account, session } = useAccountSession();
const router = useRouter();
const title = ref(props.cake?.title ?? "");
const description = ref(props.cake?.description ?? "");
const descriptionField = ref<HTMLTextAreaElement | null>(null);

// Let the browser handle wrapping and resizing wherever possible.
onMounted(() => {
  if (CSS.supports("field-sizing", "content")) return;
  const field = descriptionField.value;
  if (!field) return;
  function fitContent() {
    if (!field) return;
    field.style.height = "auto";
    const border = field.offsetHeight - field.clientHeight;
    field.style.height = `${field.scrollHeight + border}px`;
  }
  fitContent();
  field.addEventListener("input", fitContent);
});
const initiallyPublic = props.cake?.active ?? true;
const isPublic = ref(initiallyPublic);
const originalCategories = new Set(
  props.cake?.categories.map((category) => category.slug),
);
const selected = reactive(new Set(originalCategories));
const categoriesChanged = computed(
  () =>
    selected.size !== originalCategories.size ||
    [...selected].some((slug) => !originalCategories.has(slug)),
);

function toggleCategory(slug: string) {
  if (selected.has(slug)) selected.delete(slug);
  else selected.add(slug);
}

const saving = ref(false);
const canSummarize = computed(() => !!props.cake && !!account.value?.isAdmin);
const summary = ref(props.cake?.summary ?? "");
const summaryChanged = computed(
  () => canSummarize.value && summary.value !== props.cake?.summary,
);
const wordCount = computed(() => summary.value.match(/\S+/g)?.length ?? 0);
const generating = ref(false);
const summaryError = ref("");
const previousSummary = ref<string | null>(null);

async function generateSummary() {
  if (
    !canSummarize.value ||
    !props.cake ||
    !session.value ||
    generating.value ||
    saving.value
  )
    return;
  generating.value = true;
  summaryError.value = "";
  try {
    const result = await $fetch<{ summary: string }>(
      "/api/account-session.php",
      {
        method: "POST",
        headers: { "X-CT-CSRF-Token": session.value.csrfToken },
        body: { action: "generateSummary", cakeId: props.cake.id },
      },
    );
    previousSummary.value = summary.value;
    summary.value = result.summary;
  } catch (err) {
    summaryError.value =
      (err as { data?: { error?: string } }).data?.error ||
      "Couldn’t generate a summary. Try again.";
  } finally {
    generating.value = false;
  }
}

const savedSlug = ref("");
const error = ref("");
const changed = computed(
  () =>
    summaryChanged.value ||
    isPublic.value !== initiallyPublic ||
    categoriesChanged.value ||
    title.value.trim() !== (props.cake?.title.trim() ?? "") ||
    description.value.trim() !== (props.cake?.description.trim() ?? ""),
);
const canSave = computed(
  () =>
    !!title.value.trim() &&
    changed.value &&
    !saving.value &&
    !generating.value &&
    !savedSlug.value &&
    (!summaryChanged.value ||
      (wordCount.value < 100 && summary.value.length <= 600)),
);
const cancelTo = computed(() =>
  props.cake
    ? { name: "cakes-slug", params: { slug: props.cake.slug } }
    : { name: "profile-slug", params: { slug: account.value?.slug } },
);

async function save() {
  if (!canSave.value || !session.value?.account) return;
  saving.value = true;
  error.value = "";
  try {
    const result = await $fetch<{ saved: boolean; slug?: string }>(
      "/api/account-session.php",
      {
        method: "POST",
        headers: { "X-CT-CSRF-Token": session.value.csrfToken },
        body: {
          action: props.cake ? "editCake" : "createCake",
          cakeId: props.cake?.id,
          active:
            !props.cake || isPublic.value !== initiallyPublic
              ? isPublic.value
              : undefined,
          title: title.value.trim(),
          description: description.value.trim(),
          summary: summaryChanged.value ? summary.value.trim() : undefined,
          categories: categoriesChanged.value ? [...selected] : undefined,
        },
      },
    );
    const slug = props.cake?.slug || result.slug;
    if (!result.saved || !slug) throw new Error("Missing saved cake");
    savedSlug.value = slug;
    clearNuxtData([
      `cake:${slug}`,
      `baker-profile:${props.cake?.baker.slug ?? account.value?.slug}`,
      "latest-cakes",
      "popular-cakes",
      "featured",
      "baker-directory",
    ]);
    const affected = new Set([...originalCategories, ...selected]);
    clearNuxtData(
      (key) =>
        key.startsWith("category:") && affected.has(key.split(":")[1] ?? ""),
    );
    await router.replace({ name: "cakes-slug", params: { slug } });
  } catch (err) {
    error.value =
      (err as { data?: { error?: string } }).data?.error ||
      "Couldn’t save your cake. Please try again.";
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <form @submit.prevent="save">
    <p v-if="savedSlug" role="status">
      Cake saved.
      <NuxtLink :to="{ name: 'cakes-slug', params: { slug: savedSlug } }"
        >View cake</NuxtLink
      >
    </p>
    <template v-else>
      <p v-if="cake">Changing the title keeps your cake’s existing link.</p>
      <p v-else>Photo uploads aren’t available yet.</p>
      <label for="cake-title">Cake title</label>
      <input
        id="cake-title"
        v-model="title"
        name="title"
        required
        maxlength="200"
        :disabled="saving"
        placeholder="Give your cake a name"
      />
      <label for="cake-description">Description <span>(optional)</span></label>
      <textarea
        id="cake-description"
        ref="descriptionField"
        v-model="description"
        name="description"
        rows="3"
        maxlength="3000"
        :disabled="saving"
        placeholder="What inspired your cake?"
      />
      <!-- <small>{{ description.length }} / 3,000 characters</small> -->
      <p v-if="!canSummarize && !description.trim() && cake?.summary">
        The Cake Theater summary appears when the description is blank.
      </p>
      <section
        v-if="canSummarize && cake"
        class="summary_editor"
        aria-labelledby="summary-heading"
      >
        <h2 id="summary-heading">
          <i class="pi pi-shield" aria-hidden="true" /> AI Summary
        </h2>
        <p>
          The public page shows this summary only when the baker’s description
          is blank.
        </p>
        <label for="cake-summary">Gallery summary</label>
        <textarea
          id="cake-summary"
          v-model="summary"
          rows="4"
          maxlength="600"
          :disabled="saving || generating"
        />
        <small
          :role="
            summaryChanged && (wordCount >= 100 || summary.length > 600)
              ? 'alert'
              : undefined
          "
        >
          {{ summary.length }} / 600 characters · {{ wordCount }} / 99 words
        </small>
        <div class="summary_actions">
          <ButtonPrimary
            icon="pi pi-sparkles"
            :loading="generating"
            :disabled="saving || !cake.images.length"
            @click="generateSummary"
          >
            {{
              generating
                ? "Generating…"
                : summary
                  ? "Regenerate Summary"
                  : "Generate Summary"
            }}
          </ButtonPrimary>
          <ButtonPrimary
            v-if="previousSummary !== null"
            :disabled="saving || generating"
            @click="
              summary = previousSummary ?? '';
              previousSummary = null;
            "
            >Undo generation</ButtonPrimary
          >
        </div>
        <p v-if="!cake.images.length">
          A cake photo is required to generate a summary.
        </p>
        <!-- <small v-else
          >Generation sends the cake photo, saved title and saved categories to
          AI. Review the draft before saving.</small
        > -->
        <p v-if="summaryError" role="alert">{{ summaryError }}</p>
      </section>
      <section class="categories" aria-labelledby="categories-title">
        <h2 id="categories-title">Categories</h2>
        <p>Choose all that apply. Select a tag again to remove it.</p>
        <fieldset
          v-for="group in categoryGroups"
          :key="group.slug"
          :disabled="saving"
        >
          <legend>{{ group.name }}</legend>
          <div class="tags">
            <button
              v-for="category in group.children"
              :key="category.slug"
              type="button"
              :aria-pressed="selected.has(category.slug)"
              @click="toggleCategory(category.slug)"
            >
              <i
                v-if="selected.has(category.slug)"
                class="pi pi-check"
                aria-hidden="true"
              />
              {{ category.name }}
            </button>
          </div>
        </fieldset>
      </section>
      <div class="visibility">
        <label for="cake-public">Show publicly</label>
        <ToggleSwitch
          v-model="isPublic"
          class="visibility_switch"
          input-id="cake-public"
          :disabled="saving"
          :pt="{ input: { 'aria-describedby': 'visibility-help' } }"
        />
        <p id="visibility-help">
          {{
            isPublic
              ? "Anyone can see this cake on your profile and in listings."
              : "Hidden from public listings. The baker and administrators can still view this cake."
          }}
        </p>
      </div>
      <p v-if="error" role="alert">{{ error }}</p>
      <div class="actions">
        <NuxtLink v-if="!saving" :to="cancelTo">Cancel</NuxtLink>
        <ButtonPrimary type="submit" :loading="saving" :disabled="!canSave">
          {{
            saving
              ? "Saving…"
              : cake
                ? "Save Changes"
                : isPublic
                  ? "Submit Cake"
                  : "Save Hidden Cake"
          }}
        </ButtonPrimary>
      </div>
    </template>
  </form>
</template>

<style scoped>
form {
  max-width: 42rem;
  margin-inline: auto;
  display: grid;
  gap: 0.65rem;
}
p {
  margin: 0 0 0.5rem;
}
label {
  color: #4c235d;
  font-weight: bold;
}
label span {
  font-weight: normal;
  font-size: 0.9em;
}
input,
textarea,
.tags button {
  font: inherit;
  padding: 0.75rem;
  border: 1px solid #70537a;
  border-radius: 8px;
  min-width: 0;
}
input,
textarea {
  width: 100%;
  background: #fffdf9;
  color: #302234;
}
input {
  margin-bottom: 0.75rem;
}
textarea {
  field-sizing: content;
  line-height: 1.5;
  /* Include padding and borders in the three- to twelve-line range. */
  min-height: calc(3lh + 1.5rem + 2px);
  max-height: calc(12lh + 1.5rem + 2px);
  overflow-y: auto;
  resize: vertical;
}
small {
  justify-self: end;
}
[role="alert"] {
  color: #8d2121;
}
.visibility {
  display: grid;
  grid-template-columns: 1fr auto;
  align-items: center;
  gap: 0.5rem;
  border-top: 1px solid #5b35674d;
  padding-block: 1rem 0.5rem;
}
.visibility label {
  cursor: pointer;
}
.visibility_switch {
  --p-toggleswitch-checked-background: #4c235d;
  --p-toggleswitch-checked-hover-background: #703785;
  --p-toggleswitch-handle-checked-background: white;
  --p-toggleswitch-handle-checked-hover-background: white;
  --p-toggleswitch-focus-ring-color: #703785;
}
.visibility p {
  grid-column: 1 / -1;
  font-size: 1rem;
}
.actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 1.25rem;
  padding-top: 1rem;
  border-top: 1px solid #5b35674d;
}
.tags button:disabled {
  opacity: 0.55;
  cursor: default;
}
.categories {
  border-top: 1px solid #5b35674d;
  padding-block: 1rem;
}
.categories h2 {
  color: #4c235d;
  margin-bottom: 0.4rem;
}
.summary_editor {
  display: grid;
  gap: 0.65rem;
  border: 1px solid #70537a77;
  border-radius: 10px;
  background: #fff8;
  padding: 1rem;
  margin-block: 0.6rem;
}
.summary_editor h2 {
  color: #4c235d;
  font-size: 1.25rem;
}
.summary_actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
fieldset {
  border: 0;
  margin: 1rem 0 0;
  padding: 0;
  min-width: 0;
}
legend {
  padding: 0;
  font-weight: bold;
  color: #4c235d;
}
.tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 0.5rem;
}
.tags button {
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.55rem 0.9rem;
  border-radius: 2rem;
  background: #fffdf9;
  color: #432150;
  font-size: 1rem;
}
.tags button[aria-pressed="true"] {
  background: #4c235d;
  color: white;
}
.tags button:hover:enabled {
  box-shadow: 0 0 0 2px #70537a;
}
.tags button:focus-visible {
  outline: 3px solid #194f62;
  outline-offset: 3px;
}
</style>
