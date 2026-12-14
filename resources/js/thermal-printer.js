/**
 * Browser thermal printing engine (Web Bluetooth + WebUSB).
 *
 * Ported from the "MayuPrint" thermal studio bundled in `printer app 2.zip`.
 * The server builds the ESC/POS byte stream (see ReceiptService), this module
 * only streams those bytes straight to the printer from the browser, so no
 * Windows driver / print dialog is involved.
 */

const BLE_OPTIONAL_SERVICES = [
    '0000ff00-0000-1000-8000-00805f9b34fb', // Zjiang / NETUM POS-9220-L primary BLE service
    '49535343-fe7d-4ae5-8fa9-9fafd205e455', // ISSC transparent UART
    '6e400001-b5a3-f393-e0a9-e50e24dcca9e', // Nordic UART Service
    '000018f0-0000-1000-8000-00805f9b34fb', // Standard BLE thermal printer service
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2', // Alternate POS printer service
    '0000ffe0-0000-1000-8000-00805f9b34fb', // HM-10 / JDY serial BLE
    '0000fff0-0000-1000-8000-00805f9b34fb', // Alternate thermal printer UUID
    '0000ae30-0000-1000-8000-00805f9b34fb', // Alternate thermal BLE UART
];

const IGNORED_GENERIC_SERVICES = new Set([
    '00001800-0000-1000-8000-00805f9b34fb',
    '00001801-0000-1000-8000-00805f9b34fb',
    '0000180a-0000-1000-8000-00805f9b34fb',
    '0000180f-0000-1000-8000-00805f9b34fb',
]);

const USB_CHUNK_SIZE = 4096;
const USB_PACKET_DELAY_MS = 6;
const STORAGE_KEY = 'labpos.thermal.printer.v1';
const BLE_CHUNK_SIZE = 120;
const BLE_CHUNK_DELAY = 12;

import { buildEscPosRasterPacketList } from './receipt-renderer.js';

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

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

/**
 * Guesses the printer protocol from USB/BLE device metadata.
 * Kept in sync with the MayuPrint printer profiles.
 */
export function detectProtocolFromDeviceName(deviceName, manufacturerName = '') {
    const n = `${deviceName || ''} ${manufacturerName || ''}`.toLowerCase();

    if (!n.trim()) {
        return null;
    }

    if (n.includes('9220') || n.includes('tspl') || n.includes('tsc') || n.includes('label')) {
        return 'tspl';
    }

    if (n.includes('8360') || n.includes('zywell') || n.includes('zjiang') || n.includes('zijiang')) {
        return 'escpos-text';
    }

    if (n.includes('58mm') || n.includes('pos-58') || n.includes('pos58') || n.includes('mpt-ii') || n.includes('mtp-2')) {
        return 'escpos-58';
    }

    return null;
}

export class ThermalPrinterClient {
    constructor({ onStatusChange, onLog } = {}) {
        this.onStatusChange = onStatusChange || (() => {});
        this.onLog = onLog || (() => {});
        this.mode = null; // 'ble' | 'usb' | null
        this.bleDevice = null;
        this.bleChar = null;
        this.usbDevice = null;
        this.usbInterfaceNumber = null;
        this.usbEndpointOut = null;
        this.info = null;
        this._handleBleDisconnected = this._handleBleDisconnected.bind(this);
    }

    isConnected() {
        if (this.mode === 'ble') {
            return Boolean(this.bleDevice?.gatt?.connected && this.bleChar);
        }

        if (this.mode === 'usb') {
            return Boolean(this.usbDevice?.opened && this.usbEndpointOut != null);
        }

        return false;
    }

    async connectBle(device = null) {
        if (!navigator.bluetooth) {
            throw new Error('Web Bluetooth is unavailable. Use Google Chrome or Microsoft Edge over HTTPS or localhost.');
        }

        await this.disconnect();
        this.onLog('Requesting Bluetooth thermal printer...');

        const target = device || (await navigator.bluetooth.requestDevice({
            acceptAllDevices: true,
            optionalServices: BLE_OPTIONAL_SERVICES,
        }));

        target.addEventListener('gattserverdisconnected', this._handleBleDisconnected);
        const server = await target.gatt.connect();
        await sleep(250);

        let services = [];

        try {
            services = await server.getPrimaryServices();
        } catch {
            for (const uuid of BLE_OPTIONAL_SERVICES) {
                try {
                    services.push(await server.getPrimaryService(uuid));
                } catch {
                    // Service not present on this unit.
                }
            }
        }

        const sortedServices = [...services].sort((a, b) => {
            const aKnown = BLE_OPTIONAL_SERVICES.includes(a.uuid) ? 0 : 1;
            const bKnown = BLE_OPTIONAL_SERVICES.includes(b.uuid) ? 0 : 1;

            return aKnown - bKnown;
        });

        let foundService = null;
        let foundChar = null;

        for (const service of sortedServices) {
            if (IGNORED_GENERIC_SERVICES.has(service.uuid)) {
                continue;
            }

            const chars = await service.getCharacteristics();
            const candidate =
                chars.find((c) => c.properties.writeWithoutResponse) ||
                chars.find((c) => c.properties.write);

            if (candidate) {
                foundService = service;
                foundChar = candidate;
                break;
            }
        }

        if (!foundChar) {
            target.gatt.disconnect();
            throw new Error('No writable Bluetooth characteristic found on this printer.');
        }

        this.mode = 'ble';
        this.bleDevice = target;
        this.bleChar = foundChar;
        const writeMode = foundChar.properties.writeWithoutResponse ? 'writeWithoutResponse' : 'write';

        this.info = {
            transport: 'Bluetooth',
            name: target.name || 'Bluetooth thermal printer',
            manufacturer: '',
            id: target.id || 'BLE',
            endpoint: `${foundChar.uuid.slice(0, 8)} (${writeMode})`,
            serviceUuid: foundService.uuid,
            characteristicUuid: foundChar.uuid,
        };

        this.onLog(`Connected via Bluetooth: ${this.info.name}`, 'ok');
        this.onStatusChange(true, this.info);

        return this.info;
    }

