// Bump the ?v= tokens when thermal-printer.js or receipt-renderer.js change,
// otherwise browsers serve the cached ES modules.
import './thermal-printer.js?v=2';
import { renderReceiptCanvas } from './receipt-renderer.js?v=2';

window.labposToast = function (payload) {
    window.dispatchEvent(new CustomEvent('labpos-toast', { detail: payload }));
};

/**
 * Shared Alpine behaviour for the USB thermal printer (WebUSB).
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
                return Promise.resolve(false);
            }

            return manager.autoConnect().then(() => {
                this.thermal = manager.status();

                return this.thermal.connected;
            }).catch(() => false);
        },

        async connectUsb() {
            if (this.connecting) {
                return;
            }

            this.connecting = true;
            this.ok = false;
            this.message = 'Choose your USB thermal printer in the browser dialog...';
            this.messageType = 'info';

            try {
                await window.LabPosThermal.connectUsb();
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

        async diagnosticPrint() {
            if (this.printing) {
                return;
            }

            this.printing = true;
            this.ok = false;
            this.message = 'Sending the 4-mode diagnostic slip to the thermal printer...';
            this.messageType = 'info';

            try {
                await window.LabPosThermal.printDiagnosticSuite();
                this.ok = true;
                this.message = 'Diagnostic slip sent. Check which sections printed (1 text, 2 GS v 512, 3 GS v Zywell, 4 ESC*).';
                this.messageType = 'success';
            } catch (error) {
                this.message = window.LabPosThermal.errorMessage(error);
                this.messageType = 'error';
            } finally {
                this.printing = false;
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
 * canvas, then stream ESC/POS raster bytes to the USB thermal printer.
 */
