<script setup lang="ts">
useHead({ title: "Submit a Cake - Cake Theater" });
const { account, busy, errorMessage, loadSession } = useAccountSession();
</script>

<template>
  <section>
    <header class="textured-page-title"><h1>Submit a Cake</h1></header>
    <div class="lamplit-parchment textured-page-content body_text">
      <CakeForm v-if="account" :key="account.slug" />
      <p v-else-if="busy" role="status">Checking login status…</p>
      <div v-else-if="errorMessage" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadSession">Try again</button>
      </div>
      <p v-else><NuxtLink to="/login?next=submit-cake">Log in</NuxtLink> to submit a cake.</p>
    </div>
  </section>
</template>
