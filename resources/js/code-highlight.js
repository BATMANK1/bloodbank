/**
 * Simple syntax colouring for the JSON and XML shown on the Web Services
 * Demo page: <code data-highlight="json|xml">. The text is HTML-escaped
 * first, then known tokens are wrapped in <span class="tok-...">, so nothing
 * from a response can become HTML. Without JavaScript the plain text stays.
 */
const escapeHtml = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

const token = (type, text) => `<span class="tok-${type}">${text}</span>`;

function highlightJson(text) {
    return escapeHtml(text).replace(
        /("(?:\\.|[^"\\])*")(\s*:)?|\b(true|false|null)\b|-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b/g,
        (match, string, colon, literal) => {
            if (string) {
                return colon ? token('key', string) + colon : token('string', string);
            }

            return token(literal ? 'literal' : 'number', match);
        },
    );
}

function highlightXml(text) {
    return escapeHtml(text).replace(
        /(&lt;\?.*?\?&gt;)|(&lt;\/?)([\w:.-]+)((?:\s+[\w:.-]+="[^"]*")*)(\s*\/?&gt;)/g,
        (match, declaration, open, name, attributes, close) => {
            if (declaration) {
                return token('meta', declaration);
            }

            const coloured = attributes.replace(
                /([\w:.-]+)=("[^"]*")/g,
                (pair, attribute, value) => token('attr', attribute) + '=' + token('string', value),
            );

            return token('tag', open + name) + coloured + token('tag', close);
        },
    );
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('code[data-highlight]').forEach((code) => {
        const highlight = code.dataset.highlight === 'xml' ? highlightXml : highlightJson;
        code.innerHTML = highlight(code.textContent);
    });
});
