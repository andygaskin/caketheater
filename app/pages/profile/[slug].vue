<script setup lang="ts">
import { fetchBakerProfile } from "@/services/bakerProfile";
import Chip from "primevue/chip";

const route = useRoute();
const router = useRouter();
const slug = computed(() => String(route.params.slug || ""));
const { data, pending, status, error, refresh } = await useAsyncData(
  () => `baker-profile:${slug.value}`,
  async () => {
    const requestedSlug = slug.value;
    return { requestedSlug, ...(await fetchBakerProfile(requestedSlug)) };
  },
  { server: false, lazy: true },
);

const profile = computed(() => data.value?.profile);
const { account } = useAccountSession();
const isOwner = computed(
  () => !!account.value?.slug && account.value.slug === profile.value?.slug,
);
watch(
  data,
  (result) => {
    if (
      !result ||
      result.requestedSlug !== slug.value ||
      result.profile.slug === slug.value
    )
      return;
    void router.replace({
      name: "profile-slug",
      params: { slug: result.profile.slug },
      query: route.query,
      hash: route.hash,
    });
  },
  { immediate: true },
);
const displayName = computed(
  () => profile.value?.display_name.trim() || profile.value?.slug,
);
const specialties = computed(() => {
  const items = (profile.value?.specialization ?? "")
    .split(/[,;\r\n]+/)
    .map((item) => item.trim())
    .filter(Boolean);
  return [...new Set(items)];
});
const notFound = computed(() => error.value?.statusCode === 404);

useSeoMeta({
  title: () =>
    displayName.value
      ? `${displayName.value} — Cake Theater`
      : "Baker Profile — Cake Theater",
  description: () =>
    profile.value?.description.trim().slice(0, 160) ||
    (displayName.value
      ? `See ${displayName.value}’s submitted cakes on Cake Theater.`
      : undefined),
  robots: () => (notFound.value ? "noindex" : undefined),
});

useHead(() => ({
  link: profile.value
    ? [
        {
          rel: "canonical",
          href: `https://caketheater.com${
            router.resolve({
              name: "profile-slug",
              params: { slug: profile.value.slug },
            }).href
          }`,
        },
      ]
    : [],
}));
</script>

<template>
  <div class="baker_profile">
    <BakerProfileHeader
      v-if="data && profile"
      :display-name="displayName || profile.slug"
      :organization="profile.organization"
      :country="profile.country"
      :premium="profile.premium"
      :website="profile.website"
    >
      <template #actions>
        <ButtonPrimary
          v-if="isOwner"
          to="/account-settings"
          class="edit_profile"
          icon="pi pi-pencil"
        >
          Edit Profile
        </ButtonPrimary>
      </template>
    </BakerProfileHeader>

    <div class="lamplit-parchment profile_content">
      <div v-if="pending || status === 'idle'" role="status">
        Loading profile…
      </div>
      <div v-else-if="error" role="alert">
        <template v-if="notFound">
          <h1>Baker not found</h1>
          <p><NuxtLink to="/">Browse cakes</NuxtLink></p>
        </template>
        <template v-else>
          <p>Unable to load this profile.</p>
          <button type="button" @click="refresh()">Try again</button>
        </template>
      </div>

      <div v-else-if="data && profile">
        <div
          v-if="profile.description.trim() || specialties.length"
          class="profile_details body_text"
        >
          <p v-if="profile.description.trim()">{{ profile.description }}</p>
          <section
            v-if="specialties.length"
            aria-labelledby="profile-specialties"
          >
            <h2 id="profile-specialties">Specialties</h2>
            <ul class="specialty_list" role="list">
              <li v-for="specialty in specialties" :key="specialty">
                <Chip :label="specialty" />
              </li>
            </ul>
          </section>
        </div>

        <section aria-labelledby="profile-cakes">
          <h2 id="profile-cakes">Submitted cakes</h2>
          <ul v-if="data.cakes.length" class="profile_cakes">
            <li v-for="cake in data.cakes" :key="cake.slug" class="cake_item">
              <CakeMatCard
                v-if="cake.cover_filename"
                :slug="cake.slug"
                :title="cake.title"
                :cover-filename="cake.cover_filename"
                loading="lazy"
              />
              <NuxtLink v-else :to="`/cakes/${cake.slug}`" class="text_cake">
                {{ cake.title }}
              </NuxtLink>
              <span v-if="cake.active === false" class="hidden_label">
                <i class="pi pi-eye-slash" aria-hidden="true" /> Hidden
              </span>
            </li>
          </ul>
          <p v-else>No cakes yet.</p>
        </section>
      </div>
    </div>
  </div>
</template>

<style scoped>
.baker_profile {
  font-family: var(--primary-font);
  overflow-wrap: anywhere;
}

.profile_title + .profile_content {
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}

.profile_content {
  padding: clamp(1rem, 4vw, var(--gap_large));
}

.profile_details {
  white-space: pre-line;
  margin-block-end: var(--gap_medium);
}

.profile_details p:first-child {
  margin-block-start: 0;
}

.specialty_list {
  display: flex;
  flex-wrap: wrap;
  gap: var(--gap_small);
  margin: var(--gap_small) 0 0;
  padding: 0;
  list-style: none;
}

.specialty_list > li {
  max-width: 100%;
}

.edit_profile {
  margin-inline-start: auto;
  border-color: #654f6b88;
}

.profile_cakes {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 11rem), 1fr));
  gap: var(--gap_medium);
  margin: var(--gap_medium) 0 0;
  padding: 0;
  list-style: none;
}

.cake_item {
  position: relative;
}
.hidden_label {
  position: absolute;
  top: 0.4rem;
  left: 0.4rem;
  border-radius: 1rem;
  padding: 0.3rem 0.65rem;
  background: #432150;
  color: white;
  font-size: 0.9rem;
  pointer-events: none;
}
.text_cake:has(+ .hidden_label) {
  padding-top: 2.75rem;
}

.text_cake {
  display: block;
  padding: var(--gap_medium);
  border-radius: 8px;
  background: #fff8ef;
  color: var(--primary-color);
}
</style>
