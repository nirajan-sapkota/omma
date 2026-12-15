/**
 * Receipt canvas renderer + ESC/POS / TSPL raster encoders.
 *
 * Receipt layout (company header, invoice/patient rows, items, totals,
 * payment, footer, printed-at line) is drawn on a canvas at printer
 * resolution, then encoded as a bitmap for the thermal printer. The server
 * ESC/POS text receipt (ReceiptService) mirrors the same layout.
 */

const MONO = '"Consolas", "Courier New", ui-monospace, monospace';
const BASE_WIDTH_DOTS = 576;
const BASE_WIDTH_MM = 80;
const BASE_DOTS_PER_MM = BASE_WIDTH_DOTS / BASE_WIDTH_MM;

const ESCPOS_BAND_ROWS = 24;

function concatBytes(arrays) {
    const total = arrays.reduce((sum, arr) => sum + arr.length, 0);
    const out = new Uint8Array(total);
    let offset = 0;

    for (const arr of arrays) {
        out.set(arr, offset);
        offset += arr.length;
    }

    return out;
}

export function concatPackets(packets) {
    return concatBytes(packets);
}

function loadImage(url) {
    if (!url) {
        return Promise.resolve(null);
    }

    return new Promise((resolve) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);
        image.src = url;
    });
}

function textWidth(ctx, text, font) {
    ctx.font = font;

    return ctx.measureText(text).width;
}

function breakLongWord(word, font, maxWidth, measure) {
    if (measure(word, font) <= maxWidth) {
        return [word];
    }

    const parts = [];
    let current = '';

    for (const char of word) {
        const candidate = current + char;

        if (current !== '' && measure(candidate, font) > maxWidth) {
            parts.push(current);
            current = char;
        } else {
            current = candidate;
        }
    }

    if (current !== '') {
        parts.push(current);
    }

    return parts;
}

