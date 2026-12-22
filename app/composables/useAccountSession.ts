type Account = {
  username: string;
  slug: string;
  displayName: string;
  coins: number;
  badges: number | null;
  country: string;
  organization: string | null;
  description: string;
  specialization: string;
};

type AccountSession = { account: Account | null; csrfToken: string };
const endpoint = "/api/account-session.php";

export function useAccountSession() {
  const router = useRouter();
  const session = useState<AccountSession | null>("account-session", () => null);
  const busy = useState("account-busy", () => false);
  const errorMessage = useState("account-error", () => "");
  const account = computed(() => session.value?.account);

  async function loadSession() {
    if (!import.meta.dev || busy.value) return;
    busy.value = true;
    errorMessage.value = "";
    try {
      session.value = await $fetch<AccountSession>(endpoint, { retry: 0 });
    } catch {
      session.value = null;
      errorMessage.value = "Account login is unavailable right now.";
    } finally {
      busy.value = false;
    }
  }

  async function sign(credentials?: { username: string; password: string }) {
    if (busy.value || !session.value) return false;
    busy.value = true;
    errorMessage.value = "";
    try {
      const result = await $fetch<AccountSession>(endpoint, {
        method: "POST",
        headers: { "X-CT-CSRF-Token": session.value.csrfToken },
        body: credentials ? { action: "login", ...credentials } : { action: "logout" },
      });
      session.value = credentials ? result : null;
    } catch (error) {
      const response = error as { statusCode?: number; data?: { error?: string } };
      if (response.statusCode === 403) session.value = null;
      errorMessage.value = response.data?.error || "Something went wrong. Please try again.";
      return false;
    } finally {
      busy.value = false;
    }
    if (!credentials) {
      await router.replace("/logged-out");
      await loadSession();
    }
    return true;
  }

  onMounted(() => {
    if (!session.value) loadSession();
  });

  return { account, session, busy, errorMessage, loadSession, sign };
}
