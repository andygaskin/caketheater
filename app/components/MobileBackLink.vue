<script setup lang="ts">
defineProps<{
  to: string;
  label: string;
}>();
</script>

<template>
  <NuxtLink :to="to" class="mobile-back-link">
    <i class="pi pi-chevron-left" aria-hidden="true" />
    {{ label }}
  </NuxtLink>
</template>

<style scoped>
.mobile-back-link {
  display: none;
}

@media (width <= 1100px) {
  .mobile-back-link {
    position: relative;
    z-index: 2; /* Above the header plank and its bulbs. */
    display: flex;
    align-items: center;
    gap: var(--gap_xsmall);
    width: fit-content;
    min-height: 44px;
    margin-bottom: var(--gap_small);
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    background: #211638;
    color: #fff;
    font-family: var(--primary-font);
    text-decoration: none;
  }

  .mobile-back-link:hover,
  .mobile-back-link:focus-visible {
    text-decoration: underline;
  }

  .mobile-back-link:focus-visible {
    outline: 2px solid #dbc7fe;
    outline-offset: 2px;
  }
}
</style>