function wrapText(text, font, maxWidth, measure) {
    const source = String(text ?? '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
    const paragraphs = source.split('\n');
    const lines = [];

    for (const paragraph of paragraphs) {
        if (paragraph.trim() === '') {
            lines.push('');
            continue;
        }

        const words = paragraph.split(/\s+/).flatMap((word) => breakLongWord(word, font, maxWidth, measure));
        let current = '';

        for (const word of words) {
            const candidate = current === '' ? word : `${current} ${word}`;

            if (measure(candidate, font) <= maxWidth || current === '') {
                current = candidate;
            } else {
                lines.push(current);
                current = word;
            }
        }

        if (current !== '') {
            lines.push(current);
        }
    }

    return lines.length > 0 ? lines : [''];
}

/**
 * Draws the receipt layout (mirrors bills/receipt.blade.php) onto a canvas.
 *
 * @param {object} data Receipt payload from /bills/{bill}/receipt-data
 * @param {{ widthDots?: number }} options
 * @returns {Promise<HTMLCanvasElement>}
 */
export async function renderReceiptCanvas(data, options = {}) {
    const paperWidth = Number(data?.paper_width) || 80;
    const widthDots = Math.max(200, Number(options.widthDots) || (paperWidth >= 80 ? 576 : 384));
    const dotsPerMm = widthDots / paperWidth;
    const scale = dotsPerMm / BASE_DOTS_PER_MM;
    const mm = (value) => Math.round(value * dotsPerMm);
    const margin = mm(3);
    const contentWidth = widthDots - margin * 2;
    const right = margin + contentWidth;

    const measureCanvas = document.createElement('canvas');
    const measureCtx = measureCanvas.getContext('2d');
    const measure = (text, font) => textWidth(measureCtx, text, font);

    const fontFor = (px, weight = '') => {
        const size = Math.max(12, Math.round(px * scale));

        return {
            font: `${weight ? weight + ' ' : ''}${size}px ${MONO}`,
            size,
        };
    };

    const ops = [];
    let y = mm(3);

    const pushText = (text, { x, baseline, font, align = 'left', color = '#111' }) => {
        if (text === '') {
            return;
        }

        ops.push({ kind: 'text', text, x, baseline, font, align, color });
    };

    const pushCenter = (text, { px = 19, weight = '', gapAfter = 0, color = '#111', gapBefore = 0 } = {}) => {
        y += gapBefore;
        const { font, size } = fontFor(px, weight);
        const lineHeight = Math.round(size * 1.45);
        const lines = wrapText(text, font, contentWidth, measure);

        for (const line of lines) {
            pushText(line, {
                x: widthDots / 2,
                baseline: y + Math.round(size * 0.82),
                font,
                align: 'center',
                color,
            });
            y += lineHeight;
        }

        y += gapAfter;
    };

    const pushLeft = (text, { px = 19, weight = '', gapAfter = 0, color = '#111' } = {}) => {
        const { font, size } = fontFor(px, weight);
        const lineHeight = Math.round(size * 1.45);
        const lines = wrapText(text, font, contentWidth, measure);

        for (const line of lines) {
            pushText(line, {
                x: margin,
                baseline: y + Math.round(size * 0.82),
                font,
                align: 'left',
                color,
            });
            y += lineHeight;
        }

        y += gapAfter;
    };

    const pushRow = (left, value, { px = 22, weight = '', valueWeight = '', gapAfter = 0, valueColor = '#111' } = {}) => {
        const { font, size } = fontFor(px, weight);
        const valueFont = fontFor(px, valueWeight).font;
        const lineHeight = Math.round(size * 1.45);
        const labelWidth = left === '' ? 0 : measure(left, font) + mm(1.5);
        const valueWidth = Math.max(mm(10), contentWidth - labelWidth);
        const valueLines = wrapText(value, valueFont, valueWidth, measure);

        valueLines.forEach((line, index) => {
            const baseline = y + Math.round(size * 0.82);

            if (index === 0 && left !== '') {
                pushText(left, { x: margin, baseline, font, color: '#333' });
            }

            pushText(line, {
                x: right,
                baseline,
                font: valueFont,
                align: 'right',
                color: valueColor,
            });
            y += lineHeight;
        });

        y += gapAfter;
    };

    const pushSeparator = (gapBefore = mm(2), gapAfter = mm(2)) => {
        y += gapBefore;
        ops.push({ kind: 'separator', y: Math.round(y) });
        y += gapAfter;
    };

    const logo = await loadImage(data?.company?.logo_url);

    if (logo) {
        const maxWidth = mm(34);
        const maxHeight = mm(18);
        const ratio = Math.min(maxWidth / logo.width, maxHeight / logo.height);
        const width = Math.max(1, Math.round(logo.width * ratio));
        const height = Math.max(1, Math.round(logo.height * ratio));

        ops.push({
            kind: 'image',
            image: logo,
            x: Math.round((widthDots - width) / 2),
            y: Math.round(y),
            width,
            height,
        });
        y += height + mm(2);
    }

    const company = data?.company || {};
    const bill = data?.bill || {};

    pushCenter(String(company.name || '').toUpperCase(), { px: 32, weight: '900', gapAfter: mm(0.6) });

    if (company.header) {
        pushCenter(company.header, { px: 19, color: '#333' });
    }

    if (company.address) {
        pushCenter(company.address, { px: 19, color: '#333' });
    }

    if (company.contact) {
        pushCenter(company.contact, { px: 19, color: '#333' });
    }

    if (company.pan_vat) {
        pushCenter(`PAN/VAT: ${company.pan_vat}`, { px: 19, color: '#333' });
    }

    if (company.website) {
        pushCenter(company.website, { px: 19, color: '#333' });
    }

    pushSeparator();

    if (bill.voided) {
        y += mm(1);
        const boxHeight = mm(8);
        ops.push({ kind: 'voidBox', x: margin, y: Math.round(y), width: contentWidth, height: boxHeight });
        pushText('*** VOID / CANCELLED ***', {
            x: widthDots / 2,
            baseline: y + Math.round(boxHeight * 0.68),
            font: fontFor(24, '900').font,
            align: 'center',
            color: '#111',
        });
        y += boxHeight + mm(2);
    }

    pushRow('Invoice:', bill.invoice || '');
    pushRow('Date:', bill.date || '');
    pushRow('Patient:', bill.patient || '');

    if (bill.phone) {
        pushRow('Phone:', bill.phone);
    }

    if (bill.age_sex) {
        pushRow('Age/Sex:', bill.age_sex);
    }

    if (bill.address) {
        pushRow('Address:', bill.address);
    }

    pushRow('Operator:', bill.operator || 'N/A');

    pushSeparator();

    const items = Array.isArray(data?.items) ? data.items : [];

    for (const item of items) {
        const name = item.is_billed ? item.name : `${item.name} (not billed)`;
        pushLeft(name, { px: 22, weight: '700' });
        pushLeft(
            `${item.code || 'LAB'} · Performed: ${item.performed ? 'Yes' : 'No'}`,
            { px: 17, color: '#333' }
        );
        pushRow('', item.price, { px: 19, valueColor: item.is_billed ? '#111' : '#555', gapAfter: mm(1.2) });
    }

    pushSeparator();

    pushRow('Subtotal:', bill.subtotal || '');
    if (Number.parseFloat(String(bill.discount || '0').replace(/,/g, '')) > 0) {
        pushRow(bill.discount_label || 'Discount:', `-${bill.discount}`);
    }

    pushSeparator();

    const labelFont = fontFor(27, '900');
    const valueFont = fontFor(40, '900');
    const totalBaseline = y + Math.round(valueFont.size * 0.82);
    pushText(`${data?.currency || 'Rs.'} TOTAL`, {
        x: margin,
        baseline: totalBaseline,
        font: labelFont.font,
        color: '#111',
    });
    pushText(bill.grand_total || '', {
        x: right,
        baseline: totalBaseline,
        font: valueFont.font,
        align: 'right',
        color: '#111',
    });
    y += Math.round(valueFont.size * 1.3);

    pushRow('Payment:', bill.payment || '');
    pushRow('Tests billed:', String(bill.billed_count ?? 0));
    pushRow('Performed:', String(bill.performed_count ?? 0));

    pushSeparator();

    if (company.footer) {
        pushCenter(company.footer, { px: 19, color: '#333' });
    }

    pushCenter('Thank you. Get well soon!', { px: 19, color: '#333' });
    pushCenter(`Printed ${data?.printed_at || ''}`, { px: 17, color: '#333', gapBefore: mm(3), gapAfter: mm(5) });

    const height = Math.max(1, Math.ceil(y));
    const canvas = document.createElement('canvas');
    canvas.width = widthDots;
    canvas.height = height;

    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, widthDots, height);
    ctx.textBaseline = 'alphabetic';

    for (const op of ops) {
        if (op.kind === 'text') {
            ctx.fillStyle = op.color;
            ctx.font = op.font;
            ctx.textAlign = op.align;
            ctx.fillText(op.text, op.x, op.baseline);
        } else if (op.kind === 'separator') {
            ctx.save();
            ctx.strokeStyle = '#111';
            ctx.lineWidth = Math.max(1, Math.round(2 * scale));
            ctx.setLineDash([Math.max(2, Math.round(3 * scale)), Math.max(2, Math.round(3 * scale))]);
            ctx.beginPath();
            ctx.moveTo(margin, op.y);
            ctx.lineTo(right, op.y);
            ctx.stroke();
            ctx.restore();
        } else if (op.kind === 'image') {
            ctx.save();
            if ('filter' in ctx) {
                ctx.filter = 'grayscale(1) contrast(1.2)';
            }
            ctx.drawImage(op.image, op.x, op.y, op.width, op.height);
            ctx.restore();
        } else if (op.kind === 'voidBox') {
            ctx.save();
            ctx.strokeStyle = '#111';
            ctx.lineWidth = Math.max(2, Math.round(3 * scale));
            ctx.strokeRect(op.x, op.y, op.width, op.height);
            ctx.restore();
        }
    }

    return canvas;
}

