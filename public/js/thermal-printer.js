/**
 * Browser USB thermal printing engine (WebUSB only).
 *
 * Ported from the "MayuPrint" printer app bundled in `printer app 2.zip`
 * (js/printer.js): one-click USB picker on first connect, then silent
 * reconnect through navigator.usb.getDevices() because WebUSB keeps a
 * per-origin permission. The server builds the ESC/POS bytes (see
 * ReceiptService); this module only streams them to the printer.
 */

const USB_CHUNK_SIZE = 4096;
const USB_PACKET_DELAY_MS = 6;
const STORAGE_KEY = 'labpos.thermal.printer.v1';

import { buildEscPosRasterPacketList } from './receipt-renderer.js?v=2';

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export class ThermalPrinterClient {
    constructor({ onStatusChange, onLog } = {}) {
        this.onStatusChange = onStatusChange || (() => {});
        this.onLog = onLog || (() => {});
        this.usbDevice = null;
        this.usbInterfaceNumber = null;
        this.usbEndpointOut = null;
        this.info = null;
    }

    isConnected() {
        return Boolean(this.usbDevice?.opened && this.usbEndpointOut != null);
    }

    async connectUsb(device = null) {
        if (!navigator.usb) {
            throw new Error('WebUSB is unavailable. Use Google Chrome or Microsoft Edge over HTTPS or localhost.');
        }

        await this.disconnect();
        this.onLog('Requesting USB thermal printer...');

        const stage = async (stageLabel, action) => {
            try {
                return await action();
            } catch (error) {
                if (error?.name === 'NotFoundError') {
                    throw error;
                }

                throw new Error(`${stageLabel} failed (${error?.name || 'Error'}: ${error?.message || error})`);
            }
        };

        const target = device || (await stage('Choosing the USB printer', () => navigator.usb.requestDevice({ filters: [] })));
        const label = target.productName || 'USB printer';
        let selectedInterface = null;
        let selectedEndpoint = null;

        try {
            if (!target.opened) {
                await stage(`Opening ${label}`, () => target.open());
            }

            if (target.configuration === null) {
                const configValue = target.configurations?.[0]?.configurationValue ?? 1;
                await stage(`Selecting the USB configuration on ${label}`, () => target.selectConfiguration(configValue));
            }

            // Collect every bulk-OUT candidate, printer-class interfaces first.
            // A single guessed interface is why some printers (incl. common
            // 0483:5720 thermal units) failed with "Unable to claim interface".
            const candidates = [];

            for (const iface of target.configuration.interfaces) {
                const alternates = iface.alternates || [iface.alternate];

                for (const alt of alternates) {
                    if (!alt) {
                        continue;
                    }

                    const outEp = alt.endpoints.find((ep) => ep.direction === 'out' && ep.type === 'bulk');

                    if (outEp) {
                        candidates.push({ iface, alt, outEp, isPrinter: alt.interfaceClass === 0x07 });
                    }
                }
            }

            candidates.sort((a, b) => Number(b.isPrinter) - Number(a.isPrinter));

            if (candidates.length === 0) {
                throw new Error(`No USB bulk OUT endpoint found on ${label}. Check the printer is a USB thermal receipt printer and is switched on.`);
            }

            let selected = null;
            let lastClaimError = null;

            for (const candidate of candidates) {
                const { iface, alt, outEp } = candidate;

                try {
                    try {
                        await target.claimInterface(iface.interfaceNumber);
                    } catch {
                        // Stale claim from an earlier session in this tab: release, then retry once.
                        await target.releaseInterface(iface.interfaceNumber).catch(() => {});
                        await target.claimInterface(iface.interfaceNumber);
                    }

                    if (alt.alternateSetting !== iface.alternate?.alternateSetting) {
                        await target
                            .selectAlternateInterface(iface.interfaceNumber, alt.alternateSetting)
                            .catch(() => {});
                    }

                    selected = candidate;
                    break;
                } catch (error) {
                    lastClaimError = error;
                }
            }

            if (!selected) {
                throw new Error(
                    `Windows would not let Chrome claim the USB interface on ${label} ` +
                    `(${lastClaimError?.name || 'Error'}: ${lastClaimError?.message || lastClaimError}). ` +
                    'Close any other tab or program using this printer (including the MayuPrint app), replug the USB cable, then try Connect again.'
                );
            }

            selectedInterface = selected.iface;
            selectedEndpoint = selected.outEp;
        } catch (error) {
            await target.close().catch(() => {});

            throw error;
        }

        this.usbDevice = target;
        this.usbInterfaceNumber = selectedInterface.interfaceNumber;
        this.usbEndpointOut = selectedEndpoint.endpointNumber;

        const vid = target.vendorId.toString(16).padStart(4, '0');
        const pid = target.productId.toString(16).padStart(4, '0');

        this.info = {
            transport: 'USB',
            name: target.productName || 'USB thermal printer',
            manufacturer: target.manufacturerName || '',
            id: `${vid}:${pid}`,
            endpoint: `IF#${selectedInterface.interfaceNumber} EP#${selectedEndpoint.endpointNumber}`,
            vendorId: target.vendorId,
            productId: target.productId,
            serialNumber: target.serialNumber || '',
        };

        this.onLog(
            `Connected via USB: ${this.info.name} ${this.info.manufacturer ? `[${this.info.manufacturer}] ` : ''}(${this.info.id}, ${this.info.endpoint})`,
            'ok'
        );
        this.onStatusChange(true, this.info);

        return this.info;
    }

    async sendPackets(packets, onProgress = null) {
        if (!this.isConnected()) {
            throw new Error('Printer is not connected. Connect the USB printer first.');
        }

        const totalBytes = packets.reduce((sum, packet) => sum + packet.length, 0);
        let writtenTotal = 0;

        for (let i = 0; i < packets.length; i++) {
            const packet = packets[i];

            for (let offset = 0; offset < packet.length; offset += USB_CHUNK_SIZE) {
                const chunk = packet.subarray(offset, offset + USB_CHUNK_SIZE);
                let result;

                try {
                    result = await this.usbDevice.transferOut(this.usbEndpointOut, chunk);
                } catch (error) {
                    throw new Error(
                        `Sending to the USB printer failed (${error?.name || 'Error'}: ${error?.message || error}). ` +
                        'Check the printer is switched on, plugged in, has paper, and is not being used by another tab or program.'
                    );
                }

                if (result.status !== 'ok') {
                    throw new Error(`USB transfer error: ${result.status}`);
                }

                writtenTotal += result.bytesWritten;
            }

            if (onProgress && totalBytes > 0) {
                onProgress(Math.min(100, Math.round((writtenTotal / totalBytes) * 100)));
            }

            if (i < packets.length - 1) {
                await sleep(USB_PACKET_DELAY_MS);
            }
        }

        this.onLog(`Sent ${writtenTotal} bytes across ${packets.length} USB packet(s).`, 'ok');

        return writtenTotal;
    }

    async sendBytes(bytes) {
        return this.sendPackets([bytes]);
    }

    async disconnect() {
        if (this.usbDevice) {
            try {
                if (this.usbInterfaceNumber != null) {
                    await this.usbDevice.releaseInterface(this.usbInterfaceNumber);
                }

                if (this.usbDevice.opened) {
                    await this.usbDevice.close();
                }
            } catch {
                // Ignore USB teardown errors.
            }
        }

        this.usbDevice = null;
        this.usbInterfaceNumber = null;
        this.usbEndpointOut = null;
        this.info = null;
        this.onStatusChange(false, null);
    }
}

