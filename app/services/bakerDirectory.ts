import bakerDirectoryMock from "@/mock/bakerDirectoryMock.json";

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
    return bakerDirectoryMock;
  }

  return await $fetch<BakerDirectory>("/api/baker-directory.php");
}
