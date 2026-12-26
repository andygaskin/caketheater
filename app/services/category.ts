export type CategoryCake = {
  slug: string;
  title: string;
  baker: string;
  cover_filename: string;
};

export type CategorySort = "popular" | "latest";
export const CATEGORY_PAGE_SIZE = 24;
export type CategoryPage = {
  cakes: CategoryCake[];
  total: number;
  page: number;
  pageSize: number;
};

export async function fetchCategoryCakes(
  slug: string,
  page = 1,
  sort: CategorySort = "popular",
): Promise<CategoryPage> {
  return await $fetch<CategoryPage>("/api/category.php", {
    query: { slug, page, sort },
  });
}
