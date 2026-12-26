<script setup lang="ts">
import { fetchLatestCakes } from "@/services/tierCakes";

const { data, error, status, refresh } = await useAsyncData(
  "latest-cakes",
  fetchLatestCakes,
  { server: !import.meta.dev },
);

if (import.meta.prerender && error.value) {
  throw createError({
    statusCode: 502,
    statusMessage: "Unable to prerender Latest Additions",
    cause: error.value,
  });
}

useSeoMeta({
  title: "Latest Additions - Cake Theater",
  description: "See the ten most recently added cakes on Cake Theater.",
});
</script>

<template>
  <TierCakeGallery
    title="Latest Additions"
    :cakes="data?.cakes"
    :status="status"
    loading-message="Loading the latest cakes…"
    error-message="Unable to load the latest cakes."
    empty-message="There are no cakes to display yet."
    @retry="refresh()"
  >
    <p class="body_text">
      These are the ten most recent cakes added to Cake Theater. It's been years
      since the last one arrived, and Great Grandma Cake Theater would like you
      to know she's tried her best to maintain the area, dusting the cake stands
      several times and whatnot. Hopefully soon the floodgates will be opened
      once again, but until that time, these ten will have the display window to
      themselves a little longer.
    </p>
  </TierCakeGallery>
</template>
