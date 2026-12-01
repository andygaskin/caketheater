<script setup lang="ts">
import { blogImageDirectory, useBlogArchive } from "~/data/blogArchive";

const blogArchive = useBlogArchive();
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
    <ul v-if="blogArchive.length" class="archive-list" role="list">
      <li v-for="post in blogArchive" :key="post.slug">
        <NuxtLink
          class="archive-title"
          :to="`/blog-archive/${post.slug}/`"
          :prefetch="false"
        >
          <img
            v-if="post.thumbnail || post.mainImage"
            class="archive-thumbnail"
            :src="blogImageDirectory + (post.thumbnail || post.mainImage)"
            alt=""
            width="110"
            height="84"
            loading="lazy"
            decoding="async"
          >
          <span class="archive-headline">{{ post.headline }}</span>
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

.archive-list {
  display: grid;
  gap: 1.75rem;
  list-style: none;
  margin-block: var(--gap_medium) 0;
  padding: 0;
}

.archive-title {
  display: grid;
  grid-template-columns: clamp(4.5rem, 22vw, 6.875rem) minmax(0, 1fr);
  align-items: start;
  column-gap: clamp(0.75rem, 3vw, 1.25rem);
  text-decoration: none;
}

.archive-title:hover {
  background-color: transparent;
}

.archive-headline {
  grid-column: 2;
  padding-block-start: 0.125rem;
  overflow-wrap: anywhere;
  text-decoration: underline;
  text-underline-offset: 0.12em;
}

.archive-title:hover .archive-headline {
  text-decoration-thickness: 2px;
}

.archive-thumbnail {
  display: block;
  grid-column: 1;
  grid-row: 1;
  width: 100%;
  height: auto;
  aspect-ratio: 110 / 84;
  padding: 2px;
  border: 1px solid #b9b3ad;
  background-color: #fff;
  object-fit: cover;
  object-position: center top;
}
</style>
