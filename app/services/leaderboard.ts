import cakeDetailMock from "@/mock/cakeDetailsMock.json";

type RankedBaker = {
  username: string;
  name: string;
  city: string;
  state: string;
  country: string;
  badge_count: number;
  bar_width: number;
};

type Leaderboard = { bakers: RankedBaker[] };

export async function fetchLeaderboard(): Promise<Leaderboard> {
  if (import.meta.dev) {
    const baker = cakeDetailMock.cake.baker;
    return {
      bakers: [
        {
          username: baker.username,
          name: baker.display_name.trim() || baker.username,
          city: "",
          state: "",
          country: baker.country,
          badge_count: 1,
          bar_width: 100,
        },
      ],
    };
  }

  return await $fetch<Leaderboard>("/api/leaderboard.php");
}
