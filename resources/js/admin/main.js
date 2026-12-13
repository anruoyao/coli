import '../alpinejs/confirm.modal.js';
import '../alpinejs/components/code.js';
import './shell.js';
import './moderation.js';

import('./glass.js').then(({ enhanceGlass }) => enhanceGlass())
    .catch(error => console.error('Admin glass controls could not start', error));