    async connectUsb(device = null) {
        if (!navigator.usb) {
            throw new Error('WebUSB is unavailable. Use Google Chrome or Microsoft Edge over HTTPS or localhost.');
        }

        await this.disconnect();
        this.onLog('Requesting USB thermal printer...');

        const target = device || (await navigator.usb.requestDevice({ filters: [] }));
        await target.open();

        if (target.configuration === null) {
            await target.selectConfiguration(1);
        }

        let selectedInterface = null;
        let selectedAltSetting = 0;
        let selectedEndpoint = null;

        for (const iface of target.configuration.interfaces) {
            const alternates = iface.alternates || [iface.alternate];

            for (const alt of alternates) {
                if (!alt) {
                    continue;
                }

                const outEp = alt.endpoints.find((ep) => ep.direction === 'out' && ep.type === 'bulk');

                if (!outEp) {
                    continue;
                }

                if (alt.interfaceClass === 0x07) {
                    selectedInterface = iface;
                    selectedAltSetting = alt.alternateSetting;
                    selectedEndpoint = outEp;
                    break;
                }

                if (!selectedInterface) {
                    selectedInterface = iface;
                    selectedAltSetting = alt.alternateSetting;
                    selectedEndpoint = outEp;
                }
            }

            if (selectedInterface && selectedInterface.alternate?.interfaceClass === 0x07) {
                break;
            }
        }

        if (!selectedInterface || !selectedEndpoint) {
            await target.close();
            throw new Error('No USB bulk OUT endpoint found. If printing fails, install the printer driver for Windows instead.');
        }

        await target.claimInterface(selectedInterface.interfaceNumber);

        if (selectedAltSetting !== selectedInterface.alternate?.alternateSetting) {
            await target.selectAlternateInterface(selectedInterface.interfaceNumber, selectedAltSetting);
        }

        this.mode = 'usb';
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

    async sendPackets(packets, settings = {}, onProgress = null) {
        if (!this.isConnected()) {
            throw new Error('Printer is not connected. Connect it with USB or Bluetooth first.');
        }

        if (this.mode === 'usb') {
            const totalBytes = packets.reduce((sum, packet) => sum + packet.length, 0);
            let writtenTotal = 0;

            for (let i = 0; i < packets.length; i++) {
                const packet = packets[i];

                for (let offset = 0; offset < packet.length; offset += USB_CHUNK_SIZE) {
                    const chunk = packet.subarray(offset, offset + USB_CHUNK_SIZE);
                    const result = await this.usbDevice.transferOut(this.usbEndpointOut, chunk);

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

            return;
        }

        const joined = concatBytes(packets);
        await this.sendBytes(joined, settings, onProgress);
    }

    async sendBytes(bytes, settings = {}, onProgress = null) {
        if (!this.isConnected()) {
            throw new Error('Printer is not connected. Connect it with USB or Bluetooth first.');
        }

        if (this.mode === 'usb') {
            await this.sendPackets([bytes], settings, onProgress);

            return;
        }

        const chunkSize = Math.min(240, Math.max(40, Number(settings.bleChunkSize ?? BLE_CHUNK_SIZE)));
        const chunkDelay = Math.min(50, Math.max(2, Number(settings.bleChunkDelay ?? BLE_CHUNK_DELAY)));
        const useNoResponse = Boolean(this.bleChar.properties.writeWithoutResponse);

        for (let offset = 0; offset < bytes.length; offset += chunkSize) {
            const chunk = bytes.slice(offset, offset + chunkSize);

            if (useNoResponse) {
                await this.bleChar.writeValueWithoutResponse(chunk);
            } else {
                await this.bleChar.writeValueWithResponse(chunk);
            }

            if (onProgress) {
                onProgress(Math.min(100, Math.round(((offset + chunk.length) / bytes.length) * 100)));
            }

            if (offset + chunkSize < bytes.length) {
                await sleep(chunkDelay);
            }
        }

        this.onLog(`Sent ${bytes.length} bytes over Bluetooth.`, 'ok');
    }

    async disconnect() {
        if (this.bleDevice) {
            this.bleDevice.removeEventListener('gattserverdisconnected', this._handleBleDisconnected);

            if (this.bleDevice.gatt?.connected) {
                this.bleDevice.gatt.disconnect();
            }
        }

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

        this.mode = null;
        this.bleDevice = null;
        this.bleChar = null;
        this.usbDevice = null;
        this.usbInterfaceNumber = null;
        this.usbEndpointOut = null;
        this.info = null;
        this.onStatusChange(false, null);
    }

    _handleBleDisconnected() {
        this.onLog('Bluetooth printer disconnected.', 'err');
        this.mode = null;
        this.bleChar = null;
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

            return raw ? JSON.parse(raw) : null;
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
            savedTransport: this.saved?.transport || '',
            bluetoothSupported: Boolean(navigator.bluetooth),
            usbSupported: Boolean(navigator.usb),
            bluetoothSilentReconnect: Boolean(navigator.bluetooth?.getDevices),
        };
    }

    emit() {
        window.dispatchEvent(new CustomEvent('labpos-thermal', { detail: this.status() }));
    }

    isConnected() {
        return this.client.isConnected();
    }

    canReconnect() {
        return Boolean(this.saved && this.saved.transport === 'USB' && navigator.usb);
    }

    async connect(kind) {
        const info = kind === 'usb' ? await this.client.connectUsb() : await this.client.connectBle();

        this.remember(info);
        this.emit();

        return info;
    }

    /**
     * WebUSB keeps per-origin permission, so a previously approved printer can
     * be reopened without a picker. Web Bluetooth has no silent reconnect.
     */
    async tryReconnect() {
        if (this.client.isConnected()) {
            return this.status();
        }

        if (!this.canReconnect()) {
            return null;
        }

        if (!this._reconnectPromise) {
            this._reconnectPromise = this.reconnectUsb().finally(() => {
                this._reconnectPromise = null;
            });
        }

        return this._reconnectPromise;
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

    /**
     * Reconnect the remembered printer without a picker.
     * USB permissions persist. Web Bluetooth's getDevices() is available in
     * some Chrome versions; when it is not, the operator pairs once per page.
     */
    async autoConnect() {
        if (this.client.isConnected()) {
            return true;
        }

        if (!this.saved) {
            return false;
        }

        if (this.saved.transport === 'USB') {
            await this.tryReconnect();

            return this.client.isConnected();
        }

        if (this.saved.transport === 'Bluetooth' && navigator.bluetooth?.getDevices) {
            if (!this._bleReconnectPromise) {
                this._bleReconnectPromise = this.reconnectBle().finally(() => {
                    this._bleReconnectPromise = null;
                });
            }

            await this._bleReconnectPromise;

            return this.client.isConnected();
        }

        return false;
    }

    async reconnectBle() {
        try {
            const devices = await navigator.bluetooth.getDevices();
            const match = devices.find((device) => {
                if (this.saved.id && device.id) {
                    return device.id === this.saved.id;
                }

                return Boolean(this.saved.name && device.name === this.saved.name);
            });

            if (!match) {
                return null;
            }

            const info = await this.client.connectBle(match);
            this.remember(info);
            this.emit();

            return this.status();
        } catch (error) {
            console.debug('[thermal] Bluetooth reconnect failed', error);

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

        await this.client.sendBytes(bytes, { bleChunkSize: BLE_CHUNK_SIZE, bleChunkDelay: BLE_CHUNK_DELAY });

        return bytes.length;
    }

    /**
     * Encode a rendered receipt canvas as ESC/POS raster commands and stream
     * it to the connected printer.
     */
    async printCanvas(canvas, settings = {}) {
        if (!this.client.isConnected()) {
            throw new Error('Printer is not connected. Open Configuration → Thermal Printer and connect it once.');
        }

        const packets = buildEscPosRasterPacketList(canvas, {
            protocol: settings.protocol || 'escpos-80',
            widthDots: settings.widthDots,
            feedLines: settings.feedLines ?? 4,
            autoCut: settings.autoCut !== false,
            trimSpace: true,
        });

        await this.client.sendPackets(packets, {
            bleChunkSize: BLE_CHUNK_SIZE,
            bleChunkDelay: BLE_CHUNK_DELAY,
        });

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
            throw new Error('Connect a thermal printer first.');
        }

        return this.printUrl(url);
    }

    errorMessage(error) {
        const name = error?.name || '';

        if (name === 'NotFoundError') {
            return 'Printer selection was cancelled.';
        }

        if (name === 'SecurityError') {
            return 'Bluetooth and USB printing need Chrome or Edge on HTTPS or localhost.';
        }

        if (name === 'NetworkError') {
            return 'The printer could not be reached. Check that it is switched on and still paired.';
        }

        return error?.message || 'Thermal printing failed.';
    }
}

export const thermalPrinter = new ThermalPrinterManager();

if (typeof window !== 'undefined') {
    window.LabPosThermal = thermalPrinter;
}
