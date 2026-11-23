import cakeDetailMock from "@/mock/cakeDetailsMock.json";

type DirectoryBaker = {
  username: string;
  name: string;
  country: string;
  city: string;
  state: string;
  premium: boolean;
};

type BakerDirectory = { bakers: DirectoryBaker[] };

export async function fetchBakerDirectory(): Promise<BakerDirectory> {
  if (import.meta.dev) {
    const { baker } = cakeDetailMock.cake;
    return {
      bakers: [
        {
          username: baker.username,
          name: baker.organization,
          country: baker.country,
          city: "",
          state: "",
          premium: false,
        },
      ],
    };
  }

  return await $fetch<BakerDirectory>("/api/baker-directory.php");
}