/**
 * Crops trailing blank space (with a small padding) so label media does not
 * feed an entire empty page.
 */
export function trimCanvas(sourceCanvas, padding = 12) {
    const ctx = sourceCanvas.getContext('2d', { willReadFrequently: true });
    const { width, height } = sourceCanvas;
    const data = ctx.getImageData(0, 0, width, height).data;
    let lastDarkRow = -1;

    for (let y = height - 1; y >= 0; y--) {
        for (let x = 0; x < width; x++) {
            const index = (y * width + x) * 4;
            const alpha = data[index + 3] / 255;
            const r = data[index] * alpha + 255 * (1 - alpha);
            const g = data[index + 1] * alpha + 255 * (1 - alpha);
            const b = data[index + 2] * alpha + 255 * (1 - alpha);

            if (0.299 * r + 0.587 * g + 0.114 * b < 240) {
                lastDarkRow = y;
                break;
            }
        }

        if (lastDarkRow >= 0) {
            break;
        }
    }

    const trimmedHeight = Math.min(height, Math.max(1, lastDarkRow + padding));

    if (trimmedHeight >= height) {
        return sourceCanvas;
    }

    const out = document.createElement('canvas');
    out.width = width;
    out.height = trimmedHeight;
    out.getContext('2d').drawImage(sourceCanvas, 0, 0, width, trimmedHeight, 0, 0, width, trimmedHeight);

    return out;
}

