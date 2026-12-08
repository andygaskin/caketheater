import categoryMock from "@/mock/categoryMock.json";

type PopularCake = {
  slug: string;
  title: string;
  cover_filename: string | null;
};

type PopularCakes = { cakes: PopularCake[] };

export async function fetchPopularCakes(): Promise<PopularCakes> {
  if (import.meta.dev) {
    return { cakes: categoryMock.slice(0, 10) };
  }

  return await $fetch<PopularCakes>("/api/popular.php");
}
