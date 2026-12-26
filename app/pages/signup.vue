<script setup lang="ts">
useHead({ title: "Join Cake Theater" });

const enabled = import.meta.dev;
const route = useRoute();
const submittingCake = computed(() => route.query.next === "submit-cake");
const { session, busy, errorMessage, loadSession, sign } = useAccountSession();
const email = ref("");
const username = ref("");
const password = ref("");

async function register() {
  const success = await sign({
    email: email.value.trim(),
    username: username.value.trim(),
    password: password.value,
  });
  if (!success) return;
  password.value = "";
  if (submittingCake.value) await navigateTo("/submit-cake");
}
</script>

<template>
  <section class="lamplit-parchment body_text signup-panel">
    <h1>Join Cake Theater</h1>
    <p v-if="!enabled">Registration isn’t open yet.</p>
    <template v-else>
      <p v-if="errorMessage" role="alert">{{ errorMessage }}</p>
      <p v-if="session?.account" role="status">
        Welcome, {{ session.account.displayName || session.account.username }}!
        <NuxtLink to="/cakes">Explore cakes</NuxtLink> or
        <NuxtLink to="/submit-cake">submit a cake</NuxtLink>.
      </p>
      <form v-else-if="session" @submit.prevent="register">
        <p>
          Whether it’s your first cake or your four-hundredth, we’d love to see
          it. Joining is free!
        </p>
        <p>
          Already a member?
          <NuxtLink :to="submittingCake ? '/login?next=submit-cake' : '/login'"
            >Log in</NuxtLink
          >
        </p>
        <div>
          <label for="signup-email">Email address</label>
          <InputText
            id="signup-email"
            v-model="email"
            name="email"
            type="email"
            autocomplete="email"
            maxlength="254"
            required
            fluid
          />
        </div>
        <div>
          <label for="signup-username">Username</label>
          <InputText
            id="signup-username"
            v-model="username"
            name="username"
            autocomplete="off"
            autocapitalize="none"
            spellcheck="false"
            maxlength="30"
            pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,29}"
            aria-describedby="username-help"
            required
            fluid
          />
          <small id="username-help">
            This will be your public name. You can choose how your name or
            business appears later. Use 3–30 characters, starting with a letter
            or number. Underscores and hyphens are welcome too.
          </small>
        </div>
        <div>
          <label for="signup-password">Password</label>
          <Password
            v-model="password"
            input-id="signup-password"
            name="password"
            :input-props="{
              autocomplete: 'new-password',
              minlength: 12,
              'aria-describedby': 'password-help',
            }"
            :feedback="false"
            toggle-mask
            required
            fluid
          />
          <small id="password-help"
            >Use 12 - 128 characters. A few words work well.</small
          >
        </div>
        <Button type="submit" label="Create account" :loading="busy" fluid />
      </form>
      <p v-else-if="!errorMessage" role="status">Checking login status…</p>
      <Button v-else label="Try again" :loading="busy" @click="loadSession" />
    </template>
  </section>
</template>

<style scoped>
.signup-panel {
  max-width: 31rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  line-height: 1.45;
}

.signup-panel form,
.signup-panel form > div {
  display: grid;
  gap: 0.35rem;
}

.signup-panel form {
  gap: var(--gap_medium);
  margin-top: var(--gap_small);
}

.signup-panel p {
  margin: 0;
}

.signup-panel label {
  font-weight: bold;
}

.signup-panel small {
  color: #654038;
}

.signup-panel [role="alert"] {
  color: #921b20;
  margin-block: var(--gap_small);
}

.signup-panel :deep(input),
.signup-panel button {
  min-height: 44px;
}

.signup-panel button {
  --p-button-primary-background: #4c235d;
  --p-button-primary-border-color: #4c235d;
  --p-button-primary-hover-background: #653178;
  --p-button-primary-hover-border-color: #653178;
  --p-button-primary-color: white;
  --p-button-primary-hover-color: white;
}
</style>
