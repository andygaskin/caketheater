export type FeaturedCake = {
  slug: string;
  title: string;
  baker: string;
  cover_filename: string;
};

export async function fetchFeatured(): Promise<FeaturedCake[]> {
  return await $fetch<FeaturedCake[]>(
    import.meta.dev ? "/api/featured.php" : "https://caketheater.com/api/featured.php",
  );
}
