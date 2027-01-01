type Account = {
  username: string;
  slug: string;
  displayName: string;
  coins: number;
  badges: number | null;
  country: string;
  firstName: string;
  lastName: string;
  address1: string;
  address2: string;
  postalCode: string;
  city: string;
  state: string;
  organization: string | null;
  directoryEnabled: boolean;
  description: string;
  website: string;
  specialization: string;
  premium: boolean;
  isAdmin: boolean;
  notifyComments: boolean;
  newsletter: boolean;
  commentPrefs: string;
};

type AccountSession = { account: Account | null; csrfToken: string };
type CakeCounts = { today: number; thisYear: number; total: number };
const endpoint = "/api/account-session.php";

export function useAccountSession() {
  const router = useRouter();
  const toast = useToast();
  const session = useState<AccountSession | null>(
    "account-session",
    () => null,
  );
  const busy = useState("account-busy", () => false);
  const errorMessage = useState("account-error", () => "");
  const account = computed(() => session.value?.account);
  const logoutCounts = useState<CakeCounts | null>("logout-cake-counts", () => null);

  async function loadSession() {
    if (busy.value) return;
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

  async function sign(credentials?: {
    username: string;
    password: string;
    email?: string;
  }) {
    if (busy.value || !session.value) return false;
    busy.value = true;
    errorMessage.value = "";
    try {
      const { dailyCoinAwarded, cakeCounts, ...result } = await $fetch<
        AccountSession & { dailyCoinAwarded?: boolean; cakeCounts?: CakeCounts | null }
      >(endpoint, {
        method: "POST",
        headers: { "X-CT-CSRF-Token": session.value.csrfToken },
        body: credentials
          ? {
              action: credentials.email === undefined ? "login" : "signup",
              ...credentials,
            }
          : { action: "logout" },
      });
      session.value = credentials ? result : null;
      logoutCounts.value = credentials ? null : cakeCounts ?? null;

      if (dailyCoinAwarded && result.account) {
        const { displayName, username } = result.account;

        // Show a toast notification for the daily coin reward
        toast.add({
          styleClass: "daily-coin-toast",
          severity: "success",
          summary: "A tiny deposit (1 coin) was added to your account! Nice!",
          detail: `Thanks for logging in today, ${displayName || username}!`,
          life: 12000,
        });
      }
    } catch (error) {
      const response = error as {
        statusCode?: number;
        data?: { error?: string };
      };
      if (response.statusCode === 403) session.value = null;
      errorMessage.value =
        response.data?.error || "Something went wrong. Please try again.";
      return false;
    } finally {
      busy.value = false;
    }
    if (!credentials) {
      await router.replace("/logged-out");
      if (import.meta.dev) await loadSession();
    }
    return true;
  }

  onMounted(() => {
    // The hint contains no credentials. PHP verifies the HttpOnly session.
    if (
      !session.value &&
      (import.meta.dev ||
        document.cookie.split("; ").includes("ct_signed_in=1"))
    ) {
      loadSession();
    }
  });

  return { account, session, busy, errorMessage, loadSession, sign, logoutCounts };
}