function thermalPrintPanel(config) {
    const panel = thermalPanel(config);

    panel.init = function () {
        this.bindThermalStatus();
        this.autoReconnect();

        // A newly generated bill prints automatically (see Billing\Form::save).
        // Run once per panel: Livewire morphing can re-run init(), and the
        // guard + printing flag together prevent a duplicate receipt. The
        // delay only lets Alpine bind the message area; printNow itself
        // awaits the USB reconnect instead of racing a fixed timer.
        if (this.config.autoPrint && !this._autoPrintStarted) {
            this._autoPrintStarted = true;
            this._autoPrintTimer = setTimeout(() => this.printNow(true, true), 300);
        }
    };

    panel.destroy = function () {
        if (this._autoPrintTimer) {
            clearTimeout(this._autoPrintTimer);
            this._autoPrintTimer = null;
        }

        if (this._statusHandler) {
            window.removeEventListener('labpos-thermal', this._statusHandler);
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

    panel.askPrint = async function () {
        const label = this.config.label ? `bill ${this.config.label}` : 'this bill';

        if (!window.confirm(`Print ${label} on the thermal (USB) printer?`)) {
            this.message = 'Print cancelled.';
            this.messageType = 'info';
            this.ok = false;

            return;
        }

        return this.printNow(true);
    };

    panel.printNow = async function (allowPicker = false, fromAutoPrint = false) {
        if (this.printing) {
            return;
        }

        this.printing = true;
        this.message = '';
        this.messageType = '';
        this.ok = false;

        try {
            // Every bill print button goes to the USB thermal printer.
            // Connect first, while the click's user activation is still fresh
            // for the USB picker; fetching/rendering afterwards is fine.
            const manager = window.LabPosThermal;

            if (!manager) {
                this.message = 'The thermal printer module failed to load. Hard-refresh the page (Ctrl+F5) and try Print receipt again.';
                this.messageType = 'error';

                return;
            }

            if (!manager.isConnected()) {
                await manager.autoConnect();
            }

            // Automatic prints open the picker only when this browser has
            // never paired a printer; a paired-but-off printer gets a clear
            // error instead of a picker dialog on every bill. Manual clicks
            // may always open the picker.
            const mayOpenPicker = allowPicker && (!fromAutoPrint || !manager.status().paired);

            if (!manager.isConnected() && mayOpenPicker) {
                this.message = 'Choose your USB thermal printer in the browser dialog...';
                this.messageType = 'info';

                try {
                    await manager.connectUsb();
                    this.thermal = manager.status();
                } catch (error) {
                    console.debug('[thermal] USB picker failed', error);
                }
            }

            if (!manager.isConnected()) {
                this.message =
                    'No USB printer is connected. Switch it on, plug in the USB cable, then click Print receipt again.';
                this.messageType = 'error';

                return;
            }

            const data = await this.fetchReceipt();
            const paperWidth = Number(data.paper_width) || 80;
            // Full native head resolution: the diagnostic slip proved this
            // printer accepts 576-dot GS v 0 strips, so print at 576 dots
            // (203 DPI) instead of downscaling to 512 — larger, darker text.
            const canvasWidthDots = paperWidth >= 80 ? 576 : 384;
            const widthDots = paperWidth >= 80 ? 576 : 384;
            const protocol = paperWidth >= 80 ? 'escpos-80' : 'escpos-58';
            const canvas = await renderReceiptCanvas(data, { widthDots: canvasWidthDots });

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
        } catch (error) {
            this.message = window.LabPosThermal?.errorMessage(error) || error?.message || 'Thermal printing failed.';
            this.messageType = 'error';
        } finally {
            this.printing = false;
        }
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

/**
 * Dark/light theme toggle.
 *
 * The initial `.dark` class is set by a tiny inline script in <head>
 * (before reveal) from `localStorage`, falling back to the OS preference,
 * so there is no flash of the wrong theme. Switching plays a circular
 * reveal that starts at the toggle button (top-right) and expands to
 * every corner of the viewport: via the View Transitions API where
 * available, with a manual expanding-circle overlay as fallback.
 */
const labposTheme = (() => {
    const storageKey = 'labpos-theme';
    const root = document.documentElement;
    let animating = false;

    function syncToggles() {
        const dark = root.classList.contains('dark');
        const label = dark ? 'Switch to light mode' : 'Switch to dark mode';

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-checked', String(dark));
            button.setAttribute('aria-label', label);
            button.title = label;
        });
    }

    function setTheme(dark) {
        root.classList.toggle('dark', dark);

        try {
            localStorage.setItem(storageKey, dark ? 'dark' : 'light');
        } catch {
            // Storage may be unavailable (private mode); theme still applies.
        }

        syncToggles();
    }

    function savedTheme() {
        try {
            return localStorage.getItem(storageKey);
        } catch {
            return null;
        }
    }

    // Fallback for browsers without the View Transitions API: a flat
    // circle in the target wallpaper colour expands from the toggle;
    // the theme swaps underneath at the midpoint, then it fades away.
    function revealWithOverlay(x, y, endRadius, nextDark) {
        const overlay = document.createElement('div');
        overlay.style.cssText = [
            'position:fixed',
            `left:${x}px`,
            `top:${y}px`,
            `width:${endRadius * 2}px`,
            `height:${endRadius * 2}px`,
            'border-radius:9999px',
            'z-index:2147483647',
            'pointer-events:none',
            `background:${nextDark ? '#17171f' : '#e9e9f0'}`,
            'transform:translate(-50%,-50%) scale(0)',
            'transition:transform 0.6s cubic-bezier(0.22,1,0.36,1)',
        ].join(';');

        document.body.appendChild(overlay);
        requestAnimationFrame(() => {
            overlay.style.transform = 'translate(-50%,-50%) scale(1)';
        });
        setTimeout(() => setTheme(nextDark), 280);
        setTimeout(() => {
            overlay.remove();
            animating = false;
        }, 700);
    }

    function toggleFrom(button) {
        if (animating) {
            return;
        }

        const nextDark = !root.classList.contains('dark');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduceMotion) {
            setTheme(nextDark);
            return;
        }

        // Origin: centre of the toggle (top-right), so the new theme
        // appears to spread from the right side to every corner.
        const rect = button.getBoundingClientRect();
        const x = rect.left + rect.width / 2;
        const y = rect.top + rect.height / 2;
        const endRadius =
            Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y)) + 8;

        if (typeof document.startViewTransition === 'function') {
            animating = true;

            let transition;

            try {
                transition = document.startViewTransition(() => setTheme(nextDark));
            } catch {
                animating = false;
                revealWithOverlay(x, y, endRadius, nextDark);
                return;
            }

            transition.ready
                .then(() => {
                    root.animate(
                        {
                            clipPath: [
                                `circle(0px at ${x}px ${y}px)`,
                                `circle(${endRadius}px at ${x}px ${y}px)`,
                            ],
                        },
                        {
                            duration: 650,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            pseudoElement: '::view-transition-new(root)',
                        },
                    );
                })
                .catch(() => {});

            transition.finished
                .catch(() => {})
                .finally(() => {
                    animating = false;
                });

            return;
        }

        animating = true;
        revealWithOverlay(x, y, endRadius, nextDark);
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-theme-toggle]');

        if (button) {
            toggleFrom(button);
        }
    });

    // Keep other tabs in sync, and follow the OS theme while the user
    // has not made an explicit choice yet.
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey && (event.newValue === 'dark' || event.newValue === 'light')) {
            root.classList.toggle('dark', event.newValue === 'dark');
            syncToggles();
        }
    });

    const colorScheme = window.matchMedia('(prefers-color-scheme: dark)');

    if (typeof colorScheme.addEventListener === 'function') {
        colorScheme.addEventListener('change', (event) => {
            if (!savedTheme()) {
                root.classList.toggle('dark', event.matches);
                syncToggles();
            }
        });
    }

    syncToggles();

    return { toggleFrom, setTheme, syncToggles };
})();

window.labposTheme = labposTheme;
