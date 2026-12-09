// Select status yang minta konfirmasi sebelum submit (cctv-anomalies)
document.addEventListener('alpine:init', () => {
    Alpine.data('confirmSubmit', () => ({
        confirmStatus(message) {
            return window.confirm(message);
        },
    }));
});
