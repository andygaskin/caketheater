<script setup lang="ts">
import { fetchBakerDirectory } from "@/services/bakerDirectory";
import { countryName } from "@/utils/country";

const { data, pending, status, error, refresh } = await useAsyncData(
  "baker-directory",
  fetchBakerDirectory,
  { server: false, lazy: true },
);

const alphabetize = new Intl.Collator("en", { sensitivity: "base" }).compare;
const countries = computed(() => {
  const bakers = data.value?.bakers ?? [];
  const groups = new Map<string, typeof bakers>();

  for (const baker of bakers) {
    const code = baker.country === "UK" ? "GB" : baker.country;
    const key = /^[A-Z]{2}$/.test(code) && code !== "ZZ" ? code : "";
    const group = groups.get(key) ?? [];
    group.push(baker);
    groups.set(key, group);
  }

  return Array.from(groups, ([code, group]) => ({
    code,
    id: code ? `country-${code.toLowerCase()}` : "country-unlisted",
    name: code ? countryName(code) : "Country not listed",
    bakers: group.sort(
      (a, b) =>
        alphabetize(a.name, b.name) || alphabetize(a.username, b.username),
    ),
  })).sort(
    (a, b) =>
      Number(b.code === "US") - Number(a.code === "US") ||
      alphabetize(a.name, b.name),
  );
});

watch(countries, async (groups) => {
  if (
    import.meta.client &&
    groups.length &&
    window.location.hash.startsWith("#country-")
  ) {
    await nextTick();
    document.getElementById(window.location.hash.slice(1))?.scrollIntoView();
  }
});

useSeoMeta({
  title: "Baker Directory — Cake Theater",
  description:
    "Browse Cake Theater bakers by country and explore their submitted cakes.",
});
</script>

<template>
  <div class="baker_directory">
    <header class="directory_title">
      <h1>Baker Directory</h1>
    </header>

    <div class="lamplit-parchment directory_content">
      <p class="directory_intro">
        Cake Theater is a community of bakers from around the world. Browse the
        directory below to meet some of the baking businesses that have shared
        their creations with us.
      </p>

      <p v-if="pending || status === 'idle'" role="status">Loading bakers…</p>
      <div v-else-if="error" role="alert">
        <p>Unable to load the baker directory.</p>
        <button type="button" @click="refresh()">Try again</button>
      </div>
      <p v-else-if="!countries.length">No bakers are listed yet.</p>

      <div v-else>
        <nav
          v-if="countries.length > 1"
          class="country_nav"
          aria-label="Jump to country"
        >
          <ul>
            <li v-for="country in countries" :key="country.id">
              <a :href="`#${country.id}`">{{ country.name }}</a>
            </li>
          </ul>
        </nav>

        <section
          v-for="country in countries"
          :key="country.id"
          :aria-labelledby="country.id"
          class="country_group"
        >
          <h2 :id="country.id">{{ country.name }}</h2>
          <ul class="baker_list">
            <li v-for="baker in country.bakers" :key="baker.username">
              <NuxtLink
                class="baker_entry"
                :class="{ premium_entry: baker.premium }"
                :to="{
                  name: 'profile-username',
                  params: { username: baker.username },
                }"
              >
                <span class="baker_heading">
                  <span class="baker_name">{{ baker.name }}</span>
                  <span
                    v-if="baker.premium"
                    class="pi pi-star-fill premium_icon"
                    role="img"
                    aria-label="Premium"
                    title="Premium"
                  ></span>
                </span>
                <span v-if="baker.city || baker.state" class="baker_location">
                  {{ [baker.city, baker.state].filter(Boolean).join(", ") }}
                </span>
              </NuxtLink>
            </li>
          </ul>
        </section>
      </div>
    </div>
  </div>
</template>

<style scoped>
.baker_directory {
  font-family: var(--primary-font);
  overflow-wrap: anywhere;
}

.directory_title {
  padding: var(--gap_medium);
  border-radius: 10px 10px 0 0;
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  color: #fff;
}

.directory_title h1 {
  font-size: clamp(2rem, 5vw, 3rem);
}

.directory_content {
  padding: clamp(1rem, 4vw, var(--gap_large));
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}

.directory_intro {
  margin: 0 0 var(--gap_medium);
}

.country_nav ul,
.baker_list {
  padding: 0;
  list-style: none;
}

.country_nav ul {
  display: flex;
  flex-wrap: wrap;
  gap: var(--gap_small) var(--gap_medium);
  margin: 0 0 var(--gap_large);
}

.country_nav a,
.baker_entry {
  color: var(--primary-color);
}

.country_group + .country_group {
  margin-top: var(--gap_large);
}

.country_group h2 {
  scroll-margin-top: var(--gap_medium);
}

.baker_list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 15rem), 1fr));
  grid-auto-rows: 1fr;
  gap: 19px var(--gap_small);
  margin: var(--gap_small) 0 0;
}

.baker_entry {
  display: grid;
  gap: var(--gap_xsmall);
  align-content: start;
  height: 100%;
  line-height: 1.35;
  /* Reserve two lines each for the name and location. */
  min-height: calc(4lh + 2 * var(--gap_small) + var(--gap_xsmall) + 2px);
  padding: var(--gap_small);
  border: 1px solid #dfcbbb;
  border-radius: 8px;
  background: #fff8ef;
  text-decoration: none;
}

.baker_entry:focus-visible,
.country_nav a:focus-visible {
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