function getEscPosWidthDots(protocol, settings) {
    const explicit = Number(settings.widthDots);

    if (explicit > 0) {
        return Math.max(200, Math.round(explicit));
    }

    if (protocol === 'escpos-58') {
        return 384;
    }

    if (protocol === 'escpos-512' || protocol === 'escpos-escstar') {
        return 512;
    }

    return 576;
}

function prepareMonochromeWorkCanvas(sourceCanvas, maxDots, trimSpace = true) {
    const work = document.createElement('canvas');
    work.width = maxDots;

    let drawW = sourceCanvas.width;
    let drawH = sourceCanvas.height;
    let offsetX = 0;

    if (sourceCanvas.width > maxDots) {
        const scale = maxDots / sourceCanvas.width;
        drawW = maxDots;
        drawH = Math.max(1, Math.round(sourceCanvas.height * scale));
    } else {
        offsetX = Math.floor((maxDots - sourceCanvas.width) / 2);
    }

    work.height = Math.max(1, drawH);
    const workCtx = work.getContext('2d', { willReadFrequently: true });
    workCtx.fillStyle = '#ffffff';
    workCtx.fillRect(0, 0, work.width, work.height);
    workCtx.imageSmoothingEnabled = sourceCanvas.width > maxDots;
    workCtx.imageSmoothingQuality = 'high';
    workCtx.drawImage(sourceCanvas, offsetX, 0, drawW, drawH);

    const imageData = workCtx.getImageData(0, 0, work.width, work.height);
    const { width, height, data } = imageData;
    let effectiveHeight = height;

    if (trimSpace) {
        let lastDarkRow = -1;

        for (let y = height - 1; y >= 0; y--) {
            for (let x = 0; x < width; x++) {
                const index = (y * width + x) * 4;
                const alpha = data[index + 3] / 255;
                const r = data[index] * alpha + 255 * (1 - alpha);
                const g = data[index + 1] * alpha + 255 * (1 - alpha);
                const b = data[index + 2] * alpha + 255 * (1 - alpha);

                if (0.299 * r + 0.587 * g + 0.114 * b < 210) {
                    lastDarkRow = y;
                    break;
                }
            }

            if (lastDarkRow >= 0) {
                break;
            }
        }

        effectiveHeight = lastDarkRow >= 0
            ? Math.min(height, Math.max(24, lastDarkRow + 12))
            : Math.min(height, 48);
    }

    // Higher threshold = more edge pixels print black = darker strokes
    // without changing font weight (zip default was 140/165).
    const threshold = sourceCanvas.width > maxDots ? 195 : 185;

    return { width, effectiveHeight, data, threshold };
}

