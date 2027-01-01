<script setup lang="ts">
import { countryName } from "@/utils/country";
import { directoryCountryName } from "@/services/bakerDirectory";
import ToggleSwitch from "primevue/toggleswitch";

useHead({
  title: "Account Settings - Cake Theater",
  meta: [{ name: "robots", content: "noindex" }],
});

const { account, session, busy, errorMessage, loadSession } =
  useAccountSession();
const groups = [
  ["P", "Pro members"],
  ["M", "Free members"],
  ["G", "Guests"],
] as const;
const countries = (
  "AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ " +
  "CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR " +
  "GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP " +
  "KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ " +
  "NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ " +
  "TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW"
)
  .split(" ")
  .map((code) => ({ code, name: countryName(code) }))
  .sort((a, b) => a.name.localeCompare(b.name, "en"));
const profile = reactive({
  firstName: "",
  lastName: "",
  address1: "",
  address2: "",
  postalCode: "",
  organization: "",
  city: "",
  state: "",
  country: "",
  description: "",
  website: "",
});
const profileKeys = Object.keys(profile) as (keyof typeof profile)[];
const profileChanges = computed(() => {
  const changes: Record<string, string> = {};
  const user = account.value;
  if (user) {
    for (const key of profileKeys) {
      const value = profile[key].trim();
      if (value !== (user[key] ?? "").trim())
        changes[key] = key === "state" ? value.toUpperCase() : value;
    }
  }
  return changes;
});
const draft = reactive({
  displayName: "",
  directoryEnabled: false,
  notifyComments: false,
  newsletter: false,
  permissions: [] as string[],
});
const saved = ref(false);
const failure = ref("");

function reset() {
  const user = account.value;
  if (!user) return;
  for (const key of profileKeys) profile[key] = user[key] ?? "";
  draft.displayName = user.displayName || user.username;
  draft.directoryEnabled = user.directoryEnabled;
  draft.notifyComments = user.notifyComments;
  draft.newsletter = user.newsletter;
  draft.permissions = [...user.commentPrefs];
  failure.value = "";
  saved.value = false;
}
watch(account, reset, { immediate: true, flush: "sync" });
const commentPrefs = computed(() =>
  [..."PMGO"].filter((code) => draft.permissions.includes(code)).join(""),
);
const changed = computed(() => {
  const user = account.value;
  return (
    user &&
    (Object.keys(profileChanges.value).length > 0 ||
      draft.displayName.trim() !== (user.displayName || user.username) ||
      draft.directoryEnabled !== user.directoryEnabled ||
      draft.notifyComments !== user.notifyComments ||
      draft.newsletter !== user.newsletter ||
      commentPrefs.value !== user.commentPrefs)
  );
});

