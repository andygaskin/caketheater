<script setup lang="ts">
const route = useRoute();
const atHomepage = computed(() => route.path === "/");
</script>
<template>
  <div>
    <AppHeader :showIntro="atHomepage" />

    <main id="main-content" class="main" tabindex="-1">
      <div class="page_wrapper">
        <slot />
      </div>
    </main>

    <AppFooter />
  </div>
</template>
<style scoped></style>
