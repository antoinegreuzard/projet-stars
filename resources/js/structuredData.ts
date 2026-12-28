/** What the page says about itself to search engines, as app/Support/StructuredData.php writes it. */
export type StructuredData = Record<string, unknown>

/** The server writes the script of the first page. The browser replaces it when the visitor goes to another one. */
export const setStructuredData = (data: StructuredData | null) => {
    document.querySelector('script[type="application/ld+json"]')?.remove()

    if (data) {
        const script = document.createElement('script')
        script.type = 'application/ld+json'
        script.textContent = JSON.stringify(data)
        document.head.append(script)
    }
}
