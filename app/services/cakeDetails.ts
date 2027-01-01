type BakerBadge = { id: number; name: string };

export type CakeDetailApiResponse = {
  cake: {
    id: number;
    active?: boolean;
    featured?: boolean;
    slug: string;
    title: string;
    description: string;
    ct_summary?: string | null;
    created_at: string;
    cover_image_id: number;
    baker: {
      display_name: string;
      cake_count: number;
      premium: boolean;
      badges: BakerBadge[];
      country: string;
      slug?: string;
    };
    images: {
      id: number;
      filename: string;
      description: string;
      sort_order: number;
      is_cover: boolean;
    }[];
    categories: {
      group: string;
      slug: string;
      name: string;
    }[];
    comments: {
      id: number;
      body: string;
      created_at: string;
      author: {
        display_name: string;
        slug: string | null;
      };
    }[];
  } | null;
  error?: string;
};

export type CakeDetail = {
  id: number;
  active: boolean;
  featured?: boolean;
  slug: string;
  title: string;
  description: string;
  summary: string;
  createdAt: string;
  coverImageId: number;
  baker: {
    displayName: string;
    cakeCount: number;
    premium: boolean;
    badges: BakerBadge[];
    country: string;
    slug?: string;
  };
  images: {
    id: number;
    filename: string;
    description: string;
    sortOrder: number;
    isCover: boolean;
  }[];
  categories: {
    group: string;
    slug: string;
    name: string;
  }[];
  comments: {
    id: number;
    body: string;
    createdAt: string;
    author: {
      displayName: string;
      slug: string | null;
    };
  }[];
};

function normalizeCake(
  apiCake: NonNullable<CakeDetailApiResponse["cake"]>,
): CakeDetail {
  return {
    id: apiCake.id,
    active: apiCake.active !== false,
    featured: apiCake.featured,
    slug: apiCake.slug,
    title: apiCake.title,
    description: apiCake.description,
    summary: apiCake.ct_summary ?? "",
    createdAt: apiCake.created_at,
    coverImageId: apiCake.cover_image_id,
    baker: {
      displayName: apiCake.baker.display_name,
      cakeCount: apiCake.baker.cake_count,
      premium: apiCake.baker.premium,
      badges: apiCake.baker.badges,
      country: apiCake.baker.country,
      slug: apiCake.baker.slug,
    },
    images: apiCake.images.map((img) => ({
      id: img.id,
      filename: img.filename,
      description: img.description,
      sortOrder: img.sort_order,
      isCover: img.is_cover,
    })),
    categories: apiCake.categories.map((cat) => ({
      group: cat.group,
      slug: cat.slug,
      name: cat.name,
    })),
    comments: apiCake.comments.map((comment) => ({
      id: comment.id,
      body: comment.body,
      createdAt: comment.created_at,
      author: {
        displayName: comment.author.display_name,
        slug: comment.author.slug,
      },
    })),
  };
}

export async function fetchCakeDetail(slug: string): Promise<CakeDetail> {
  const data = await $fetch<CakeDetailApiResponse>("/api/cake-detail.php", {
    query: { slug },
  });

  if (!data.cake) {
    throw createError({
      statusCode: 404,
      statusMessage: data.error || "Cake not found.",
    });
  }

  return normalizeCake(data.cake);
}

export async function recordCakeView(cakeId: number): Promise<void> {
  try {
    await $fetch("/api/cake-view.php", {
      method: "POST",
      body: { cake_id: cakeId },
    });
  } catch {
    // The cake stays usable if the view counter is unavailable.
  }
}
