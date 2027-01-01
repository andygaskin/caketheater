<script setup lang="ts">
import { countryName } from "@/utils/country";

const props = defineProps<{
  displayName: string;
  organization: string | null;
  country: string;
  premium: boolean;
  website: string | null;
  preview?: boolean;
}>();

function comparableName(name: string) {
  return name.trim().replace(/\s+/g, " ").toLowerCase();
}

const businessName = computed(() => {
  const name = props.organization?.trim();
  if (!name || comparableName(name) === comparableName(props.displayName)) {
    return null;
  }
  return name;
});
</script>

<template>
  <header class="profile_title">
    <div class="name_row">
      <component :is="preview ? 'h2' : 'h1'" class="name">
        {{ displayName }}
        <span
          v-if="premium"
          class="pi pi-star-fill pro_star"
          role="img"
          aria-label="Pro Account"
          title="Pro Account"
        ></span>
      </component>
      <slot name="actions" />
    </div>
    <p v-if="businessName" class="business_name">{{ businessName }}</p>
    <p v-if="country" class="country">{{ countryName(country) }}</p>
    <p v-if="premium && website">
      <component
        :is="preview ? 'span' : 'a'"
        class="website"
        v-bind="preview ? {} : { href: website, target: '_blank', rel: 'noopener noreferrer ugc' }"
      >
        Visit website <i class="pi pi-external-link" aria-hidden="true" />
      </component>
    </p>
  </header>
</template>

<style scoped>
.profile_title {
  padding: var(--gap_medium);
  border-radius: 10px 10px 0 0;
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  color: #fff;
  font: 1rem var(--primary-font);
  overflow-wrap: anywhere;
  box-shadow: var(--box_shadow);
}

.name_row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--gap_small);
}

.name {
  font-size: clamp(2rem, 5vw, 3rem);
}

.business_name {
  font-size: 1.125rem;
  font-weight: 500;
}

.country {
  font-size: 0.8rem;
  opacity: 0.5;
}

.pro_star {
  color: #ffda80;
  font-size: 0.32em;
  vertical-align: super;
}

.website {
  color: #ffda80;
  text-decoration: underline;
  text-underline-offset: 0.2em;
}

.website i {
  font-size: 0.8em;
}

p {
  margin: var(--gap_xsmall) 0 0;
}
</style>
