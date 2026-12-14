import './thermal-printer.js';
import {
    buildEscPosRasterPacketList,
    buildTsplBitmapPackets,
    concatPackets,
    renderReceiptCanvas,
} from './receipt-renderer.js';

window.labposToast = function (payload) {
    window.dispatchEvent(new CustomEvent('labpos-toast', { detail: payload }));
};

/**
 * Shared Alpine behaviour for the browser thermal printer (Web Bluetooth / WebUSB).
 * The server still builds the ESC/POS bytes; this only streams them to the printer.
 */
function thermalPanel(config = {}) {
    return {
        config,
        thermal: {
            connected: false,
            transport: '',
            name: '',
            paired: false,
            bluetoothSupported: Boolean(window.LabPosThermal?.status().bluetoothSupported),
            usbSupported: Boolean(window.LabPosThermal?.status().usbSupported),
        },
        connecting: false,
        printing: false,
        message: '',
        messageType: '',
        ok: false,

        init() {
            this.bindThermalStatus();
            this.autoReconnect();
        },

        destroy() {
            if (this._statusHandler) {
                window.removeEventListener('labpos-thermal', this._statusHandler);
            }
        },

        bindThermalStatus() {
            if (!window.LabPosThermal) {
                return;
            }

            this.thermal = window.LabPosThermal.status();
            this._statusHandler = (event) => {
                this.thermal = event.detail;
            };
            window.addEventListener('labpos-thermal', this._statusHandler);
        },

        autoReconnect() {
            const manager = window.LabPosThermal;

            if (!manager?.status().paired) {
                return;
            }

            manager.autoConnect().then(() => {
                this.thermal = manager.status();
            });
        },

        async connect(kind) {
            if (this.connecting) {
                return;
            }

            this.connecting = true;
            this.ok = false;
            this.message =
                kind === 'usb'
                    ? 'Choose your USB thermal printer in the browser dialog...'
                    : 'Choose your Bluetooth thermal printer in the browser dialog...';
            this.messageType = 'info';

            try {
                await window.LabPosThermal.connect(kind);
                this.thermal = window.LabPosThermal.status();
                this.ok = true;
                this.message = `${this.thermal.name || 'Thermal printer'} connected via ${this.thermal.transport}.`;
                this.messageType = 'success';
            } catch (error) {
                this.message = window.LabPosThermal.errorMessage(error);
                this.messageType = 'error';
            } finally {
                this.connecting = false;
            }
        },

        async disconnectPrinter() {
            await window.LabPosThermal.disconnect();
            this.thermal = window.LabPosThermal.status();
            this.message = 'Thermal printer disconnected.';
            this.messageType = 'info';
        },

        async testPrint(url) {
            if (this.printing) {
                return;
            }

            this.printing = true;
            this.ok = false;
            this.message = 'Sending a test receipt to the thermal printer...';
            this.messageType = 'info';

            try {
                await window.LabPosThermal.testPrint(url);
                this.ok = true;
                this.message = 'Test receipt sent. Check the printer.';
                this.messageType = 'success';
            } catch (error) {
                this.message = window.LabPosThermal.errorMessage(error);
                this.messageType = 'error';
            } finally {
                this.printing = false;
            }
        },
    };
}

/**
 * Alpine component for pages that print a bill: render the receipt layout on a
 * canvas, then stream ESC/POS raster bytes to the browser printer or POST them
 * to the configured Windows / network / label printer.
 */
