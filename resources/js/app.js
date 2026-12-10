import './echo';
import { initDashboard } from './dashboard';


// 4. Reverb Private Channel Subscription
if (window.Echo) {
    window.Echo.private('gas-monitoring')
        .subscribed(() => {
            console.log('Successfully subscribed to gas-monitoring channel');
        })

        // Sensor readings
        .listen('.sensor.reading.received', (event) => {
            console.log('Broadcast received via Reverb:', event);

            if (typeof window.updateDashboardFromReading === 'function') {
                window.updateDashboardFromReading(event.reading);
            }

            if (typeof window.appendLiveSensorReading === 'function') {
                window.appendLiveSensorReading(event.reading);
            }
        })

        // ML predictions
        .listen('.prediction.received', (event) => {
            console.log('[ML PREDICTION RECEIVED]', event.prediction);

            window.dispatchEvent(
                new CustomEvent('prediction-received', {
                    detail: event.prediction
                })
            );
        })

        .error((error) => {
            console.error('Private channel subscription failed:', error);
        });
}

// 1. Initial Load & Lucide Icons
document.addEventListener('DOMContentLoaded', () => {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});

// 2. Combined Livewire Navigation Hook
document.addEventListener('livewire:navigated', () => {
    // Re-initialize Lucide icons on page swap
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Check which page was navigated to
    const page = document.querySelector('[data-page]')?.dataset.page;
    if (page === 'dashboard') {
        initDashboard();
    }
});

// 3. Livewire Component Morph Hook for Dynamic DOM Updates
document.addEventListener('livewire:initialized', () => {
    Livewire.hook('morph.updated', ({ el, component }) => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
});



document.addEventListener('livewire:initialized', () => {
    // Re-run Lucide icons after any component update, render, or morph
    Livewire.hook('morph.removed', ({ el, component }) => {
        // Optional cleanup if needed
    });

    Livewire.hook('commit', ({ component, succeed, fail, respond }) => {
        succeed(({ snapshot, effect }) => {
            queueMicrotask(() => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        });
    });
});


window.addEventListener('prediction-received', (event) => {
    const prediction = event.detail;

    // Ignore predictions from devices other than the selected device
    if (Number(prediction.device_id) !== Number(window.selectedDeviceId)) {
        return;
    }

    

    const card = document.getElementById('ml-prediction-card');

    // Dashboard card may not exist on other pages
    if (!card) return;

    document.getElementById('ml-device-uid').textContent =
        prediction.device_uid ?? 'Unknown device';

    const predictionElement = document.getElementById('ml-prediction');

    predictionElement.textContent = prediction.prediction ?? 'Unknown';

    // Update severity styling
    predictionElement.className = 'ml-status';

    const severity = String(prediction.prediction ?? '').toLowerCase();

    if (severity === 'critical') {
        predictionElement.classList.add('critical');
    } else if (severity === 'moderate') {
        predictionElement.classList.add('moderate');
    } else if (severity === 'normal') {
        predictionElement.classList.add('normal');
    }

    document.getElementById('ml-confidence').textContent =
        `${prediction.confidence ?? '--'}%`;

    document.getElementById('ml-gas-value').textContent =
        prediction.gas_value ?? '--';

    document.getElementById('ml-temperature').textContent =
        `${prediction.temperature ?? '--'} °C`;

    document.getElementById('ml-humidity').textContent =
        `${prediction.humidity ?? '--'}%`;

    const recordedAt = prediction.recorded_at
        ? new Date(prediction.recorded_at).toLocaleString()
        : 'Time unavailable';

    document.getElementById('ml-recorded-at').textContent =
        `Last prediction: ${recordedAt}`;
});

// reset ml card on device change
window.resetMlPredictionCard = function () {
    const elements = {
        device: document.getElementById('ml-device-uid'),
        prediction: document.getElementById('ml-prediction'),
        confidence: document.getElementById('ml-confidence'),
        gas: document.getElementById('ml-gas-value'),
        temperature: document.getElementById('ml-temperature'),
        humidity: document.getElementById('ml-humidity'),
        recordedAt: document.getElementById('ml-recorded-at')
    };

    if (elements.device) elements.device.textContent = 'Waiting for data';

    if (elements.prediction) {
        elements.prediction.textContent = 'Waiting...';
        elements.prediction.className = 'ml-status';
    }

    if (elements.confidence) elements.confidence.textContent = '--%';
    if (elements.gas) elements.gas.textContent = '--';
    if (elements.temperature) elements.temperature.textContent = '-- °C';
    if (elements.humidity) elements.humidity.textContent = '--%';

    if (elements.recordedAt) {
        elements.recordedAt.textContent = 'Waiting for first prediction';
    }
};