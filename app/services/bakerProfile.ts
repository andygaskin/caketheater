type BakerProfile = {
  profile: {
    slug: string;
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

export async function fetchBakerProfile(slug: string): Promise<BakerProfile> {
  return await $fetch<BakerProfile>("/api/baker-profile.php", {
    query: { slug },
  });
}
