/**
 * Blog code blocks: syntax highlighting with highlight.js (only the languages the posts use)
 * and a copy button on every <pre>. Loaded on demand by app.js when a post has code.
 *
 * Posts are written as raw HTML in the admin editor, usually as plain <pre><code>…</code></pre>
 * with no language class, so highlight.js auto-detects among the registered languages. A
 * class such as "language-php" on the <code> wins when present.
 */
import hljs from 'highlight.js/lib/core';
import php from 'highlight.js/lib/languages/php';
import xml from 'highlight.js/lib/languages/xml';
import javascript from 'highlight.js/lib/languages/javascript';
import bash from 'highlight.js/lib/languages/bash';
import sql from 'highlight.js/lib/languages/sql';
import json from 'highlight.js/lib/languages/json';

hljs.registerLanguage('php', php);
hljs.registerLanguage('xml', xml);
hljs.registerAliases(['html', 'blade'], { languageName: 'xml' });
hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('bash', bash);
hljs.registerAliases(['shell', 'sh'], { languageName: 'bash' });
hljs.registerLanguage('sql', sql);
hljs.registerLanguage('json', json);
hljs.configure({ ignoreUnescapedHTML: true });

function highlight(code) {
    if (code.dataset.highlighted) {
        return;
    }

    hljs.highlightElement(code);
}

function addCopyButton(pre) {
    if (pre.parentElement?.classList.contains('aurora-code')) {
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'aurora-code';
    pre.replaceWith(wrapper);
    wrapper.append(pre);

    if (!navigator.clipboard) {
        return;
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'aurora-code-copy';
    button.textContent = 'copy';
    button.setAttribute('aria-label', 'Copy code');

    let timer;

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(pre.innerText.replace(/\n$/, ''));
            button.textContent = 'copied ✓';
            button.dataset.copied = '';
        } catch {
            button.textContent = 'press ⌘/Ctrl+C';
        }

        clearTimeout(timer);
        timer = setTimeout(() => {
            button.textContent = 'copy';
            delete button.dataset.copied;
        }, 2000);
    });

    wrapper.append(button);
}

export function enhanceCodeBlocks(root = document) {
    root.querySelectorAll('.aurora-prose pre').forEach((pre) => {
        const code = pre.querySelector('code');

        if (code) {
            highlight(code);
        }

        addCopyButton(pre);
    });
}
