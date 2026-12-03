/**
 * Markup in a comparable form: comments and whitespace-only text dropped, attributes and class
 * names sorted, text trimmed, one element per line indented by depth. For tests that compare
 * the markup two renderers produce (the entity card's golden markup), not for asserting a
 * single detail.
 *
 * @param {string} html
 * @returns {string}
 */
export const normalizeMarkup = (html) => {
    const template = document.createElement('template');
    template.innerHTML = html;

    const lines = [];
    const walk = (node, depth) => {
        node.childNodes.forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                const text = child.textContent.replace(/\s+/g, ' ').trim();
                if (text !== '') {
                    lines.push(`${'  '.repeat(depth)}${text}`);
                }
                return;
            }
            if (child.nodeType !== Node.ELEMENT_NODE) {
                return;
            }
            const attributes = Array.from(child.attributes)
                .map((attribute) => {
                    let value = attribute.value;
                    if (attribute.name === 'class') {
                        value = value.split(/\s+/).filter(Boolean).sort().join(' ');
                    } else if (attribute.name === 'style') {
                        value = value.split(';').map((rule) => rule.trim().replace(/\s*:\s*/, ': ')).filter(Boolean).join('; ');
                    }
                    return { name: attribute.name, value };
                })
                .filter((attribute) => !(attribute.name === 'class' && attribute.value === '') && !(attribute.name === 'style' && attribute.value === ''))
                .sort((a, b) => a.name.localeCompare(b.name))
                .map((attribute) => `${attribute.name}="${attribute.value}"`);
            const tag = child.tagName.toLowerCase();
            lines.push(`${'  '.repeat(depth)}<${[tag, ...attributes].join(' ')}>`);
            walk(child.content ?? child, depth + 1);
        });
    };
    walk(template.content, 0);

    return lines.join('\n');
};
