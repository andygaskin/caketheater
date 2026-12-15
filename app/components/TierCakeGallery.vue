<script setup lang="ts">
import type { TierCake } from "@/services/tierCakes";

defineProps<{
  title: string;
  cakes?: TierCake[];
  status: "idle" | "pending" | "success" | "error";
  loadingMessage: string;
  errorMessage: string;
  emptyMessage: string;
  ranked?: boolean;
}>();

const emit = defineEmits<{ retry: [] }>();
</script>

<template>
  <div class="tier_gallery">
    <header class="tier_gallery_title">
      <h1>{{ title }}</h1>
    </header>

    <div class="lamplit-parchment tier_gallery_content">
      <slot />

      <p v-if="status === 'pending' || status === 'idle'" role="status">
        {{ loadingMessage }}
      </p>
      <div v-else-if="status === 'error'" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="emit('retry')">Try again</button>
      </div>
      <p v-else-if="!cakes?.length">{{ emptyMessage }}</p>

      <ol v-else class="tier_gallery_cakes" role="list">
        <li v-for="(cake, index) in cakes" :key="cake.slug">
          <CakeMatCard
            v-if="cake.cover_filename"
            :slug="cake.slug"
            :title="cake.title"
            :cover-filename="cake.cover_filename"
            :loading="index < 3 ? 'eager' : 'lazy'"
          />
          <NuxtLink v-else :to="`/cakes/${cake.slug}`" class="text_cake">
            {{ cake.title }}
          </NuxtLink>
          <p v-if="ranked" class="cake_rank">
            <i class="pi pi-trophy" aria-hidden="true" />
            <span>#{{ index + 1 }}</span>
          </p>
        </li>
      </ol>
    </div>
  </div>
</template>

<style scoped>
.tier_gallery {
  font-family: var(--primary-font);
}

.tier_gallery_title {
  padding: var(--gap_medium);
  border-radius: 10px 10px 0 0;
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  color: #fff;
}

.tier_gallery_title h1 {
  font-size: clamp(2rem, 5vw, 3rem);
}

.tier_gallery_content {
  padding: clamp(1rem, 4vw, var(--gap_large));
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}

.tier_gallery_cakes {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--gap_medium) clamp(0.75rem, 2vw, 1.75rem);
  margin: var(--gap_medium) 0 0;
  padding: 0;
  list-style: none;
}

.text_cake {
  display: grid;
  aspect-ratio: 3 / 4;
  place-items: center;
  padding: 1rem;
  border: 1px solid #dfcbbb;
  border-radius: 8px;
  color: var(--primary-color);
  text-align: center;
  overflow-wrap: anywhere;
}

.cake_rank {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35em;
  margin: var(--gap_xsmall) 0 0;
  color: var(--secondary-color);
  font-weight: 700;
}

@media (width < 760px) {
  .tier_gallery_cakes {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (width < 440px) {
  .tier_gallery_cakes {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
