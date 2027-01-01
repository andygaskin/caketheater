<script setup lang="ts">
import type { RouteLocationRaw } from "vue-router";
import { NuxtLink } from "#components";

const props = defineProps<{
  to?: RouteLocationRaw;
  type?: "button" | "submit" | "reset";
  icon?: string;
  loading?: boolean;
  disabled?: boolean;
  fluid?: boolean;
}>();

const isLink = computed(
  () => props.to != null && !props.disabled && !props.loading,
);
</script>

<template>
  <component
    :is="isLink ? NuxtLink : 'button'"
    v-bind="
      isLink
        ? { to }
        : { type: type ?? 'button', disabled: disabled || loading }
    "
    class="button-primary"
    :class="{ fluid }"
    :aria-busy="loading || undefined"
  >
    <i
      v-if="loading || icon"
      :class="loading ? 'pi pi-spin pi-spinner' : icon"
      aria-hidden="true"
    />
    <slot />
  </component>
</template>

<style scoped>
.button-primary {
  --button-depth:
    inset 0 1px 0 rgb(255 255 255 / 18%), inset 0 -1px 0 rgb(0 0 0 / 14%),
    0 2px 5px color-mix(in srgb, var(--button-primary-bg) 28%, transparent);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  box-sizing: border-box;
  min-height: 44px;
  padding: 0.5rem 1rem;
  border: 1px solid transparent;
  border-radius: 8px;
  background-color: var(--button-primary-bg);
  background-image: linear-gradient(
    200deg,
    rgba(255, 255, 255, 0.144),
    rgb(0 0 0 / 6%)
  );
  box-shadow: var(--button-depth);
  color: white;
  font: inherit;
  text-align: center;
  text-decoration: none;
  cursor: pointer;
  transition:
    background-color 0.2s,
    box-shadow 0.15s;
}

.fluid {
  width: 100%;
}

.button-primary:hover:not(:disabled),
.button-primary:focus-visible {
  background-color: var(--button-primary-hover);
  color: white;
}

.button-primary:focus-visible {
  outline: 3px solid var(--button-primary-bg);
  outline-offset: 2px;
  box-shadow:
    0 0 0 2px white,
    var(--button-depth);
}

.button-primary:active:not(:disabled) {
  --button-depth: inset 0 2px 3px rgb(0 0 0 / 18%);
  background-color: var(--button-primary-active);
}

.button-primary:disabled {
  box-shadow: none;
  opacity: 0.6;
  cursor: not-allowed;
}

.button-primary[aria-busy="true"] {
  cursor: wait;
}
</style>