function thermalPrintPanel(config) {
    const panel = thermalPanel(config);

    panel.init = function () {
        this.bindThermalStatus();
        this.autoReconnect();

        if (this.config.autoPrint) {
            setTimeout(() => this.printNow(), 600);
        }
    };

    panel.fetchReceipt = async function () {
        const response = await fetch(this.config.dataUrl, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(
                response.status === 403
                    ? 'You are not allowed to print this receipt.'
                    : 'Could not load the receipt data from the server.'
            );
        }

        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error('Your session expired. Refresh the page, sign in and try again.');
        }

        return response.json();
    };

    panel.printNow = async function () {
        if (this.printing) {
            return;
        }

        this.printing = true;
        this.message = '';
        this.messageType = '';
        this.ok = false;

        try {
            const data = await this.fetchReceipt();
            const paperWidth = Number(data.paper_width) || 80;
            const target = data.bill_target || 'thermal';
            const labelWidthDots = Math.round((Number(data.label_width_mm) || 100) * 8);
            const widthDots = target === 'label' ? labelWidthDots : (paperWidth >= 80 ? 576 : 384);
            const protocol = paperWidth >= 80 ? 'escpos-80' : 'escpos-58';
            const canvas = await renderReceiptCanvas(data, { widthDots });

            if (target === 'label') {
                this.message = 'Sending the receipt to the label printer...';
                this.messageType = 'info';

                const packets = buildTsplBitmapPackets(canvas, {
                    widthMm: Number(data.label_width_mm) || 100,
                    media: data.label_media || 'continuous',
                    density: 8,
                    speed: 4,
                });

                await this.serverRaster(concatPackets(packets), 'tspl');
                this.logThermal('label');
                this.ok = true;
                this.message = 'Receipt printed on the label printer.';
                this.messageType = 'success';

                return;
            }

            if (data.connection_type === 'browser') {
                const manager = window.LabPosThermal;

                if (!manager.isConnected()) {
                    await manager.autoConnect();
                }

                if (!manager.isConnected() && !this.config.autoPrint && manager.status().savedTransport === 'Bluetooth') {
                    // Chrome cannot silently reopen Bluetooth after a full reload;
                    // ask once, in the same click that started printing.
                    try {
                        await manager.connect('ble');
                    } catch (error) {
                        console.debug('[thermal] Bluetooth prompt failed', error);
                    }
                }

                if (!manager.isConnected()) {
                    this.message =
                        'No browser printer is connected. Pair the thermal printer once in Configuration → Thermal Printer, then print again.';
                    this.messageType = 'error';

                    return;
                }

                this.message = `Sending receipt to ${this.thermal.name || 'the thermal printer'}...`;
                this.messageType = 'info';

                await manager.printCanvas(canvas, {
                    protocol,
                    widthDots,
                    feedLines: 4,
                });

                this.logThermal(manager.status().transport);
                this.ok = true;
                this.message = 'Receipt printed on the thermal printer.';
                this.messageType = 'success';

                return;
            }

            this.message = 'Sending the receipt to the configured printer...';
            this.messageType = 'info';

            const packets = buildEscPosRasterPacketList(canvas, {
                protocol,
                widthDots,
                feedLines: 4,
            });

            await this.serverRaster(concatPackets(packets), 'escpos');
            this.logThermal(data.connection_type);
            this.ok = true;
            this.message = 'Receipt printed.';
            this.messageType = 'success';
        } catch (error) {
            this.message = window.LabPosThermal.errorMessage(error);
            this.messageType = 'error';
        } finally {
            this.printing = false;
        }
    };

    panel.serverRaster = async function (bytes, protocol) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const response = await fetch(this.config.rasterUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/octet-stream',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'X-Print-Protocol': protocol,
            },
            body: bytes,
        });

        let data = null;

        try {
            data = await response.json();
        } catch {
            // Non-JSON error response.
        }

        if (!response.ok || !data?.ok) {
            throw new Error(data?.message || 'The server could not print the receipt.');
        }

        return data;
    };

    panel.logThermal = function (transport) {
        if (!this.config.logUrl) {
            return;
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';

        fetch(this.config.logUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ transport: transport || window.LabPosThermal.status().transport }),
        }).catch(() => {});
    };

    panel.openBrowser = function () {
        const win = window.open(this.config.browserUrl, '_blank', 'noopener');

        if (!win) {
            this.message = 'The browser blocked the print window. Click "Browser print" instead.';
            this.messageType = 'error';
        }
    };

    return panel;
}

window.thermalPanel = thermalPanel;

window.thermalPrintPanel = thermalPrintPanel;

window.receiptPanel = function (config) {
    const panel = thermalPrintPanel(config);
    const baseInit = panel.init;

    panel.init = function () {
        baseInit.call(this);

        this.$nextTick(() => {
            const input = document.querySelector('[data-patient-name]');

            if (input) {
                input.focus();
            }
        });
    };

    return panel;
};

document.addEventListener('keydown', function (event) {
    if (event.key === 'F2') {
        event.preventDefault();
        const input = document.querySelector('[data-patient-name]');
        if (input) {
            input.focus();
            input.select();
        }
    }

    if (event.key === 'F4') {
        event.preventDefault();
        const input = document.querySelector('[data-test-search]');
        if (input) {
            input.focus();
            input.select();
        }
    }
});
