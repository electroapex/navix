/*
|--------------------------------------------------------------------------
| NAVIX TOAST UTILITY
|--------------------------------------------------------------------------
| Small notification helper with no dependencies. Call showToast(message,
| type) from any page that loads this file. Types: success, info, warning,
| danger.
*/

const toastSprite = document.currentScript
    ? new URL('../images/icons.svg', document.currentScript.src).href + '#'
    : '/assets/images/icons.svg#';

const toastIcons = {
    success: 'success',
    info: 'info',
    warning: 'warning',
    danger: 'warning'
};

/*
|---- FIND THE TOAST STACK ----|
*/

/* Create the stack once and reuse it for every toast. */
function getToastStack() {
    let stack = document.querySelector('.navix-toast-stack');

    if (!stack) {
        stack = document.createElement('div');
        stack.className = 'navix-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        document.body.appendChild(stack);
    }

    return stack;
}

/*
|---- BUILD THE ICON ----|
*/

/* Build the small SVG icon that sits inside a toast. */
function createToastIcon(type) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');

    svg.setAttribute('class', 'icon icon--md');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    use.setAttribute('href', toastSprite + toastIcons[type]);
    svg.appendChild(use);

    return svg;
}

/*
|---- SHOW A TOAST ----|
*/

/* Show a message and remove it automatically after a few seconds. */
function showToast(message, type) {
    const allowed = ['success', 'info', 'warning', 'danger'];
    const toastType = allowed.indexOf(type) === -1 ? 'info' : type;
    const toast = document.createElement('div');
    const text = document.createElement('span');

    toast.className = 'navix-toast navix-toast--' + toastType;
    toast.setAttribute('role', toastType === 'danger' ? 'alert' : 'status');
    text.textContent = String(message || '');

    toast.appendChild(createToastIcon(toastType));
    toast.appendChild(text);
    getToastStack().appendChild(toast);

    window.setTimeout(function () {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 4500);

    return toast;
}
