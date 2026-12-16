<script setup lang="ts">
import { categoryMenu } from "@/constants/categories";

useSeoMeta({
  title: "Cakes - Cake Theater",
  description: "Browse cakes by occasion, theme, technique, or holiday.",
});
</script>

<template>
  <section>
    <header class="textured-page-title">
      <h1>Cakes</h1>
    </header>

    <div class="lamplit-parchment textured-page-content body_text category-groups">
      <section v-for="category in categoryMenu" :key="category.slug">
        <h2>{{ category.name }}</h2>

        <ul>
          <li v-for="item in category.children" :key="item.slug">
            <NuxtLink :to="`/categories/${item.slug}`">{{ item.name }}</NuxtLink>
          </li>
        </ul>
      </section>
    </div>
  </section>
</template>

<style scoped>
.category-groups {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
  gap: var(--gap_medium);
}

.category-groups ul {
  list-style: none;
  margin: var(--gap_xsmall) 0 0;
  padding: 0;
}

.category-groups a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
}
</style>
