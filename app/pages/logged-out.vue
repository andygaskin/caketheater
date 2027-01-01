<script setup lang="ts">
useSeoMeta({ title: "Logged Out - Cake Theater", robots: "noindex" });
const { account, logoutCounts } = useAccountSession();
// Consume the recap once so later visits don't show a previous baker's counts.
const counts = logoutCounts.value;
logoutCounts.value = null;

function cakeLabel(count: number) {
  return count === 1 ? "1 cake" : `${count.toLocaleString("en-US")} cakes`;
}
</script>

<template>
  <section class="lamplit-parchment body_text logout-panel">
    <template v-if="account">
      <h1>You're logged in.</h1>
      <NuxtLink to="/login">Go to your account</NuxtLink>
    </template>
    <template v-else>
      <h1>You've successfully logged out.</h1>
      <p>That's a wrap! See you next time!</p>
      <div v-if="counts" class="cake-recap">
        <p v-if="counts.today">
          You shared <strong>{{ cakeLabel(counts.today) }}</strong> today!
          Thanks for making Cake Theater a little sweeter. Great Grandma Cake
          Theater is proud of you (we assume).
        </p>
        <p v-else-if="counts.thisYear">
          You've shared <strong>{{ cakeLabel(counts.thisYear) }}</strong> so far
          this year. Nice work! Keep those creations coming!
        </p>
        <p v-else-if="counts.total">
          You've shared <strong>{{ cakeLabel(counts.total) }}</strong> with Cake
          Theater over the years. We'd love to see what you've been baking
          lately!
        </p>
        <p v-else>
          Every baker has a first cake to share. We'd love to see yours!
        </p>
      </div>
      <CakeDivider />
      <ButtonPrimary to="/login">Log back in</ButtonPrimary>
    </template>
  </section>
</template>

<style scoped>
.logout-panel {
  max-width: 39rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  text-align: center;
}

.cake-recap {
  margin-top: var(--gap_medium);
  text-wrap: pretty;
}
</style>
