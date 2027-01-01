export type CategoryChild = {
  name: string;
  slug: string;
  hidden?: boolean;
};

export type CategoryGroup = {
  name: string;
  slug: string;
  children: CategoryChild[];
};

export const categoryGroups: CategoryGroup[] = [
  {
    name: "Occasion",
    slug: "occasion",
    children: [
      { name: "Birthday", slug: "birthday" },
      { name: "Baby Shower", slug: "baby-shower" },
      { name: "Graduation", slug: "graduation" },
      { name: "Wedding", slug: "wedding" },
      { name: "Baptism", slug: "baptism", hidden: true },
      { name: "Communion", slug: "communion", hidden: true },
      { name: "Anniversary", slug: "anniversary" },
      { name: "Special Events", slug: "special-events" },
    ],
  },
  {
    name: "Theme",
    slug: "theme",
    children: [
      { name: "Characters / Culture", slug: "characters-pop-culture" },
      { name: "Animals", slug: "animals" },
      { name: "Princess", slug: "princess" },
      { name: "Sports", slug: "sports" },
      { name: "Fantasy / Sci-Fi", slug: "fantasy-sci-fi" },
    ],
  },
  {
    name: "Technique",
    slug: "technique",
    children: [
      { name: "Cupcakes", slug: "cupcakes" },
      { name: "Bundt Cakes", slug: "bundt-cakes" },
      { name: "Cake Pops", slug: "cake-pops" },
      { name: "Sculpted Cakes", slug: "sculpted-cakes" },
      { name: "Fondant", slug: "fondant" },
    ],
  },
  {
    name: "Holiday",
    slug: "holiday",
    children: [
      { name: "New Year's", slug: "new-years" },
      { name: "Valentine's Day", slug: "valentines-day" },
      { name: "Easter", slug: "easter" },
      { name: "Halloween", slug: "halloween" },
      { name: "Christmas", slug: "christmas" },
    ],
  },
];

// Hide categories from navigation only. Keep their URLs and cake assignments available.
export const categoryMenu = categoryGroups
  .map((group) => ({
    ...group,
    children: group.children.filter((child) => !child.hidden),
  }))
  .filter((group) => group.children.length > 0);

export function findCategoryBySlug(slug: string) {
  for (const group of categoryGroups) {
    const category = group.children.find((child) => child.slug === slug);

    if (category) {
      return {
        group,
        category,
      };
    }
  }

  return null;
}
