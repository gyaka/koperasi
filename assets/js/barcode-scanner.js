// Barcode Scanner using QuaggaJS
class BarcodeScanner {
    constructor() {
        this.isScanning = false;
        this.onBarcodeDetected = null;
        this.videoElement = null;
        this.scannerContainer = null;
    }

    // Initialize scanner
    init(videoElement, scannerContainer, onBarcodeDetected) {
        this.videoElement = videoElement;
        this.scannerContainer = scannerContainer;
        this.onBarcodeDetected = onBarcodeDetected;
    }

    // Start scanning
    start() {
        if (this.isScanning) return;

        // Check if QuaggaJS is loaded
        if (typeof Quagga === 'undefined') {
            console.error('QuaggaJS not loaded. Loading from CDN...');
            this.loadQuaggaJS().then(() => {
                this.startScanning();
            });
        } else {
            this.startScanning();
        }
    }

    // Load QuaggaJS from CDN
    loadQuaggaJS() {
        return new Promise((resolve, reject) => {
            if (typeof Quagga !== 'undefined') {
                resolve();
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    // Start the actual scanning
    startScanning() {
        this.isScanning = true;

        Quagga.init({
            inputStream: {
                name: "Live",
                type: "LiveStream",
                target: this.videoElement,
                constraints: {
                    width: { min: 640 },
                    height: { min: 480 },
                    facingMode: "environment"
                },
            },
            locator: {
                patchSize: "medium",
                halfSample: true
            },
            numOfWorkers: 2,
            frequency: 10,
            decoder: {
                readers: [
                    "code_128_reader",
                    "ean_reader",
                    "ean_8_reader",
                    "code_39_reader",
                    "code_39_vin_reader",
                    "codabar_reader",
                    "upc_reader",
                    "upc_e_reader",
                    "i2of5_reader"
                ]
            },
            locate: true
        }, (err) => {
            if (err) {
                console.error('Quagga initialization failed:', err);
                this.isScanning = false;
                return;
            }

            console.log('Quagga initialized successfully');
            Quagga.start();
        });

        // Handle barcode detection
        Quagga.onDetected((result) => {
            if (this.onBarcodeDetected && result.codeResult.code) {
                this.onBarcodeDetected(result.codeResult.code);
                this.stop();
            }
        });

        // Handle processing
        Quagga.onProcessed((result) => {
            const drawingCanvas = Quagga.canvas.dom.image;
            if (result) {
                if (result.boxes) {
                    this.drawBoundingBoxes(result.boxes, drawingCanvas);
                }
                if (result.codeResult && result.codeResult.code) {
                    this.drawBoundingBoxes([result.codeResult], drawingCanvas);
                }
            }
        });
    }

    // Draw bounding boxes around detected barcodes
    drawBoundingBoxes(boxes, canvas) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        boxes.forEach((box) => {
            if (box !== result.codeResult) {
                ctx.strokeStyle = '#00FF00';
                ctx.lineWidth = 3;
                ctx.strokeRect(box[0][0], box[0][1], box[1][0] - box[0][0], box[1][1] - box[0][1]);
            }
        });
    }

    // Stop scanning
    stop() {
        if (!this.isScanning) return;

        this.isScanning = false;
        if (typeof Quagga !== 'undefined') {
            Quagga.stop();
        }
    }

    // Check if device supports camera
    static isSupported() {
        return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    }

    // Get available cameras
    static async getCameras() {
        if (!this.isSupported()) {
            return [];
        }

        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            return devices.filter(device => device.kind === 'videoinput');
        } catch (error) {
            console.error('Error getting cameras:', error);
            return [];
        }
    }
}

// Enhanced barcode input with autocomplete
class BarcodeInput {
    constructor(inputElement, onBarcodeEntered) {
        this.input = inputElement;
        this.onBarcodeEntered = onBarcodeEntered;
        this.products = [];
        this.suggestions = [];
        this.currentFocus = -1;
        
        this.init();
    }

    init() {
        // Load products for autocomplete
        this.loadProducts();
        
        // Add event listeners
        this.input.addEventListener('keydown', (e) => this.handleKeyDown(e));
        this.input.addEventListener('input', (e) => this.handleInput(e));
        this.input.addEventListener('blur', () => this.hideSuggestions());
        
        // Create suggestions container
        this.createSuggestionsContainer();
    }

    async loadProducts() {
        try {
            const response = await fetch('../api/products.php');
            this.products = await response.json();
        } catch (error) {
            console.error('Error loading products:', error);
        }
    }

    createSuggestionsContainer() {
        this.suggestionsContainer = document.createElement('div');
        this.suggestionsContainer.className = 'barcode-suggestions';
        this.suggestionsContainer.style.cssText = `
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        `;
        
        this.input.parentNode.style.position = 'relative';
        this.input.parentNode.appendChild(this.suggestionsContainer);
    }

    handleKeyDown(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const barcode = this.input.value.trim();
            if (barcode) {
                this.onBarcodeEntered(barcode);
                this.input.value = '';
                this.hideSuggestions();
            }
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            this.navigateSuggestions(1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            this.navigateSuggestions(-1);
        } else if (e.key === 'Escape') {
            this.hideSuggestions();
        }
    }

    handleInput(e) {
        const value = e.target.value.trim();
        if (value.length >= 2) {
            this.showSuggestions(value);
        } else {
            this.hideSuggestions();
        }
    }

    showSuggestions(query) {
        this.suggestions = this.products.filter(product => 
            product.barcode.toLowerCase().includes(query.toLowerCase()) ||
            product.name.toLowerCase().includes(query.toLowerCase())
        ).slice(0, 5);

        this.renderSuggestions();
    }

    renderSuggestions() {
        if (this.suggestions.length === 0) {
            this.hideSuggestions();
            return;
        }

        this.suggestionsContainer.innerHTML = '';
        this.suggestions.forEach((product, index) => {
            const div = document.createElement('div');
            div.className = 'suggestion-item';
            div.style.cssText = `
                padding: 10px;
                cursor: pointer;
                border-bottom: 1px solid #eee;
            `;
            div.innerHTML = `
                <div><strong>${product.barcode}</strong></div>
                <div style="font-size: 0.9em; color: #666;">${product.name}</div>
            `;
            
            div.addEventListener('click', () => {
                this.input.value = product.barcode;
                this.onBarcodeEntered(product.barcode);
                this.hideSuggestions();
            });
            
            div.addEventListener('mouseenter', () => {
                this.currentFocus = index;
                this.updateActiveSuggestion();
            });
            
            this.suggestionsContainer.appendChild(div);
        });
        
        this.suggestionsContainer.style.display = 'block';
        this.currentFocus = -1;
    }

    navigateSuggestions(direction) {
        this.currentFocus += direction;
        
        if (this.currentFocus >= this.suggestions.length) {
            this.currentFocus = 0;
        } else if (this.currentFocus < 0) {
            this.currentFocus = this.suggestions.length - 1;
        }
        
        this.updateActiveSuggestion();
    }

    updateActiveSuggestion() {
        const items = this.suggestionsContainer.querySelectorAll('.suggestion-item');
        items.forEach((item, index) => {
            if (index === this.currentFocus) {
                item.style.backgroundColor = '#f0f0f0';
            } else {
                item.style.backgroundColor = 'white';
            }
        });
    }

    hideSuggestions() {
        this.suggestionsContainer.style.display = 'none';
        this.currentFocus = -1;
    }
}

// Export for use in other files
window.BarcodeScanner = BarcodeScanner;
window.BarcodeInput = BarcodeInput; 