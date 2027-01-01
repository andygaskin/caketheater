<script setup lang="ts">
import type { CakeDetail } from "@/services/cakeDetails";

const props = defineProps<{ cake: CakeDetail }>();
const emit = defineEmits<{ featuredChanged: [cakeId: number, featured: boolean] }>();
const { session } = useAccountSession();
const busy = ref(false);
const error = ref("");
const hasCover = computed(() => props.cake.images.some(image => image.id === props.cake.coverImageId && image.filename));

async function toggleFeatured() {
  if (busy.value || !session.value?.account?.isAdmin) return;
  const cake = props.cake;
  const enabled = !cake.featured;
  busy.value = true;
  error.value = "";
  try {
    await $fetch("/api/account-session.php", {
      method: "POST",
      headers: { "X-CT-CSRF-Token": session.value.csrfToken },
      body: { action: "setFeatured", cakeId: cake.id, enabled },
    });
    clearNuxtData("featured");
    emit("featuredChanged", cake.id, enabled);
  } catch (err) {
    error.value = (err as { data?: { error?: string } }).data?.error || "Couldn’t update this cake. Try again.";
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <section class="admin_tools" aria-label="Admin tools">
    <strong><i class="pi pi-shield" aria-hidden="true" /> Admin Tools</strong>
    <NuxtLink :to="{ name: 'cakes-slug-edit', params: { slug: cake.slug } }">
      <i class="pi pi-pencil" aria-hidden="true" /> Edit Cake
    </NuxtLink>
    <button
      type="button"
      :disabled="busy || cake.featured === undefined || (!cake.featured && (!cake.active || !hasCover))"
      @click="toggleFeatured"
    >
      <i :class="cake.featured ? 'pi pi-star-fill' : 'pi pi-star'" aria-hidden="true" />
      {{ cake.featured ? "Remove from Featured" : "Feature Cake" }}
    </button>
    <small v-if="!cake.active || !hasCover">Featuring requires a public cake with a cover photo.</small>
    <span v-if="error" role="alert">{{ error }}</span>
  </section>
</template>

<style scoped>
.admin_tools {
  grid-column: 1 / -1;
  display: grid;
  gap: .55rem;
  margin-top: .5rem;
  padding-top: 1rem;
  border-top: 1px solid #ffffff66;
  font-family: var(--primary-font);
}
strong { color: #ffdc76; }
a, button {
  display: flex;
  align-items: center;
  gap: .55rem;
  min-height: 44px;
  padding: .55rem .7rem;
  background: #fff4df;
  color: #432150;
  border: 0;
  border-radius: 7px;
  text-decoration: none;
  font: inherit;
  text-align: left;
  cursor: pointer;
}
a, button:enabled:hover { background: #ffdc76; }
a:hover { background: #ffec9c; }
button:disabled { opacity: .65; cursor: default; }
</style>
