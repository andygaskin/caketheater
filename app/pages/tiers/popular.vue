<script setup lang="ts">
import { fetchPopularCakes } from "@/services/popular";

const { data, error, status, refresh } = await useAsyncData(
  "popular-cakes",
  fetchPopularCakes,
  { server: false, lazy: true },
);
useSeoMeta({
  title: "Popular Cakes — Cake Theater",
  description:
    "See the ten most-viewed cakes on Cake Theater over the last 28 days.",
});
</script>

<template>
  <div class="popular">
    <header class="popular_title">
      <h1>Popular Cakes</h1>
    </header>

    <div class="lamplit-parchment popular_content">
      <p class="body_text">
        What are the most-viewed cakes over the last month or so? Great Grandma
        Cake Theater used to keep a tally of which cakes people stopped to look
        at. She'd carry a little notebook, and quietly wait while you finished
        perusing a cake before making another mark. With her marks in mind, here
        are the cakes people have viewed most over the past month or so.
        Congrats, bakers!
        <i class="pi pi-trophy" aria-hidden="true" />
      </p>

      <p v-if="status === 'pending' || status === 'idle'" role="status">
        Loading popular cakes…
      </p>
      <div v-else-if="error" role="alert">
        <p>Unable to load popular cakes.</p>
        <button type="button" @click="refresh()">Try again</button>
      </div>
      <p v-else-if="!data?.cakes.length">
        No cakes have recorded views in this period yet.
      </p>

      <ol v-else class="popular_cakes" role="list">
        <li v-for="(cake, index) in data.cakes" :key="cake.slug">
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
          <p class="cake_rank">
            <i class="pi pi-trophy" aria-hidden="true" />
            <span>#{{ index + 1 }}</span>
          </p>
        </li>
      </ol>
    </div>
  </div>
</template>

<style scoped>
.popular {
  font-family: var(--primary-font);
}

.popular_title {
  padding: var(--gap_medium);
  border-radius: 10px 10px 0 0;
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  color: #fff;
}

.popular_title h1 {
  font-size: clamp(2rem, 5vw, 3rem);
}

.popular_content {
  padding: clamp(1rem, 4vw, var(--gap_large));
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}

.popular_cakes {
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
  .popular_cakes {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (width < 440px) {
  .popular_cakes {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
