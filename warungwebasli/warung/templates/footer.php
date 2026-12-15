</div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="<?= BASE_URL ?>assets/js/main.js"></script>
    <!-- Global PWA App Shell & Pembersihan IndexedDB Purwarupa -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    const regs = await navigator.serviceWorker.getRegistrations();
                    for (const reg of regs) {
                        if (reg.active && reg.active.scriptURL.includes('/modules/penjualan/sw.js')) {
                            await reg.unregister();
                        }
                    }
                    await navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' });
                } catch (error) {
                    console.warn('Service Worker setup skipped:', error);
                }
            });
        }

        if (window.indexedDB && typeof indexedDB.deleteDatabase === 'function') {
            try { indexedDB.deleteDatabase('kasir-offline-db'); } catch (e) {}
        }
    </script>
</body>
</html>