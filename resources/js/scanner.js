// Camera barcode scanner for the pre-printed seal tags.
// Uses the native BarcodeDetector where available (Android Chrome) and the zxing-wasm
// ponyfill elsewhere (iPhone Safari), with the .wasm served from our own build.
import wasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

// Seal tags are 1D linear barcodes. Once we know the exact symbology this list can be narrowed.
const FORMATS = ['code_128', 'code_39', 'code_93', 'itf', 'codabar', 'ean_13', 'ean_8', 'upc_a'];

let detectorPromise;

async function getDetector() {
    detectorPromise ??= (async () => {
        if ('BarcodeDetector' in window) {
            const supported = await window.BarcodeDetector.getSupportedFormats();
            const formats = FORMATS.filter((f) => supported.includes(f));
            if (formats.length) return new window.BarcodeDetector({ formats });
        }
        const { BarcodeDetector, prepareZXingModule } = await import('barcode-detector/ponyfill');
        prepareZXingModule({
            overrides: { locateFile: (path, prefix) => (path.endsWith('.wasm') ? wasmUrl : prefix + path) },
        });
        return new BarcodeDetector({ formats: FORMATS });
    })();
    return detectorPromise;
}

export default function scanner() {
    return {
        open: false,
        error: null,
        torch: false,
        torchAvailable: false,
        stream: null,
        busy: false,

        async start() {
            this.open = true;
            this.error = null;
            try {
                const [detector, stream] = await Promise.all([
                    getDetector(),
                    navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    }),
                ]);
                if (!this.open) return stream.getTracks().forEach((t) => t.stop());

                this.stream = stream;
                // Make sure the overlay is actually displayed before attaching the stream:
                // iOS Safari won't paint a video that started playing while display:none.
                await this.$nextTick();
                await new Promise((r) => requestAnimationFrame(r));

                const video = this.$refs.video;
                // iOS needs these set as attributes/properties before srcObject, not just in markup.
                video.setAttribute('autoplay', '');
                video.setAttribute('playsinline', '');
                video.setAttribute('webkit-playsinline', '');
                video.muted = true;
                video.srcObject = stream;
                await new Promise((r) => (video.readyState >= 1 ? r() : video.addEventListener('loadedmetadata', r, { once: true })));
                await video.play();

                const track = stream.getVideoTracks()[0];
                const caps = track.getCapabilities?.() ?? {};
                this.torchAvailable = !!caps.torch;
                if (caps.focusMode?.includes('continuous')) {
                    track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
                }

                this.loop(detector, video);
            } catch (e) {
                console.error('[scanner]', e);
                this.error =
                    e?.name === 'NotAllowedError'
                        ? 'Camera permission was denied. Allow camera access for this site in your browser settings.'
                        : 'Could not start the camera. Type the tag number instead.';
            }
        },

        loop(detector, video) {
            const tick = async () => {
                if (!this.stream) return;
                if (!this.busy && video.readyState >= 2) {
                    this.busy = true;
                    try {
                        const codes = await detector.detect(video);
                        const hit = codes.find((c) => c.rawValue?.trim());
                        if (hit) return this.found(hit);
                    } catch (e) {
                        console.warn('[scanner] detect failed', e);
                    } finally {
                        this.busy = false;
                    }
                }
                setTimeout(tick, 120);
            };
            tick();
        },

        found(hit) {
            const code = hit.rawValue.trim();
            console.info(`[scanner] read ${code} as ${hit.format}`);
            navigator.vibrate?.(80);
            this.stop();
            this.$dispatch('tag-scanned', { tag: code, format: hit.format });
        },

        async toggleTorch() {
            const track = this.stream?.getVideoTracks()[0];
            if (!track) return;
            this.torch = !this.torch;
            await track.applyConstraints({ advanced: [{ torch: this.torch }] }).catch(() => (this.torch = false));
        },

        stop() {
            this.stream?.getTracks().forEach((t) => t.stop());
            this.stream = null;
            this.open = false;
            this.torch = false;
        },

        destroy() {
            this.stop();
        },
    };
}
