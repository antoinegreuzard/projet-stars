/** In pixels. Keep the same list in app/Support/ReducedPortrait.php. */
const widths = [160, 480, 960]

/** The smaller copies of a portrait. A preview or a portrait on another site has none. */
export const portraitSources = (image: string): string | undefined =>
    image.endsWith('/portrait')
        ? widths.map(width => `${image}?width=${width} ${width}w`).join(', ')
        : undefined
