export type TierCake = {
  slug: string;
  title: string;
  cover_filename: string | null;
};

type TierCakes = { cakes: TierCake[] };

export async function fetchPopularCakes(): Promise<TierCakes> {
  return await $fetch<TierCakes>("/api/popular.php");
}

export async function fetchLatestCakes(): Promise<TierCakes> {
  const result = await $fetch<TierCakes>(
    import.meta.dev ? "/api/latest.php" : "https://caketheater.com/api/latest.php",
  );
  if (!Array.isArray(result?.cakes)) {
    throw new Error("Invalid response from the Latest Additions API.");
  }
  return result;
}
