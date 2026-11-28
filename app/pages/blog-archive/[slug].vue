<script setup lang="ts">
import archive from "~/data/blog-archive.json";

const route = useRoute();
const post = archive.find(({ slug }) => slug === route.params.slug);

if (!post) {
  throw createError({ statusCode: 404, statusMessage: "Archived article not found" });
}

// Keep the link text when an article it refers to is removed from the archive.
const bodyHtml = post.body
  .join("\n")
  .replace(
    /<a href="\/blog-archive\/([a-z0-9-]+)\/?(?:#[^"]*)?">([\s\S]*?)<\/a>/g,
    (link, targetSlug: string, label: string) =>
      archive.some(({ slug }) => slug === targetSlug) ? link : label,
  )
  .replace(
    /<a href="(https?:\/\/[^"]+)">/gi,
    (link, href: string) =>
      /^https?:\/\/(?:www\.)?caketheater\.com(?::\d+)?(?:[/?#]|$)/i.test(href)
        ? link
        : `<a href="${href}" target="_blank" rel="noopener noreferrer">`,
  );
useSeoMeta({ title: `${post.headline} | Old Blog Archive | Cake Theater` });
useHead({
  link: [{ rel: "canonical", href: `https://caketheater.com/blog-archive/${encodeURIComponent(post.slug)}/` }],
});
</script>

<template>
  <article class="lamplit-parchment body_text archive-article">
    <NuxtLink to="/blog-archive/">
      <i class="pi pi-arrow-left archive-back-icon" aria-hidden="true"></i>
      Back to the Old Blog Archive
    </NuxtLink>
    <h1>{{ post.headline }}</h1>
    <div class="article-body" v-html="bodyHtml"></div>
  </article>
</template>

<style scoped>
.archive-article {
  max-width: 52rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  line-height: 1.65;
  overflow-wrap: anywhere;
}

.archive-back-icon {
  margin-inline-end: var(--gap_xsmall);
  font-size: 0.85em;
}

h1 {
  margin-top: var(--gap_medium);
  line-height: 1.2;
}

.article-body :deep(h2) {
  margin-block: 1.25em 0.5em;
  font-size: 1.25em;
  line-height: 1.35;
}

.article-body :deep(img) {
  max-width: 100%;
  height: auto;
}

.article-body :deep(iframe) {
  display: block;
  width: 100%;
  max-width: 640px;
  height: auto;
  aspect-ratio: 16 / 9;
  border: 0;
}
</style>
