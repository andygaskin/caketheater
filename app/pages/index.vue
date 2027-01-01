<script setup lang="ts">
// definePageMeta({
//   layout: "home-layout",
// });
import { fetchFeatured } from "~/services/featured";

const { data, pending, error, refresh } = await useAsyncData(
  "featured",
  fetchFeatured,
  { server: !import.meta.dev },
);

if (import.meta.prerender && error.value) {
  throw createError({
    statusCode: 502,
    statusMessage: "Unable to prerender featured cakes",
    cause: error.value,
  });
}

const featuredCakes = computed(() => data.value?.slice(0, 4) ?? []);

useHead({
  title: "Cake Theater - Share your designs. Spark fresh ideas.",
  link: [{ rel: "canonical", href: "https://caketheater.com/" }],
  meta: [
    {
      name: "description",
      content: "Cake Theater is a fun way for bakers to share cake designs.",
    },
  ],
});
</script>

<template>
  <div class="page">
    <!-- Loading -->
    <p v-if="pending">Loading cakes...</p>

    <!-- Error -->
    <div v-else-if="error" role="alert">
      <p>Featured cakes are temporarily unavailable. 😪</p>
      <button type="button" @click="refresh()">Try again</button>
    </div>

    <section
      v-else-if="featuredCakes.length"
      class="featured_grid"
      aria-label="Featured cakes"
    >
      <CakeMatCard
        v-for="cake in featuredCakes"
        :key="cake.slug"
        :slug="cake.slug"
        :title="cake.title"
        :cover-filename="cake.cover_filename"
        class="featured_card"
      >
        <span class="featured_rope" aria-hidden="true"></span>
      </CakeMatCard>
    </section>
  </div>
</template>

<style scoped>
.featured_grid {
  --rope-drop: clamp(1rem, 3vw, 2.75rem);
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: clamp(0.75rem, 2vw, 1.75rem);
  max-width: 76rem;
  margin-inline: auto;
  padding-block-start: var(--rope-drop);

  @media (width < 960px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    max-width: 42rem;
  }

  @media (width < 520px) {
    grid-template-columns: minmax(0, 1fr);
    max-width: 20rem;
  }
}

.featured_card {
  --card-stagger: 0px;
  margin-block-start: var(--card-stagger);
}

@media (width >= 960px) {
  .featured_card:nth-child(even) {
    --card-stagger: clamp(3rem, 7vw, 5rem);
  }
}

.featured_rope {
  position: absolute;
  inset: calc(
      -1 *
        (var(--rope-drop) + var(--card-stagger) + var(--gap_large) + 0.625rem)
    )
    auto 93% 50%;
  pointer-events: none;
  width: clamp(0.625rem, 6%, 1.125rem);
  transform: translateX(-50%);
  background: url("@/assets/images/rope.webp") center / 100% 100% no-repeat;
  filter: drop-shadow(1px 9px 11px rgb(0 0 0 / 50%));
}

/* Only cards in the first row can hang directly from the plank. */
@media (width < 960px) {
  .featured_card:nth-child(n + 3) .featured_rope {
    display: none;
  }
}

@media (width < 520px) {
  .featured_card:nth-child(n + 2) .featured_rope {
    display: none;
  }
}
</style>
