export type ApiResponse<T> = { status: number; data: T };

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/** POSTs JSON to a same-origin endpoint. Non-2xx statuses are returned, not thrown. */
export async function postJson<T>(
    url: string,
    body: unknown = {},
): Promise<ApiResponse<T>> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });

    const data = (await response.json().catch(() => ({}))) as T;

    return { status: response.status, data };
}
