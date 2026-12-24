/** Small JSON helper for the few requests that do not change the page. */
export class HttpError extends Error {
    constructor(
        public status: number,
        message: string,
    ) {
        super(message);
    }
}

export async function requestJson<T>(url: string, body?: unknown): Promise<T> {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '';

    let response: Response;
    try {
        response = await fetch(url, {
            method: body === undefined ? 'GET' : 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token),
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch {
        throw new HttpError(0, 'No connection to the server. Try again.');
    }

    const data = await response.json().catch(() => null);
    if (!response.ok) {
        throw new HttpError(response.status, data?.message ?? 'Something went wrong. Try again.');
    }
    return data as T;
}
