(() => {
    const bootstrap = window.SYMC_VISUALIZATION;
    if (!bootstrap || bootstrap.contractVersion !== 1) {
        return;
    }

    document.documentElement.dataset.visualizationMode = bootstrap.mode;
})();
