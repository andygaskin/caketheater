<script setup lang="ts">
const route = useRoute();
const atHomepage = computed(() => route.path === "/");
</script>
<template>
  <div>
    <div class="page-background">
      <AppHeader :showIntro="atHomepage" />

      <main id="main-content" class="main" tabindex="-1">
        <div class="page_wrapper">
          <slot />
        </div>
      </main>
    </div>

    <AppFooter />
  </div>
</template>
<style scoped></style>
