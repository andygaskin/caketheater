export type FeaturedCake = {
  slug: string;
  title: string;
  baker: string;
  cover_filename: string;
};

export async function fetchFeatured(): Promise<FeaturedCake[]> {
  const cakes = await $fetch<FeaturedCake[]>(
    import.meta.dev ? "/api/featured.php" : "https://caketheater.com/api/featured.php",
  );
  if (!Array.isArray(cakes)) {
    throw new Error("Invalid response from the Featured API.");
  }
  return cakes;
}
