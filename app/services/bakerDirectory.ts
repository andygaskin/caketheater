import { countryName } from "@/utils/country";

type DirectoryBaker = {
  username: string;
  slug: string;
  name: string;
  country: string;
  city: string;
  state: string;
  premium: boolean;
};

type BakerDirectory = { bakers: DirectoryBaker[] };

export function directoryCountryCode(country: string) {
  const code = country === "UK" ? "GB" : country;
  return /^[A-Z]{2}$/.test(code) && code !== "ZZ" ? code : "";
}

export function directoryCountryName(country: string) {
  const code = directoryCountryCode(country);
  return code ? countryName(code) : "Country not listed";
}

export async function fetchBakerDirectory(): Promise<BakerDirectory> {
  return await $fetch<BakerDirectory>("/api/baker-directory.php");
}