function buildEscStarBandPacket(width, yStart, bandRows, data, threshold, invert) {
    const nL = width & 0xff;
    const nH = (width >> 8) & 0xff;
    const packet = new Uint8Array(5 + width * 3 + 3);
    packet[0] = 0x1b;
    packet[1] = 0x2a;
    packet[2] = 0x21;
    packet[3] = nL;
    packet[4] = nH;

    let position = 5;

    for (let x = 0; x < width; x++) {
        for (let k = 0; k < 3; k++) {
            let slice = 0;

            for (let b = 0; b < 8; b++) {
                const sourceY = k * 8 + b;

                if (sourceY < bandRows) {
                    const index = ((yStart + sourceY) * width + x) * 4;
                    const alpha = data[index + 3] / 255;
                    const r = data[index] * alpha + 255 * (1 - alpha);
                    const g = data[index + 1] * alpha + 255 * (1 - alpha);
                    const blue = data[index + 2] * alpha + 255 * (1 - alpha);
                    const isBlack = 0.299 * r + 0.587 * g + 0.114 * blue < threshold;

                    if (invert ? !isBlack : isBlack) {
                        slice |= 1 << (7 - b);
                    }
                }
            }

            packet[position++] = slice;
        }
    }

    packet[position++] = 0x1b;
    packet[position++] = 0x4a;
    packet[position++] = bandRows;

    return packet;
}

/**
 * Encodes a canvas as atomic ESC/POS GS v 0 raster packets.
 *
 * @param {HTMLCanvasElement} sourceCanvas
 * @param {{ protocol?: string, widthDots?: number, feedLines?: number, autoCut?: boolean, trimSpace?: boolean }} settings
 * @returns {Uint8Array[]}
 */
export function buildEscPosRasterPacketList(sourceCanvas, settings = {}) {
    const protocol = settings.protocol || 'escpos-80';
    const maxDots = getEscPosWidthDots(protocol, settings);
    const emitEscJAfterBand = protocol === 'escpos-zywell';
    const useEscStar = protocol === 'escpos-escstar';
    const trimSpace = settings.trimSpace !== false;

    const { width, effectiveHeight, data, threshold } = prepareMonochromeWorkCanvas(sourceCanvas, maxDots, trimSpace);
    const widthBytes = Math.ceil(width / 8);
    const xL = widthBytes & 0xff;
    const xH = (widthBytes >> 8) & 0xff;
    const invert = Boolean(settings.invertBitmap);
    const packets = [];
    const copies = Math.min(99, Math.max(1, Number(settings.copies ?? 1)));
    const feedLines = Math.min(15, Math.max(0, Number(settings.feedLines ?? 4)));
    const autoCut = settings.autoCut !== false;

    for (let copy = 0; copy < copies; copy++) {
        packets.push(new Uint8Array([0x1b, 0x40, 0x1c, 0x2e, 0x1b, 0x32]));

        let pendingBlankDots = 0;

        for (let yStart = 0; yStart < effectiveHeight; yStart += ESCPOS_BAND_ROWS) {
            const bandRows = Math.min(ESCPOS_BAND_ROWS, effectiveHeight - yStart);
            const bandBytes = new Uint8Array(widthBytes * bandRows);

            if (invert) {
                bandBytes.fill(0xff);
            }

            let lastActiveRowInBand = -1;

            for (let sourceY = 0; sourceY < bandRows; sourceY++) {
                const y = yStart + sourceY;
                const rowOffset = sourceY * widthBytes;
                let rowHasBlack = false;

                for (let x = 0; x < width; x++) {
                    const index = (y * width + x) * 4;
                    const alpha = data[index + 3] / 255;
                    const r = data[index] * alpha + 255 * (1 - alpha);
                    const g = data[index + 1] * alpha + 255 * (1 - alpha);
                    const b = data[index + 2] * alpha + 255 * (1 - alpha);
                    const luminance = 0.299 * r + 0.587 * g + 0.114 * b;

                    if (luminance < threshold) {
                        rowHasBlack = true;
                        const byteIndex = rowOffset + (x >> 3);
                        const bitMask = 1 << (7 - (x & 7));

                        if (invert) {
                            bandBytes[byteIndex] &= ~bitMask;
                        } else {
                            bandBytes[byteIndex] |= bitMask;
                        }
                    }
                }

                if (rowHasBlack) {
                    lastActiveRowInBand = sourceY;
                }
            }

            if (lastActiveRowInBand < 0) {
                pendingBlankDots += bandRows;
                continue;
            }

            while (pendingBlankDots > 0) {
                const step = Math.min(24, pendingBlankDots);
                packets.push(new Uint8Array([0x1b, 0x4a, step]));
                pendingBlankDots -= step;
            }

            const activeRows = lastActiveRowInBand + 1;
            const trimmedTrail = bandRows - activeRows;

            if (useEscStar) {
                packets.push(buildEscStarBandPacket(width, yStart, activeRows, data, threshold, invert));
            } else {
                const yL = activeRows & 0xff;
                const yH = (activeRows >> 8) & 0xff;
                const stripHeader = new Uint8Array([0x1d, 0x76, 0x30, 0x00, xL, xH, yL, yH]);
                const stripData = bandBytes.subarray(0, activeRows * widthBytes);
                const stripChunks = [stripHeader, stripData];

                if (emitEscJAfterBand) {
                    stripChunks.push(new Uint8Array([0x1b, 0x4a, activeRows]));
                }

                packets.push(concatBytes(stripChunks));
            }

            if (trimmedTrail > 0) {
                pendingBlankDots += trimmedTrail;
            }
        }

        if (trimSpace === false) {
            while (pendingBlankDots > 0) {
                const step = Math.min(24, pendingBlankDots);
                packets.push(new Uint8Array([0x1b, 0x4a, step]));
                pendingBlankDots -= step;
            }
        }

        const tail = [];

        if (feedLines > 0) {
            tail.push(0x1b, 0x64, feedLines);
        }

        if (autoCut) {
            tail.push(0x1d, 0x56, 0x01);
        }

        if (tail.length > 0) {
            packets.push(new Uint8Array(tail));
        }
    }

    return packets;
}

