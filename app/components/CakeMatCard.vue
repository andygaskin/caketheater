<script setup lang="ts">
defineProps<{
  slug: string;
  title: string;
  coverFilename: string;
  loading?: "eager" | "lazy";
}>();
</script>

<template>
  <NuxtLink :to="`/cakes/${slug}`" class="cake_mat_card">
    <slot />
    <img
      :src="`/cake_images/${coverFilename}.jpg`"
      alt=""
      class="cake_photo"
      :loading="loading"
      decoding="async"
    />
    <img
      src="@/assets/images/photo_mat.webp"
      alt=""
      class="cake_mat"
      :loading="loading"
      decoding="async"
    />
    <span class="cake_caption"><strong>{{ title }}</strong></span>
  </NuxtLink>
</template>

<style scoped>
.cake_mat_card {
  position: relative;
  display: block;
  align-self: start;
  aspect-ratio: 3 / 4;
  color: #432c20;
  font-family: var(--primary-font);
  text-decoration: none;

  &:hover .cake_caption,
  &:focus-visible .cake_caption {
    text-decoration: underline;
  }

  &:focus-visible {
    outline: 2px solid #fff4db;
    outline-offset: 3px;
    border-radius: 8px;
  }
}

.cake_photo {
  /* Slightly overlap the edges of the opening in the 750 × 1000 mat. */
  position: absolute;
  top: 10.8%;
  left: 10%;
  width: 80%;
  height: 70.2%;
  background: #362720;
  object-fit: cover;
  object-position: center 25%;
}

.cake_mat {
  position: relative;
  display: block;
  width: 100%;
  height: 100%;
  pointer-events: none;
  filter: drop-shadow(0 5px 6px rgb(0 0 0 / 35%));
}

.cake_caption {
  position: absolute;
  inset: 81% 10% 3%;
  display: grid;
  place-items: center;
  text-align: center;
  line-height: 1.25;
  overflow-wrap: anywhere;
}

.cake_caption strong {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}
</style>
