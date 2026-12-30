// Impaginazione del PDF delle proxy (piano 53): fogli A4, 3×3 carte da 63×88 mm con segni di taglio.
// La libreria pdf-lib arriva da fuori, così si carica solo quando serve.

const MM = 72 / 25.4; // punti tipografici per millimetro

const PAGE = { width: 210 * MM, height: 297 * MM };
const CARD = { width: 63 * MM, height: 88 * MM };
const MARGIN = { x: (PAGE.width - 3 * CARD.width) / 2, y: (PAGE.height - 3 * CARD.height) / 2 };

export const PER_PAGE = 9;

function drawCropMarks({ rgb }, page) {
    const length = 5 * MM;
    const gap = 1 * MM;
    const line = (start, end) => page.drawLine({ start, end, thickness: 0.3, color: rgb(0, 0, 0) });

    for (let i = 0; i <= 3; i++) {
        const x = MARGIN.x + i * CARD.width;
        const y = MARGIN.y + i * CARD.height;

        line({ x, y: MARGIN.y - gap }, { x, y: MARGIN.y - gap - length });
        line({ x, y: PAGE.height - MARGIN.y + gap }, { x, y: PAGE.height - MARGIN.y + gap + length });
        line({ x: MARGIN.x - gap, y }, { x: MARGIN.x - gap - length, y });
        line({ x: PAGE.width - MARGIN.x + gap, y }, { x: PAGE.width - MARGIN.x + gap + length, y });
    }
}

/**
 * @param lib       il modulo pdf-lib
 * @param images    indirizzi delle immagini, una per ogni carta da stampare e nell'ordine di stampa (i doppioni si ripetono)
 * @param loadImage (url) => Promise<{ bytes: Uint8Array, type: 'jpg' | 'png' }>
 * @returns {Promise<Uint8Array>}
 */
export async function buildProxyPdf(lib, images, loadImage) {
    const pdf = await lib.PDFDocument.create();
    const embedded = new Map(); // ogni immagine entra nel file una volta sola, anche se stampata più volte
    let page;

    for (const [index, url] of images.entries()) {
        if (!embedded.has(url)) {
            const { bytes, type } = await loadImage(url);
            embedded.set(url, type === 'png' ? await pdf.embedPng(bytes) : await pdf.embedJpg(bytes));
        }
        const image = embedded.get(url);

        const slot = index % PER_PAGE;
        if (slot === 0) {
            page = pdf.addPage([PAGE.width, PAGE.height]);
            drawCropMarks(lib, page);
        }

        const x = MARGIN.x + (slot % 3) * CARD.width;
        const y = PAGE.height - MARGIN.y - (Math.floor(slot / 3) + 1) * CARD.height;

        if (image.width > image.height) {
            // leader e basi sono orizzontali: si ruotano di 90° per stare nella cella
            page.drawImage(image, { x: x + CARD.width, y, width: CARD.height, height: CARD.width, rotate: lib.degrees(90) });
        } else {
            page.drawImage(image, { x, y, width: CARD.width, height: CARD.height });
        }
    }

    return pdf.save();
}
