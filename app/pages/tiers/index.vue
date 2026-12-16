<script setup lang="ts">
import { tierLinks } from "@/constants/tiers";

useSeoMeta({
  title: "Tiers - Cake Theater",
  description: "Browse popular cakes, latest additions, and the baker leaderboard.",
});
</script>

<template>
  <section>
    <header class="textured-page-title">
      <h1>Tiers</h1>
    </header>

    <div class="lamplit-parchment textured-page-content body_text">
      <ul class="tier-links">
        <li v-for="link in tierLinks" :key="link.to">
          <NuxtLink :to="link.to">{{ link.label }}</NuxtLink>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.tier-links {
  list-style: none;
  margin: 0;
  padding: 0;
}

.tier-links a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
}
</style>
