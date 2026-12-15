<script setup lang="ts">
import { fetchPopularCakes } from "@/services/tierCakes";

const { data, status, refresh } = await useAsyncData(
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
  <TierCakeGallery
    title="Popular Cakes"
    :cakes="data?.cakes"
    :status="status"
    loading-message="Loading popular cakes…"
    error-message="Unable to load popular cakes."
    empty-message="No cakes have recorded views in this period yet."
    ranked
    @retry="refresh()"
  >
    <p class="body_text">
      What are the most-viewed cakes over the last month or so? Great Grandma
      Cake Theater used to keep a tally of which cakes people stopped to look
      at. She'd carry a little notebook, and quietly wait while you finished
      perusing a cake before making another mark. With her marks in mind, here
      are the cakes people have viewed most over the past month or so.
      Congrats, bakers!
      <i class="pi pi-trophy" aria-hidden="true" />
    </p>
  </TierCakeGallery>
</template>
