<script setup lang="ts">
import archive from "~/data/blog-archive.json";

useSeoMeta({ title: "Old Blog Archive | Cake Theater" });
useHead({
  link: [{ rel: "canonical", href: "https://caketheater.com/blog-archive/" }],
});
</script>

<template>
  <section class="lamplit-parchment body_text archive-index">
    <h1>Old Blog Archive</h1>
    <p class="archive-intro">
      Thanks for opening the old blog box in the basement! We brought these
      articles over from the original Cake Theater site so you can still read them here.
    </p>
    <ul v-if="archive.length">
      <li v-for="post in archive" :key="post.slug">
        <NuxtLink :to="`/blog-archive/${post.slug}/`" :prefetch="false">
          {{ post.headline }}
        </NuxtLink>
      </li>
    </ul>
    <p v-else>No archived articles are available.</p>
  </section>
</template>

<style scoped>
.archive-index {
  max-width: 52rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  line-height: 1.5;
}

.archive-intro {
  margin-block: var(--gap_small) 0;
}

ul {
  margin-block: var(--gap_medium) 0;
  padding-inline-start: 1.25rem;
}

li + li {
  margin-top: var(--gap_small);
}
</style>
