if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            if (import.meta.env.DEV) {
                console.error('Service worker registration failed:', error);
            }
        });
    });
}

// Blog posts: load highlighting and copy buttons only on pages that have code blocks.
function enhanceCode() {
    if (document.querySelector('.aurora-prose pre')) {
        import('./code-blocks.js').then(({ enhanceCodeBlocks }) => enhanceCodeBlocks());
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', enhanceCode);
} else {
    enhanceCode();
}

document.addEventListener('livewire:navigated', enhanceCode);
