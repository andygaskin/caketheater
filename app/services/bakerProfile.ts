type BakerProfile = {
  profile: {
    slug: string;
    display_name: string;
    premium: boolean;
    country: string;
    organization: string | null;
    description: string;
    website: string | null;
    specialization: string;
  };
  cakes: {
    active?: boolean;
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
