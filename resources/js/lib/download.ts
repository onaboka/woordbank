export interface Download {
    name: string;
    blob: Blob;
}

/** Gets a file from the server. Throws when the server does not send a file. */
export async function fetchFile(url: string): Promise<Download> {
    const response = await fetch(url, { headers: { Accept: 'application/json, text/csv' } });
    const name = response.headers.get('Content-Disposition')?.match(/filename="?([^";]+)/)?.[1];
    if (!response.ok || !name) throw new Error('No file');

    return { name, blob: await response.blob() };
}

/** Saves the files one by one: some browsers skip a download that starts together with another. */
export async function saveFiles(files: Download[]): Promise<void> {
    for (const [index, file] of files.entries()) {
        if (index) await new Promise((resolve) => setTimeout(resolve, 400));
        const url = URL.createObjectURL(file.blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = file.name;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 30_000);
    }
}
