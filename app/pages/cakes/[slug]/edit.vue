<script setup lang="ts">
import { fetchCakeDetail } from "@/services/cakeDetails";

useHead({
  title: "Edit Cake - Cake Theater",
  meta: [{ name: "robots", content: "noindex" }],
});
const route = useRoute();
const slug = computed(() => String(route.params.slug));
const { account, busy, errorMessage, loadSession } = useAccountSession();
const {
  data: cake,
  status,
  error,
  refresh,
} = await useAsyncData(
  () => `edit-cake:${slug.value}`,
  () => fetchCakeDetail(slug.value),
  { server: false, lazy: true },
);
</script>

<template>
  <section>
    <header class="textured-page-title"><h1>Edit Cake</h1></header>
    <div class="lamplit-parchment textured-page-content body_text">
      <div v-if="!account && errorMessage" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadSession">Try again</button>
      </div>
      <p v-else-if="!busy && !account">
        <NuxtLink :to="{ path: '/login', query: { next: 'edit-cake', slug } }"
          >Log in</NuxtLink
        >
        to edit this cake.
      </p>
      <p
        v-else-if="!account || status === 'pending' || status === 'idle'"
        role="status"
      >
        Loading cake…
      </p>
      <p v-else-if="error?.status === 404">Cake not found.</p>
      <div v-else-if="error || !cake" role="alert">
        <p>Unable to load this cake.</p>
        <button type="button" @click="refresh()">Try again</button>
      </div>
      <p
        v-else-if="
          !account.isAdmin &&
          (!account.slug || account.slug !== cake.baker.slug)
        "
      >
        Only the baker who submitted this cake can edit it.
        <NuxtLink :to="{ name: 'cakes-slug', params: { slug } }"
          >View cake</NuxtLink
        >
      </p>
      <CakeForm v-else :key="cake.id" :cake="cake" />
    </div>
  </section>
</template>
