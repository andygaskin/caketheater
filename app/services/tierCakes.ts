import { getLatestMockCakes, mockCategoryCakes } from "@/mock/categoryCakes";

export type TierCake = {
  slug: string;
  title: string;
  cover_filename: string | null;
};

type TierCakes = { cakes: TierCake[] };

export async function fetchPopularCakes(): Promise<TierCakes> {
  if (import.meta.dev) {
    return { cakes: mockCategoryCakes.slice(0, 10) };
  }

  return await $fetch<TierCakes>("/api/popular.php");
}

export async function fetchLatestCakes(): Promise<TierCakes> {
  if (import.meta.dev) {
    return { cakes: getLatestMockCakes().slice(0, 10) };
  }

  const result = await $fetch<TierCakes>(
    "https://caketheater.com/api/latest.php",
  );
  if (!Array.isArray(result?.cakes)) {
    throw new Error("Invalid response from the Latest Additions API.");
  }
  return result;
}
