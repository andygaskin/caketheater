<script setup lang="ts">
useHead({ title: "Log In - Cake Theater" });

type Account = { username: string; displayName: string };
type AccountSession = { account: Account | null; csrfToken: string };

const endpoint = "/api/account-session.php";
const loginEnabled = import.meta.dev;
const session = ref<AccountSession>();
const username = ref("");
const password = ref("");
const busy = ref(false);
const errorMessage = ref("");

async function loadSession() {
  busy.value = true;
  errorMessage.value = "";
  try {
    session.value = await $fetch<AccountSession>(endpoint);
  } catch {
    errorMessage.value = "Account sign-in is unavailable right now.";
  } finally {
    busy.value = false;
  }
}

async function sign(action: "login" | "logout") {
  if (busy.value || !session.value) return;
  busy.value = true;
  errorMessage.value = "";
  try {
    const result = await $fetch<AccountSession>(endpoint, {
      method: "POST",
      headers: { "X-CT-CSRF-Token": session.value.csrfToken },
      body:
        action === "login"
          ? { action, username: username.value, password: password.value }
          : { action },
    });
    if (action === "logout") {
      session.value = undefined;
      await loadSession();
    } else {
      session.value = result;
    }
  } catch (error) {
    const response = error as {
      statusCode?: number;
      data?: { error?: string };
    };
    errorMessage.value =
      response.statusCode === 401
        ? "The username or password is incorrect."
        : response.data?.error || "Something went wrong. Please try again.";
  } finally {
    password.value = "";
    busy.value = false;
  }
}

if (loginEnabled) onMounted(loadSession);
</script>

<template>
  <section class="lamplit-parchment body_text login-panel">
    <h1>Log In</h1>
    <p>
      We’re planning to bring Cake Theater accounts back! We’ll share
      instructions when sign-in is ready. (It's currently not ready-- your old
      login will not work.)
    </p>
    <template v-if="loginEnabled">
      <p v-if="errorMessage" role="alert">{{ errorMessage }}</p>
      <div v-if="session?.account" class="login-fields">
        <p>
          Signed in as
          <strong>{{
            session.account.displayName || session.account.username
          }}</strong
          >.
        </p>
        <button type="button" :disabled="busy" @click="sign('logout')">
          Log Out
        </button>
      </div>
      <form
        v-else-if="session"
        class="login-fields"
        @submit.prevent="sign('login')"
      >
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
          {{ busy ? "Signing in…" : "Log In" }}
        </button>
      </form>
      <p v-else-if="!errorMessage" role="status">Checking sign-in status…</p>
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