function asciiBytes(text) {
    const out = new Uint8Array(text.length);

    for (let index = 0; index < text.length; index++) {
        out[index] = text.charCodeAt(index) & 0x7f;
    }

    return out;
}

/**
 * Encodes a canvas as a TSPL BITMAP label (1 = black).
 *
 * @param {HTMLCanvasElement} sourceCanvas
 * @param {{ widthMm?: number, media?: 'continuous'|'gap', gapMm?: number, density?: number, speed?: number }} settings
 * @returns {Uint8Array[]}
 */
export function buildTsplBitmapPackets(sourceCanvas, settings = {}) {
    const widthMm = Math.min(110, Math.max(40, Math.round(Number(settings.widthMm) || 100)));
    const widthDots = Math.round(widthMm * 8);
    const { width, effectiveHeight, data, threshold } = prepareMonochromeWorkCanvas(sourceCanvas, widthDots, true);
    const widthBytes = Math.ceil(width / 8);
    const heightDots = effectiveHeight;
    const heightMm = Math.max(10, Math.ceil(heightDots / 8) + 1);

    const gap = settings.media === 'gap'
        ? `GAP ${Math.max(0, Number(settings.gapMm ?? 2))} mm,0 mm`
        : 'GAP 0 mm,0 mm';

    const header = [
        `SIZE ${widthMm} mm,${heightMm} mm`,
        gap,
        `DENSITY ${Math.min(15, Math.max(1, Number(settings.density ?? 8)))}`,
        `SPEED ${Math.min(6, Math.max(1, Number(settings.speed ?? 4)))}`,
        'DIRECTION 1',
        'REFERENCE 0,0',
        'CLS',
        '',
    ].join('\r\n');

    const bitmap = new Uint8Array(widthBytes * heightDots);

    for (let y = 0; y < heightDots; y++) {
        for (let x = 0; x < width; x++) {
            const index = (y * width + x) * 4;
            const alpha = data[index + 3] / 255;
            const r = data[index] * alpha + 255 * (1 - alpha);
            const g = data[index + 1] * alpha + 255 * (1 - alpha);
            const b = data[index + 2] * alpha + 255 * (1 - alpha);

            if (0.299 * r + 0.587 * g + 0.114 * b < threshold) {
                const byteIndex = y * widthBytes + (x >> 3);
                bitmap[byteIndex] |= 1 << (7 - (x & 7));
            }
        }
    }

    const bitmapCommand = asciiBytes(`BITMAP 0,0,${widthBytes},${heightDots},0,`);

    return [
        asciiBytes(header),
        concatBytes([bitmapCommand, bitmap]),
        asciiBytes('\r\nPRINT 1,1\r\n'),
    ];
}
