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
  return await $fetch<BakerDirectory>("/api/baker-directory.php");
}
