import placeholder from '@/assets/images/placeholders/image-placeholder-vertical.jpg';

/**
 * The villain's image, or a neutral placeholder when it has none. The API
 * gives absolute URLs (image_url), wherever the backend stores the files.
 */
export const villainImage = (villain) => villain?.image_url || placeholder;