async function save() {
  if (!session.value || !changed.value || busy.value) return;
  busy.value = true;
  failure.value = "";
  try {
    session.value = await $fetch<NonNullable<typeof session.value>>(
      "/api/account-session.php",
      {
        method: "POST",
        headers: { "X-CT-CSRF-Token": session.value.csrfToken },
        body: {
          action: "settings",
          profile: profileChanges.value,
          displayName: draft.displayName.trim(),
          directoryEnabled: draft.directoryEnabled,
          notifyComments: draft.notifyComments,
          newsletter: draft.newsletter,
          commentPrefs: commentPrefs.value,
        },
      },
    );
    saved.value = true;
  } catch (err) {
    const status = (err as { statusCode?: number }).statusCode;
    if (status === 401 || status === 403) {
      session.value = null;
      errorMessage.value =
        "Your session changed. Check your login to continue.";
    } else {
      failure.value =
        (err as { data?: { error?: string } }).data?.error ||
        "Couldn’t save your settings. Please try again.";
    }
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div>
    <div v-if="account" class="preview">
      <BakerProfileHeader
        preview
        aria-label="Live profile preview"
        :display-name="draft.displayName.trim() || account.username"
        :organization="draft.directoryEnabled ? profile.organization : null"
        :country="profile.country"
        :premium="account.premium"
        :website="profile.website.trim()"
      />
    </div>
    <section class="lamplit-parchment body_text settings">
      <h1>Account Settings</h1>
      <ClientOnly>
        <form v-if="account" @submit.prevent="save" @input="saved = false">
          <div class="identity">
            <strong>@{{ account.username }}</strong>
            <ButtonPrimary
              :to="{ name: 'profile-slug', params: { slug: account.slug } }"
            >
              View profile
            </ButtonPrimary>
          </div>
          <fieldset :disabled="busy">
            <legend>
              <i class="pi pi-user" aria-hidden="true" /> Public profile
            </legend>
            <label for="display-name">Public display name</label>
            <input
              id="display-name"
              v-model="draft.displayName"
              type="text"
              required
              maxlength="60"
              autocomplete="nickname"
            />
            <p>Your username and profile link stay the same.</p>
            <div class="location-row">
              <div>
                <label for="city">City</label>
                <input
                  id="city"
                  v-model="profile.city"
                  type="text"
                  maxlength="30"
                  autocomplete="section-public address-level2"
                />
              </div>
              <div>
                <label for="state">State/province</label>
                <input
                  id="state"
                  v-model="profile.state"
                  type="text"
                  maxlength="2"
                  autocomplete="section-public address-level1"
                />
              </div>
            </div>
            <label for="country">Country</label>
            <select
              id="country"
              v-model="profile.country"
              autocomplete="section-public country"
            >
              <option value="">None</option>
              <option
                v-for="item in countries"
                :key="item.code"
                :value="item.code"
              >
                {{ item.name }}
              </option>
            </select>
            <div class="directory-option">
              <ToggleSwitch
                v-model="draft.directoryEnabled"
                input-id="directory-enabled"
                :disabled="busy"
                :pt="{ input: { 'aria-describedby': 'directory-help' } }"
              />
              <label for="directory-enabled">
                Include me in the Baker Directory
              </label>
            </div>
            <p id="directory-help">
              If you bake professionally, turn this on to promote your business.
              Once you have a public cake, your listing will include a link to
              your profile and your location.
            </p>
            <Transition name="business-field">
              <div v-show="draft.directoryEnabled" class="business-field">
                <div>
                  <label for="business">Business name (optional)</label>
                  <input
                    id="business"
                    v-model="profile.organization"
                    :disabled="!draft.directoryEnabled"
                    type="text"
                    maxlength="70"
                    autocomplete="section-public organization"
                    aria-describedby="business-help"
                  />
                  <p id="business-help">
                    Your business name appears in the directory and on your
                    profile. Leave it blank to use your public display name
                    instead.
                  </p>
                  <figure class="directory-preview">
                    <figcaption>
                      <strong>Directory preview</strong>
                      · {{ directoryCountryName(profile.country) }}
                    </figcaption>
                    <BakerDirectoryEntry
                      :name="
                        profile.organization.trim() ||
                        draft.displayName.trim() ||
                        account.username
                      "
                      :city="profile.city.trim()"
                      :state="profile.state.trim().toUpperCase()"
                      :premium="account.premium"
                    />
                  </figure>
                </div>
              </div>
            </Transition>
            <label for="website"
              >Website <span class="pro-badge">Pro</span></label
            >
            <input
              id="website"
              v-model="profile.website"
              type="text"
              inputmode="url"
              autocomplete="url"
              autocapitalize="none"
              spellcheck="false"
              placeholder="example.com"
              maxlength="250"
              :disabled="!account.premium"
              aria-describedby="website-help"
            />
            <p id="website-help">
              {{
                account.premium
                  ? "Leave blank to remove the link from your profile."
                  : "Pro members can link to their website from their public profile."
              }}
            </p>
            <label for="about"
              >About me <span class="pro-badge">Pro</span></label
            >
            <textarea
              id="about"
              v-model="profile.description"
              :disabled="!account.premium"
              maxlength="2000"
              rows="4"
            />
            <p v-if="!account.premium">
              Pro members can edit their public introduction.
            </p>
          </fieldset>
          <fieldset :disabled="busy">
            <legend>
              <i class="pi pi-lock" aria-hidden="true" /> Private details
            </legend>
            <p>
              These optional details won’t appear on your profile or in the
              Baker Directory.
            </p>
            <div class="pair">
              <div>
                <label for="first-name">First name</label>
                <input
                  id="first-name"
                  v-model="profile.firstName"
                  type="text"
                  maxlength="40"
                  autocomplete="given-name"
                />
              </div>
              <div>
                <label for="last-name">Last name</label>
                <input
                  id="last-name"
                  v-model="profile.lastName"
                  type="text"
                  maxlength="40"
                  autocomplete="family-name"
                />
              </div>
            </div>
            <label for="address1">Street address</label>
            <input
              id="address1"
              v-model="profile.address1"
              type="text"
              maxlength="80"
              autocomplete="address-line1"
            />
            <label for="address2">Address line 2</label>
            <input
              id="address2"
              v-model="profile.address2"
              type="text"
              maxlength="80"
              autocomplete="address-line2"
            />
            <label for="postal">ZIP / postal code</label>
            <input
              id="postal"
              v-model="profile.postalCode"
              type="text"
              maxlength="10"
              autocomplete="postal-code"
            />
          </fieldset>
          <fieldset :disabled="busy">
            <legend>
              <i class="pi pi-envelope" aria-hidden="true" /> Email
              notifications
            </legend>
            <p>Choose what to receive when email notifications launch.</p>
            <label
              ><input v-model="draft.notifyComments" type="checkbox" /> New
              comments on my cakes</label
            >
            <label
              ><input v-model="draft.newsletter" type="checkbox" /> Cake Theater
              news and announcements</label
            >
          </fieldset>
          <fieldset
            :disabled="busy || !account.premium"
            aria-describedby="pro-details"
          >
            <legend>
              <i class="pi pi-comments" aria-hidden="true" /> Comments and
              inquiries
              <span class="pro-badge">
                <i
                  :class="account.premium ? 'pi pi-star-fill' : 'pi pi-lock'"
                  aria-hidden="true"
                />
                Pro
              </span>
            </legend>
            <p id="pro-details">
              <template v-if="!account.premium">
                These settings are locked on your free account. When these
                features launch, Pro members can choose who comments on their
                cakes and accept order inquiries.
              </template>
              <template v-else>
                Your settings will apply when commenting and cake inquiries
                open.
              </template>
            </p>
            <strong>Who can comment on my cakes?</strong>
            <label v-for="[code, title] in groups" :key="code">
              <input
                v-model="draft.permissions"
                type="checkbox"
                :value="code"
              />
              {{ title }}
            </label>
            <label
              ><input v-model="draft.permissions" type="checkbox" value="O" />
              Show “Order this Cake” on my cakes</label
            >
          </fieldset>
          <div class="actions">
            <span v-if="saved" role="status">Settings saved.</span>
            <span v-if="failure" role="alert">{{ failure }}</span>
            <button
              v-if="changed"
              type="button"
              :disabled="busy"
              @click="reset"
            >
              Cancel
            </button>
            <ButtonPrimary
              type="submit"
              :loading="busy"
              :disabled="!changed || !draft.displayName.trim()"
            >
              Save Changes
            </ButtonPrimary>
          </div>
        </form>
        <p v-else-if="busy" role="status">Checking login status…</p>
        <div v-else-if="errorMessage">
          <p role="alert">{{ errorMessage }}</p>
          <button type="button" @click="loadSession">Check Login</button>
        </div>
        <p v-else>
          <NuxtLink to="/login?next=account-settings">Log in</NuxtLink> to
          manage your account.
        </p>
      </ClientOnly>
    </section>
  </div>
</template>

<style scoped>
.settings {
  padding: clamp(1rem, 4vw, 2rem);
  overflow-wrap: anywhere;
}
.identity,
.actions,
.directory-option,
label {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.directory-option {
  margin-top: var(--gap_medium);
  --p-toggleswitch-checked-background: var(--button-primary-bg);
  --p-toggleswitch-checked-hover-background: var(--button-primary-hover);
  --p-toggleswitch-focus-ring-color: var(--button-primary-hover);
}
.business-field {
  display: grid;
  grid-template-rows: 1fr;
}
.business-field-enter-active,
.business-field-leave-active {
  overflow: hidden;
}
.business-field > div {
  min-height: 0;
}
.directory-preview {
  max-width: 19rem;
  margin: var(--gap_medium) auto var(--gap_small);
  font-size: 1rem;
}
.directory-preview figcaption {
  margin-bottom: var(--gap_small);
  text-align: center;
}
@media (prefers-reduced-motion: no-preference) {
  .business-field-enter-active,
  .business-field-leave-active {
    transition:
      grid-template-rows 240ms ease,
      opacity 180ms ease;
  }
  .business-field-enter-from,
  .business-field-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
  }
}
.identity,
.actions {
  flex-wrap: wrap;
  margin-top: 1rem;
}
.identity {
  justify-content: space-between;
}
.actions {
  justify-content: flex-end;
}
.actions > span {
  margin-inline-end: auto;
}
.preview + .settings {
  border-start-start-radius: 0;
  border-start-end-radius: 0;
}
.settings > * {
  max-width: 40rem;
  margin-inline: auto;
}
fieldset {
  min-width: 0;
  margin: 1.4rem 0 0;
  padding: 0.6rem 0 0;
  border: 0;
  border-top: 1px solid #5b35674d;
}
legend {
  color: #4c235d;
  font-size: 1.2rem;
  font-weight: bold;
  padding-right: 0.75rem;
}
label {
  min-height: 42px;
  cursor: pointer;
}
label[for] {
  font-weight: bold;
}
fieldset:disabled label {
  cursor: default;
}
.pro-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.2rem 0.6rem;
  border-radius: 1rem;
  background: #4c235d;
  color: white;
  font-size: 0.85rem;
  vertical-align: middle;
}
.pro-badge i {
  font-size: 0.75rem;
}
input[type="checkbox"] {
  accent-color: #4c235d;
  width: 1.2rem;
  height: 1.2rem;
  flex: none;
}
.pair {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
  gap: 0 1rem;
}
.location-row {
  display: flex;
  flex-wrap: wrap;
  column-gap: 1rem;
}
.location-row > :first-child {
  flex: 1 1 14rem;
  min-width: 0;
}
#state {
  width: 8rem;
  text-transform: uppercase;
}
textarea {
  resize: vertical;
}
input[type="text"],
select,
textarea,
button[type="button"] {
  font: inherit;
  min-height: 44px;
  padding: 0.5rem 0.9rem;
  border: 1px solid #5b3567;
  border-radius: 6px;
}
input[type="text"],
select,
textarea {
  width: 100%;
  box-sizing: border-box;
}
button[type="button"] {
  cursor: pointer;
  background: transparent;
  color: #4c235d;
}
button[type="button"]:disabled {
  opacity: 0.6;
  cursor: default;
}

.preview {
  position: sticky;
  top: 0;
  z-index: 2;
  container-type: scroll-state;
  transition: all 0.25s;
}

@container scroll-state(stuck: top) {
  .preview > header {
    border-bottom-left-radius: 10px;
    border-bottom-right-radius: 10px;
    border-top-left-radius: 0;
    border-top-right-radius: 0;

    padding-top: 5px;
    /* padding-bottom: 10px; */
  }
}
</style>
