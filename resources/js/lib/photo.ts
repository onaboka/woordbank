const SIZE = 512;

/**
 * Cuts the middle square and makes it small, so photos from a phone are never too large.
 * This also removes hidden data, such as the place where the photo was taken.
 */
export async function preparePhoto(file: File): Promise<File> {
    const image = await createImageBitmap(file);
    const side = Math.min(image.width, image.height);
    const size = Math.min(SIZE, side);

    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const context = canvas.getContext('2d')!;
    context.fillStyle = '#fff';
    context.fillRect(0, 0, size, size);
    context.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, size, size);
    image.close();

    const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
    if (!blob) throw new Error('The photo could not be read.');

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}
