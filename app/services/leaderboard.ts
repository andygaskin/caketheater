type RankedBaker = {
  slug: string;
  name: string;
  city: string;
  state: string;
  country: string;
  badge_count: number;
  bar_width: number;
};

type Leaderboard = { bakers: RankedBaker[] };

export async function fetchLeaderboard(): Promise<Leaderboard> {
  return await $fetch<Leaderboard>("/api/leaderboard.php");
}
