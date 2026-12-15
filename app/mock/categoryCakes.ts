import categoryMock from "./categoryMock.json";

export const mockCategoryCakes = categoryMock.cakes;

export function getLatestMockCakes() {
  // The API's YYYY-MM-DD HH:mm:ss values sort chronologically as strings.
  return mockCategoryCakes.toSorted(
    (a, b) => b.created_at.localeCompare(a.created_at) || b.id - a.id,
  );
}
