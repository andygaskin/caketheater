<script setup lang="ts">
import { NuxtLink } from "#components";

defineProps<{
  name: string;
  city: string;
  state: string;
  premium: boolean;
  slug?: string;
}>();
</script>

<template>
  <component
    :is="slug ? NuxtLink : 'div'"
    :to="slug ? { name: 'profile-slug', params: { slug } } : undefined"
    class="baker_entry"
    :class="{ premium_entry: premium }"
  >
    <span class="baker_heading">
      <span class="baker_name">{{ name }}</span>
      <span
        v-if="premium"
        class="pi pi-star-fill premium_icon"
        role="img"
        aria-label="Pro"
        title="Pro"
      ></span>
    </span>
    <span v-if="city || state" class="baker_location">
      {{ [city, state].filter(Boolean).join(", ") }}
    </span>
  </component>
</template>

<style scoped>
.baker_entry {
  display: grid;
  gap: var(--gap_xsmall);
  align-content: start;
  color: var(--primary-color);
  line-height: 1.35;
  /* Reserve two lines each for the name and location. */
  min-height: calc(4lh + 2 * var(--gap_small) + var(--gap_xsmall) + 2px);
  padding: var(--gap_small);
  border: 1px solid #dfcbbb;
  border-radius: 8px;
  background: #fff8ef;
  text-decoration: none;
}

.baker_entry:focus-visible {
  outline: 2px solid var(--primary-color);
  outline-offset: 2px;
}

.baker_heading {
  display: flex;
  align-items: baseline;
  gap: var(--gap_small);
}

.baker_name {
  min-width: 0;
  font-weight: 700;
  text-decoration: underline;
}

.baker_location {
  color: #4e423c;
  font-size: 0.875rem;
}

.premium_entry {
  border-color: #82b7c7;
  background: #e0f2f6;
}

.premium_icon {
  color: #194f62;
  font-size: 0.8rem;
}
</style>
