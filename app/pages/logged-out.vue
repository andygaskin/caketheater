<script setup lang="ts">
useSeoMeta({ title: "Logged Out - Cake Theater", robots: "noindex" });
const { account } = useAccountSession();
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
      <NuxtLink class="login-button" to="/login">Log back in</NuxtLink>
    </template>
  </section>
</template>

<style scoped>
.logout-panel {
  max-width: 34rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  text-align: center;
}

.login-button {
  display: inline-block;
  padding: 0.625rem 1rem;
  border-radius: 6px;
  background: #4c235d;
  color: white;
  text-decoration: none;
}

.login-button:hover,
.login-button:focus-visible {
  background: #66347b;
  text-decoration: underline;
}
</style>
