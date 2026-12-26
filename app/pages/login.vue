<script setup lang="ts">
useHead({ title: "Log In - Cake Theater" });

const loginEnabled = import.meta.dev;
const route = useRoute();
const submittingCake = computed(() => route.query.next === "submit-cake");
const { session, busy, errorMessage, loadSession, sign } = useAccountSession();
const username = ref("");
const password = ref("");

async function logIn() {
  const success = await sign({
    username: username.value,
    password: password.value,
  });
  password.value = "";
  if (success) username.value = "";
  if (success && submittingCake.value) await navigateTo("/submit-cake");
}
</script>

<template>
  <section class="lamplit-parchment body_text login-panel">
    <h1>Log In</h1>
    <ClientOnly>
      <p v-if="submittingCake && !session?.account">
        {{
          loginEnabled
            ? "You’ll need to log in to submit a cake 😳"
            : "Cake submissions will reopen once bakers can log in."
        }}
      </p>
    </ClientOnly>
    <p v-if="!loginEnabled">
      We’re planning to bring Cake Theater accounts back! We’ll share
      instructions when you can log in again. (It's currently not ready-- your
      old login will not work.)
    </p>
    <template v-if="loginEnabled">
      <p v-if="errorMessage" role="alert">{{ errorMessage }}</p>
      <div v-if="session?.account" class="login-fields">
        <p>
          Logged in as
          <strong>{{
            session.account.displayName || session.account.username
          }}</strong
          >.
        </p>
        <NuxtLink v-if="submittingCake" to="/submit-cake"
          >Continue to Submit a Cake</NuxtLink
        >
        <button type="button" :disabled="busy" @click="sign()">Log Out</button>
      </div>
      <form v-else-if="session" class="login-fields" @submit.prevent="logIn">
        <label for="login-username">Username</label>
        <input
          id="login-username"
          v-model="username"
          name="username"
          autocomplete="username"
          required
        />
        <label for="login-password">Password</label>
        <input
          id="login-password"
          v-model="password"
          name="password"
          type="password"
          autocomplete="current-password"
          required
        />
        <button type="submit" :disabled="busy">
          {{ busy ? "Logging in…" : "Log In" }}
        </button>
        <p>
          New to Cake Theater?
          <NuxtLink :to="submittingCake ? '/signup?next=submit-cake' : '/signup'">
            Sign up
          </NuxtLink>
        </p>
      </form>
      <p v-else-if="!errorMessage" role="status">Checking login status…</p>
      <button v-else type="button" :disabled="busy" @click="loadSession">
        Try Again
      </button>
    </template>
  </section>
</template>

<style scoped>
.login-panel {
  max-width: 30rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
}

.login-panel h1 {
  margin-bottom: var(--gap_medium);
}

.login-fields {
  display: grid;
  gap: var(--gap_small);
}

.login-panel input,
.login-panel button {
  font: inherit;
  min-height: 44px;
  padding: 0.5rem 0.75rem;
  border: 1px solid #5b3567;
  border-radius: 6px;
}

.login-panel input {
  width: 100%;
}

.login-panel button {
  justify-self: start;
  background: #4c235d;
  color: #fff;
  cursor: pointer;
}

.login-panel button:disabled {
  opacity: 0.65;
  cursor: wait;
}
</style>