class ThermalPrinterManager {
    constructor() {
        this.client = new ThermalPrinterClient({
            onStatusChange: () => this.emit(),
            onLog: (message, level) => {
                if (level === 'err') {
                    console.warn('[thermal]', message);
                }
            },
        });

        this.saved = this.readSaved();
    }

    readSaved() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            const saved = raw ? JSON.parse(raw) : null;

            // USB only: forget any printer paired over another transport.
            return saved?.transport === 'USB' ? saved : null;
        } catch {
            return null;
        }
    }

    remember(info) {
        this.saved = {
            transport: info.transport,
            name: info.name,
            id: info.id ?? null,
            vendorId: info.vendorId ?? null,
            productId: info.productId ?? null,
            serialNumber: info.serialNumber ?? '',
        };

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(this.saved));
        } catch {
            // Private mode / storage full.
        }
    }

    status() {
        const info = this.client.info;

        return {
            connected: this.client.isConnected(),
            transport: info?.transport || this.saved?.transport || '',
            name: info?.name || this.saved?.name || '',
            paired: Boolean(this.saved),
            usbSupported: Boolean(navigator.usb),
        };
    }

    emit() {
        window.dispatchEvent(new CustomEvent('labpos-thermal', { detail: this.status() }));
    }

    isConnected() {
        return this.client.isConnected();
    }

    canReconnect() {
        return Boolean(this.saved && navigator.usb);
    }

    /** One-click connect: browser picker first time, remembered afterwards. */
    async connectUsb() {
        const info = await this.client.connectUsb();

        this.remember(info);
        this.emit();

        return info;
    }

    /**
     * Reopen the remembered printer without a picker. WebUSB keeps the
     * per-origin permission, so this runs silently on every page.
     */
    async autoConnect() {
        if (this.client.isConnected()) {
            return true;
        }

        if (!this.canReconnect()) {
            return false;
        }

        if (!this._reconnectPromise) {
            this._reconnectPromise = this.reconnectUsb().finally(() => {
                this._reconnectPromise = null;
            });
        }

        await this._reconnectPromise;

        return this.client.isConnected();
    }

    async reconnectUsb() {
        try {
            const devices = await navigator.usb.getDevices();
            const match = devices.find((device) => {
                if (this.saved.vendorId && this.saved.productId) {
                    const idMatches =
                        device.vendorId === this.saved.vendorId && device.productId === this.saved.productId;

                    if (!idMatches) {
                        return false;
                    }
                }

                if (this.saved.serialNumber) {
                    return device.serialNumber === this.saved.serialNumber;
                }

                return true;
            });

            if (!match) {
                return null;
            }

            const info = await this.client.connectUsb(match);
            this.remember(info);
            this.emit();

            return this.status();
        } catch (error) {
            console.debug('[thermal] USB reconnect failed', error);

            return null;
        }
    }

    async disconnect() {
        await this.client.disconnect();
        this.emit();
    }

    async printBytes(bytes) {
        if (!bytes || bytes.length === 0) {
            throw new Error('The receipt data was empty.');
        }

        return this.client.sendBytes(bytes);
    }

    /**
     * Encode a rendered receipt canvas as ESC/POS raster commands and stream
     * it to the connected USB printer.
     */
    async printCanvas(canvas, settings = {}) {
        if (!this.client.isConnected()) {
            throw new Error('Printer is not connected. Open Configuration → Thermal Printer and connect the USB printer once.');
        }

        const packets = buildEscPosRasterPacketList(canvas, {
            protocol: settings.protocol || 'escpos-80',
            widthDots: settings.widthDots,
            feedLines: settings.feedLines ?? 4,
            autoCut: settings.autoCut !== false,
            trimSpace: true,
        });

        await this.client.sendPackets(packets);

        return packets.reduce((total, packet) => total + packet.length, 0);
    }

    async printUrl(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/octet-stream' },
        });

        if (!response.ok) {
            throw new Error(
                response.status === 403
                    ? 'You are not allowed to print this receipt.'
                    : 'Could not load the receipt data from the server.'
            );
        }

        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/octet-stream')) {
            throw new Error('Your session expired. Refresh the page, sign in and try again.');
        }

        return this.printBytes(new Uint8Array(await response.arrayBuffer()));
    }

    async testPrint(url) {
        if (!this.client.isConnected()) {
            await this.autoConnect();
        }

        if (!this.client.isConnected()) {
            throw new Error('Connect the USB printer first.');
        }

        return this.printUrl(url);
    }

    /**
     * Zip app's 4-section diagnostic slip (printEscPosDiagnosticSuite):
     * 1) native ESC/POS text, 2) GS v 0 512d, 3) GS v 0 576d + ESC J (Zywell),
     * 4) ESC * column bit-image. Sections that print identify the mode this
     * printer actually accepts.
     */
    async printDiagnosticSuite() {
        if (!this.client.isConnected()) {
            await this.autoConnect();
        }

        if (!this.client.isConnected()) {
            throw new Error('Connect the USB printer first.');
        }

        const ascii = (text) => Uint8Array.from(text, (ch) => ch.charCodeAt(0) & 0x7f);
        const barCanvas = (w, h) => {
            const c = document.createElement('canvas');
            c.width = w;
            c.height = h;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = '#000000';
            ctx.fillRect(8, 2, w - 16, 4);
            ctx.fillRect(8, h - 6, w - 16, 4);
            ctx.fillRect(8, 2, 4, h - 4);
            ctx.fillRect(w - 12, 2, 4, h - 4);
            for (let x = 24; x < w - 24; x += 24) {
                ctx.fillRect(x, 8, 12, h - 16);
            }

            return c;
        };
        const raster = (w, protocol) => buildEscPosRasterPacketList(barCanvas(w, 24), {
            protocol,
            copies: 1,
            autoCut: false,
            feedLines: 1,
            trimSpace: false,
        });

        const packets = [
            new Uint8Array([0x1b, 0x40, 0x1c, 0x2e, 0x1b, 0x32]),
            new Uint8Array([0x1b, 0x61, 0x01, 0x1b, 0x45, 0x01, 0x1d, 0x21, 0x11]),
            ascii('LABPOS USB PRINTER TEST\n'),
            new Uint8Array([0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00, 0x1b, 0x61, 0x00]),
            ascii('------------------------------------------------\n'),
            ascii('1. NATIVE TEXT: '),
            new Uint8Array([0x1b, 0x45, 0x01]),
            ascii('BOLD '),
            new Uint8Array([0x1b, 0x45, 0x00, 0x1b, 0x2d, 0x01]),
            ascii('UNDERLINE '),
            new Uint8Array([0x1b, 0x2d, 0x00, 0x1d, 0x42, 0x01]),
            ascii(' INVERTED '),
            new Uint8Array([0x1d, 0x42, 0x00]),
            ascii('\n\n2. GS v 0 (512d standard bar below):\n'),
            ...raster(512, 'escpos-512'),
            ascii('3. GS v 0 (576d Zywell bar below):\n'),
            ...raster(576, 'escpos-zywell'),
            ascii('4. ESC * 24-dot bar below:\n'),
            ...raster(512, 'escpos-escstar'),
            ascii('------------------------------------------------\n'),
            new Uint8Array([0x1b, 0x64, 0x04]),
            new Uint8Array([0x1d, 0x56, 0x01]),
        ];

        await this.client.sendPackets(packets);

        return packets.reduce((total, packet) => total + packet.length, 0);
    }

    errorMessage(error) {
        const name = error?.name || '';
        const detail = error?.message || '';

        if (name === 'NotFoundError') {
            return 'Printer selection was cancelled. If your printer was not listed: switch it on, plug the USB cable into this PC (rear port, not a hub), replug it, then click Connect USB printer again.';
        }

        if (name === 'SecurityError') {
            return `USB printing needs Chrome or Edge on HTTPS or localhost, and Windows must not be using the printer (${detail}).`;
        }

        if (name === 'NetworkError') {
            return `The printer could not be reached (${detail}). Check that it is switched on and plugged in, close any other tab or program using it, then try again.`;
        }

        return detail || 'Thermal printing failed.';
    }
}

export const thermalPrinter = new ThermalPrinterManager();

if (typeof window !== 'undefined') {
    window.LabPosThermal = thermalPrinter;
}
