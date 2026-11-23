import cakeDetailMock from "@/mock/cakeDetailsMock.json";

type BakerProfile = {
  profile: {
    username: string;
    display_name: string;
    country: string;
    organization: string | null;
    description: string;
    specialization: string;
  };
  cakes: {
    slug: string;
    title: string;
    cover_filename: string | null;
  }[];
};

export async function fetchBakerProfile(username: string): Promise<BakerProfile> {
  if (import.meta.dev) {
    const { cake } = cakeDetailMock;
    if (username.toLowerCase() !== cake.baker.username.toLowerCase()) {
      throw createError({ statusCode: 404, statusMessage: "Baker not found." });
    }

    return {
      profile: {
        ...cake.baker,
        description: "",
        specialization: "Celebration cakes, Novelty cakes",
      },
      cakes: [
        {
          slug: cake.slug,
          title: cake.title,
          cover_filename: cake.images.find((image) => image.is_cover)?.filename ?? null,
        },
      ],
    };
  }

  return await $fetch<BakerProfile>("/api/baker-profile.php", {
    query: { username },
  });
}
