<script setup lang="ts">
import { fetchLeaderboard } from "@/services/leaderboard";
import { countryName } from "@/utils/country";

const { data, error, pending, status, refresh } = await useAsyncData(
  "leaderboard",
  fetchLeaderboard,
  { server: false, lazy: true },
);

const bakers = computed(() =>
  (data.value?.bakers ?? []).map((baker) => ({
    ...baker,
    badgeLabel: `${baker.badge_count} ${baker.badge_count === 1 ? "badge" : "badges"} earned`,
    location:
      [baker.city, baker.state].filter(Boolean).join(", ") ||
      countryName(baker.country),
  })),
);

useSeoMeta({
  title: "Leaderboard — Cake Theater",
  description: "Meet the bakers at the top of the Cake Theater leaderboard.",
});
</script>

<template>
  <div class="leaderboard">
    <header class="leaderboard_title">
      <h1>Leaderboard</h1>
    </header>

    <div class="lamplit-parchment leaderboard_content">
      <p class="leaderboard_intro">
        While we keep things light and non-competitive, it's kind of fun to see
        how other bakers are doing. The secret recipe to determine Cake Theater
        rankings was passed down from Great Grandma Cake Theater. Boy, her
        algorithms were something to behold! Rumor has it that the formula is
        based on cake submissions, popularity, badges achieved, social sharing,
        and other juicy tidbits that shout "this is quite the baker!" Statistics
        are compiled every night while you're sleeping.
      </p>

      <p v-if="pending || status === 'idle'" role="status">
        Loading leaderboard…
      </p>
      <div v-else-if="error" role="alert">
        <p>Unable to load the leaderboard.</p>
        <button type="button" @click="refresh()">Try again</button>
      </div>
      <p v-else-if="!bakers.length">No bakers are ranked yet.</p>

      <ol v-else class="leaderboard_list" role="list">
        <li
          v-for="(baker, index) in bakers"
          :key="baker.username"
          class="leaderboard_row"
        >
          <span class="baker_rank">
            <span class="sr-only">Rank </span><span aria-hidden="true">#</span
            >{{ index + 1 }}
          </span>
          <div class="baker_identity">
            <div class="baker_name_line">
              <NuxtLink
                class="baker_name"
                :to="{
                  name: 'profile-username',
                  params: { username: baker.username },
                }"
              >
                {{ baker.name }}
              </NuxtLink>
              <button
                v-if="baker.badge_count"
                type="button"
                class="baker_badges"
                :aria-label="baker.badgeLabel"
                :title="baker.badgeLabel"
                :popovertarget="`badge-count-${index}`"
              >
                <i
                  v-for="badge in baker.badge_count"
                  :key="badge"
                  class="pi pi-circle-fill"
                  aria-hidden="true"
                />
              </button>
              <span v-else class="sr-only">{{ baker.badgeLabel }}</span>
              <span
                v-if="baker.badge_count"
                :id="`badge-count-${index}`"
                class="badge_count"
                popover="auto"
              >
                {{ baker.badgeLabel }}
              </span>
            </div>
            <span v-if="baker.location" class="baker_location">{{
              baker.location
            }}</span>
          </div>
          <div class="baker_bar" aria-hidden="true">
            <span :style="{ width: `${baker.bar_width}%` }" />
          </div>
        </li>
      </ol>
    </div>
  </div>
</template>

<style scoped>
.leaderboard {
  font-family: var(--primary-font);
  overflow-wrap: anywhere;
}

.leaderboard_title {
  padding: var(--gap_medium);
  border-radius: 10px 10px 0 0;
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  color: #fff;
}

.leaderboard_title h1 {
  font-size: clamp(2rem, 5vw, 3rem);
}

.leaderboard_content {
  padding: clamp(1rem, 4vw, var(--gap_large));
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}

.leaderboard_intro {
  margin: 0 0 var(--gap_medium);
}

.leaderboard_list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.leaderboard_row {
  display: grid;
  grid-template-columns: 2.75rem minmax(0, 1.4fr) minmax(0, 1fr);
  gap: var(--gap_small) var(--gap_medium);
  align-items: center;
  padding-block: 0.875rem;
  border-top: 1px solid #dfcbbb;
}

.baker_rank {
  color: var(--secondary-color);
  font-size: 1.125rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip-path: inset(50%);
  white-space: nowrap;
}

.leaderboard_row:first-child .baker_rank {
  color: var(--primary-color);
}

.baker_name_line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.25rem 0.5rem;
}

.baker_name {
  color: var(--primary-color);
  font-weight: 700;
  min-width: 0;
}

.baker_location {
  display: block;
  margin-top: 0.2rem;
  color: #4e423c;
  font-size: 0.875rem;
}

.baker_badges {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  min-width: 1.5rem;
  min-height: 1.5rem;
  max-width: 100%;
  padding: 0.15rem;
  border: 0;
  border-radius: 0.25rem;
  background: transparent;
  color: #ddac0d;
  cursor: pointer;
}

.baker_badges .pi {
  font-size: 0.875rem;
  filter: drop-shadow(1px 1px 1px rgba(0, 0, 0, 0.5));
}

.badge_count {
  padding: 0.35rem 0.65rem;
  border: 0;
  border-radius: 0.35rem;
  background: var(--primary-color);
  color: #fff;
  font-family: var(--primary-font);
  font-size: 0.875rem;
}

@supports (position-area: top) {
  .badge_count {
    inset: auto;
    margin: 0 0 0.25rem;
    position-area: top;
    position-try-fallbacks: flip-block;
  }
}

@media (pointer: coarse) {
  .baker_badges {
    min-width: 2.75rem;
    min-height: 2.75rem;
  }
}

.baker_bar {
  height: 0.55rem;
  overflow: hidden;
  border-radius: 999px;
  background: #e4d5c5;
}

.baker_bar span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--secondary-color);
}

@media (max-width: 36rem) {
  .leaderboard_row {
    grid-template-columns: 2.5rem minmax(0, 1fr);
    column-gap: var(--gap_small);
  }

  .baker_bar {
    grid-column: 2 / -1;
  }
}
</style>
