/** `status` is 0 when no response arrived: offline, a dropped connection, or a timeout. */
export type ApiResponse<T> = { status: number; data: T };

const TIMEOUT_MS = 15_000;

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * POSTs JSON to a same-origin endpoint. Nothing is thrown: non-2xx statuses are returned as is,
 * and a request that never got a response comes back as status 0.
 */
export async function postJson<T>(
    url: string,
    body: unknown = {},
): Promise<ApiResponse<T>> {
    let response: Response;

    try {
        response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify(body),
            signal: AbortSignal.timeout(TIMEOUT_MS),
        });
    } catch {
        return { status: 0, data: {} as T };
    }

    const data = (await response.json().catch(() => ({}))) as T;

    return { status: response.status, data };
}
