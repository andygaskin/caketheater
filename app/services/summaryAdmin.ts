const endpoint = "/api/cake-summary.php";

export type SummaryAdminAccess = { authorized: boolean };
export type SummaryAdminError = { data?: { error?: string }; statusCode?: number };

export function fetchSummaryAdminAccess() {
  return $fetch<SummaryAdminAccess>(endpoint);
}

export function postSummaryAdmin<T>(action: string, fields: Record<string, unknown> = {}) {
  return $fetch<T>(endpoint, {
    method: "POST",
    headers: { "X-CT-Summary-Admin": "1" },
    body: { action, ...fields },
  });
}
