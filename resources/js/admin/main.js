import '@thegw/liquidglass-vue/style.css';
import '../alpinejs/confirm.modal.js';
import '../alpinejs/components/code.js';
import './shell.js';
import './moderation.js';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const glassContext = reducedMotion.matches ? null : document.createElement('canvas').getContext('webgl2');

if (glassContext) {
    glassContext.getExtension('WEBGL_lose_context')?.loseContext();
    import('./glass.js').then(({ enhanceGlass }) => {
        if (!reducedMotion.matches) enhanceGlass();
    }).catch(error => console.error('Admin glass controls could not start', error));
}
