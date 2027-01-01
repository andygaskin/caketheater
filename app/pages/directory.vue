<script setup lang="ts">
import {
  directoryCountryCode,
  directoryCountryName,
  fetchBakerDirectory,
} from "@/services/bakerDirectory";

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
    const key = directoryCountryCode(baker.country);
    const group = groups.get(key) ?? [];
    group.push(baker);
    groups.set(key, group);
  }

  return Array.from(groups, ([code, group]) => ({
    code,
    id: code ? `country-${code.toLowerCase()}` : "country-unlisted",
    name: directoryCountryName(code),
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
        It’s said that Great Grandma Cake Theater kept the names of bakers she
        admired in the back of her recipe book. That worked fine until she ran
        out of pages (turns out, she admired thousands of bakers). These days,
        professional cake makers from around the world list themselves here in
        the Cake Theater directory. Find a cake maker near you and take a peek
        at the creations they’ve shared with us!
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
            <li v-for="baker in country.bakers" :key="baker.slug">
              <BakerDirectoryEntry
                :slug="baker.slug"
                :name="baker.name"
                :city="baker.city"
                :state="baker.state"
                :premium="baker.premium"
              />
            </li>
          </ul>
        </section>
      </div>
    </div>
  </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  :global(html:has(.baker_directory .country_nav)) {
    scroll-behavior: smooth;
  }
}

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
  font-family: var(--primary-font);
  font-size: 1.1rem;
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

.country_nav a {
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

.country_nav a:focus-visible {
  outline: 2px solid var(--primary-color);
  outline-offset: 2px;
}

.baker_list li {
  display: grid;
}
</style>
