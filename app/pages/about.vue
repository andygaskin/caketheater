<script setup lang="ts">
useSeoMeta({ title: "About Cake Theater" });
</script>

<template>
  <section class="lamplit-parchment body_text about-panel">
    <h1>About Cake Theater</h1>
    <iframe
      src="https://www.youtube-nocookie.com/embed/zUY26-0zqTQ"
      title="About Cake Theater"
      allow="encrypted-media; picture-in-picture; web-share"
      allowfullscreen
    />
  </section>
</template>

<style scoped>
.about-panel {
  max-width: 52rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
}

.about-panel iframe {
  display: block;
  width: 100%;
  aspect-ratio: 16 / 9;
  margin-block-start: var(--gap_medium);
  border: 0;
}
</style>
